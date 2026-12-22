<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueApplication;
use App\Models\VenueApplicationDocument;
use App\Models\VenueWithdrawal;
use App\Notifications\ArenaUserNotification;
use App\Services\MediaStorage;
use App\Services\PromoService;
use App\Services\VenueDeletionService;
use Illuminate\Http\File;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketplaceController extends Controller
{
    /**
     * Mengambil user admin yang sedang login.
     */
    public function storeScheduleBlock(Request $request)
    {
        $user = $this->user($request);
        $venue = $this->venue($user);

        $data = $request->validate([
            'venue_id' => ['nullable', 'integer'],
            'lapangan_id' => ['nullable', 'integer'],
            'block_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                $start = (string) $request->input('start_time');
                if ($value === $start) {
                    $fail('Jam selesai harus berbeda dari jam mulai.');
                    return;
                }
                // 00:00 sebagai jam selesai berarti tengah malam (akhir hari, mis. 23:00 - 00:00 pada venue 24 jam).
                if ($value === '00:00' && $start !== '00:00') {
                    return;
                }
                if ($value < $start) {
                    $fail('Jam selesai harus setelah jam mulai.');
                }
            }],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $venue = $this->venue($user, ! empty($data['venue_id']) ? (int) $data['venue_id'] : null);
        $lapanganId = $data['lapangan_id'] ?? null;
        if ($lapanganId) {
            $ownsCourt = \App\Models\Lapangan::where('id', $lapanganId)->where('venue_id', $venue->id)->exists();
            abort_unless($ownsCourt, 403, 'Lapangan tidak milik venue ini.');
        }

        $availability = app(\App\Services\CourtAvailabilityService::class);
        $courts = $venue->lapangans()
            ->when($lapanganId, fn ($q) => $q->whereKey($lapanganId))
            ->get();

        $conflictBooking = false;
        foreach ($courts as $court) {
            $intervals = array_merge(
                $availability->bookingIntervals($availability->validBookingsForCourtDate((int) $court->id, $data['block_date'])),
                $availability->pendingExtensionIntervalsForCourtDate($court, $data['block_date'])
            );
            foreach ($intervals as $interval) {
                if ($availability->intervalsOverlap($data['start_time'], $data['end_time'], $interval['start_time'], $interval['end_time'])) {
                    $conflictBooking = true;
                    break 2;
                }
            }
        }

        if ($conflictBooking) {
            return back()->with('error', 'Tidak bisa memblokir jadwal karena sudah ada booking aktif/pending pada rentang waktu tersebut.');
        }

        $block = \App\Models\VenueScheduleBlock::create([
            'venue_id' => $venue->id,
            'lapangan_id' => $lapanganId,
            'block_date' => $data['block_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'reason' => $data['reason'] ?? null,
            'created_by' => $user->id,
        ]);

        \App\Services\AuditLogService::record((int) $user->id, (string) $user->role, 'schedule_block.created', \App\Models\VenueScheduleBlock::class, $block->id, ['venue_id' => $venue->id, 'lapangan_id' => $lapanganId, 'date' => $data['block_date']]);

        return back()->with('success', 'Jadwal berhasil diblokir.');
    }

    /**
     * Ketersediaan slot per jam untuk form Blokir Jadwal.
     */
    public function scheduleBlockSlots(Request $request)
    {
        $user = $this->user($request);

        $data = $request->validate([
            'venue_id' => ['nullable', 'integer'],
            'lapangan_id' => ['nullable', 'integer'],
            'block_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $venue = $this->venue($user, ! empty($data['venue_id']) ? (int) $data['venue_id'] : null);
        $date = $data['block_date'];
        $lapanganId = ! empty($data['lapangan_id']) ? (int) $data['lapangan_id'] : null;

        if ($lapanganId) {
            $ownsCourt = Lapangan::where('id', $lapanganId)->where('venue_id', $venue->id)->exists();
            abort_unless($ownsCourt, 403, 'Lapangan tidak milik venue ini.');
        }

        $availability = app(\App\Services\CourtAvailabilityService::class);
        $pricing = app(\App\Services\CourtPricingService::class);
        $isClosedDay = ! $pricing->isOperatingDay($venue, $date);
        [$open, $close] = $availability->venueHours($venue);

        $courts = $venue->lapangans()
            ->when($lapanganId, fn ($q) => $q->whereKey($lapanganId))
            ->get();

        $courtContexts = [];
        foreach ($courts as $court) {
            $courtContexts[] = [
                'booked' => array_merge(
                    $availability->bookingIntervals($availability->validBookingsForCourtDate((int) $court->id, $date)),
                    $availability->pendingExtensionIntervalsForCourtDate($court, $date)
                ),
                'blocks' => $availability->scheduleBlocksForCourtDate($court, $date),
            ];
        }

        $venueBlocks = \App\Models\VenueScheduleBlock::whereDate('block_date', $date)
            ->where('venue_id', $venue->id)
            ->whereNull('lapangan_id')
            ->get(['start_time', 'end_time']);

        $overlaps = function (string $start, string $end, $intervals) use ($availability): bool {
            foreach ($intervals as $interval) {
                $intervalStart = is_array($interval)
                    ? (string) ($interval['start_time'] ?? '')
                    : (string) ($interval->start_time ?? '');
                $intervalEnd = is_array($interval)
                    ? (string) ($interval['end_time'] ?? '')
                    : (string) ($interval->end_time ?? '');
                if ($availability->intervalsOverlap($start, $end, $intervalStart, $intervalEnd)) {
                    return true;
                }
            }
            return false;
        };

        $slots = [];
        if (! $isClosedDay) {
            $openMinutes = ((int) substr($open, 0, 2) * 60) + (int) substr($open, 3, 2);
            $closeMinutes = ((int) substr($close, 0, 2) * 60) + (int) substr($close, 3, 2);
            if ($closeMinutes <= $openMinutes) {
                $closeMinutes += 24 * 60;
            }

            for ($m = $openMinutes; $m + 60 <= $closeMinutes; $m += 60) {
                $startMinutes = $m % (24 * 60);
                $endMinutes = ($m + 60) % (24 * 60);
                $start = sprintf('%02d:%02d', intdiv($startMinutes, 60), $startMinutes % 60);
                $end = sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60);

                if ($lapanganId) {
                    $context = $courtContexts[0] ?? ['booked' => [], 'blocks' => []];
                    $isBooked = $overlaps($start, $end, $context['booked']);
                    $isBlocked = $overlaps($start, $end, $context['blocks']);
                } else {
                    $isBooked = false;
                    $allBlocked = count($courtContexts) > 0;
                    foreach ($courtContexts as $context) {
                        if (! $isBooked && $overlaps($start, $end, $context['booked'])) {
                            $isBooked = true;
                        }
                        if ($allBlocked && ! $overlaps($start, $end, $context['blocks'])) {
                            $allBlocked = false;
                        }
                    }
                    $isBlocked = $overlaps($start, $end, $venueBlocks) || $allBlocked;
                }

                $isPast = $availability->isPastSlot($date, $start);

                $slots[] = [
                    'start' => $start,
                    'end' => $end,
                    'label' => $start . ' - ' . $end,
                    'is_past' => $isPast,
                    'is_booked' => $isBooked,
                    'is_blocked' => $isBlocked,
                    'available' => ! $isPast && ! $isBooked && ! $isBlocked,
                ];
            }
        }

        return response()->json([
            'ok' => true,
            'date' => $date,
            'lapangan_id' => $lapanganId,
            'is_closed_day' => $isClosedDay,
            'open_time' => $open,
            'close_time' => $close,
            'slots' => $slots,
        ]);
    }

    public function destroyScheduleBlock(Request $request, \App\Models\VenueScheduleBlock $block)
    {
        $user = $this->user($request);
        $venue = $this->venue($user);
        abort_unless((int) $block->venue_id === (int) $venue->id, 403);

        $blockId = $block->id;
        $meta = ['venue_id' => $block->venue_id, 'lapangan_id' => $block->lapangan_id, 'date' => optional($block->block_date)->format('Y-m-d')];
        $block->delete();

        \App\Services\AuditLogService::record((int) $user->id, (string) $user->role, 'schedule_block.deleted', \App\Models\VenueScheduleBlock::class, $blockId, $meta);

        return back()->with('success', 'Blokir jadwal berhasil dihapus.');
    }

    private function user(Request $request): User
    {
        return User::findOrFail(
            $request->session()->get('admin_user_id')
        );
    }

    /**
     * Mengambil venue milik admin.
     */
    private function venue(User $user, ?int $venueId = null): Venue
    {
        $query = Venue::where('owner_admin_id', $user->id);
        if ($venueId) {
            $query->whereKey($venueId);
        }
        return $query->orderBy('id')->firstOrFail();
    }

    /**
     * Status pembayaran yang dianggap sudah dibayar.
     */
    private function paidStatuses(): array
    {
        return [
            'Lunas',
            'settlement',
            'capture',
            'success',
            'paid'
        ];
    }

    /**
     * Menghitung saldo venue setelah komisi dan penarikan.
     */
    private function balance(Venue $venue): int
    {
        $gross = (int) Payment::whereIn(
            'status',
            $this->paidStatuses()
        )
            ->whereHas('booking.lapangan', function ($query) use ($venue) {
                $query->where('venue_id', $venue->id);
            })
            ->sum('amount');

        $commission = max(
            0,
            min(
                100,
                (float) config(
                    'arenasports.venue_commission_percent',
                    10
                )
            )
        );

        $net = (int) floor(
            $gross * (100 - $commission) / 100
        );

        $reserved = (int) $venue->withdrawals()
            ->whereIn('status', [
                'Menunggu',
                'Diproses',
                'Dibayar'
            ])
            ->sum('amount');

        return max(0, $net - $reserved);
    }

    /**
     * Simpan media venue ke Cloudinary (jika dikonfigurasi) atau disk public.
     * Path lokal yang tersimpan di database tetap kompatibel.
     */
    private function uploadVenueMedia(UploadedFile|File|string|null $fileOrPath, string $folder = 'arenasports/venues'): ?string
    {
        return app(MediaStorage::class)->store($fileOrPath, 'venues', $folder);
    }

    /**
     * Menampilkan seluruh venue aktif kepada pengunjung maupun pengguna login.
     */
    public function venues(Request $request)
    {
        $user = User::whereKey($request->session()->get('admin_user_id'))->where('role', 'user')->where('status', 'Aktif')->first();

        if ($request->has('clear_location')) {
            $request->session()->forget(['user_lat', 'user_lng']);
            return redirect()->route('user.venues', $request->except(['clear_location', 'lat', 'lng']));
        }

        if ($request->filled('lat') && $request->filled('lng') && is_numeric($request->lat) && is_numeric($request->lng)) {
            $request->session()->put('user_lat', (float) $request->lat);
            $request->session()->put('user_lng', (float) $request->lng);
            return redirect()->route('user.venues', $request->except(['lat', 'lng']));
        }

        $query = Venue::withCount([
            'lapangans' => function ($query) {
                $query->operational();
            }
        ])->withMin(['lapangans as min_price' => function ($q) {
            $q->operational()->where('harga', '>', 0);
        }], 'harga')->withAvg(['lapangans as avg_price' => function ($q) {
            $q->operational();
        }], 'harga')->where('status', 'Aktif');

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('company_name', 'like', "%{$q}%")
                    ->orWhere('address', 'like', "%{$q}%")
                    ->orWhere('city', 'like', "%{$q}%")
                    ->orWhere('province', 'like', "%{$q}%");
            });
        }

        if ($request->filled('city')) {
            $query->where('city', 'like', '%' . trim((string) $request->city) . '%');
        }

        if ($request->filled('sport')) {
            $sport = trim((string) $request->sport);
            $query->where(function ($sub) use ($sport) {
                $sub->whereJsonContains('sports', $sport)
                    ->orWhereHas('lapangans', fn ($l) => $l->operational()->where('jenis', $sport));
            });
        }

        $venues = $query->latest()->get();

        // Rating agregat dari review lapangan (hanya review visible). Tanpa data palsu.
        $venueIds = $venues->pluck('id')->all();
        $ratings = collect();
        if (!empty($venueIds)) {
            $ratings = \App\Models\Review::query()
                ->selectRaw('lapangan.venue_id, AVG(reviews.rating) as avg_rating, COUNT(reviews.id) as review_count')
                ->join('lapangan', 'lapangan.id', '=', 'reviews.lapangan_id')
                ->whereIn('lapangan.venue_id', $venueIds)
                ->where('reviews.is_visible', true)
                ->groupBy('lapangan.venue_id')
                ->get()
                ->keyBy('venue_id');
        }
        $venues = $venues->map(function ($venue) use ($ratings) {
            $r = $ratings->get($venue->id);
            $venue->avg_rating = $r ? round((float) $r->avg_rating, 1) : null;
            $venue->review_count = $r ? (int) $r->review_count : 0;
            return $venue;
        });

        $sessLat = $request->session()->get('user_lat');
        $sessLng = $request->session()->get('user_lng');
        $hasGps = is_numeric($sessLat) && is_numeric($sessLng);

        if ($hasGps) {
            $lat = (float) $sessLat;
            $lng = (float) $sessLng;
            if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                $venues = $venues->map(function ($venue) use ($lat, $lng) {
                    $venue->distance_km = null;
                    $vLat = $venue->latitude;
                    $vLng = $venue->longitude;
                    if (is_numeric($vLat) && is_numeric($vLng)) {
                        $vLat = (float) $vLat;
                        $vLng = (float) $vLng;
                        if ($vLat >= -90 && $vLat <= 90 && $vLng >= -180 && $vLng <= 180) {
                            $dLat = deg2rad($vLat - $lat);
                            $dLng = deg2rad($vLng - $lng);
                            $a = sin($dLat / 2) ** 2
                                + cos(deg2rad($lat)) * cos(deg2rad($vLat)) * sin($dLng / 2) ** 2;
                            $venue->distance_km = 6371 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));
                        }
                    }
                    return $venue;
                });
            }
        }

        $sort = (string) $request->get('sort', $hasGps ? 'nearest' : 'newest');
        $venues = match ($sort) {
            'nearest' => $venues->sortBy(fn ($v) => $v->distance_km ?? INF)->values(),
            'name_asc' => $venues->sortBy(fn ($v) => strtolower((string) ($v->name ?: $v->company_name)))->values(),
            'courts_desc' => $venues->sortByDesc(fn ($v) => (int) ($v->lapangans_count ?? 0))->values(),
            'price_asc' => $venues->sortBy(fn ($v) => (float) ($v->avg_price ?? INF))->values(),
            default => $venues->sortByDesc(fn ($v) => $v->created_at?->timestamp ?? 0)->values(),
        };

        $availableCities = Venue::where('status', 'Aktif')->whereNotNull('city')->where('city', '!=', '')->distinct()->orderBy('city')->pluck('city');
        $availableSports = collect(['Futsal', 'Badminton', 'Basket', 'Voli', 'Mini Soccer', 'Tenis']);

        $promoService = app(PromoService::class);
        $promoBanners = $promoService->activeBanners(6);
        $promoSummaries = $promoService->promoSummariesForVenues($venues->pluck('id')->all());

        return view('user.venues', compact(
            'user',
            'venues',
            'sort',
            'availableCities',
            'availableSports',
            'hasGps',
            'promoBanners',
            'promoSummaries'
        ));
    }

    /**
     * Menampilkan detail venue dan lapangan yang tersedia secara publik.
     */
    public function venueDetail(Request $request, Venue $venue)
    {
        $user = User::whereKey($request->session()->get('admin_user_id'))->where('role', 'user')->where('status', 'Aktif')->first();

        abort_unless($venue->status === 'Aktif', 404);

        $venue->loadMissing('owner');

        $promos = app(PromoService::class)->promosForVenue($venue);

        foreach ($promos as $promo) {
            app(PromoService::class)->recordStat($promo, 'impressions');
        }

        $courts = $venue->lapangans()
            ->with(['priceRules', 'venue'])
            ->withCount(['bookings' => function ($query) {
                $query->whereIn('status', ['Lunas', 'Selesai']);
            }])
            ->withAvg(['reviews' => function ($query) {
                $query->where('is_visible', true);
            }], 'rating')
            ->orderBy('nama')
            ->get();

        $availability = app(\App\Services\CourtAvailabilityService::class);
        $todayWib = $availability->todayWib();

        $courts = $courts->map(function ($court) use ($availability, $todayWib) {
            $status = $availability->statusForDate($court, $todayWib);
            $court->availability_status = $status['availability_status'];
            $court->is_available = $status['is_available'];
            $court->availability_reason = $status['availability_reason'];
            return $court;
        });

        return view(
            'user.venue-detail',
            compact('user', 'venue', 'courts', 'promos')
        );
    }

    /**
     * Daftar promo aktif publik.
     */
    public function promosIndex(Request $request)
    {
        $query = app(PromoService::class)->publicActiveQuery();
        $venueFilter = null;

        if ($request->filled('venue_id')) {
            $venueFilter = Venue::where('status', 'Aktif')->find((int) $request->query('venue_id'));
            if ($venueFilter) {
                $venueId = (int) $venueFilter->id;
                $query->where(function ($q) use ($venueId) {
                    $q->where('venue_id', $venueId)
                      ->orWhere(function ($g) use ($venueId) {
                          $g->whereNull('venue_id')->whereHas('venues', fn ($vq) => $vq->where('venues.id', $venueId));
                      });
                });
            }
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%"));
        }

        $promos = $query->paginate(12)->withQueryString();

        foreach ($promos as $promo) {
            app(PromoService::class)->recordStat($promo, 'impressions');
        }

        return view('user.promos', compact('promos', 'venueFilter'));
    }

    /**
     * Halaman detail promo publik.
     */
    public function promoShow(Request $request, Promo $promo)
    {
        abort_unless($promo->isActiveNow(), 404);

        $promo->load(['venue', 'venues', 'lapangans']);
        app(PromoService::class)->recordStat($promo, 'detail_views');

        $courts = collect();

        if ($promo->venue_id) {
            $courts = $promo->lapangans->isNotEmpty()
                ? $promo->lapangans
                : Lapangan::where('venue_id', $promo->venue_id)->bookable()->orderBy('nama')->get();
        } else {
            $courts = Lapangan::whereIn('venue_id', $promo->venues->pluck('id'))
                ->bookable()
                ->orderBy('nama')
                ->get();
        }

        return view('user.promo-detail', compact('promo', 'courts'));
    }

    /**
     * Quote promo untuk form booking (web).
     */
    public function promoQuote(Request $request, Lapangan $lapangan)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'hours' => ['nullable', 'integer', 'min:1', 'max:8'],
            'selected_slots' => ['nullable', 'array', 'max:12'],
            'selected_slots.*' => ['date_format:H:i'],
            'promo_id' => ['nullable'],
        ]);

        $slotStarts = collect($data['selected_slots'] ?? [])
            ->filter()
            ->map(fn ($slot) => substr((string) $slot, 0, 5))
            ->unique()
            ->sort()
            ->values();

        if ($slotStarts->isEmpty() && !empty($data['start_time'])) {
            $service = app(PromoService::class);
            $cursor = substr((string) $data['start_time'], 0, 5);
            for ($i = 0; $i < max(1, (int) ($data['hours'] ?? 1)); $i++) {
                $slotStarts->push($cursor);
                $cursor = $service->addHour($cursor);
            }
            $slotStarts = $slotStarts->unique()->sort()->values();
        }

        if ($slotStarts->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Pilih minimal satu slot.'], 422);
        }

        $lapangan->loadMissing('venue');
        $promoInput = $data['promo_id'] ?? null;
        $promoId = null;
        if ($promoInput !== null && $promoInput !== '' && $promoInput !== 'auto') {
            $promoId = is_numeric($promoInput) ? (int) $promoInput : null;
        }

        $quote = app(PromoService::class)->quote(
            $lapangan,
            $data['date'],
            $slotStarts->all(),
            $promoId
        );

        return response()->json([
            'success' => true,
            'data' => [
                'base_total' => $quote['base_total'],
                'original_total' => $quote['original_total'],
                'discount' => $quote['discount'],
                'total' => $quote['total'],
                'bonus_hours' => $quote['bonus_hours'],
                'bonus_slots' => $quote['bonus_slots'],
                'promo_id' => $quote['promo_id'],
                'label' => $quote['label'],
                'candidates' => collect($quote['candidates'])->map(fn ($candidate) => [
                    'id' => $candidate['promo_id'],
                    'name' => $candidate['promo']->name,
                    'type' => $candidate['promo']->type,
                    'type_label' => $candidate['promo']->type_label,
                    'value_label' => $candidate['promo']->value_label,
                    'discount' => $candidate['discount'],
                    'total' => $candidate['total'],
                    'bonus_hours' => $candidate['bonus_hours'],
                    'label' => $candidate['label'],
                ])->values(),
            ],
        ]);
    }

    /**
     * Menampilkan profil venue untuk Admin Venue.
     */
    public function venueProfile(Request $request)
    {
        $user = $this->user($request);

        abort_unless($user->role === 'venue_admin', 403);

        $adminUser = $user;
        $venueId = $request->integer('venue_id') ?: null;
        if (!$venueId) {
            $venue = $user->venues()->orderBy('id')->first();
        } else {
            $venue = $this->venue($user, $venueId);
        }
        $venues = $user->venues()->orderBy('name')->get();
        $scheduleBlocks = $venue
            ? \App\Models\VenueScheduleBlock::with('lapangan')
                ->where('venue_id', $venue->id)
                ->orderByDesc('block_date')
                ->orderBy('start_time')
                ->limit(50)
                ->get()
            : collect();
        $courts = $venue
            ? $venue->lapangans()->orderBy('nama')->get(['id', 'nama'])
            : collect();

        return view('admin.venue-profile', compact('venue', 'venues', 'user', 'adminUser', 'scheduleBlocks', 'courts'));
    }

    /**
     * Memperbarui profil venue.
     */
    public function venueProfileUpdate(Request $request)
    {
        $user = $this->user($request);

        abort_unless($user->role === 'venue_admin', 403);

        $venue = $this->venue($user, $request->integer('venue_id') ?: null);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'address' => 'required|string|max:1000',
            'contact_phone' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:3000',
            'google_maps_url' => 'nullable|url|max:500',
            'operating_hours' => 'nullable|string|max:150',
            'opening_time' => 'nullable|date_format:H:i',
            'closing_time' => 'nullable|date_format:H:i',
            'operating_days' => 'nullable|array',
            'operating_days.*' => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'operational_status' => 'required|in:Beroperasi,Tutup Sementara,Tutup Permanen',
            'sports' => 'required|array|min:1',
            'sports.*' => 'required|string|max:50',
            'entity_type' => 'nullable|in:Badan Usaha,Perorangan',
            'company_name' => 'nullable|string|max:180',
            'business_type' => 'nullable|string|max:80',
            'nib' => 'nullable|string|max:100',
            'company_address' => 'nullable|string|max:1000',
            'company_phone' => 'nullable|string|max:30',
            'company_description' => 'nullable|string|max:3000',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'gallery_files' => 'nullable|array|max:20',
            'gallery_files.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_gallery' => 'nullable|array',
            'remove_gallery.*' => 'string|max:500',
            'cover_photo' => 'nullable|string|max:500',
        ]);

        $gallery = collect(is_array($venue->gallery) ? $venue->gallery : [])
            ->filter(fn ($item) => is_string($item) && trim($item) !== '')
            ->values()
            ->all();

        $currentCover = $venue->photo;

        foreach (($data['remove_gallery'] ?? []) as $path) {
            $this->deleteVenueImage($path);
            $gallery = array_values(array_filter($gallery, fn ($item) => $item !== $path));

            if ($currentCover === $path) {
                $currentCover = null;
                $data['photo'] = null;
            }
        }

        $coverPhoto = trim((string) ($data['cover_photo'] ?? ''));
        if ($coverPhoto !== '' && in_array($coverPhoto, $gallery, true)) {
            if ($currentCover && $currentCover !== $coverPhoto) {
                $gallery[] = $currentCover;
            }

            $currentCover = $coverPhoto;
            $data['photo'] = $coverPhoto;
            $gallery = array_values(array_filter($gallery, fn ($item) => $item !== $coverPhoto));
        }

        if ($request->hasFile('photo')) {
            if ($currentCover) {
                $gallery[] = $currentCover;
            }

            $uploadedCover = $this->uploadVenueMedia($request->file('photo'), 'arenasports/venues');
            if ($uploadedCover) {
                $data['photo'] = $uploadedCover;
            }
        }

        foreach (($request->file('gallery_files') ?? []) as $file) {
            $uploadedGallery = $this->uploadVenueMedia($file, 'arenasports/venues');
            if ($uploadedGallery) {
                $gallery[] = $uploadedGallery;
            }
        }

        unset($data['gallery_files'], $data['remove_gallery'], $data['cover_photo'], $data['photo_file']);
        $data['gallery'] = array_values(array_unique($gallery));

        if ($request->boolean('is_24_hours')) {
            $data['opening_time'] = '00:00';
            $data['closing_time'] = '00:00';
            $data['operating_hours'] = '24 Jam';
        } elseif (!empty($data['opening_time']) && !empty($data['closing_time'])) {
            $data['operating_hours'] = $data['opening_time'] . ' – ' . $data['closing_time'];
        }

        $venue->update($data);

        \App\Services\AuditLogService::record((int) $user->id, (string) $user->role, 'venue.updated', Venue::class, $venue->id, ['venue_id' => $venue->id]);

        $message = 'Profil venue berhasil diperbarui.';

        if (\App\Services\MediaStorage::$lastError) {
            $message .= ' Catatan: foto disimpan di server lokal, bukan Cloudinary — '
                . \App\Services\MediaStorage::$lastError
                . ' Buka menu "Cek Cloudinary" untuk melihat detail.';
        }

        return back()->with('success', $message);
    }

    /**
     * Nonaktifkan venue (khusus Admin Venue).
     */
    public function venueDestroy(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        abort_unless($user->role === 'venue_admin', 403);

        $venue = $this->venue($user, $request->integer('venue_id') ?: null);

        // Venue admin hanya boleh menonaktifkan venue (bukan hapus permanen).
        $venue->update([
            'status' => 'Nonaktif',
            'operational_status' => 'Tutup Permanen',
        ]);

        return redirect()
            ->route('admin.venue-profile')
            ->with('success', 'Venue berhasil dinonaktifkan. Untuk penghapusan permanen, hubungi Super Admin.');
    }

    public function venueActivate(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        abort_unless($user->role === 'venue_admin', 403);

        $venue = $this->venue($user, $request->integer('venue_id') ?: null);

        $venue->update([
            'status' => 'Aktif',
            'operational_status' => 'Beroperasi',
        ]);

        return redirect()
            ->route('admin.venue-profile')
            ->with('success', 'Venue berhasil diaktifkan kembali.');
    }

    private function deleteVenueImage(?string $path): void
    {
        app(MediaStorage::class)->delete($path);
    }

    /**
     * Menampilkan formulir pengajuan venue.
     */
    public function applicationForm(Request $request)
    {
        $user = $this->user($request);
        abort_unless(in_array($user->role, ['user', 'venue_admin'], true), 403);

        if ($user->role === 'venue_admin' && !$request->routeIs('admin.*')) {
            return redirect()->route('admin.venue-register');
        }

        $isAdminFlow = $request->routeIs('admin.*') || $user->role === 'venue_admin';

        $activeApplication = $user->venueApplications()
            ->with(['documents', 'histories.actor'])
            ->whereIn('status', ['pending', 'revision', 'Menunggu', 'Perlu Revisi', 'draft', 'Draft'])
            ->latest()
            ->first();

        $latestApplication = $user->venueApplications()
            ->with(['documents', 'histories.actor'])
            ->latest()
            ->first();

        $application = $activeApplication ?: $latestApplication;
        $adminUser = $user;
        $layout = $isAdminFlow ? 'layouts.admin' : 'layouts.user';

        return view('user.venue-application', compact(
            'user',
            'adminUser',
            'application',
            'activeApplication',
            'latestApplication',
            'layout',
            'isAdminFlow'
        ));
    }

    public function applicationStore(Request $request)
    {
        $user = $this->user($request);

        abort_unless(
            in_array($user->role, ['user', 'venue_admin'], true),
            403
        );

        $activeApplication = $user->venueApplications()
            ->whereIn('status', [
                'pending',
                'revision',
                'Menunggu',
                'Perlu Revisi',
                'draft',
                'Draft'
            ])
            ->latest()
            ->first();

        $isRevision = $activeApplication && in_array(
            $activeApplication->status,
            ['revision', 'Perlu Revisi'],
            true
        );
        $isDraft = $activeApplication && in_array($activeApplication->status, ['draft', 'Draft'], true);

        if ($activeApplication && !$isRevision && !$isDraft) {
            return back()->with(
                'error',
                'Pengajuan masih menunggu pemeriksaan Superadmin.'
            );
        }

        $hasDocument = function (string $documentType) use ($activeApplication) {
            if (!$activeApplication) {
                return false;
            }

            return $activeApplication->documents()
                ->where('document_type', $documentType)
                ->exists();
        };

        $relationship = $request->input('applicant_relationship');
        $ownershipType = $request->input('ownership_type');

        $ownershipDocumentType = $ownershipType === 'Sewa'
            ? 'Perjanjian Sewa'
            : 'Bukti Kepemilikan';

        $needsAuthorization = in_array(
            $relationship,
            ['manager', 'representative'],
            true
        );

        $hasIdentity = $hasDocument('Identitas Pemohon');
        $hasOwnership = $hasDocument($ownershipDocumentType);
        $hasAuthorization = $hasDocument('Surat Kuasa/Penunjukan');
        $hasExterior = $hasDocument('Foto Tampak Depan');
        $hasInterior = $hasDocument('Foto Bagian Dalam');

        // Simpan draft: validasi ringan, tidak kirim ke superadmin
        if ($request->boolean('save_draft')) {
            $draftData = $request->validate([
                'applicant_phone' => 'nullable|string|max:30', 'applicant_relationship' => 'nullable|string|max:50',
                'owner_address' => 'nullable|string|max:500', 'identity_number' => 'nullable|string|max:100',
                'entity_type' => 'nullable|string|max:50', 'company_name' => 'nullable|string|max:255',
                'business_type' => 'nullable|string|max:255', 'nib' => 'nullable|string|max:100',
                'company_address' => 'nullable|string|max:500', 'company_phone' => 'nullable|string|max:30',
                'company_description' => 'nullable|string|max:1000', 'venue_name' => 'nullable|string|max:255',
                'address' => 'nullable|string|max:1000', 'contact_phone' => 'nullable|string|max:30',
                'description' => 'nullable|string|max:2000', 'sports' => 'nullable|array', 'sports.*' => 'string|max:50',
                'ownership_type' => 'nullable|string|max:50', 'google_maps_url' => 'nullable|url|max:2048',
                'opening_time' => 'nullable|date_format:H:i', 'closing_time' => 'nullable|date_format:H:i',
                'operating_days' => 'nullable|array', 'operating_days.*' => 'string|max:20',
                'city' => 'nullable|string|max:100', 'province' => 'nullable|string|max:100',
                'latitude' => 'nullable|numeric|between:-90,90', 'longitude' => 'nullable|numeric|between:-180,180',
                'facilities' => 'nullable|array', 'facilities.*' => 'string|max:80', 'accepted_terms' => 'nullable',
            ]);
            $application = $activeApplication ?: new VenueApplication(['user_id' => $user->id]);
            $entityType = $draftData['entity_type'] ?? $application->entity_type;
            $application->fill([
                'user_id' => $user->id,
                'applicant_phone' => $draftData['applicant_phone'] ?? $application->applicant_phone,
                'applicant_relationship' => $draftData['applicant_relationship'] ?? $application->applicant_relationship,
                'owner_address' => $draftData['owner_address'] ?? $application->owner_address,
                'identity_number' => $draftData['identity_number'] ?? $application->identity_number,
                'entity_type' => $entityType, 'company_name' => $draftData['company_name'] ?? $application->company_name,
                'business_type' => $entityType === 'Perorangan' ? 'Perorangan' : ($draftData['business_type'] ?? $application->business_type),
                'nib' => $draftData['nib'] ?? $application->nib, 'company_address' => $draftData['company_address'] ?? $application->company_address,
                'city' => $draftData['city'] ?? $application->city, 'province' => $draftData['province'] ?? $application->province,
                'company_phone' => $draftData['company_phone'] ?? $application->company_phone, 'company_description' => $draftData['company_description'] ?? $application->company_description,
                'venue_name' => $draftData['venue_name'] ?? $application->venue_name, 'address' => $draftData['address'] ?? $application->address,
                'contact_phone' => $draftData['contact_phone'] ?? $application->contact_phone, 'description' => $draftData['description'] ?? $application->description,
                'sports' => $draftData['sports'] ?? $application->sports, 'ownership_type' => $draftData['ownership_type'] ?? $application->ownership_type,
                'google_maps_url' => $draftData['google_maps_url'] ?? $application->google_maps_url,
                'opening_time' => $request->boolean('is_24_hours')
                    ? '00:00'
                    : ($draftData['opening_time'] ?? $application->opening_time),
                'closing_time' => $request->boolean('is_24_hours')
                    ? '00:00'
                    : ($draftData['closing_time'] ?? $application->closing_time),
                'operating_days' => !empty($draftData['operating_days']) ? array_values(array_unique($draftData['operating_days'])) : $application->operating_days,
                'operating_hours' => $request->boolean('is_24_hours')
                    ? '24 Jam'
                    : (($draftData['opening_time'] ?? $application->opening_time) && ($draftData['closing_time'] ?? $application->closing_time)
                        ? ($draftData['opening_time'] ?? $application->opening_time) . ' – ' . ($draftData['closing_time'] ?? $application->closing_time)
                        : $application->operating_hours),
                'latitude' => $draftData['latitude'] ?? $application->latitude, 'longitude' => $draftData['longitude'] ?? $application->longitude,
                'facilities' => !empty($draftData['facilities']) ? array_values(array_unique($draftData['facilities'])) : $application->facilities,
                'status' => 'draft',
            ]);
            $application->save();

            $documentFields = [
                'identity_document' => 'Identitas Pemohon',
                'ownership_document' => 'Bukti Kepemilikan',
                'lease_document' => 'Perjanjian Sewa',
                'authorization_document' => 'Surat Kuasa/Penunjukan',
                'business_license' => 'NIB atau Izin Usaha',
            ];
            foreach ($documentFields as $field => $label) {
                if ($request->hasFile($field)) {
                    $this->storeApplicationDocument($application, $label, $request->file($field));
                }
            }
            foreach (['venue_exterior_photo' => 'Foto Tampak Depan', 'venue_interior_photo' => 'Foto Bagian Dalam'] as $field => $label) {
                if ($request->hasFile($field)) {
                    foreach ((array) $request->file($field) as $file) {
                        if ($file) $this->storeApplicationDocument($application, $label, $file);
                    }
                }
            }

            $targetRoute = ($request->routeIs('admin.*') || $user->role === 'venue_admin') ? 'admin.venue-register' : 'user.venue-application';
            return redirect()->route($targetRoute)->with('success', 'Draft pengajuan venue berhasil disimpan. Anda bisa melanjutkannya kapan saja.');
        }

        $data = $request->validate([
            'applicant_phone' => 'required|string|max:30',
            'applicant_relationship' => 'required|in:owner,manager,representative',
            'identity_number' => 'nullable|string|max:80',
            'owner_address' => 'required|string|max:1000',
            'accepted_terms' => 'accepted',
            'entity_type' => 'required|in:Badan Usaha,Perorangan',
            'business_type' => 'required_if:entity_type,Badan Usaha|nullable|string|max:80',
            'company_name' => 'required_if:entity_type,Badan Usaha|nullable|string|max:180',
            'nib' => 'nullable|string|max:100',
            'company_address' => 'required_if:entity_type,Badan Usaha|nullable|string|max:1000',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
            'company_phone' => 'required_if:entity_type,Badan Usaha|nullable|string|max:30',
            'company_description' => 'nullable|string|max:3000',
            'venue_name' => 'required|string|max:150',
            'address' => 'required|string|max:1000',
            'contact_phone' => 'required|string|max:30',
            'description' => 'required|string|max:3000',
            'sports' => 'required|array|min:1',
            'sports.*' => 'required|string|max:50',
            'ownership_type' => 'required|in:Milik Sendiri,Sewa',
            'google_maps_url' => 'nullable|url|max:500',
            'opening_time' => 'nullable|date_format:H:i',
            'closing_time' => 'nullable|date_format:H:i',
            'operating_days' => 'nullable|array',
            'operating_days.*' => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|max:80',
            'identity_document' => [
                $hasIdentity ? 'nullable' : 'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120'
            ],
            'ownership_document' => [
                $ownershipType === 'Milik Sendiri' && !$hasOwnership
                    ? 'required'
                    : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120'
            ],
            'lease_document' => [
                $ownershipType === 'Sewa' && !$hasOwnership
                    ? 'required'
                    : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120'
            ],
            'authorization_document' => [
                $needsAuthorization && !$hasAuthorization
                    ? 'required'
                    : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120'
            ],
            'business_license' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120'
            ],
            'venue_exterior_photo' => [
                $hasExterior ? 'nullable' : 'required',
                'array',
            ],
            'venue_exterior_photo.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120'
            ],
            'venue_interior_photo' => [
                $hasInterior ? 'nullable' : 'required',
                'array',
            ],
            'venue_interior_photo.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120'
            ],
        ], [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi.',
            'accepted' => ':attribute harus disetujui.',
            'in' => ':attribute tidak valid.',
            'mimes' => 'Format :attribute tidak didukung.',
            'max' => ':attribute terlalu besar/panjang.',
            'array' => ':attribute tidak valid.',
            'image' => ':attribute harus berupa gambar.',
            'numeric' => ':attribute harus berupa angka.',
            'between' => ':attribute di luar rentang yang diizinkan.',
            'entity_type.required' => 'Pilih jenis usaha terlebih dahulu.',
            'business_type.required_if' => 'Jenis badan usaha wajib diisi untuk perusahaan.',
            'company_name.required_if' => 'Nama perusahaan wajib diisi untuk badan usaha.',
            'company_address.required_if' => 'Alamat perusahaan wajib diisi untuk badan usaha.',
            'company_phone.required_if' => 'Telepon perusahaan wajib diisi untuk badan usaha.',
            'applicant_relationship.required' => 'Pilih hubungan kamu dengan usaha.',
            'applicant_relationship.in' => 'Hubungan pemohon tidak valid.',
            'accepted_terms.accepted' => 'Kamu harus menyetujui pernyataan tanggung jawab.',
            'authorization_document.required' => 'Surat kuasa atau surat penunjukan wajib dilampirkan.',
            'ownership_document.required' => 'Bukti kepemilikan wajib dilampirkan.',
            'lease_document.required' => 'Perjanjian sewa wajib dilampirkan.',
            'identity_document.required' => 'Dokumen identitas pemohon wajib diunggah.',
            'venue_exterior_photo.required' => 'Foto tampak depan venue wajib diunggah.',
            'venue_interior_photo.required' => 'Foto bagian dalam venue wajib diunggah.',
            'latitude.required' => 'Pilih titik lokasi venue pada peta.',
            'longitude.required' => 'Pilih titik lokasi venue pada peta.',
            'sports.required' => 'Pilih minimal satu cabang olahraga.',
            'sports.min' => 'Pilih minimal satu cabang olahraga.',
        ], [
            'applicant_phone' => 'Nomor HP pemohon',
            'applicant_relationship' => 'Hubungan pemohon',
            'identity_number' => 'Nomor identitas',
            'owner_address' => 'Alamat pemilik',
            'accepted_terms' => 'Pernyataan tanggung jawab',
            'entity_type' => 'Jenis usaha',
            'business_type' => 'Jenis badan usaha',
            'company_name' => 'Nama perusahaan',
            'nib' => 'NIB',
            'company_address' => 'Alamat perusahaan',
            'city' => 'Kota/Kabupaten',
            'province' => 'Provinsi',
            'company_phone' => 'Telepon perusahaan',
            'company_description' => 'Deskripsi perusahaan',
            'venue_name' => 'Nama venue',
            'address' => 'Alamat venue',
            'contact_phone' => 'Nomor kontak venue',
            'description' => 'Deskripsi venue',
            'sports' => 'Cabang olahraga',
            'ownership_type' => 'Status kepemilikan',
            'google_maps_url' => 'Link Google Maps',
            'opening_time' => 'Jam buka',
            'closing_time' => 'Jam tutup',
            'operating_days' => 'Hari operasional',
            'latitude' => 'Titik lokasi (latitude)',
            'longitude' => 'Titik lokasi (longitude)',
            'facilities' => 'Fasilitas',
            'identity_document' => 'Dokumen identitas',
            'ownership_document' => 'Bukti kepemilikan',
            'lease_document' => 'Perjanjian sewa',
            'authorization_document' => 'Surat kuasa/penunjukan',
            'business_license' => 'NIB/Izin usaha',
            'venue_exterior_photo' => 'Foto tampak depan venue',
            'venue_interior_photo' => 'Foto bagian dalam venue',
        ]);

        $data['sports'] = collect($data['sports'] ?? [])
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (empty($data['sports'])) {
            throw ValidationException::withMessages(['sports' => 'Pilih atau tambahkan minimal satu cabang olahraga.']);
        }
        $data['facilities'] = collect($data['facilities'] ?? [])
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (
            blank($data['google_maps_url'] ?? null)
            && (blank($data['latitude'] ?? null) || blank($data['longitude'] ?? null))
        ) {
            throw ValidationException::withMessages([
                'google_maps_url' => 'Isi link Google Maps atau titik koordinat venue.',
            ]);
        }

        $hasOpening = filled($data['opening_time'] ?? null);
        $hasClosing = filled($data['closing_time'] ?? null);

        if ($hasOpening !== $hasClosing) {
            throw ValidationException::withMessages([
                'opening_time' => 'Jam buka dan jam tutup harus diisi bersamaan.',
            ]);
        }

        $application = null;

        DB::transaction(function () use (
            $user,
            $data,
            $activeApplication,
            $isRevision,
            &$application
        ) {
            $application = $activeApplication
                ?: new VenueApplication(['user_id' => $user->id]);

            $oldStatus = $activeApplication?->status;
            $entityType = $data['entity_type'];

            $application->fill([
                'user_id' => $user->id,
                'applicant_phone' => $data['applicant_phone'],
                'applicant_relationship' => $data['applicant_relationship'],
                'responsibility_agreed_at' => now(),
                'owner_address' => $data['owner_address'],
                'identity_number' => $data['identity_number'] ?? null,
                'entity_type' => $entityType,
                'company_name' => $data['company_name'] ?? null,
                'business_type' => $entityType === 'Perorangan'
                    ? 'Perorangan'
                    : ($data['business_type'] ?? null),
                'nib' => $data['nib'] ?? null,
                'company_address' => $data['company_address'] ?? null,
                'city' => $data['city'],
                'province' => $data['province'],
                'company_phone' => $data['company_phone'] ?? null,
                'company_description' => $data['company_description'] ?? null,
                'venue_name' => $data['venue_name'],
                'address' => $data['address'],
                'contact_phone' => $data['contact_phone'],
                'description' => $data['description'],
                'sports' => $data['sports'],
                'ownership_type' => $data['ownership_type'],
                'google_maps_url' => $data['google_maps_url'] ?? null,
                'opening_time' => $request->boolean('is_24_hours') ? '00:00' : ($data['opening_time'] ?? null),
                'closing_time' => $request->boolean('is_24_hours') ? '00:00' : ($data['closing_time'] ?? null),
                'operating_days' => !empty($data['operating_days'])
                    ? array_values(array_unique($data['operating_days']))
                    : null,
                'operating_hours' => $request->boolean('is_24_hours')
                    ? '24 Jam'
                    : (($data['opening_time'] ?? null) && ($data['closing_time'] ?? null)
                        ? $data['opening_time'] . ' – ' . $data['closing_time']
                        : null),
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'facilities' => array_values(
                    array_unique($data['facilities'] ?? [])
                ),
                'status' => 'pending',
                'admin_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            $application->save();

            // Simpan dokumen tunggal (satu file per field)
            $singleFileFields = [
                'identity_document' => 'Identitas Pemohon',
                'ownership_document' => 'Bukti Kepemilikan',
                'lease_document' => 'Perjanjian Sewa',
                'authorization_document' => 'Surat Kuasa/Penunjukan',
                'business_license' => 'NIB atau Izin Usaha',
            ];

            foreach ($singleFileFields as $field => $label) {
                if (!empty($data[$field])) {
                    $this->storeApplicationDocument(
                        $application,
                        $label,
                        $data[$field]
                    );
                }
            }

            // Simpan foto gallery (bisa banyak file per field)
            $multiFileFields = [
                'venue_exterior_photo' => 'Foto Tampak Depan',
                'venue_interior_photo' => 'Foto Bagian Dalam',
            ];

            foreach ($multiFileFields as $field => $label) {
                $files = (array) ($data[$field] ?? []);
                foreach ($files as $file) {
                    if ($file) {
                        $this->storeApplicationDocument($application, $label, $file);
                    }
                }
            }

            $application->histories()->create([
                'actor_id' => $user->id,
                'from_status' => $oldStatus,
                'to_status' => 'pending',
                'note' => $isRevision
                    ? 'Pemohon mengirim perbaikan pengajuan.'
                    : 'Pengajuan dikirim.',
            ]);
        });

        $targetRoute = ($request->routeIs('admin.*') || $user->role === 'venue_admin')
            ? 'admin.venue-register'
            : 'user.venue-application';

        $user->notify(new ArenaUserNotification(
            'Pengajuan Admin Venue Dikirim',
            'Pengajuan venue berhasil dikirim dan sedang menunggu pemeriksaan Superadmin.',
            route($targetRoute, [], false),
            'venue_application',
            true,
            ['reference_id' => (string) $application->id, 'venue_application_id' => (string) $application->id, 'action' => 'venue_application_submitted']
        ));

        User::where('role', 'superadmin')
            ->where('status', 'Aktif')
            ->get()
            ->each(function (User $superadmin) use ($application) {
                $superadmin->notify(new ArenaUserNotification(
                    'Pengajuan Venue Baru',
                    'Ada pengajuan Admin Venue baru yang perlu diperiksa.',
                    route('admin.venue-applications', [], false),
                    'venue_application',
                    false,
                    ['reference_id' => (string) $application->id, 'venue_application_id' => (string) $application->id, 'action' => 'venue_application_new_admin']
                ));
            });

        return redirect()
            ->route($targetRoute)
            ->with(
                'success',
                'Pengajuan venue berhasil dikirim dan menunggu verifikasi Superadmin.'
            );
    }

    private function storeApplicationDocument(
        VenueApplication $application,
        string $documentType,
        UploadedFile $file
    ): void {
        $disk = (string) env('VENUE_DOCUMENTS_DISK', 'local');
        $path = Storage::disk($disk)->putFile(
            'venue-applications/' . $application->id,
            $file
        );

        if (!$path) {
            throw new \RuntimeException('Dokumen gagal disimpan.');
        }

        $application->documents()->create([
            'document_type' => $documentType,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }

    /**
     * Cari dokumen di disk yang dikonfigurasi lalu fallback ke disk umum.
     * Mengembalikan [disk, absolute path] atau null jika file benar-benar hilang.
     */
    private function resolveApplicationDocument(VenueApplicationDocument $document): ?array
    {
        $disks = array_values(array_unique(array_filter([
            (string) env('VENUE_DOCUMENTS_DISK', 'local'),
            'local',
            'public',
        ])));

        foreach ($disks as $disk) {
            try {
                if (Storage::disk($disk)->exists($document->file_path)) {
                    return [$disk, Storage::disk($disk)->path($document->file_path)];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return null;
    }

    public function applicationDocument(
        Request $request,
        VenueApplication $application,
        VenueApplicationDocument $document
    ) {
        abort_unless(
            $request->session()->get('admin_role') === 'superadmin',
            403
        );

        abort_unless(
            (int) $document->venue_application_id === (int) $application->id,
            404
        );

        $resolved = $this->resolveApplicationDocument($document);
        abort_unless($resolved !== null, 404);

        return response()->download(
            $resolved[1],
            $document->original_name ?: basename($document->file_path)
        );
    }

    public function applicationDocumentPreview(Request $request, VenueApplication $application, VenueApplicationDocument $document)
    {
        abort_unless($request->session()->get('admin_role') === 'superadmin', 403);
        abort_unless((int) $document->venue_application_id === (int) $application->id, 404);

        $resolved = $this->resolveApplicationDocument($document);

        // File hilang (mis. container Railway di-redeploy): tampilkan placeholder
        // yang rapi, bukan halaman 404 mentah di dalam modal.
        if ($resolved === null) {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="420" viewBox="0 0 640 420">
  <rect width="640" height="420" fill="#f6fbf8"/>
  <rect x="24" y="24" width="592" height="372" rx="18" fill="#ffffff" stroke="#d8e5dc" stroke-dasharray="8 6"/>
  <circle cx="320" cy="170" r="46" fill="#edf7f0"/>
  <path d="M300 168h40M320 148v40" stroke="#7ab894" stroke-width="8" stroke-linecap="round"/>
  <text x="320" y="250" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="20" font-weight="700" fill="#2c5641">Dokumen tidak ditemukan</text>
  <text x="320" y="280" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="13" fill="#7b8a83">File mungkin hilang setelah redeploy. Minta pemilik venue mengunggah ulang.</text>
</svg>
SVG;

            return response($svg, 200, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $mime = strtolower((string) $document->mime_type);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true)) {
            $mime = mime_content_type($resolved[1]) ?: 'application/octet-stream';
        }

        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true)) {
            abort(415, 'Tipe dokumen ini tidak dapat dipratinjau. Silakan unduh.');
        }

        return response()->file($resolved[1], [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function applications(Request $request)
    {
        abort_unless($request->session()->get('admin_role') === 'superadmin', 403);
        $query = VenueApplication::with(['user', 'documents', 'histories.actor']);
        if ($request->filled('status') && in_array($request->query('status'), ['pending','revision','approved','rejected'], true)) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($q) use ($term) {
                $q->where('venue_name', 'like', '%' . $term . '%')
                    ->orWhere('company_name', 'like', '%' . $term . '%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%' . $term . '%'));
            });
        }
        $applications = $query->latest()->paginate(15)->withQueryString();
        $adminUser = $this->user($request);
        return view('admin.venue-applications', compact('applications', 'adminUser'));
    }

    public function approveApplication(Request $request, VenueApplication $application)
    {
        abort_unless($request->session()->get('admin_role') === 'superadmin', 403);
        $data = $request->validate(['admin_note' => 'nullable|string|max:1000']);

        DB::transaction(function () use ($application, $request, $data) {
            $lockedApplication = VenueApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if (!in_array($lockedApplication->status, ['pending', 'revision', 'Menunggu', 'Perlu Revisi'], true)) {
                throw ValidationException::withMessages(['application' => 'Pengajuan ini sudah diproses.']);
            }
            $user = User::lockForUpdate()->findOrFail($lockedApplication->user_id);
            $existingVenue = Venue::where('venue_application_id', $lockedApplication->id)->first();
            if (!$existingVenue) {
                $baseSlug = Str::slug($lockedApplication->venue_name) ?: 'venue';
                $slug = $baseSlug;
                $suffix = 1;
                while (Venue::where('slug', $slug)->exists()) $slug = $baseSlug . '-' . $suffix++;

                $photoDocument = $lockedApplication->documents()->where('document_type', 'Foto Tampak Depan')->latest()->first();
                $photo = null;
                if ($photoDocument && Storage::disk('local')->exists($photoDocument->file_path)) {
                    $source = Storage::disk('local')->path($photoDocument->file_path);
                    $photo = $this->uploadVenueMedia($source, 'arenasports/venues');
                }

                $gallery = [];
                $galleryDocuments = $lockedApplication->documents()
                    ->where('document_type', 'Foto Bagian Dalam')
                    ->get();
                foreach ($galleryDocuments as $galleryDocument) {
                    if (!Storage::disk('local')->exists($galleryDocument->file_path)) continue;
                    $galleryPath = $this->uploadVenueMedia(
                        Storage::disk('local')->path($galleryDocument->file_path),
                        'arenasports/venues'
                    );
                    if ($galleryPath) {
                        $gallery[] = $galleryPath;
                    }
                }

                $isPerorangan = $lockedApplication->entity_type === 'Perorangan'
                    || $lockedApplication->business_type === 'Perorangan';

                Venue::create([
                    'owner_admin_id' => $user->id,
                    'venue_application_id' => $lockedApplication->id,
                    'entity_type' => $lockedApplication->entity_type,
                    'company_name' => $isPerorangan ? null : $lockedApplication->company_name,
                    'name' => $lockedApplication->venue_name,
                    'slug' => $slug,
                    'address' => $lockedApplication->address,
                    'contact_phone' => $lockedApplication->contact_phone,
                    'description' => $lockedApplication->description,
                    'sports' => $lockedApplication->sports,
                    'facilities' => $lockedApplication->facilities,
                    'business_type' => $lockedApplication->business_type,
                    'nib' => $isPerorangan ? null : $lockedApplication->nib,
                    'company_address' => $isPerorangan ? null : $lockedApplication->company_address,
                    'company_phone' => $isPerorangan ? null : $lockedApplication->company_phone,
                    'company_description' => $isPerorangan ? null : $lockedApplication->company_description,
                    'photo' => $photo,
                    'gallery' => $gallery,
                    'google_maps_url' => $lockedApplication->google_maps_url,
                    'opening_time' => $lockedApplication->opening_time,
                    'closing_time' => $lockedApplication->closing_time,
                    'operating_days' => $lockedApplication->operating_days,
                    'operating_hours' => $lockedApplication->operating_hours,
                    'operational_status' => 'Beroperasi',
                    'city' => $lockedApplication->city,
                    'province' => $lockedApplication->province,
                    'latitude' => $lockedApplication->latitude,
                    'longitude' => $lockedApplication->longitude,
                    'status' => 'Aktif',
                ]);
            }
            if ($user->role === 'user') {
                $user->update(['role' => 'venue_admin']);

                // Kebijakan role: token mobile lama tidak boleh tetap memberi akses user.
                \App\Models\ApiToken::where('user_id', $user->id)->delete();
            }
            $lockedApplication->update([
                'status' => 'approved',
                'admin_note' => $data['admin_note'] ?? null,
                'reviewed_by' => $request->session()->get('admin_user_id'),
                'reviewed_at' => now(),
            ]);
            $lockedApplication->histories()->create([
                'actor_id' => $request->session()->get('admin_user_id'),
                'from_status' => $application->status,
                'to_status' => 'approved',
                'note' => $data['admin_note'] ?? 'Pengajuan disetujui.',
            ]);

            \App\Services\AuditLogService::record(
                (int) $request->session()->get('admin_user_id'),
                (string) $request->session()->get('admin_role'),
                'venue_application.approved',
                VenueApplication::class,
                $lockedApplication->id,
                ['user_id' => $user->id, 'venue_id' => $existingVenue?->id]
            );

            $user->notify(new ArenaUserNotification('Pengajuan Venue Disetujui', 'Pengajuan venue kamu telah disetujui. Akses Admin Venue sekarang aktif.', '/admin/dashboard', 'venue_application', true, ['reference_id' => (string) $lockedApplication->id, 'venue_application_id' => (string) $lockedApplication->id, 'action' => 'venue_application_approved']));
        }, 3);

        return back()->with('success', 'Pengajuan disetujui. Venue telah diaktifkan dan akun pemilik memiliki akses Admin Venue.');
    }

    public function requestRevision(Request $request, VenueApplication $application)
    {
        abort_unless($request->session()->get('admin_role') === 'superadmin', 403);
        $data = $request->validate(['admin_note' => 'required|string|max:1000']);
        DB::transaction(function () use ($application, $request, $data) {
            $locked = VenueApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->status, ['pending', 'revision'], true)) {
                throw ValidationException::withMessages(['application' => 'Pengajuan tidak dapat diminta revisi pada status saat ini.']);
            }
            $old = $locked->status;
            $locked->update(['status' => 'revision', 'admin_note' => $data['admin_note'], 'reviewed_by' => $request->session()->get('admin_user_id'), 'reviewed_at' => now()]);
            $locked->histories()->create(['actor_id' => $request->session()->get('admin_user_id'), 'from_status' => $old, 'to_status' => 'revision', 'note' => $data['admin_note']]);
            \App\Services\AuditLogService::record((int) $request->session()->get('admin_user_id'), (string) $request->session()->get('admin_role'), 'venue_application.revision_requested', VenueApplication::class, $locked->id, ['user_id' => $locked->user_id]);
            $locked->user?->notify(new ArenaUserNotification('Pengajuan Venue Perlu Revisi', $data['admin_note'], route('user.venue-application', [], false), 'venue_application', true, ['reference_id' => (string) $locked->id, 'venue_application_id' => (string) $locked->id, 'action' => 'venue_application_revision']));
        }, 3);
        return back()->with('success', 'Permintaan revisi berhasil dikirim kepada pemohon.');
    }

    public function rejectApplication(Request $request, VenueApplication $application)
    {
        abort_unless($request->session()->get('admin_role') === 'superadmin', 403);
        $data = $request->validate(['admin_note' => 'required|string|max:1000']);
        DB::transaction(function () use ($application, $request, $data) {
            $locked = VenueApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->status, ['pending', 'revision'], true)) {
                throw ValidationException::withMessages(['application' => 'Pengajuan ini sudah diproses.']);
            }
            $old = $locked->status;
            $locked->update(['status' => 'rejected', 'admin_note' => $data['admin_note'], 'reviewed_by' => $request->session()->get('admin_user_id'), 'reviewed_at' => now()]);
            $locked->histories()->create(['actor_id' => $request->session()->get('admin_user_id'), 'from_status' => $old, 'to_status' => 'rejected', 'note' => $data['admin_note']]);
            \App\Services\AuditLogService::record((int) $request->session()->get('admin_user_id'), (string) $request->session()->get('admin_role'), 'venue_application.rejected', VenueApplication::class, $locked->id, ['user_id' => $locked->user_id]);
            $locked->user?->notify(new ArenaUserNotification('Pengajuan Venue Ditolak', $data['admin_note'], route('user.venue-application', [], false), 'venue_application', true, ['reference_id' => (string) $locked->id, 'venue_application_id' => (string) $locked->id, 'action' => 'venue_application_rejected']));
        }, 3);
        return back()->with('success', 'Pengajuan ditolak dan alasan telah dikirim kepada pemohon.');
    }

    public function availability(
        Request $request,
        Lapangan $lapangan
    ) {
        $lapangan->loadMissing(['venue', 'priceRules']);

        abort_unless(
            !$lapangan->venue_id || $lapangan->venue?->status === 'Aktif',
            404
        );

        $data = $request->validate([
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'nullable|date_format:H:i',
            'hours' => 'nullable|integer|min:1|max:8',
            'selected_slots' => 'nullable|array',
            'selected_slots.*' => 'date_format:H:i',
        ]);

        $bookings = Booking::with([
                'slots:id,booking_id,start_time,end_time',
                'payment:id,booking_id,status,method,expired_at,created_at',
            ])
            ->where('lapangan_id', $lapangan->id)
            ->whereDate('booking_date', $data['date'])
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->get(['id', 'start_time', 'end_time', 'hours', 'status']);

        $expiry = app(\App\Services\BookingExpiryService::class);
        $bookings = $bookings->filter(fn ($booking) => $expiry->isPendingBookingStillValid($booking))->values();

        $bookedIntervals = [];
        foreach ($bookings as $booking) {
            if ($booking->slots && $booking->slots->isNotEmpty()) {
                foreach ($booking->slots as $slot) {
                    $bookedIntervals[] = [
                        'start_time' => substr((string) $slot->start_time, 0, 5),
                        'end_time' => substr((string) $slot->end_time, 0, 5),
                    ];
                }
            } else {
                $bookedIntervals[] = [
                    'start_time' => substr((string) $booking->start_time, 0, 5),
                    'end_time' => substr((string) $booking->end_time, 0, 5),
                ];
            }
        }

        $pendingExtensions = \App\Models\BookingExtension::with('payment:id,booking_extension_id,status,method,expired_at,created_at')
            ->where('status', 'Menunggu')
            ->whereHas('booking', function ($query) use ($lapangan, $data) {
                $query->where('lapangan_id', $lapangan->id)
                    ->whereDate('booking_date', $data['date'])
                    ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
            })
            ->get(['id', 'previous_end_time', 'new_end_time', 'status']);

        $pendingExtensions = $pendingExtensions->filter(function ($ext) use ($expiry) {
            $payment = $ext->payment;
            if (! $payment) {
                return true;
            }
            $payStatus = strtolower((string) $payment->status);
            if (in_array($payStatus, $expiry->paidStatuses(), true)) {
                return true;
            }
            if (! in_array($payStatus, $expiry->pendingStatuses(), true)) {
                return false;
            }
            return ! $expiry->isPendingPaymentExpired($payment);
        })->values();

        foreach ($pendingExtensions as $ext) {
            $bookedIntervals[] = [
                'start_time' => substr((string) $ext->previous_end_time, 0, 5),
                'end_time' => substr((string) $ext->new_end_time, 0, 5),
            ];
        }

        $venue = $lapangan->venue;
        $pricing = app(\App\Services\CourtPricingService::class);

        $quote = null;
        if (!empty($data['selected_slots'])) {
            $selected = collect($data['selected_slots'])
                ->map(fn ($s) => substr((string) $s, 0, 5))
                ->unique()
                ->sort()
                ->values();

            $items = [];
            $total = 0;
            foreach ($selected as $slotStart) {
                $q = $pricing->quote($lapangan, $data['date'], $slotStart, 1);
                $item = $q['items'][0] ?? null;
                if ($item) {
                    $items[] = $item;
                    $total += (int) $item['price'];
                }
            }
            $quote = ['items' => $items, 'total' => $total, 'hours' => count($items)];
        } elseif (!empty($data['start_time']) && !empty($data['hours'])) {
            $quote = $pricing->quote(
                $lapangan,
                $data['date'],
                $data['start_time'],
                (int) $data['hours']
            );
        }

        $opening = $venue?->opening_time ? substr((string) $venue->opening_time, 0, 5) : '07:00';
        $closing = $venue?->closing_time ? substr((string) $venue->closing_time, 0, 5) : '23:00';
        $isOperatingDay = $pricing->isOperatingDay($venue, $data['date']);

        $scheduleBlocks = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
            $scheduleBlocks = \App\Models\VenueScheduleBlock::whereDate('block_date', $data['date'])
                ->where(function ($q) use ($lapangan) {
                    $q->where('lapangan_id', $lapangan->id);
                    if ($lapangan->venue_id) {
                        $q->orWhere(function ($vq) use ($lapangan) {
                            $vq->where('venue_id', $lapangan->venue_id)->whereNull('lapangan_id');
                        });
                    }
                })
                ->get(['start_time', 'end_time']);
        }

        $slots = [];
        $cursor = strtotime('today ' . $opening);
        $closingTimestamp = strtotime('today ' . $closing);

        // Tangani jam tutup 00:00 (tengah malam) sebagai akhir hari.
        if ($closingTimestamp <= $cursor) {
            $closingTimestamp += 24 * 3600;
        }

        $nowWib = now('Asia/Jakarta');
        $todayWib = $nowWib->toDateString();
        $nowMinutesWib = ((int) $nowWib->format('H')) * 60 + (int) $nowWib->format('i');

        while ($cursor < $closingTimestamp) {
            $slotStart = date('H:i', $cursor);
            $slotEnd = date('H:i', $cursor + 3600);

            $slotEndCmp = $slotEnd === '00:00' ? '24:00' : $slotEnd;

            $booked = collect($bookedIntervals)->contains(function ($i) use ($slotStart, $slotEndCmp) {
                $rangeEnd = ($i['end_time'] ?? '') === '00:00' ? '24:00' : ($i['end_time'] ?? '');
                return ($i['start_time'] ?? '') < $slotEndCmp && $rangeEnd > $slotStart;
            });

            $blocked = $scheduleBlocks->contains(function ($b) use ($slotStart, $slotEndCmp) {
                $blockStart = substr((string) $b->start_time, 0, 5);
                $blockEnd = substr((string) $b->end_time, 0, 5);
                $blockEnd = $blockEnd === '00:00' ? '24:00' : $blockEnd;
                return $blockStart < $slotEndCmp && $blockEnd > $slotStart;
            });

            $slotStartMin = ((int) substr($slotStart, 0, 2)) * 60 + (int) substr($slotStart, 3, 2);
            $isPast = ($data['date'] === $todayWib) && ($slotStartMin <= $nowMinutesWib);

            $price = $pricing->quote($lapangan, $data['date'], $slotStart, 1)['items'][0]['price'] ?? (int) $lapangan->harga;
            $slots[] = [
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'price' => (int) $price,
                'booked' => $booked || $blocked,
                'blocked' => $blocked,
                'is_past' => $isPast,
                'available' => ! $booked && ! $blocked && ! $isPast,
            ];

            $cursor += 3600;
        }

        $withinHours = true;
        if (!empty($data['selected_slots'])) {
            foreach ($data['selected_slots'] as $s) {
                if (!$pricing->withinOperatingHours($venue, substr((string) $s, 0, 5), 1)) {
                    $withinHours = false;
                    break;
                }
            }
        } elseif (!empty($data['start_time'])) {
            $withinHours = $pricing->withinOperatingHours($venue, $data['start_time'], (int) ($data['hours'] ?? 1));
        }

        return response()->json([
            'bookings' => $bookedIntervals,
            'opening' => $opening,
            'closing' => $closing,
            'operating_days' => $venue?->operating_days_list ?? ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
            'operational_status' => $lapangan->operational_status ?: 'Beroperasi',
            'is_operating_day' => $isOperatingDay,
            'within_operating_hours' => $withinHours,
            'quote' => $quote,
            'slots' => $slots,
        ]);
    }

    /**
     * Menampilkan laporan keuangan Admin Venue.
     */
    public function finance(Request $request)
    {
        $user = $this->user($request);

        abort_unless($user->role === 'venue_admin', 403);

        $adminUser = $user;
        $venues = $user->venues()->orderBy('name')->get();
        $venueId = $request->integer('venue_id') ?: null;
        if (!$venueId) {
            $venue = $venues->first();
        } else {
            $venue = $this->venue($user, $venueId);
        }

        $balance = $venue ? $this->balance($venue) : 0;

        $paidPaymentsQuery = $venue ? Payment::query()
            ->whereIn('payments.status', $this->paidStatuses())
            ->whereHas('booking.lapangan', function ($query) use ($venue) {
                $query->where('venue_id', $venue->id);
            }) : null;

        $grossPaidAmount = $venue ? (int) (clone $paidPaymentsQuery)->sum('payments.amount') : 0;
        $platformSubsidy = 0;
        if ($venue && \Illuminate\Support\Facades\Schema::hasColumn('bookings', 'platform_discount_amount')) {
            $platformSubsidy = (int) (clone $paidPaymentsQuery)
                ->whereNull('payments.booking_extension_id')
                ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
                ->sum('bookings.platform_discount_amount');
        }
        $gross = $grossPaidAmount + $platformSubsidy;
        $commissionPercent = max(0, min(100, (float) config('arenasports.venue_commission_percent', 10)));
        $netIncome = $venue ? (int) floor($gross * (100 - $commissionPercent) / 100) : 0;
        $reservedWithdrawals = $venue ? (int) $venue->withdrawals()->whereIn('status', ['Menunggu', 'Diproses', 'Dibayar'])->sum('amount') : 0;
        $pendingWithdrawals = $venue ? (int) $venue->withdrawals()->whereIn('status', ['Menunggu', 'Diproses'])->sum('amount') : 0;
        $paidWithdrawals = $venue ? (int) $venue->withdrawals()->where('status', 'Dibayar')->sum('amount') : 0;

        $from = $request->query('from');
        $to = $request->query('to');
        $method = $request->query('method');
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'method' => ['nullable', 'string', 'max:60'],
        ]);

        $historyQuery = $venue ? (clone $paidPaymentsQuery)
            ->with(['user', 'booking.lapangan'])
            ->latest('paid_at')
            ->latest('created_at') : null;

        if ($venue && $from) {
            $historyQuery->where(function ($query) use ($from) {
                $query->whereDate('paid_at', '>=', $from)
                    ->orWhere(function ($fallback) use ($from) {
                        $fallback->whereNull('paid_at')->whereDate('created_at', '>=', $from);
                    });
            });
        }
        if ($venue && $to) {
            $historyQuery->where(function ($query) use ($to) {
                $query->whereDate('paid_at', '<=', $to)
                    ->orWhere(function ($fallback) use ($to) {
                        $fallback->whereNull('paid_at')->whereDate('created_at', '<=', $to);
                    });
            });
        }
        if ($venue && $method !== null && $method !== '') {
            $historyQuery->where('method', $method);
        }

        $filteredPaidAmount = $venue ? (int) (clone $historyQuery)->sum('payments.amount') : 0;
        $filteredPlatformSubsidy = 0;
        if ($venue && \Illuminate\Support\Facades\Schema::hasColumn('bookings', 'platform_discount_amount')) {
            $filteredPlatformSubsidy = (int) (clone $historyQuery)
                ->whereNull('payments.booking_extension_id')
                ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
                ->sum('bookings.platform_discount_amount');
        }
        $filteredGross = $filteredPaidAmount + $filteredPlatformSubsidy;
        $incomeHistory = $venue
            ? $historyQuery->paginate(10)->withQueryString()
            : new \Illuminate\Pagination\LengthAwarePaginator(
                [],
                0,
                10,
                (int) $request->query('page', 1),
                ['path' => $request->url(), 'query' => $request->query()]
            );
        $paymentMethods = $venue ? (clone $paidPaymentsQuery)
            ->whereNotNull('method')
            ->distinct()
            ->orderBy('method')
            ->pluck('method') : collect();

        $withdrawals = $venue ? $venue->withdrawals()->latest()->get() : collect();

        $latestWithdrawal = $venue ? $venue->withdrawals()->latest()->first() : null;

        return view(
            'admin.venue-finance',
            compact(
                'user',
                'adminUser',
                'venue',
                'venues',
                'balance',
                'gross',
                'netIncome',
                'commissionPercent',
                'reservedWithdrawals',
                'pendingWithdrawals',
                'paidWithdrawals',
                'withdrawals',
                'incomeHistory',
                'filteredGross',
                'platformSubsidy',
                'filteredPlatformSubsidy',
                'paymentMethods',
                'from',
                'to',
                'method',
                'latestWithdrawal'
            )
        );
    }

    /**
     * Mengajukan penarikan saldo venue.
     */
    public function requestWithdrawal(Request $request)
    {
        $user = $this->user($request);

        abort_unless($user->role === 'venue_admin', 403);

        $data = $request->validate([
            'venue_id' => 'required|integer',
            'amount' => 'required|integer|min:10000',
            'bank_name' => 'required|string|max:100',
            'account_number' => ['required', 'regex:/^[0-9]{6,20}$/'],
            'account_holder' => 'required|string|max:160'
        ], [
            'amount.required' => 'Jumlah penarikan wajib diisi.',
            'amount.min' => 'Minimal penarikan Rp 10.000.',
            'amount.integer' => 'Jumlah penarikan harus berupa angka bulat.',
            'bank_name.required' => 'Pilih bank atau e-wallet tujuan.',
            'account_number.required' => 'Nomor rekening/akun wajib diisi.',
            'account_number.regex' => 'Nomor rekening/akun hanya boleh berisi angka (6-20 digit).',
            'account_holder.required' => 'Nama pemilik rekening/akun wajib diisi.',
        ]);

        $venue = Venue::where('owner_admin_id', $user->id)->findOrFail($data['venue_id']);

        DB::transaction(function () use ($venue, $user, $data) {

            $locked = Venue::where('owner_admin_id', $user->id)->lockForUpdate()
                ->findOrFail($venue->id);

            $available = $this->balance($locked);

            if ($data['amount'] > $available) {
                throw ValidationException::withMessages([
                    'amount' =>
                        'Saldo tersedia tidak mencukupi. Saldo saat ini Rp ' .
                        number_format($available, 0, ',', '.')
                ]);
            }

            VenueWithdrawal::create([
                'venue_id' => $locked->id,
                'user_id' => $user->id,
                'amount' => $data['amount'],
                'bank_name' => $data['bank_name'],
                'account_number' => $data['account_number'],
                'account_holder' => $data['account_holder'],
                'status' => 'Menunggu'
            ]);
        });

        return back()->with(
            'success',
            'Permintaan penarikan berhasil dikirim. Dana akan diproses oleh Superadmin.'
        );
    }

    /**
     * Menampilkan seluruh permintaan penarikan untuk Superadmin.
     */
    public function withdrawals(Request $request)
    {
        abort_unless(
            $request->session()->get('admin_role') === 'superadmin',
            403
        );

        $baseQuery = VenueWithdrawal::query();

        $summary = [
            'menunggu' => (int) (clone $baseQuery)->where('status', 'Menunggu')->sum('amount'),
            'diproses' => (int) (clone $baseQuery)->where('status', 'Diproses')->sum('amount'),
            'dibayar' => (int) (clone $baseQuery)->where('status', 'Dibayar')->sum('amount'),
            'count_menunggu' => (int) (clone $baseQuery)->where('status', 'Menunggu')->count(),
        ];

        $withdrawals = VenueWithdrawal::with([
            'venue',
            'user',
            'processedBy'
        ])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $adminUser = $this->user($request);

        return view(
            'admin.venue-withdrawals',
            compact('withdrawals', 'adminUser', 'summary')
        );
    }

    /**
     * Memproses status permintaan penarikan.
     */
    public function processWithdrawal(
        Request $request,
        VenueWithdrawal $withdrawal
    ) {
        abort_unless(
            $request->session()->get('admin_role') === 'superadmin',
            403
        );

        $data = $request->validate([
            'action' => 'required|in:process,paid,reject',
            'admin_note' => 'nullable|string|max:1000'
        ]);

        if ($data['action'] === 'reject' && trim((string) ($data['admin_note'] ?? '')) === '') {
            return back()->withInput()->with('error', 'Catatan alasan wajib diisi saat menolak penarikan.');
        }

        $status = [
            'process' => 'Diproses',
            'paid' => 'Dibayar',
            'reject' => 'Ditolak'
        ][$data['action']];

        if (in_array($withdrawal->status, [
            'Dibayar',
            'Ditolak'
        ])) {
            return back()->with(
                'error',
                'Penarikan ini sudah final.'
            );
        }

        if (
            $data['action'] === 'paid' &&
            $withdrawal->status !== 'Diproses'
        ) {
            return back()->with(
                'error',
                'Proses penarikan harus disetujui terlebih dahulu.'
            );
        }

        $withdrawal->update([
            'status' => $status,
            'admin_note' => $data['admin_note']
                ?? $withdrawal->admin_note,
            'processed_by' => $request->session()->get('admin_user_id'),
            'processed_at' => now()
        ]);

        $withdrawal->loadMissing('user', 'venue');
        if ($withdrawal->user) {
            $withdrawal->user->notify(new ArenaUserNotification(
                'Status Penarikan Diperbarui',
                'Permintaan penarikan dana venue ' . ($withdrawal->venue?->name ?? '') .
                    ' sebesar Rp ' . number_format((int) $withdrawal->amount, 0, ',', '.') .
                    ' kini berstatus ' . $status . '.',
                route('admin.venue-finance', [], false),
                'withdrawal',
                true,
                ['reference_id' => (string) $withdrawal->id, 'withdrawal_id' => (string) $withdrawal->id, 'action' => 'withdrawal_status_' . strtolower(str_replace(' ', '_', $status))]
            ));
        }

        return back()->with(
            'success',
            'Status penarikan diperbarui menjadi ' . $status . '.'
        );
    }
}