<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\BookingRescheduleRequest;
use App\Models\Lapangan;
use App\Models\OpenMatch;
use App\Models\OpenMatchMessage;
use App\Models\OpenMatchParticipant;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\Redemption;
use App\Models\Review;
use App\Models\Reward;
use App\Models\User;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Services\FonnteWhatsAppService;
use App\Services\MediaStorage;
use App\Services\OpenMatchChatNotifier;
use App\Services\PromoService;
use App\Support\Media;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use App\Notifications\ArenaUserNotification;

class UserController extends Controller
{
    private function currentUser(Request $request): User
    {
        return User::findOrFail(
            $request->session()->get('admin_user_id')
        );
    }

    private function optionalUser(Request $request): ?User
    {
        return User::whereKey($request->session()->get('admin_user_id'))
            ->where('role', 'user')
            ->where('status', 'Aktif')
            ->first();
    }

    /**
     * Memeriksa apakah interval booking berbenturan
     * dengan perpanjangan yang masih menunggu pembayaran.
     */
    private function hasPendingExtensionOverlap(
        int $lapanganId,
        string $bookingDate,
        string $startTime,
        string $endTime
    ): bool {
        return BookingExtension::where('status', 'Menunggu')
            ->where('previous_end_time', '<', $endTime)
            ->where('new_end_time', '>', $startTime)
            ->whereHas('booking', function ($query) use (
                $lapanganId,
                $bookingDate
            ) {
                $query->where('lapangan_id', $lapanganId)
                    ->whereDate('booking_date', $bookingDate)
                    ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
            })
            ->exists();
    }

    /**
     * @param array<int, array{start_time:string,end_time:string,price?:int}> $slotItems
     */
    private function bookingSlotsConflict(int $lapanganId, string $bookingDate, array $slotItems, ?int $excludeBookingId = null): ?string
    {
        $bookingsQuery = Booking::with([
                'slots:id,booking_id,start_time,end_time',
                'payment:id,booking_id,status,method,expired_at,created_at',
            ])
            ->where('lapangan_id', $lapanganId)
            ->whereDate('booking_date', $bookingDate)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);

        if ($excludeBookingId) {
            $bookingsQuery->where('id', '!=', $excludeBookingId);
        }

        $bookings = $bookingsQuery->get(['id', 'start_time', 'end_time', 'status']);
        $expiry = app(\App\Services\BookingExpiryService::class);
        $bookings = $bookings->filter(fn ($booking) => $expiry->isPendingBookingStillValid($booking))->values();

        foreach ($slotItems as $slot) {
            $start = $slot['start_time'];
            $end = $slot['end_time'];

            if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
                $lapangan = \App\Models\Lapangan::select('id', 'venue_id')->find($lapanganId);
                $blocked = \App\Models\VenueScheduleBlock::whereDate('block_date', $bookingDate)
                    ->where(function ($q) use ($lapanganId, $lapangan) {
                        $q->where('lapangan_id', $lapanganId);
                        if ($lapangan?->venue_id) {
                            $q->orWhere(function ($vq) use ($lapangan) {
                                $vq->where('venue_id', $lapangan->venue_id)->whereNull('lapangan_id');
                            });
                        }
                    })
                    ->get(['start_time', 'end_time']);
                foreach ($blocked as $block) {
                    $bs = substr((string) $block->start_time, 0, 5);
                    $be = substr((string) $block->end_time, 0, 5);
                    if ($bs < $end && $be > $start) {
                        return 'Jam ' . $start . ' tidak tersedia karena jadwal diblokir pengelola venue.';
                    }
                }
            }

            foreach ($bookings as $booking) {
                if ($booking->slots && $booking->slots->isNotEmpty()) {
                    foreach ($booking->slots as $existing) {
                        $es = substr((string) $existing->start_time, 0, 5);
                        $ee = substr((string) $existing->end_time, 0, 5);
                        if ($es < $end && $ee > $start) {
                            return 'Jam ' . $start . ' sudah dipesan. Silakan pilih jam lain.';
                        }
                    }
                } else {
                    $bs = substr((string) $booking->start_time, 0, 5);
                    $be = substr((string) $booking->end_time, 0, 5);
                    if ($bs < $end && $be > $start) {
                        return 'Jam ' . $start . ' sudah dipesan. Silakan pilih jam lain.';
                    }
                }
            }

            if ($this->hasPendingExtensionOverlap($lapanganId, $bookingDate, $start, $end)) {
                return 'Jam ' . $start . ' sedang menunggu pembayaran perpanjangan. Pilih jam lain.';
            }
        }

        return null;
    }

    public function home(Request $request): View
    {
        $user = $this->currentUser($request);

        // Jika akun memiliki pengajuan venue yang masih diproses
        $pendingVenueApp = \App\Models\VenueApplication::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'revision', 'Menunggu', 'Perlu Revisi'])
            ->latest()
            ->first();

        // Event resmi terbaru dari Venue Admin
        $upcomingEvents = Event::with('creator.venue')
            ->where('status', 'Publikasi')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->take(3)
            ->get();

        $courts = Lapangan::bookable()
            ->with(['venue', 'priceRules'])
            ->latest()
            ->get();

        $venueCount = Venue::where('status', 'Aktif')->count();

        $promoService = app(\App\Services\PromoService::class);
        $venues = $promoService->recommendedVenues(6)->map(function ($venue) {
            $venue->lapangans_count = $venue->lapangans_count ?? $venue->operational_courts_count ?? 0;
            $venue->review_count = $venue->review_count ?? $venue->visible_reviews_count ?? 0;
            $venue->avg_rating = $venue->avg_rating !== null ? round((float) $venue->avg_rating, 1) : null;
            return $venue;
        });
        $promoSummaries = $promoService->promoSummariesForVenues($venues->pluck('id')->all());

        $activeBookings = Booking::with(['lapangan.venue', 'slots', 'payment'])
            ->where('user_id', $user->id)
            ->whereNotIn('status', ['Dibatalkan', 'Ditolak', 'Expired', 'Selesai'])
            ->where(function ($q) {
                $today = now()->toDateString();
                $nowTime = now()->format('H:i:s');
                $q->whereDate('booking_date', '>', $today)
                  ->orWhere(function ($q2) use ($today, $nowTime) {
                      $q2->whereDate('booking_date', $today)
                         ->where('end_time', '>=', $nowTime);
                  });
            })
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->take(4)
            ->get();

        $matches = OpenMatch::with('booking.lapangan')
            ->where('status', 'Open')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->take(4)
            ->get();

        return view('user.home', compact(
            'user',
            'courts',
            'venues',
            'venueCount',
            'activeBookings',
            'matches',
            'pendingVenueApp',
            'upcomingEvents',
            'promoSummaries'
        ));
    }

   
    public function courts(Request $request): View|RedirectResponse
    {
        $user = $this->optionalUser($request);

        if ($request->has('clear_location')) {
            $request->session()->forget(['user_lat', 'user_lng']);

            return redirect()->route('user.courts', $request->except(['clear_location', 'lat', 'lng']));
        }

        if ($request->filled('lat') && $request->filled('lng')) {
            $request->session()->put('user_lat', (float) $request->lat);
            $request->session()->put('user_lng', (float) $request->lng);

            return redirect()->route('user.courts', $request->except(['lat', 'lng']));
        }

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'venue' => ['nullable', 'string', 'max:120'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'jenis' => ['nullable', 'in:Futsal,Badminton'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'duration' => ['nullable', 'integer', 'min:1', 'max:8'],
            'status' => ['nullable', 'in:tersedia,penuh'],
            'sort' => ['nullable', 'in:nearest,price_asc,price_desc,rating,popular,newest,name_asc,name_desc'],
        ]);

        $date = $filters['date'] ?? null;
        $startTime = $filters['start_time'] ?? null;
        $duration = (int) ($filters['duration'] ?? 1);
        $sort = $filters['sort'] ?? ($date && $startTime ? 'nearest' : 'newest');

        $query = Lapangan::with(['venue', 'priceRules'])
            ->withCount([
                'bookings' => function ($booking) {
                    $booking->whereIn('status', ['Lunas', 'Selesai']);
                },
                'reviews as reviews_count' => function ($review) {
                    $review->where('is_visible', true);
                },
            ])
            ->withAvg(['reviews' => function ($review) {
                $review->where('is_visible', true);
            }], 'rating')
            ->where(function ($query) {
                $query->whereNull('venue_id')
                    ->orWhereHas('venue', fn ($v) => $v->where('status', 'Aktif'));
            })
            ->where(function ($q) {
                $q->whereNull('operational_status')
                    ->orWhereIn('operational_status', ['Beroperasi', 'Perbaikan', 'Perawatan', 'Maintenance']);
            });

        // Status ketersediaan card dihitung terpusat via CourtAvailabilityService (booking valid, blok jadwal, jam lewat WIB).

        if (!empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->where(function ($sub) use ($term) {
                $sub->where('nama', 'like', "%{$term}%")
                    ->orWhere('lokasi', 'like', "%{$term}%")
                    ->orWhere('jenis', 'like', "%{$term}%")
                    ->orWhereHas('venue', function ($venue) use ($term) {
                        $venue->where('name', 'like', "%{$term}%")
                            ->orWhere('address', 'like', "%{$term}%")
                            ->orWhere('city', 'like', "%{$term}%");
                    });
            });
        }

        if (!empty($filters['venue'])) {
            $venueTerm = trim((string) $filters['venue']);
            $query->whereHas('venue', function ($venue) use ($venueTerm) {
                $venue->where('name', 'like', "%{$venueTerm}%");
            });
        }

        if (!empty($filters['lokasi'])) {
            $lokasiTerm = trim((string) $filters['lokasi']);
            $query->where(function ($sub) use ($lokasiTerm) {
                $sub->where('lokasi', 'like', "%{$lokasiTerm}%")
                    ->orWhereHas('venue', function ($venue) use ($lokasiTerm) {
                        $venue->where('address', 'like', "%{$lokasiTerm}%")
                            ->orWhere('city', 'like', "%{$lokasiTerm}%");
                    });
            });
        }

        if (!empty($filters['jenis'])) {
            $query->where('jenis', $filters['jenis']);
        }

        $courts = $query->latest()->get();

        $pricing = app(\App\Services\CourtPricingService::class);
        $availability = app(\App\Services\CourtAvailabilityService::class);
        $userLat = $request->session()->get('user_lat');
        $userLng = $request->session()->get('user_lng');
        $availabilityDate = $date ?: $availability->todayWib();

        $courts = $courts->map(function (Lapangan $court) use ($pricing, $availability, $date, $startTime, $duration, $availabilityDate) {
            $court->effective_price = ($date && $startTime)
                ? $pricing->quote($court, $date, $startTime, $duration)['total']
                : $pricing->minimumPrice($court);

            $status = $availability->statusForDate($court, $availabilityDate, $startTime ?: null, (int) $duration);
            $court->availability_status = $status['availability_status'];
            $court->is_available = $status['is_available'];
            $court->availability_reason = $status['availability_reason'];
            $court->reviews_count = (int) ($court->reviews_count ?? 0);
            $court->avg_rating = $court->reviews_avg_rating !== null ? (float) $court->reviews_avg_rating : null;

            return $court;
        })->filter(function (Lapangan $court) use ($filters, $date, $startTime) {
            // Jika user mencari slot spesifik, sembunyikan yang tidak bisa dipakai pada slot itu.
            if ($date && $startTime && !$court->is_available) {
                // tetap tampilkan untuk filter "penuh" agar informatif
                if (($filters['status'] ?? '') !== 'penuh') {
                    return false;
                }
            }
            if (($filters['status'] ?? '') === 'tersedia') {
                return (bool) $court->is_available;
            }
            if (($filters['status'] ?? '') === 'penuh') {
                return !$court->is_available;
            }
            return true;
        });

        if (!empty($filters['min_price'])) {
            $courts = $courts->filter(fn ($court) => $court->effective_price >= (int) $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $courts = $courts->filter(fn ($court) => $court->effective_price <= (int) $filters['max_price']);
        }

        $hasLocation = is_numeric($userLat) && is_numeric($userLng);

        $courts = $courts->map(function (Lapangan $court) use ($userLat, $userLng, $hasLocation) {
            $court->distance_km = null;

            if (!$hasLocation) {
                return $court;
            }

            $latitude = $court->effective_latitude;
            $longitude = $court->effective_longitude;

            if (!is_numeric($latitude) || !is_numeric($longitude)) {
                return $court;
            }

            $dLat = deg2rad((float) $latitude - (float) $userLat);
            $dLng = deg2rad((float) $longitude - (float) $userLng);

            $a = sin($dLat / 2) ** 2
                + cos(deg2rad((float) $userLat))
                * cos(deg2rad((float) $latitude))
                * sin($dLng / 2) ** 2;

            $court->distance_km = 6371 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));

            return $court;
        });

        $courts = match ($sort) {
            'nearest' => $courts->sortBy(fn ($court) => $court->distance_km ?? INF),
            'price_asc' => $courts->sortBy('effective_price'),
            'price_desc' => $courts->sortByDesc('effective_price'),
            'rating' => $courts->sortByDesc(fn ($court) => (float) ($court->reviews_avg_rating ?? 0)),
            'popular' => $courts->sortByDesc('bookings_count'),
            'name_asc' => $courts->sortBy(fn ($court) => strtolower((string) $court->nama)),
            'name_desc' => $courts->sortByDesc(fn ($court) => strtolower((string) $court->nama)),
            default => $courts->sortByDesc('created_at'),
        };

        $courts = $courts->values();

        $venueOptions = \App\Models\Venue::where('status', 'Aktif')
            ->whereHas('lapangans', fn ($q) => $q->where(function ($inner) {
                $inner->where('operational_status', 'Beroperasi')->orWhereNull('operational_status');
            }))
            ->orderBy('name')
            ->pluck('name');

        $locationOptions = Lapangan::with('venue')
            ->bookable()
            ->get()
            ->map(fn ($c) => trim((string) ($c->display_location ?: ($c->venue?->city ?? ''))))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('user.courts', compact('user', 'courts', 'filters', 'sort', 'date', 'startTime', 'duration', 'venueOptions', 'locationOptions'));
    }

public function courtDetail(
        Request $request,
        Lapangan $lapangan
    ): View {
        $user = $this->optionalUser($request);

        $lapangan->loadMissing(['venue', 'priceRules', 'reviews' => function ($q) {
            $q->where('is_visible', true)->with('user')->latest();
        }]);

        abort_unless(
            !$lapangan->venue_id || $lapangan->venue?->status === 'Aktif',
            404
        );

        $bookingDraft = $request->session()->pull('booking.pending', []);
        $promos = app(PromoService::class)->promosForCourt($lapangan);
        $discountVouchers = $user
            ? Redemption::with('reward')
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->whereHas('reward', fn ($q) => $q->where('type', 'discount_voucher'))
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->whereIn('status', ['Menunggu Verifikasi', 'Terverifikasi', 'Aktif'])
                ->latest()
                ->get()
                ->filter(function ($r) use ($lapangan) {
                    if ($r->isExpired()) return false;
                    $voucherVenueId = (int) ($r->venue_id ?? $r->reward?->venue_id ?? 0);
                    $lapanganVenueId = (int) ($lapangan->venue_id ?? 0);
                    return $voucherVenueId === 0 || $voucherVenueId === $lapanganVenueId;
                })
                ->values()
            : collect();

        return view(
            'user.court-detail',
            compact('user', 'lapangan', 'bookingDraft', 'discountVouchers', 'promos')
        );
    }

    public function bookingStore(
        Request $request,
        Lapangan $lapangan
    ): RedirectResponse {
        $user = $this->currentUser($request);

        $lapangan->loadMissing('venue');

        if (! $lapangan->is_bookable) {
            $reason = $lapangan->isUnderMaintenance()
                ? 'Lapangan sedang dalam perbaikan dan belum dapat dibooking.'
                : 'Lapangan tidak tersedia atau venue belum aktif.';
            abort(422, $reason);
        }

        $data = $request->validate([
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'selected_slots' => ['required_without:start_time', 'nullable', 'array', 'min:1', 'max:12'],
            'selected_slots.*' => ['date_format:H:i'],
            'start_time' => ['required_without:selected_slots', 'nullable', 'date_format:H:i'],
            'hours' => ['required_without:selected_slots', 'nullable', 'integer', 'min:1', 'max:8'],
            'payment_method' => ['required', Rule::in(['Midtrans', 'Cash'])],
            'discount_voucher_id' => ['nullable', 'integer', 'exists:redemptions,id'],
            'promo_id' => ['nullable'],
        ]);

        $promoInput = $data['promo_id'] ?? null;
        $promoId = null;
        if ($promoInput !== null && $promoInput !== '') {
            if ($promoInput === 'auto') {
                $promoId = 'auto';
            } elseif (is_numeric($promoInput) && (int) $promoInput > 0) {
                $promoId = (int) $promoInput;
            } else {
                return back()->withErrors(['promo_id' => 'Promo tidak valid.'])->withInput();
            }
        }

        if (!empty($data['discount_voucher_id']) && $promoId !== null) {
            return back()->withErrors([
                'promo_id' => 'Promo tidak dapat digabung dengan voucher. Pilih salah satu.',
            ])->withInput();
        }

        $pricing = app(\App\Services\CourtPricingService::class);

        if (!$pricing->isOperatingDay($lapangan->venue, $data['booking_date'])) {
            return back()->withErrors([
                'booking_date' => 'Venue tidak beroperasi pada hari tersebut.',
            ])->withInput();
        }

        $selectedSlots = collect($data['selected_slots'] ?? [])
            ->filter()
            ->map(fn ($s) => substr((string) $s, 0, 5))
            ->unique()
            ->sort()
            ->values();

        if ($selectedSlots->isEmpty() && !empty($data['start_time'])) {
            $startMin = ((int) substr($data['start_time'], 0, 2)) * 60 + ((int) substr($data['start_time'], 3, 2));
            $hours = max(1, (int) ($data['hours'] ?? 1));
            for ($i = 0; $i < $hours; $i++) {
                $m = $startMin + ($i * 60);
                $selectedSlots->push(str_pad((string) intdiv($m, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT));
            }
            $selectedSlots = $selectedSlots->unique()->sort()->values();
        }

        if ($selectedSlots->isEmpty()) {
            return back()->withErrors(['selected_slots' => 'Pilih minimal satu jam booking.'])->withInput();
        }

        $slotItems = [];
        $nowMinutes = ((int) now()->format('H')) * 60 + (int) now()->format('i');
        foreach ($selectedSlots as $slotStart) {
            $slotStartMin = ((int) substr($slotStart, 0, 2)) * 60 + ((int) substr($slotStart, 3, 2));
            $slotEndMin = $slotStartMin + 60;
            $slotEnd = str_pad((string) intdiv($slotEndMin, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($slotEndMin % 60), 2, '0', STR_PAD_LEFT);

            if ($data['booking_date'] === today()->toDateString() && $slotStartMin <= $nowMinutes) {
                return back()->withErrors(['selected_slots' => 'Jam ' . $slotStart . ' sudah berlalu. Pilih jam lain.'])->withInput();
            }

            if (!$pricing->withinOperatingHours($lapangan->venue, $slotStart, 1)) {
                return back()->withErrors(['selected_slots' => 'Jam ' . $slotStart . ' di luar jam operasional venue.'])->withInput();
            }

            $quote = $pricing->quote($lapangan, $data['booking_date'], $slotStart, 1);
            $price = (int) ($quote['items'][0]['price'] ?? $lapangan->harga);

            if ($price <= 0) {
                return back()->withErrors(['selected_slots' => 'Harga lapangan belum tersedia untuk jam ' . $slotStart . '. Silakan hubungi pengelola venue.'])->withInput();
            }

            $slotItems[] = [
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'price' => $price,
            ];
        }

        $firstStart = $slotItems[0]['start_time'];
        $lastEnd = collect($slotItems)->pluck('end_time')->sort()->last();
        $totalPrice = collect($slotItems)->sum('price');
        $hours = count($slotItems);

        $conflict = $this->bookingSlotsConflict($lapangan->id, $data['booking_date'], $slotItems);
        if ($conflict) {
            return back()->withErrors(['selected_slots' => $conflict])->withInput();
        }

        $booking = DB::transaction(function () use ($user, $lapangan, $data, $slotItems, $firstStart, $lastEnd, $totalPrice, $hours, $promoId) {
            Lapangan::whereKey($lapangan->id)->lockForUpdate()->firstOrFail();

            $conflictNow = $this->bookingSlotsConflict($lapangan->id, $data['booking_date'], $slotItems);
            if ($conflictNow) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'selected_slots' => $conflictNow,
                ]);
            }

            $method = $data['payment_method'];
            $discountAmount = 0;
            $finalTotal = (int) $totalPrice;
            $originalTotal = (int) $totalPrice;
            $bonusHours = 0;
            $bonusSlots = [];
            $appliedVoucher = null;
            $appliedPromo = null;
            $promoQuote = null;
            $effectiveLastEnd = $lastEnd;

            if ($promoId !== null) {
                $slotStarts = collect($slotItems)->pluck('start_time')->all();
                $promoQuote = app(PromoService::class)->quote(
                    $lapangan,
                    $data['booking_date'],
                    $slotStarts,
                    $promoId === 'auto' ? null : (int) $promoId
                );

                if (empty($promoQuote['promo_id'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'promo_id' => $promoId === 'auto'
                            ? 'Belum ada promo yang memenuhi syarat untuk jadwal ini.'
                            : 'Promo tidak memenuhi syarat untuk jadwal ini.',
                    ]);
                }

                $appliedPromo = $promoQuote['promo'];
                $discountAmount = (int) $promoQuote['discount'];
                $finalTotal = (int) $promoQuote['total'];
                $originalTotal = (int) $promoQuote['original_total'];
                $bonusHours = (int) $promoQuote['bonus_hours'];
                $bonusSlots = $promoQuote['bonus_slots'];

                if ($bonusSlots !== []) {
                    $effectiveLastEnd = collect($bonusSlots)->pluck('end_time')->sort()->last();

                    $bonusConflict = $this->bookingSlotsConflict($lapangan->id, $data['booking_date'], $bonusSlots);
                    if ($bonusConflict) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'promo_id' => 'Slot bonus promo tidak tersedia: ' . $bonusConflict,
                        ]);
                    }
                }
            }

            if (!empty($data['discount_voucher_id'])) {
                $appliedVoucher = Redemption::with('reward')
                    ->whereKey($data['discount_voucher_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$appliedVoucher || (int) $appliedVoucher->user_id !== (int) $user->id) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['discount_voucher_id' => 'Voucher tidak valid.']);
                }
                if ($appliedVoucher->used_at || !in_array($appliedVoucher->status, ['Menunggu Verifikasi','Terverifikasi','Aktif'], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['discount_voucher_id' => 'Voucher sudah digunakan atau tidak aktif.']);
                }
                if ($appliedVoucher->expires_at && $appliedVoucher->expires_at->isPast()) {
                    $appliedVoucher->update(['status' => 'Kedaluwarsa']);
                    throw \Illuminate\Validation\ValidationException::withMessages(['discount_voucher_id' => 'Voucher sudah kedaluwarsa.']);
                }
                $reward = $appliedVoucher->reward;
                if (!$reward || $reward->type !== 'discount_voucher') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['discount_voucher_id' => 'Voucher yang dipilih bukan voucher diskon.']);
                }
                $rewardVenueId = (int) ($appliedVoucher->venue_id ?? $reward->venue_id ?? 0);
                $lapanganVenueId = (int) ($lapangan->venue_id ?? 0);
                if ($rewardVenueId !== 0 && $rewardVenueId !== $lapanganVenueId) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['discount_voucher_id' => 'Voucher ini tidak berlaku untuk venue/lapangan ini.']);
                }
                $percent = max(1, min(100, (int) ($reward->discount_percent ?? 0)));
                $discountAmount = (int) floor($finalTotal * $percent / 100);
                $finalTotal = max(0, $finalTotal - $discountAmount);
            }

            $discountSource = null;
            $venueDiscountAmount = 0;
            $platformDiscountAmount = 0;
            if ($appliedPromo && $discountAmount > 0) {
                $discountSource = $appliedPromo->venue_id ? 'venue_promo' : 'platform_promo';
                if ($discountSource === 'platform_promo') {
                    $platformDiscountAmount = $discountAmount;
                } else {
                    $venueDiscountAmount = $discountAmount;
                }
            } elseif ($appliedVoucher && $discountAmount > 0) {
                $reward = $appliedVoucher->reward;
                $isPlatformVoucher = ! ((int) ($appliedVoucher->venue_id ?? $reward?->venue_id ?? 0) > 0);
                $discountSource = $isPlatformVoucher ? 'platform_voucher' : 'venue_voucher';
                if ($isPlatformVoucher) {
                    $platformDiscountAmount = $discountAmount;
                } else {
                    $venueDiscountAmount = $discountAmount;
                }
            }

            $booking = Booking::create([
                'user_id' => $user->id,
                'lapangan_id' => $lapangan->id,
                'promo_id' => $appliedPromo?->id,
                'payment_method' => $method,
                'booking_date' => $data['booking_date'],
                'start_time' => $firstStart,
                'end_time' => $effectiveLastEnd,
                'hours' => $hours,
                'bonus_hours' => $bonusHours,
                'original_price' => $originalTotal,
                'discount_amount' => $discountAmount,
                'discount_source' => $discountSource,
                'venue_discount_amount' => $venueDiscountAmount,
                'platform_discount_amount' => $platformDiscountAmount,
                'total_price' => $finalTotal,
                'status' => 'Menunggu',
            ]);

            foreach (array_merge($slotItems, $bonusSlots) as $slot) {
                $booking->slots()->create([
                    'slot_date' => $data['booking_date'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'price' => (int) $slot['price'],
                ]);
            }

            $paymentStatus = ($finalTotal <= 0) ? 'Lunas' : 'Menunggu';
            $paymentExpiredAt = null;
            if ($finalTotal > 0) {
                $paymentExpiredAt = now()->addMinutes(
                    $method === 'Cash'
                        ? (int) config('payments.booking_cash_ttl_minutes', 30)
                        : (int) config('payments.booking_midtrans_ttl_minutes', 15)
                );
            }
            $freeMethod = $appliedPromo && !$appliedVoucher ? 'Promo' : 'Voucher';

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'method' => $finalTotal <= 0 ? $freeMethod : $method,
                'amount' => $finalTotal,
                'status' => $paymentStatus,
                'expired_at' => $paymentExpiredAt,
                'paid_at' => $finalTotal <= 0 ? now() : null,
                'transaction_id' => $finalTotal <= 0 ? strtoupper($freeMethod === 'Promo' ? 'PROMO-' : 'VOUCHER-') . strtoupper(Str::random(8)) : null,
            ]);

            if ($appliedVoucher) {
                $appliedVoucher->update([
                    'used_at' => now(),
                    'used_on_booking_id' => $booking->id,
                    'discount_amount' => $discountAmount,
                    'status' => 'Terpakai',
                ]);
            }

            if ($appliedPromo && $promoQuote !== null) {
                app(PromoService::class)->reserve($appliedPromo, $booking, $promoQuote);
                $booking->refresh();
            }

            if ($finalTotal <= 0) {
                $booking->update(['status' => 'Lunas', 'payment_method' => $freeMethod]);
                if (!$payment->reward_points_awarded) {
                    $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
                    if ($lockedUser) {
                        $venueId = $lapangan->venue_id ? (int) $lapangan->venue_id : null;
                        app(\App\Services\PointService::class)->awardBookingPoints($lockedUser, $venueId);
                    }
                    $payment->update(['reward_points_awarded' => true]);
                }
            }

            $slotLabel = collect(array_merge($slotItems, $bonusSlots))->pluck('start_time')->implode(', ');

            $user->notify(new ArenaUserNotification(
                'Booking Berhasil Dibuat',
                'Booking lapangan ' . ($lapangan->nama ?? '') .
                    ' untuk ' . $data['booking_date'] .
                    ' jam ' . $slotLabel .
                    ($appliedPromo ? ' dengan promo ' . $appliedPromo->name : '') .
                    ($discountAmount > 0 && !$appliedPromo ? ' dengan diskon Rp ' . number_format($discountAmount, 0, ',', '.') : '') .
                    ' berhasil dibuat.',
                route('user.bookings', [], false),
                'booking',
                false,
                ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'booking_created']
            ));

            $venueOwner = $lapangan->venue?->owner
                ?? User::find($lapangan->owner_admin_id);

            $adminRecipients = collect();
            if ($venueOwner && $venueOwner->role === 'venue_admin') {
                $adminRecipients->push($venueOwner);
            } elseif (!$venueOwner) {
                $adminRecipients = User::where('role', 'superadmin')->where('status', 'Aktif')->get();
            }

            $paymentNote = match ($booking->payment_method) {
                'Cash' => ' Pembayaran tunai di venue dan perlu dikonfirmasi admin.',
                'Midtrans' => ' Menunggu pembayaran online Midtrans.',
                'Promo' => ' Booking dikonfirmasi otomatis dengan promo.',
                'Voucher' => ' Booking dikonfirmasi otomatis dengan voucher.',
                default => '',
            };

            foreach ($adminRecipients->unique('id') as $adminRecipient) {
                $adminRecipient->notify(new ArenaUserNotification(
                    'Booking Baru Masuk',
                    'Ada booking baru untuk lapangan ' .
                        ($lapangan->nama ?? '-') .
                        ' pada ' . $data['booking_date'] .
                        ' jam ' . $slotLabel . '.' .
                        $paymentNote,
                    route('admin.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'booking_created_admin']
                ));
            }

            return $booking;
        });

        try {
            BookingRescheduleRequest::autoRejectConflictingReschedules(
                (int) $booking->lapangan_id,
                (string) $booking->booking_date?->toDateString(),
                substr((string) $booking->start_time, 0, 5),
                substr((string) $booking->end_time, 0, 5),
                (int) $booking->id
            );
        } catch (\Throwable $e) { report($e); }

        if ((float) $booking->total_price <= 0 || in_array(strtolower((string) $booking->payment_method), ['voucher', 'promo'], true)) {
            $freeByPromo = strtolower((string) $booking->payment_method) === 'promo';

            return redirect()
                ->route('user.bookings')
                ->with(
                    'success',
                    $freeByPromo
                        ? 'Booking berhasil dibuat. Promo menutup seluruh biaya dan booking telah dikonfirmasi.'
                        : 'Booking berhasil dibuat. Voucher diskon berhasil digunakan dan booking telah dikonfirmasi.'
                );
        }

        if ($data['payment_method'] === 'Cash') {
            return redirect()
                ->route('user.bookings')
                ->with(
                    'success',
                    'Booking berhasil dibuat. Pembayaran tunai dilakukan di venue dan harus dikonfirmasi oleh Admin Venue.'
                );
        }

        return redirect()
            ->route('user.midtrans.start', ['booking' => $booking->id])
            ->with(
                'success',
                'Booking berhasil dibuat. Lanjutkan pembayaran melalui Midtrans.'
            );
    }

    public function bookings(Request $request): View
    {
        $user = $this->currentUser($request);

        $allBookings = Booking::with([
            'lapangan.venue',
            'payment',
            'user',
            'extensions.payment',
            'rescheduleRequests' => fn ($q) => $q->latest(),
            'openMatch',
            'slots',
        ])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $categoryOf = function (Booking $booking): string {
            $effective = strtolower($booking->effective_status);
            $paymentStatus = strtolower((string) ($booking->payment?->status ?? ''));

            if (in_array($effective, ['dibatalkan', 'batal', 'gagal', 'expired', 'kedaluwarsa'], true)
                || in_array($paymentStatus, ['gagal', 'failed', 'deny', 'cancel', 'expire', 'expired', 'kedaluwarsa'], true)) {
                return 'dibatalkan';
            }

            if ($effective === 'selesai') {
                return 'selesai';
            }

            if ($booking->is_paid) {
                return 'lunas';
            }

            return 'menunggu';
        };

        $counts = [
            'total' => $allBookings->count(),
            'menunggu' => $allBookings->filter(fn (Booking $b) => $categoryOf($b) === 'menunggu')->count(),
            'lunas' => $allBookings->filter(fn (Booking $b) => $categoryOf($b) === 'lunas')->count(),
            'selesai' => $allBookings->filter(fn (Booking $b) => $categoryOf($b) === 'selesai')->count(),
            'dibatalkan' => $allBookings->filter(fn (Booking $b) => $categoryOf($b) === 'dibatalkan')->count(),
        ];

        $filter = (string) $request->query('status', 'semua');

        foreach ($allBookings as $item) {
            $item->setAttribute('booking_category', $categoryOf($item));
        }

        $bookings = in_array($filter, ['menunggu', 'lunas', 'selesai', 'dibatalkan'], true)
            ? $allBookings->filter(fn (Booking $b) => $b->getAttribute('booking_category') === $filter)->values()
            : $allBookings;

        $reviewedBookings = Review::where('user_id', $user->id)
            ->where(function ($q) use ($allBookings) {
                $q->whereIn('booking_id', $allBookings->pluck('id'))
                  ->orWhereIn('lapangan_id', $allBookings->pluck('lapangan_id')->filter()->unique());
            })
            ->get();

        // Petakan ke booking_id; fallback ke lapangan_id untuk data review lama (tanpa booking_id).
        $reviewedByBooking = collect();
        foreach ($reviewedBookings as $rev) {
            if (!empty($rev->booking_id)) {
                $reviewedByBooking->put((int) $rev->booking_id, $rev);
            }
        }
        foreach ($allBookings as $b) {
            if ($reviewedByBooking->has((int) $b->id)) continue;
            $legacy = $reviewedBookings->first(fn ($r) => empty($r->booking_id) && (int) $r->lapangan_id === (int) $b->lapangan_id);
            if ($legacy) {
                $reviewedByBooking->put((int) $b->id, $legacy);
            }
        }
        $reviewedBookings = $reviewedByBooking;

        $playtimeVouchers = Redemption::with('reward')
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->whereHas('reward', fn ($q) => $q->where('type', 'playtime_voucher'))
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereIn('status', ['Menunggu Verifikasi', 'Terverifikasi', 'Aktif'])
            ->latest()
            ->get()
            ->filter(fn ($r) => !$r->isExpired())
            ->values();

        return view('user.bookings', compact('user', 'bookings', 'counts', 'filter', 'playtimeVouchers', 'reviewedBookings'));
    }

    /**
     * Mengajukan reschedule booking yang sudah Lunas (butuh persetujuan admin venue).
     */
    public function bookingRescheduleStore(Request $request, Booking $booking): RedirectResponse
    {
        $user = $this->currentUser($request);

        abort_unless((int) $booking->user_id === (int) $user->id, 403);

        $request->session()->flash('reschedule_booking_id', (int) $booking->id);

        $booking->loadMissing(['lapangan.venue', 'slots', 'payment']);

        $bookingStart = Carbon::parse($booking->booking_date?->toDateString() . ' ' . substr((string) $booking->start_time, 0, 5), 'Asia/Jakarta');
        $nowWib = Carbon::now('Asia/Jakarta');
        if ($nowWib->greaterThanOrEqualTo($bookingStart)) {
            return back()->withInput()->with('error', 'Reschedule tidak dapat dilakukan karena jadwal booking kamu sudah dimulai atau terlewat.');
        }

        if (! $booking->is_paid || strtolower((string) $booking->effective_status) !== 'lunas') {
            return back()->withInput()->with('error', 'Reschedule hanya bisa diajukan untuk booking yang sudah Lunas.');
        }

        // Bersihkan pengajuan pending yang sudah kedaluwarsa agar tidak memblokir/menyesatkan.
        BookingRescheduleRequest::expireOverduePending([$booking->id]);

        $hasPending = BookingRescheduleRequest::where('booking_id', $booking->id)
            ->where('status', 'Menunggu')
            ->exists();
        if ($hasPending) {
            return back()->withInput()->with('error', 'Masih ada pengajuan reschedule yang menunggu persetujuan admin venue.');
        }

        $data = $request->validate([
            'requested_date' => ['required', 'date', 'after_or_equal:today'],
            'requested_start_time' => ['required', 'date_format:H:i'],
            'requested_end_time' => ['required', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'requested_date.after_or_equal' => 'Tanggal booking yang dipilih sudah berlalu. Silakan pilih tanggal lain.',
        ]);

        $newDate = $data['requested_date'];
        $nowWib = Carbon::now('Asia/Jakarta');
        if ($newDate < $nowWib->toDateString()) {
            return back()->withInput()->withErrors([
                'requested_date' => 'Tanggal booking yang dipilih sudah berlalu. Silakan pilih tanggal lain.',
            ]);
        }

        $startTs = strtotime($data['requested_start_time']);
        $endTs = strtotime($data['requested_end_time']);
        if ($endTs === false || $startTs === false) {
            return back()->withInput()->withErrors([
                'requested_start_time' => 'Format jam reschedule tidak valid. Silakan pilih jam yang tersedia.',
            ]);
        }
        if ($endTs <= $startTs) {
            // Booking lintas tengah malam (mis. 22:00-00:00) tetap didukung.
            $endTs += 24 * 3600;
        }

        $expectedSeconds = max(1, (int) $booking->hours) * 3600;
        if (($endTs - $startTs) !== $expectedSeconds) {
            return back()->withInput()->withErrors([
                'requested_end_time' => 'Jam yang dipilih tidak sesuai dengan durasi booking awal Anda (' . max(1, (int) $booking->hours) . ' jam). Silakan pilih rentang waktu selama ' . max(1, (int) $booking->hours) . ' jam.',
            ]);
        }

        if ($newDate === $nowWib->toDateString() && $startTs <= strtotime($nowWib->format('H:i'))) {
            return back()->withInput()->withErrors([
                'requested_start_time' => 'Reschedule tidak dapat dilakukan karena jadwal yang kamu pilih sudah lewat. Silakan pilih waktu yang akan datang.',
            ]);
        }

        $lapangan = $booking->lapangan;
        $venue = $lapangan?->venue;
        $pricing = app(\App\Services\CourtPricingService::class);
        $open = $venue?->opening_time ? substr((string) $venue->opening_time, 0, 5) : null;
        $close = $venue?->closing_time ? substr((string) $venue->closing_time, 0, 5) : null;
        $hoursText = ($open && $close)
            ? $open . ' s.d. ' . $close . ' WIB'
            : (((string) ($venue?->operating_hours_text ?? '')) ?: 'jam operasional venue');

        // Jika user mengajukan untuk hari ini setelah jam operasional venue berakhir.
        if ($open && $close && $newDate === $nowWib->toDateString()) {
            $closeMinutes = ((int) substr($close, 0, 2) * 60) + (int) substr($close, 3, 2);
            $openMinutes = ((int) substr($open, 0, 2) * 60) + (int) substr($open, 3, 2);
            // Hanya berlaku untuk venue non-lintas tengah malam.
            if ($closeMinutes > $openMinutes) {
                $nowMinutes = ((int) $nowWib->format('H')) * 60 + (int) $nowWib->format('i');
                if ($nowMinutes >= $closeMinutes) {
                    return back()->withInput()->withErrors([
                        'requested_start_time' => 'Reschedule tidak dapat dilakukan karena sudah melewati jam operasional venue (' . $hoursText . '). Silakan pilih tanggal lain atau jadwal pada jam operasional.',
                    ]);
                }
            }
        }

        if (! $pricing->isOperatingDay($venue, $newDate)) {
            $daysText = $venue?->operating_days_text ?: 'Setiap hari';
            return back()->withInput()->withErrors([
                'requested_date' => 'Tidak bisa reschedule karena venue tutup pada tanggal yang dipilih. Hari operasional venue: ' . $daysText . '. Silakan pilih tanggal lain.',
            ]);
        }

        if (! $pricing->withinOperatingHours($venue, $data['requested_start_time'], max(1, (int) $booking->hours))) {
            $endStr = $data['requested_end_time'];
            // Bedakan pesan: jam mulai di luar jam buka, atau jam selesai melewati jam tutup.
            $startMinutes = ((int) substr($data['requested_start_time'], 0, 2) * 60) + (int) substr($data['requested_start_time'], 3, 2);
            $endMinutes = ((int) substr($endStr, 0, 2) * 60) + (int) substr($endStr, 3, 2);
            $openMinutes = $open ? (((int) substr($open, 0, 2) * 60) + (int) substr($open, 3, 2)) : null;
            $closeMinutes = $close ? (((int) substr($close, 0, 2) * 60) + (int) substr($close, 3, 2)) : null;

            if ($openMinutes !== null && $startMinutes < $openMinutes) {
                return back()->withInput()->withErrors([
                    'requested_start_time' => 'Jadwal yang kamu pilih berada di luar jam operasional venue. Jam mulai (' . $data['requested_start_time'] . ' WIB) lebih awal dari jam buka. Silakan pilih jadwal antara pukul ' . $hoursText . '.',
                ]);
            }

            if ($openMinutes !== null && $closeMinutes !== null) {
                $closeAdj = $closeMinutes;
                if ($closeAdj <= $openMinutes) {
                    $closeAdj += 24 * 60; // 00:00 = 24:00 / tutup lintas hari
                }
                $endAdj = $endMinutes;
                if ($endAdj <= $startMinutes) {
                    $endAdj += 24 * 60;
                }
                if ($endAdj > $closeAdj) {
                    $maxStart = $closeAdj - (max(1, (int) $booking->hours) * 60);
                    $maxStartLabel = sprintf('%02d:%02d', intdiv((($maxStart % 1440) + 1440) % 1440, 60), (($maxStart % 1440) + 1440) % 60);
                    return back()->withInput()->withErrors([
                        'requested_end_time' => 'Jadwal reschedule melebihi jam tutup venue. Untuk durasi ' . max(1, (int) $booking->hours) . ' jam, jam mulai maksimal adalah ' . $maxStartLabel . ' WIB (jam operasional ' . $hoursText . ').',
                    ]);
                }
            }

            return back()->withInput()->withErrors([
                'requested_start_time' => 'Jadwal yang kamu pilih berada di luar jam operasional venue. Silakan pilih jadwal antara pukul ' . $hoursText . '.',
            ]);
        }

        $slotItems = [];
        $cursor = $startTs;
        for ($i = 0; $i < max(1, (int) $booking->hours); $i++) {
            $slotItems[] = [
                'start_time' => date('H:i', $cursor + ($i * 3600)),
                'end_time' => date('H:i', $cursor + (($i + 1) * 3600)),
            ];
        }

        $conflict = $this->bookingSlotsConflict((int) $booking->lapangan_id, $newDate, $slotItems, (int) $booking->id);
        if ($conflict) {
            return back()->withInput()->withErrors([
                'requested_date' => 'Jadwal yang kamu pilih sudah dipesan pengguna lain. Silakan pilih waktu yang tersedia.',
            ]);
        }

        try {
            $reschedule = DB::transaction(function () use ($booking, $user, $newDate, $data) {
                Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

                $hasPending = BookingRescheduleRequest::where('booking_id', $booking->id)
                    ->where('status', 'Menunggu')
                    ->lockForUpdate()
                    ->exists();
                if ($hasPending) {
                    throw new \RuntimeException('Masih ada pengajuan reschedule yang menunggu persetujuan admin venue.');
                }

                return BookingRescheduleRequest::create([
                    'booking_id' => $booking->id,
                    'user_id' => $user->id,
                    'requested_date' => $newDate,
                    'requested_start_time' => $data['requested_start_time'],
                    'requested_end_time' => $data['requested_end_time'],
                    'note' => $data['note'] ?? null,
                    'status' => 'Menunggu',
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $venueOwner = $lapangan?->venue?->owner ?? User::find($lapangan?->owner_admin_id ?? 0);
        if ($venueOwner && (int) $venueOwner->id !== (int) $user->id) {
            try {
                $venueOwner->notify(new ArenaUserNotification(
                    'Pengajuan Reschedule Booking',
                    'User ' . ($user->name ?? 'User') . ' mengajukan reschedule booking #' . $booking->id . ' (' . ($lapangan?->nama ?? 'Lapangan') . ') ke ' . Carbon::parse($newDate)->format('d M Y') . ' ' . $data['requested_start_time'] . '-' . $data['requested_end_time'] . '.',
                    route('admin.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $reschedule->id, 'booking_id' => (string) $booking->id, 'action' => 'reschedule_requested_admin']
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Pengajuan reschedule berhasil dikirim. Menunggu persetujuan admin venue.');
    }

    /**
     * Membatalkan booking yang belum dibayar.
     */
    public function bookingCancel(Request $request, Booking $booking): RedirectResponse
    {
        $user = $this->currentUser($request);

        abort_unless((int) $booking->user_id === (int) $user->id, 403);

        $booking->load(['payment', 'openMatch', 'lapangan']);

        if (! in_array($booking->effective_status, ['Menunggu'], true) || $booking->is_paid) {
            return back()->with('error', 'Booking ini tidak bisa dibatalkan. Booking yang sudah dibayar tidak dapat dibatalkan.');
        }

        $bookingStart = \Carbon\Carbon::parse($booking->booking_date?->toDateString() . ' ' . substr((string) $booking->start_time, 0, 5));
        if (now()->greaterThanOrEqualTo($bookingStart)) {
            return back()->with('error', 'Booking yang sudah dimulai atau sudah lewat tidak dapat dibatalkan.');
        }

        // Pastikan Midtrans belum mencatat pembayaran sukses sebelum booking dibatalkan.
        if ($this->midtransSaysPaid($booking->payment)) {
            return back()->with('error', 'Pembayaran booking ini sudah lunas. Muat ulang halaman untuk melihat status terbaru.');
        }

        DB::transaction(function () use ($booking, $user): void {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $alreadyPaid = Payment::where('booking_id', $locked->id)
                ->whereNull('booking_extension_id')
                ->whereIn(DB::raw('LOWER(status)'), ['lunas', 'selesai', 'settlement', 'capture', 'success'])
                ->exists();

            if ($alreadyPaid || ! in_array($locked->effective_status, ['Menunggu'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'booking' => 'Booking sudah berubah status dan tidak dapat dibatalkan.',
                ]);
            }

            $locked->status = 'Dibatalkan';
            $locked->save();

            Payment::where('booking_id', $locked->id)
                ->whereNull('booking_extension_id')
                ->update(['status' => 'Gagal']);

            app(\App\Services\BookingExpiryService::class)->restoreVoucherForBooking((int) $locked->id);

            $cancelledMatches = OpenMatch::where('booking_id', $locked->id)
                ->whereIn('status', ['Open', 'Penuh'])
                ->get();
            OpenMatch::whereIn('id', $cancelledMatches->pluck('id'))->update(['status' => 'Dibatalkan']);

            $user->notify(new ArenaUserNotification(
                'Booking Dibatalkan',
                'Booking lapangan ' . ($locked->lapangan?->nama ?? '') .
                    ' pada ' . optional($locked->booking_date)->format('d M Y') .
                    ' berhasil dibatalkan.',
                route('user.bookings', [], false),
                'booking',
                false,
                ['reference_id' => (string) $locked->id, 'booking_id' => (string) $locked->id, 'action' => 'booking_cancelled']
            ));

            $locked->loadMissing('lapangan.venue.owner');
            $venueOwner = $locked->lapangan?->venue?->owner ?? \App\Models\User::find($locked->lapangan?->owner_admin_id ?? 0);
            if ($venueOwner && (int) $venueOwner->id !== (int) $user->id) {
                $venueOwner->notify(new ArenaUserNotification(
                    'Booking Dibatalkan User',
                    'Booking #' . $locked->id . ' lapangan ' . ($locked->lapangan?->nama ?? '-') . ' pada ' . optional($locked->booking_date)->format('d M Y') . ' dibatalkan oleh user.',
                    route('admin.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $locked->id, 'booking_id' => (string) $locked->id, 'action' => 'booking_cancelled_admin']
                ));
            }
        });

        app(PromoService::class)->releaseForBooking($booking->fresh());

        return redirect()
            ->route('user.bookings')
            ->with('success', 'Booking berhasil dibatalkan.');
    }

    private function midtransSaysPaid(?Payment $payment): bool
    {
        if (! $payment || strtolower((string) $payment->method) !== 'midtrans') {
            return false;
        }

        $orderId = (string) ($payment->midtrans_order_id ?: $payment->transaction_id);
        $serverKey = (string) config('services.midtrans.server_key');

        if ($orderId === '' || $serverKey === '') {
            return false;
        }

        \Midtrans\Config::$serverKey = $serverKey;
        \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        foreach (array_unique(array_filter([$payment->midtrans_order_id, $payment->transaction_id, $orderId])) as $candidate) {
            try {
                $status = \Midtrans\Transaction::status((string) $candidate);
                $transactionStatus = strtolower((string) ($status->transaction_status ?? ''));
                $fraudStatus = strtolower((string) ($status->fraud_status ?? ''));

                if ($transactionStatus === 'settlement'
                    || ($transactionStatus === 'capture' && in_array($fraudStatus, ['', 'accept'], true))) {
                    return true;
                }

                return false;
            } catch (\Throwable $e) {
                // Coba kandidat order ID berikutnya (kasus DANA memakai transaction_id).
            }
        }

        return false;
    }

    /**
     * Membuat pengajuan perpanjangan booking oleh User.
     * Perubahan jam booking baru dilakukan setelah Midtrans terverifikasi.
     */
    public function bookingExtensionStore(
        Request $request,
        Booking $booking
    ): RedirectResponse {
        $user = $this->currentUser($request);

        abort_unless(
            (int) $booking->user_id === (int) $user->id,
            403
        );

        $data = $request->validate([
            'hours' => ['required', 'integer', 'min:1', 'max:8'],
            'payment_method' => ['nullable', 'in:Midtrans,Tunai,Voucher'],
            'playtime_voucher_id' => ['nullable', 'integer', 'exists:redemptions,id'],
        ]);
        $voucherId = $data['playtime_voucher_id'] ?? null;
        $paymentMethod = $voucherId ? 'Voucher' : ($data['payment_method'] ?? 'Midtrans');
        if (!$voucherId && !in_array($paymentMethod, ['Midtrans', 'Tunai'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran perpanjangan hanya Midtrans atau Tunai.',
            ]);
        }

        $extension = DB::transaction(function () use (
            $booking,
            $user,
            $data,
            $paymentMethod,
            $voucherId
        ) {
            $lapangan = Lapangan::whereKey($booking->lapangan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedBooking = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $status = strtolower((string) $lockedBooking->status);
            if (in_array($status, ['dibatalkan', 'batal', 'ditolak', 'expired', 'kedaluwarsa', 'selesai', 'gagal'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Perpanjangan tidak bisa dilakukan untuk booking yang sudah selesai atau dibatalkan.',
                ]);
            }

            if ($status !== 'lunas') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Perpanjangan hanya tersedia untuk booking yang sudah lunas dan masih aktif/belum mulai.',
                ]);
            }

            $bookingStart = \Carbon\Carbon::parse(
                $lockedBooking->booking_date->toDateString() . ' ' . substr((string) $lockedBooking->start_time, 0, 8)
            );
            $bookingEnd = \Carbon\Carbon::parse(
                $lockedBooking->booking_date->toDateString() . ' ' . substr((string) $lockedBooking->end_time, 0, 8)
            );
            if (now()->greaterThanOrEqualTo($bookingEnd)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Perpanjangan tidak bisa dilakukan karena waktu booking sudah selesai.',
                ]);
            }
            if (now()->greaterThanOrEqualTo($bookingStart)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Perpanjangan hanya bisa dilakukan untuk booking yang belum mulai.',
                ]);
            }

            $originalPayment = Payment::where('booking_id', $lockedBooking->id)
                ->whereNull('booking_extension_id')
                ->whereIn(DB::raw('LOWER(status)'), [
                    'lunas',
                    'selesai',
                    'settlement',
                    'capture',
                    'success',
                ])
                ->exists();

            if (! $originalPayment) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Pembayaran booking awal belum terverifikasi lunas.',
                ]);
            }

            $pendingExtension = BookingExtension::where(
                'booking_id',
                $lockedBooking->id
            )
                ->where('status', 'Menunggu')
                ->exists();

            if ($pendingExtension) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Masih ada perpanjangan yang menunggu pembayaran.',
                ]);
            }

            $previousEnd = substr(
                (string) $lockedBooking->end_time,
                0,
                5
            );

            $prevMin = ((int) substr($previousEnd, 0, 2)) * 60 + (int) substr($previousEnd, 3, 2);
            $newMinRaw = $prevMin + ((int) $data['hours'] * 60);

            $bookingDate = $lockedBooking->booking_date->toDateString();
            $lapangan->loadMissing('venue');

            $venueClose = $lapangan->venue?->closing_time ? substr((string) $lapangan->venue->closing_time, 0, 5) : null;
            $venueOpen = $lapangan->venue?->opening_time ? substr((string) $lapangan->venue->opening_time, 0, 5) : null;
            $closeMin = $venueClose ? ((int) substr($venueClose, 0, 2)) * 60 + (int) substr($venueClose, 3, 2) : 0;
            $openMin = $venueOpen ? ((int) substr($venueOpen, 0, 2)) * 60 + (int) substr($venueOpen, 3, 2) : 0;

            // 00:00 = akhir hari (24:00). close lintas hari (mis. 01:00 saat buka 08:00) valid.
            $isCrossDayClose = $venueClose !== null && ($closeMin <= $openMin) && $closeMin > 0;
            $allowedMax = $closeMin === 0 ? (24 * 60) : ($isCrossDayClose ? (24 * 60 + $closeMin) : (24 * 60));
            if ($newMinRaw > $allowedMax) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Perpanjangan melewati jam operasional venue.',
                ]);
            }

            $newEnd = sprintf('%02d:%02d', intdiv($newMinRaw % (24 * 60), 60), $newMinRaw % 60);
            $pricing = app(\App\Services\CourtPricingService::class);

            if (!$pricing->isOperatingDay($lapangan->venue, $bookingDate)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Venue tidak beroperasi pada tanggal booking tersebut.',
                ]);
            }

            if (!$pricing->withinOperatingHours($lapangan->venue, $previousEnd, (int) $data['hours'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Perpanjangan melewati jam operasional venue.',
                ]);
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
                $blocked = \App\Models\VenueScheduleBlock::whereDate('block_date', $bookingDate)
                    ->where(function ($q) use ($lockedBooking, $lapangan) {
                        $q->where('lapangan_id', $lockedBooking->lapangan_id);
                        if ($lapangan->venue_id) {
                            $q->orWhere(function ($vq) use ($lapangan) {
                                $vq->where('venue_id', $lapangan->venue_id)->whereNull('lapangan_id');
                            });
                        }
                    })
                    ->where('start_time', '<', $newEnd)
                    ->where('end_time', '>', $previousEnd)
                    ->exists();
                if ($blocked) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'hours' => 'Perpanjangan bentrok dengan jadwal yang diblokir pengelola venue.',
                    ]);
                }
            }

            $slotItems = [];
            $cursor = strtotime($previousEnd);
            for ($i = 0; $i < (int) $data['hours']; $i++) {
                $s = date('H:i', $cursor + ($i * 3600));
                $e = date('H:i', $cursor + (($i + 1) * 3600));
                $slotItems[] = ['start_time' => $s, 'end_time' => $e];
            }

            $conflict = $this->bookingSlotsConflict(
                (int) $lockedBooking->lapangan_id,
                $bookingDate,
                $slotItems,
                (int) $lockedBooking->id
            );

            if ($conflict) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => $conflict,
                ]);
            }

            $quotedAmount = (int) app(\App\Services\CourtPricingService::class)
                ->quote($lapangan, $bookingDate, $previousEnd, (int) $data['hours'])['total'];

            if ($quotedAmount <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hours' => 'Harga lapangan belum tersedia untuk jam perpanjangan ini.',
                ]);
            }

            $appliedVoucher = null;
            $amount = $quotedAmount;
            $extensionStatus = 'Menunggu';
            $extensionNote = $paymentMethod === 'Tunai'
                ? 'Perpanjangan diajukan oleh pengguna (Tunai, menunggu konfirmasi admin).'
                : 'Perpanjangan diajukan oleh pengguna.';

            if ($voucherId) {
                $appliedVoucher = Redemption::with('reward')
                    ->whereKey($voucherId)
                    ->lockForUpdate()
                    ->first();

                if (!$appliedVoucher || (int) $appliedVoucher->user_id !== (int) $user->id) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['playtime_voucher_id' => 'Voucher tidak valid.']);
                }
                if ($appliedVoucher->used_at || !in_array($appliedVoucher->status, ['Menunggu Verifikasi','Terverifikasi','Aktif'], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['playtime_voucher_id' => 'Voucher sudah digunakan atau tidak aktif.']);
                }
                if ($appliedVoucher->expires_at && $appliedVoucher->expires_at->isPast()) {
                    $appliedVoucher->update(['status' => 'Kedaluwarsa']);
                    throw \Illuminate\Validation\ValidationException::withMessages(['playtime_voucher_id' => 'Voucher sudah kedaluwarsa.']);
                }
                $reward = $appliedVoucher->reward;
                if (!$reward || $reward->type !== 'playtime_voucher') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['playtime_voucher_id' => 'Voucher yang dipilih bukan voucher gratis jam bermain.']);
                }
                $rewardVenueId = (int) ($appliedVoucher->venue_id ?? $reward->venue_id ?? 0);
                $bookingVenueId = (int) ($lapangan->venue_id ?? 0);
                if ($rewardVenueId !== 0 && $rewardVenueId !== $bookingVenueId) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['playtime_voucher_id' => 'Voucher ini tidak berlaku untuk venue/lapangan ini.']);
                }
                $freeHours = max(1, (int) ($reward->free_hours ?? 1));
                if ((int) $data['hours'] !== $freeHours) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['hours' => 'Voucher ini hanya berlaku untuk tambahan ' . $freeHours . ' jam.']);
                }

                $amount = 0;
                $paymentMethod = 'Voucher';
                $extensionStatus = 'Lunas';
                $extensionNote = 'Perpanjangan menggunakan voucher gratis jam bermain.';
            }

            $extensionExpiredAt = null;
            if ($extensionStatus !== 'Lunas') {
                // Perpanjangan: 10 menit untuk semua metode pembayaran.
                $extensionExpiredAt = now()->addMinutes((int) config('payments.extension_ttl_minutes', 10));
            }

            $extension = BookingExtension::create([
                'booking_id' => $lockedBooking->id,
                'user_id' => $user->id,
                'admin_user_id' => null,
                'hours' => (int) $data['hours'],
                'previous_end_time' => $previousEnd,
                'new_end_time' => $newEnd,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'status' => $extensionStatus,
                'expired_at' => $extensionExpiredAt,
                'note' => $extensionNote,
                'processed_at' => $extensionStatus === 'Lunas' ? now() : null,
            ]);

            $paymentStatus = $extensionStatus === 'Lunas'
                ? 'Lunas'
                : ($paymentMethod === 'Tunai' ? 'Menunggu Konfirmasi' : 'Menunggu Pembayaran');

            Payment::create([
                'booking_id' => $lockedBooking->id,
                'booking_extension_id' => $extension->id,
                'user_id' => $user->id,
                'method' => $paymentMethod,
                'amount' => $amount,
                'status' => $paymentStatus,
                'expired_at' => $extensionExpiredAt,
                'paid_at' => $extensionStatus === 'Lunas' ? now() : null,
                'transaction_id' => $extensionStatus === 'Lunas' ? 'VOUCHER-EXT-' . strtoupper(Str::random(8)) : null,
                'reward_points_awarded' => $extensionStatus === 'Lunas',
            ]);

            if ($appliedVoucher && $extensionStatus === 'Lunas') {
                $lockedBooking->end_time = $newEnd;
                $lockedBooking->hours = (int) $lockedBooking->hours + (int) $data['hours'];
                $lockedBooking->save();

                // Catat slot tambahan untuk konsistensi jadwal.
                foreach ($slotItems as $slot) {
                    \App\Models\BookingSlot::create([
                        'booking_id' => $lockedBooking->id,
                        'slot_date' => $bookingDate,
                        'start_time' => $slot['start_time'],
                        'end_time' => $slot['end_time'],
                        'price' => 0,
                    ]);
                }

                $appliedVoucher->update([
                    'used_at' => now(),
                    'used_on_booking_extension_id' => $extension->id,
                    'discount_amount' => $quotedAmount,
                    'status' => 'Terpakai',
                ]);
            }

            $lockedBooking->loadMissing('lapangan.venue.owner');
            $venueOwner = $lockedBooking->lapangan?->venue?->owner ?? \App\Models\User::find($lockedBooking->lapangan?->owner_admin_id ?? 0);
            if ($venueOwner && (int) $venueOwner->id !== (int) $user->id) {
                $venueOwner->notify(new ArenaUserNotification(
                    'Pengajuan Perpanjangan Booking',
                    'User ' . ($user->name ?? 'User') . ' mengajukan perpanjangan ' . (int)$data['hours'] . ' jam untuk booking #' . $lockedBooking->id . ' (' . ($lockedBooking->lapangan?->nama ?? 'Lapangan') . ').',
                    route('admin.bookings', [], false),
                    'booking_extension',
                    false,
                    ['reference_id' => (string) $lockedBooking->id, 'booking_id' => (string) $lockedBooking->id, 'extension_id' => (string) $extension->id, 'action' => 'extension_requested_admin']
                ));
            }

            return $extension;
        });

        if (($extension->status ?? '') === 'Lunas' && strtolower((string) ($extension->payment_method ?? '')) === 'voucher') {
            return redirect()
                ->route('user.bookings')
                ->with('success', 'Perpanjangan berhasil. Voucher gratis jam bermain telah digunakan dan jam booking diperbarui.');
        }

        if ($paymentMethod === 'Tunai') {
            return redirect()
                ->route('user.bookings')
                ->with(
                    'success',
                    'Pengajuan perpanjangan Tunai berhasil dibuat. Slot sementara diblokir menunggu konfirmasi pembayaran oleh admin venue.'
                );
        }

        return redirect()
            ->route('user.booking-extensions.midtrans', $extension->id)
            ->with(
                'success',
                'Pengajuan perpanjangan berhasil dibuat. Silakan lanjutkan pembayaran Midtrans.'
            );
    }

    public function payments(Request $request): View
    {
        $user = $this->currentUser($request);

        $payments = Payment::with([
            'booking.lapangan',
            'extension',
        ])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return view('user.payments', compact('user', 'payments'));
    }

    public function bookingTicket(
        Request $request,
        Booking $booking
    ): View {
        $user = $this->currentUser($request);

        abort_unless(
            (int) $booking->user_id === (int) $user->id,
            403
        );

        $booking->load(['lapangan', 'payment', 'user', 'slots']);

        $paymentStatus = strtolower(
            (string) ($booking->payment?->status ?? $booking->status)
        );

        abort_unless(
            in_array($paymentStatus, [
                'lunas',
                'selesai',
                'settlement',
                'capture',
                'success',
            ], true),
            403,
            'Tiket hanya tersedia setelah pembayaran lunas.'
        );

        $secret = (string) config('app.key');

        $ticketCode = 'AS-' .
            str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT) .
            '-' .
            strtoupper(substr(
                hash_hmac(
                    'sha256',
                    'booking:' . $booking->id,
                    $secret
                ),
                0,
                10
            ));

        return view(
            'user.booking-ticket',
            compact('user', 'booking', 'ticketCode')
        );
    }

    public function paymentReceipt(
        Request $request,
        Payment $payment
    ): View {
        $user = $this->currentUser($request);

        abort_unless(
            (int) $payment->user_id === (int) $user->id,
            403
        );

        $payment->load([
            'user',
            'booking.user',
            'booking.lapangan.venue',
            'booking.slots',
            'extension',
        ]);

        return view('user.payment-receipt', [
            'user' => $user,
            'payment' => $payment,
            'booking' => $payment->booking,
        ]);
    }

    public function paymentProof(
        Request $request,
        Payment $payment
    ): RedirectResponse {
        $user = $this->currentUser($request);

        abort_unless(
            (int) $payment->user_id === (int) $user->id,
            403
        );

        return back()->withErrors([
            'payment' => 'Pembayaran ArenaSports diproses otomatis melalui Midtrans. Unggah bukti manual tidak digunakan.',
        ]);
    }

    public function openMatches(Request $request): View
    {
        $user = $this->optionalUser($request);

        $q = trim((string) $request->query('q', ''));
        $sport = trim((string) $request->query('sport', ''));
        $date = trim((string) $request->query('date', ''));
        $status = trim((string) $request->query('status', ''));

        $matchesQuery = OpenMatch::with(['booking.lapangan.venue', 'booking.user', 'directLapangan.venue', 'directVenue', 'participants'])
            ->whereIn('status', ['Open', 'Penuh'])
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('start_time');

        if ($sport !== '') {
            $matchesQuery->where('jenis', $sport);
        }
        if ($date !== '') {
            $matchesQuery->whereDate('tanggal', $date);
        }

        $matches = $matchesQuery->get()
            ->filter(fn (OpenMatch $match) => ! $match->has_ended)
            ->filter(function (OpenMatch $match) use ($q) {
                if ($q === '') return true;
                $hay = mb_strtolower(implode(' ', array_filter([
                    $match->title,
                    $match->jenis,
                    $match->venue?->name,
                    $match->venue_address,
                    $match->resolved_lapangan?->nama,
                    $match->resolved_lapangan?->lokasi,
                ])));
                return str_contains($hay, mb_strtolower($q));
            })
            ->filter(function (OpenMatch $match) use ($status) {
                return match ($status) {
                    'mencari' => $match->display_status === 'Mencari Pemain' && $match->remaining_slots > 2,
                    'hampir_penuh' => $match->display_status === 'Mencari Pemain' && $match->remaining_slots > 0 && $match->remaining_slots <= 2,
                    'penuh' => $match->display_status === 'Penuh' || ($match->is_full && $match->display_status !== 'Selesai' && $match->display_status !== 'Dibatalkan'),
                    'berlangsung' => $match->display_status === 'Berlangsung',
                    default => true,
                };
            })
            ->values();

        $sports = OpenMatch::query()
            ->whereNotNull('jenis')
            ->where('jenis', '!=', '')
            ->distinct()
            ->orderBy('jenis')
            ->pluck('jenis')
            ->values();

        $events = Event::with(['creator.venue', 'creator.venues', 'venue', 'registrations.user'])
            ->where('status', 'Publikasi')
            ->whereDate('tanggal', '>=', today()->toDateString())
            ->orderBy('tanggal', 'asc')
            ->get();

        $eventRegistrations = $user
            ? EventRegistration::with('event')
                ->where('user_id', $user->id)
                ->where('status', '!=', EventRegistration::STATUS_CANCELLED)
                ->whereIn('event_id', $events->pluck('id'))
                ->latest()
                ->get()
                ->keyBy('event_id')
            : collect();

        $eligibleBookings = $user
            ? Booking::with('lapangan.venue')
                ->where('user_id', $user->id)
                ->whereIn('status', ['DP', 'Lunas'])
                ->whereDate('booking_date', '>=', now('Asia/Jakarta')->toDateString())
                ->whereDoesntHave('openMatch', function ($q) {
                    $q->whereIn('status', [OpenMatch::STATUS_OPEN, OpenMatch::STATUS_PENUH]);
                })
                ->orderBy('booking_date')
                ->get()
                ->filter(fn (Booking $booking) => Carbon::parse(
                    $booking->booking_date?->toDateString().' '.substr((string) $booking->start_time, 0, 5),
                    'Asia/Jakarta'
                )->isFuture())
                ->values()
            : collect();

        $filters = ['q' => $q, 'sport' => $sport, 'date' => $date, 'status' => $status];

        return view('user.open-matches', compact(
            'user',
            'matches',
            'events',
            'eventRegistrations',
            'eligibleBookings',
            'sports',
            'filters'
        ));
    }

    public function events(Request $request)
    {
        return redirect()->route('user.openmatches', array_filter([
            'q' => $request->query('q'),
            'sport' => $request->query('sport'),
            'date' => $request->query('date'),
            'status' => $request->query('status'),
        ])) . '#event-resmi';
    }

    /**
     * Halaman form open match diarahkan ke daftar open match (form ada di sana).
     */
    public function createOpenMatch(): RedirectResponse
    {
        return redirect()->route('user.openmatches', ['form' => 1]);
    }

    public function openMatchDetail(Request $request, OpenMatch $openMatch): View
    {
        $user = $this->optionalUser($request);

        $openMatch->load([
            'booking.lapangan.venue',
            'booking.user',
            'directLapangan.venue',
            'directVenue',
            'participants',
            'participantRecords',
        ]);

        $currentUid = (int) ($user?->id ?? 0);
        $currentUserRole = $user?->role;
        $hostUid = (int) ($openMatch->booking?->user_id ?? 0);
        $isParticipant = $currentUid > 0 && $openMatch->participants->contains(fn ($p) => (int) $p->id === $currentUid);
        $userParticipant = $openMatch->participantRecords
            ->first(fn (OpenMatchParticipant $participant) => (int) $participant->user_id === $currentUid);
        $isCourtOwner = $currentUid > 0 && (
            (int) ($openMatch->booking?->lapangan?->owner_admin_id ?? 0) === $currentUid ||
            (int) ($openMatch->booking?->lapangan?->venue?->owner_admin_id ?? 0) === $currentUid ||
            ($currentUserRole === 'venue_admin' && empty($openMatch->booking_id))
        );
        $isMatchMember = $currentUid > 0 && ($hostUid === $currentUid || $isParticipant);
        $canAccessChat = $isMatchMember;
        $canJoin = $openMatch->status === OpenMatch::STATUS_OPEN
            && ! $openMatch->has_started
            && ! $openMatch->has_ended
            && ! $openMatch->is_full;
        $canCancelJoin = $user?->role === 'user'
            && strcasecmp((string) ($userParticipant?->role ?? ''), 'Lawan') === 0
            && in_array($openMatch->status, [OpenMatch::STATUS_OPEN, OpenMatch::STATUS_PENUH], true)
            && $openMatch->starts_at?->isFuture();
        $isHost = $user?->role === 'user' && $currentUid > 0 && $hostUid === $currentUid;
        $canCancelMatch = $isHost
            && $openMatch->status !== 'Dibatalkan'
            && ! $openMatch->has_ended;
        $canEditMatch = $isHost
            && in_array($openMatch->status, [OpenMatch::STATUS_OPEN, OpenMatch::STATUS_PENUH], true)
            && ($openMatch->starts_at?->isFuture() ?? false);

        return view('user.open-match-detail', compact(
            'user',
            'openMatch',
            'isParticipant',
            'isMatchMember',
            'canAccessChat',
            'canJoin',
            'canCancelJoin',
            'isHost',
            'canCancelMatch',
            'canEditMatch'
        ));
    }

    public function eventDetail(Request $request, Event $event): View
    {
        abort_unless(in_array($event->status, ['Publikasi', 'Draft'], true) || $event->is_finished, 404);

        $user = $this->optionalUser($request);
        $event->load(['creator.venue', 'creator.venues', 'venue', 'registrations.user']);

        $registration = $user
            ? EventRegistration::where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->where('status', '!=', EventRegistration::STATUS_CANCELLED)
                ->latest()
                ->first()
            : null;

        $recentRegistrations = $event->activeRegistrations()->latest()->limit(12)->get();
        $canCancelRegistration = $user?->role === 'user'
            && $registration !== null
            && ! $event->has_started;

        return view('user.event-detail', compact(
            'user',
            'event',
            'registration',
            'recentRegistrations',
            'canCancelRegistration'
        ));
    }

    private function ensureOpenMatchChatAccess(
        OpenMatch $openMatch,
        User $user
    ): void {
        $hostId = (int) ($openMatch->booking?->user_id ?? 0);

        $isParticipant = DB::table('open_match_participants')
            ->where('open_match_id', $openMatch->id)
            ->where('user_id', $user->id)
            ->exists();

        abort_unless(
            $hostId === (int) $user->id || $isParticipant,
            403,
            'Obrolan hanya untuk pemain yang sudah bergabung di Open Match ini.'
        );
    }

    public function openMatchChat(
        Request $request,
        OpenMatch $openMatch
    ): View {
        $user = $this->currentUser($request);

        abort_unless(in_array($user->role, ['user', 'venue_admin', 'superadmin'], true), 403);

        $this->ensureOpenMatchChatAccess($openMatch, $user);

        $messages = OpenMatchMessage::with(
            'user:id,name,profile_photo'
        )
            ->where('open_match_id', $openMatch->id)
            ->oldest()
            ->limit(300)
            ->get();

        return view(
            'user.open-match-chat',
            compact('user', 'openMatch', 'messages')
        );
    }

    public function openMatchChatMessages(
        Request $request,
        OpenMatch $openMatch
    ) {
        $user = $this->currentUser($request);

        abort_unless(in_array($user->role, ['user', 'venue_admin', 'superadmin'], true), 403);

        $this->ensureOpenMatchChatAccess($openMatch, $user);

        $after = max(0, (int) $request->query('after_id', $request->query('after', 0)));

        $messages = OpenMatchMessage::with(
            'user:id,name,profile_photo'
        )
            ->where('open_match_id', $openMatch->id)
            ->where('id', '>', $after)
            ->orderBy('id')
            ->limit(100)
            ->get();

        return response()->json($messages->map(fn ($m) => [
            'id' => $m->id,
            'message' => $m->message,
            'user_id' => $m->user_id,
            'user_name' => $m->user?->name ?? 'Pemain',
            'created_at' => $m->created_at?->format('H:i'),
            'attachment_url' => $m->attachment_path
                ? Media::url($m->attachment_path)
                : null,
            'attachment_name' => $m->attachment_name,
        ]));
    }

    public function openMatchChatSend(
        Request $request,
        OpenMatch $openMatch,
        OpenMatchChatNotifier $chatNotifier
    ): RedirectResponse|\Illuminate\Http\JsonResponse {
        $user = $this->currentUser($request);

        abort_unless(in_array($user->role, ['user', 'venue_admin', 'superadmin'], true), 403);

        $this->ensureOpenMatchChatAccess($openMatch, $user);

        $validated = $request->validate([
            'message' => [
                'nullable',
                'string',
                'max:2000',
                'required_without:attachment',
            ],
            'attachment' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                'required_without:message',
            ],
        ], [
            'attachment.image' => 'Lampiran harus berupa gambar.',
            'attachment.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'attachment.max' => 'Ukuran foto maksimal 5 MB.',
            'attachment.required_without' => 'Tulis pesan atau pilih foto terlebih dahulu.',
        ]);

        $path = $request->file('attachment')
            ? app(MediaStorage::class)->store($request->file('attachment'), 'open-match-chat')
            : null;

        $message = OpenMatchMessage::create([
            'open_match_id' => $openMatch->id,
            'user_id' => $user->id,
            'message' => trim($validated['message'] ?? ''),
            'attachment_path' => $path,
            'attachment_name' => $request->file('attachment')
                ?->getClientOriginalName(),
        ]);

        $chatNotifier->notifyOtherParticipants($openMatch, $user, $message);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => [
                    'id' => $message->id,
                    'message' => $message->message,
                    'user_id' => $message->user_id,
                    'user_name' => $user->name ?? 'Pemain',
                    'created_at' => $message->created_at?->format('H:i'),
                    'attachment_url' => $message->attachment_path ? Media::url($message->attachment_path) : null,
                    'attachment_name' => $message->attachment_name,
                ],
            ]);
        }

        return redirect()
            ->route('user.openmatches.chat', $openMatch)
            ->with('success', 'Pesan berhasil dikirim.');
    }

    public function openMatchStore(
        Request $request
    ): RedirectResponse {
        $user = $this->currentUser($request);

        $data = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'title' => ['required', 'string', 'max:255'],
            'registration_type' => ['required', 'in:Individu,Kelompok'],
            'host_team_name' => ['nullable', 'required_if:registration_type,Kelompok', 'string', 'max:150'],
            'host_member_count' => ['nullable', 'required_if:registration_type,Kelompok', 'integer', 'min:1', 'max:1000'],
            'jumlah_pemain' => ['required', 'integer', 'min:2', 'max:99'],
            'biaya_mode' => ['required', 'in:Gratis,Patungan'],
            'biaya_per_pemain' => ['nullable', 'integer', 'min:0', 'max:10000000', 'required_if:biaya_mode,Patungan'],
            'level' => ['nullable', 'string', 'max:50'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string', 'max:1500'],
            'cover_image_source' => ['nullable', 'in:default,upload'],
            'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_image_default' => ['nullable', 'string', 'max:500'],
        ], [
            'cover_image.file' => 'File gambar Open Match tidak valid.',
            'cover_image.mimes' => 'Format gambar Open Match harus JPG, JPEG, PNG, atau WEBP.',
            'cover_image.max' => 'Ukuran gambar Open Match maksimal 5 MB.',
        ]);

        $booking = Booking::with(['lapangan.venue'])
            ->where('id', $data['booking_id'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['DP', 'Lunas'])
            ->whereDate('booking_date', '>=', now('Asia/Jakarta')->toDateString())
            ->first();

        $startsAt = $booking
            ? Carbon::parse($booking->booking_date->toDateString().' '.substr((string) $booking->start_time, 0, 5), 'Asia/Jakarta')
            : null;

        if (! $booking || ! $startsAt || ! $startsAt->isFuture()) {
            return back()->withErrors([
                'booking_id' => 'Open Match hanya dapat dibuat dari booking aktif milik sendiri sebelum jam bermain dimulai (WIB).',
            ])->withInput();
        }

        $existingMatch = OpenMatch::where(
            'booking_id',
            $booking->id
        )
            ->whereIn('status', ['Open', 'Penuh'])
            ->exists();

        if ($existingMatch) {
            return back()->withErrors([
                'booking_id' => 'Booking ini sudah memiliki Open Match.',
            ])->withInput();
        }

        $biayaPerPemain = $data['biaya_mode'] === 'Patungan'
            ? (int) ($data['biaya_per_pemain'] ?? 0)
            : null;

        if ($data['biaya_mode'] === 'Patungan' && $biayaPerPemain <= 0) {
            $biayaPerPemain = (int) ceil(((int) $booking->total_price) / max(1, (int) $data['jumlah_pemain']));
        }

        $coverImage = null;
        $coverSource = $data['cover_image_source'] ?? 'default';
        if ($coverSource === 'upload' && $request->hasFile('cover_image')) {
            try {
                $coverImage = app(MediaStorage::class)->store($request->file('cover_image'), 'open-matches/covers');
            } catch (\Throwable $e) {
                report($e);
                $coverImage = $request->file('cover_image')->store('open-matches/covers', 'public');
            }
        } else {
            $defaultCover = trim((string) ($data['cover_image_default'] ?? ''));
            if ($defaultCover !== '') {
                $coverImage = $defaultCover;
            } else {
                $coverImage = $booking->lapangan?->foto;
            }
        }

        $match = OpenMatch::create([
            'booking_id' => $booking->id,
            'title' => $data['title'],
            'jenis' => $booking->lapangan?->jenis ?? 'Futsal',
            'registration_type' => $data['registration_type'],
            'tanggal' => $booking->booking_date,
            'start_time' => $booking->start_time,
            'end_time' => $booking->end_time,
            'jumlah_pemain' => $data['jumlah_pemain'],
            'jumlah_bergabung' => 1,
            'deskripsi' => $data['deskripsi'] ?? null,
            'cover_image' => $coverImage,
            'biaya_per_pemain' => $biayaPerPemain,
            'level' => $data['level'] ?? null,
            'contact_phone' => trim((string) ($data['contact_phone'] ?? '')) ?: null,
            'status' => 'Open',
        ]);

        OpenMatchParticipant::insertOrIgnore([
            'open_match_id' => $match->id,
            'user_id' => $user->id,
            'role' => 'Host',
            'team_name' => $data['registration_type'] === OpenMatch::REGISTRATION_KELOMPOK
                ? ($data['host_team_name'] ?? null)
                : null,
            'member_count' => $data['registration_type'] === OpenMatch::REGISTRATION_KELOMPOK
                ? (int) ($data['host_member_count'] ?? 1)
                : 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user->notify(new ArenaUserNotification(
            'Open Match Berhasil Dibuat',
            'Open Match ' . $match->title . ' berhasil dipublikasikan.',
            route('user.openmatches', [], false),
            'open_match',
            false,
            ['reference_id' => (string) $match->id, 'open_match_id' => (string) $match->id, 'action' => 'open_match_created']
        ));

        return back()->with(
            'success',
            'Open Match berhasil dibuat.'
        );
    }

    public function joinMatch(
        Request $request,
        OpenMatch $openMatch
    ): RedirectResponse {
        $user = $this->currentUser($request);

        $data = $request->validate([
            'team_name' => [$openMatch->is_group ? 'required' : 'nullable', 'string', 'max:150'],
            'member_count' => [$openMatch->is_group ? 'required' : 'nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $matchStart = $openMatch->tanggal && $openMatch->start_time
            ? Carbon::parse(
                $openMatch->tanggal->toDateString() .
                ' ' . $openMatch->start_time
            )
            : null;

        abort_unless(
            $openMatch->status === 'Open' &&
            $matchStart &&
            $matchStart->isFuture(),
            422,
            'Open Match sudah tidak tersedia.'
        );

        $result = DB::transaction(function () use (
            $openMatch,
            $user,
            $data
        ) {
            $match = OpenMatch::whereKey($openMatch->id)
                ->lockForUpdate()
                ->firstOrFail();

            $matchStartAt = $match->starts_at;
            if ($match->has_started || ! $matchStartAt || ! $matchStartAt->isFuture()) {
                return 'started';
            }

            if (
                $match->status !== 'Open' ||
                $match->jumlah_bergabung >= $match->jumlah_pemain
            ) {
                return 'full';
            }

            $alreadyJoined = DB::table('open_match_participants')
                ->where('open_match_id', $match->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyJoined) {
                return 'joined';
            }

            OpenMatchParticipant::insertOrIgnore([
                'open_match_id' => $match->id,
                'user_id' => $user->id,
                'role' => 'Lawan',
                'team_name' => $match->is_group ? ($data['team_name'] ?? null) : null,
                'member_count' => $match->is_group ? (int) ($data['member_count'] ?? 1) : 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $match->increment('jumlah_bergabung');
            $match->refresh();

            if ($match->jumlah_bergabung >= $match->jumlah_pemain) {
                $match->update(['status' => 'Penuh']);
            }

            $host = Booking::with('user')
                ->find($match->booking_id)?->user;

            if ($host && (int) $host->id !== (int) $user->id) {
                $host->notify(new ArenaUserNotification(
                    'Pemain Baru Bergabung',
                    $user->name . ' bergabung dengan Open Match ' .
                        $match->title . '.',
                    route('user.openmatches', [], false),
                    'open_match',
                    false,
                    ['reference_id' => (string) $match->id, 'open_match_id' => (string) $match->id, 'action' => 'open_match_joined']
                ));

                if ($match->jumlah_bergabung >= $match->jumlah_pemain) {
                    $host->notify(new ArenaUserNotification(
                        'Slot Open Match Penuh',
                        'Open Match ' . $match->title . ' sudah penuh.',
                        route('user.openmatches', [], false),
                        'open_match',
                        false,
                        ['reference_id' => (string) $match->id, 'open_match_id' => (string) $match->id, 'action' => 'open_match_full']
                    ));
                }
            }

            return 'ok';
        });

        if ($result === 'joined') {
            return back()->withErrors([
                'match' => 'Kamu sudah bergabung dengan Open Match ini.',
            ]);
        }

        if ($result === 'started') {
            return back()->withErrors([
                'match' => 'Open Match sudah dimulai sehingga tidak dapat diikuti lagi.',
            ]);
        }

        if ($result === 'full') {
            return back()->withErrors([
                'match' => 'Slot ' . $openMatch->capacity_label . ' sudah penuh.',
            ]);
        }

        return back()->with(
            'success',
            'Berhasil bergabung ke Open Match.'
        );
    }

    public function leaveMatch(Request $request, OpenMatch $openMatch): RedirectResponse
    {
        $user = $this->currentUser($request);
        abort_unless($user->role === 'user', 403);

        $result = DB::transaction(function () use ($openMatch, $user) {
            $match = OpenMatch::whereKey($openMatch->id)->lockForUpdate()->firstOrFail();
            $startsAt = $match->starts_at;

            if (! $startsAt || ! $startsAt->isFuture() || ! in_array($match->status, [
                OpenMatch::STATUS_OPEN,
                OpenMatch::STATUS_PENUH,
            ], true)) {
                return 'started';
            }

            $participant = OpenMatchParticipant::where('open_match_id', $match->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $participant || strcasecmp((string) $participant->role, 'Lawan') !== 0) {
                return 'not_joined';
            }

            $participant->delete();
            $match->jumlah_bergabung = max(1, (int) $match->jumlah_bergabung - 1);

            if ($match->status === OpenMatch::STATUS_PENUH && ! $match->is_full) {
                $match->status = OpenMatch::STATUS_OPEN;
            }

            $match->save();

            return 'ok';
        });

        if ($result === 'started') {
            return back()->withErrors([
                'match' => 'Pembatalan hanya dapat dilakukan sebelum Open Match dimulai.',
            ]);
        }

        if ($result === 'not_joined') {
            return back()->withErrors([
                'match' => 'Kamu tidak memiliki pendaftaran aktif pada Open Match ini.',
            ]);
        }

        $host = OpenMatchParticipant::with('user')
            ->where('open_match_id', $openMatch->id)
            ->whereRaw('LOWER(role) = ?', ['host'])
            ->first()?->user;

        if ($host) {
            $host->notify(new ArenaUserNotification(
                'Pemain Membatalkan Keikutsertaan',
                $user->name.' membatalkan keikutsertaan di Open Match '.$openMatch->title.'.',
                route('user.openmatches', [], false),
                'open_match',
                false,
                ['reference_id' => (string) $openMatch->id, 'open_match_id' => (string) $openMatch->id, 'action' => 'open_match_left']
            ));
        }

        return back()->with(
            'success',
            'Keikutsertaan Open Match berhasil dibatalkan. Jika sudah membayar langsung ke host, hubungi host untuk membahas pengembalian dana.'
        );
    }

    public function cancelMatch(Request $request, OpenMatch $openMatch): RedirectResponse
    {
        $user = $this->currentUser($request);
        abort_unless($user->role === 'user', 403);

        $openMatch->loadMissing('booking.lapangan.venue');

        if ((int) ($openMatch->booking?->user_id ?? 0) !== (int) $user->id) {
            return back()->withErrors(['match' => 'Hanya pembuat open match yang dapat membatalkan match ini.']);
        }

        if ($openMatch->status === 'Dibatalkan') {
            return back()->with('success', 'Open match sudah dibatalkan.');
        }

        if ($openMatch->has_ended) {
            return back()->withErrors(['match' => 'Open match yang sudah selesai tidak dapat dibatalkan.']);
        }

        $openMatch->update(['status' => 'Dibatalkan']);

        return redirect()
            ->route('user.openmatches')
            ->with('success', 'Open match berhasil dibatalkan.');
    }

    public function openMatchUpdate(Request $request, OpenMatch $openMatch): RedirectResponse
    {
        $user = $this->currentUser($request);
        abort_unless($user->role === 'user', 403);

        $openMatch->loadMissing('booking.lapangan.venue');

        if ((int) ($openMatch->booking?->user_id ?? 0) !== (int) $user->id) {
            return back()->withErrors(['match' => 'Hanya pembuat open match yang dapat mengedit match ini.']);
        }

        if (! in_array($openMatch->status, [OpenMatch::STATUS_OPEN, OpenMatch::STATUS_PENUH], true)) {
            return back()->withErrors(['match' => 'Open match yang sudah dibatalkan/selesai tidak dapat diedit.']);
        }

        $startsAt = $openMatch->starts_at;
        if (! $startsAt || ! $startsAt->isFuture()) {
            return back()->withErrors(['match' => 'Open match tidak dapat diedit setelah jam main dimulai/lewat.']);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'registration_type' => ['required', 'in:Individu,Kelompok'],
            'jumlah_pemain' => ['required', 'integer', 'min:2', 'max:99'],
            'biaya_mode' => ['required', 'in:Gratis,Patungan'],
            'biaya_per_pemain' => ['nullable', 'integer', 'min:0', 'max:10000000', 'required_if:biaya_mode,Patungan'],
            'level' => ['nullable', 'string', 'max:50'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string', 'max:1500'],
            'cover_image_source' => ['nullable', 'in:keep,default,upload'],
            'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'cover_image.file' => 'File gambar Open Match tidak valid.',
            'cover_image.mimes' => 'Format gambar Open Match harus JPG, JPEG, PNG, atau WEBP.',
            'cover_image.max' => 'Ukuran gambar Open Match maksimal 5 MB.',
        ]);

        $biayaPerPemain = $data['biaya_mode'] === 'Patungan'
            ? (int) ($data['biaya_per_pemain'] ?? 0)
            : null;
        if ($data['biaya_mode'] === 'Patungan' && $biayaPerPemain <= 0) {
            $biayaPerPemain = (int) ceil(((int) ($openMatch->booking?->total_price ?? 0)) / max(1, (int) $data['jumlah_pemain']));
        }

        $joined = (int) ($openMatch->participants()->count() ?: $openMatch->jumlah_bergabung ?: 1);
        $joined = max(1, $joined);
        if ((int) $data['jumlah_pemain'] < $joined) {
            return back()->withErrors(['jumlah_pemain' => 'Kapasitas slot tidak boleh lebih kecil dari jumlah peserta yang sudah bergabung ('.$joined.').'])->withInput();
        }

        $coverImage = $openMatch->cover_image;
        $coverSource = $data['cover_image_source'] ?? 'keep';
        if ($coverSource === 'upload' && $request->hasFile('cover_image')) {
            try {
                $coverImage = app(MediaStorage::class)->store($request->file('cover_image'), 'open-matches/covers');
            } catch (\Throwable $e) {
                report($e);
                $coverImage = $request->file('cover_image')->store('open-matches/covers', 'public');
            }
        } elseif ($coverSource === 'default') {
            $coverImage = $openMatch->booking?->lapangan?->foto;
        }

        $openMatch->update([
            'title' => $data['title'],
            'registration_type' => $data['registration_type'],
            'jumlah_pemain' => (int) $data['jumlah_pemain'],
            'biaya_per_pemain' => $biayaPerPemain,
            'level' => $data['level'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'cover_image' => $coverImage,
        ]);

        return back()->with('success', 'Open match berhasil diperbarui.');
    }

    /**
     * Pendaftaran tim untuk event/turnamen resmi (alur hybrid: simpan data,
     * lalu arahkan ke WhatsApp penyelenggara untuk teknis & pembayaran).
     */
    public function eventRegister(Request $request, Event $event): RedirectResponse
    {
        $user = $this->currentUser($request);

        $isTeam = ! $event->is_individual;

        $data = $request->validate([
            'team_name' => [Rule::requiredIf($isTeam), 'nullable', 'string', 'max:150'],
            'captain_name' => ['required', 'string', 'max:150'],
            'captain_phone' => ['required', 'string', 'max:30'],
            'member_count' => [Rule::requiredIf($isTeam), 'nullable', 'integer', 'min:1', 'max:1000'],
            'member_names' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'agree' => ['accepted'],
        ]);

        abort_unless($event->status === 'Publikasi', 404);

        $event->load(['venue', 'creator.venue', 'creator.venues']);

        if ($event->has_started) {
            return back()->withErrors(['event' => 'Event ini sudah dimulai.'])->withInput();
        }

        if ($event->registration_deadline && $event->registration_deadline->lt(today())) {
            return back()->withErrors(['event' => 'Pendaftaran event ini sudah ditutup.'])->withInput();
        }

        if ((int) $event->kuota > 0
            && $event->activeRegistrations()->count() >= (int) $event->kuota) {
            return back()->withErrors(['event' => 'Kuota '.$event->quota_unit.' untuk event ini sudah penuh.'])->withInput();
        }

        $alreadyRegistered = EventRegistration::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->where('status', '!=', EventRegistration::STATUS_CANCELLED)
            ->exists();

        if ($alreadyRegistered) {
            return back()->withErrors(['event' => 'Kamu sudah mendaftar untuk event ini. Hubungi penyelenggara untuk perubahan data.']);
        }

        $participantName = $isTeam
            ? $data['team_name']
            : $data['captain_name'];

        $memberNames = $isTeam ? trim((string) ($data['member_names'] ?? '')) : '';

        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'registration_type' => $event->registration_type,
            'team_name' => $participantName,
            'captain_name' => $data['captain_name'],
            'captain_phone' => $data['captain_phone'],
            'member_count' => $isTeam ? (int) $data['member_count'] : 1,
            'member_names' => $memberNames !== '' ? $memberNames : null,
            'notes' => $data['notes'] ?? null,
            'status' => 'Baru',
        ]);

        $organizerName = $event->creator?->name ?? 'Penyelenggara';
        $phone = $event->whatsapp_number;

        $memberNamesText = $memberNames !== '' ? "Daftar anggota: {$memberNames}. " : '';
        $feeText = (int) $event->registration_fee > 0
            ? 'Biaya registrasi: Rp '.number_format((int) $event->registration_fee, 0, ',', '.').' / '.$event->quota_unit.'. '
            : 'Biaya registrasi: Gratis. ';

        $message = $isTeam
            ? "Halo {$organizerName}, saya {$registration->captain_name} dari tim "
                ."{$registration->team_name}. Saya ingin mendaftar event \"{$event->title}\" "
                ."({$event->jenis}) pada ".optional($event->tanggal)->format('d M Y').'. '
                ."Jumlah anggota: {$registration->member_count} orang. "
                .$memberNamesText
                .$feeText
                .($registration->notes ? "Catatan: {$registration->notes}. " : '')
                .'Mohon informasi teknis, kelengkapan, dan pembayaran selanjutnya. Terima kasih.'
            : "Halo {$organizerName}, saya {$registration->captain_name}. Saya ingin mendaftar sebagai peserta "
                ."event \"{$event->title}\" ({$event->jenis}) pada ".optional($event->tanggal)->format('d M Y').'. '
                .$feeText
                .($registration->notes ? "Catatan: {$registration->notes}. " : '')
                .'Mohon informasi teknis, kelengkapan, dan pembayaran selanjutnya. Terima kasih.';

        $waUrl = $phone
            ? 'https://wa.me/'.$phone.'?text='.urlencode($message)
            : null;

        if ($event->creator) {
            $event->creator->notify(new ArenaUserNotification(
                $isTeam ? 'Pendaftaran Tim Baru' : 'Pendaftaran Peserta Baru',
                ($isTeam ? 'Tim ' : 'Peserta ').$registration->display_name.' mendaftar event '.$event->title.'.',
                route('admin.events.registrations', $event, false),
                'event',
                false,
                ['reference_id' => (string) $event->id, 'event_id' => (string) $event->id, 'registration_id' => (string) $registration->id, 'action' => 'event_registered_admin']
            ));
        }

        return back()
            ->with('success', 'Pendaftaran berhasil disimpan. Lanjutkan konfirmasi ke WhatsApp penyelenggara.')
            ->with('event_registration_success', [
                'team_name' => $registration->display_name,
                'captain_name' => $registration->captain_name,
                'event_title' => $event->title,
                'wa_url' => $waUrl,
                'organizer' => $organizerName,
                'is_team' => $isTeam,
            ]);
    }

    public function cancelEventRegistration(Request $request, Event $event): RedirectResponse
    {
        $user = $this->currentUser($request);
        abort_unless($user->role === 'user', 403);

        $result = DB::transaction(function () use ($event, $user) {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($lockedEvent->has_started) {
                return 'started';
            }

            $registration = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('user_id', $user->id)
                ->where('status', '!=', EventRegistration::STATUS_CANCELLED)
                ->lockForUpdate()
                ->latest()
                ->first();

            if (! $registration) {
                return 'not_registered';
            }

            $registration->update(['status' => EventRegistration::STATUS_CANCELLED]);

            return 'ok';
        });

        if ($result === 'started') {
            return back()->withErrors([
                'event' => 'Pendaftaran hanya dapat dibatalkan sebelum event dimulai.',
            ]);
        }

        if ($result === 'not_registered') {
            return back()->withErrors([
                'event' => 'Kamu tidak memiliki pendaftaran aktif untuk event ini.',
            ]);
        }

        if ($event->creator) {
            $event->creator->notify(new ArenaUserNotification(
                'Pendaftaran Event Dibatalkan',
                $user->name.' membatalkan pendaftaran pada event '.$event->title.'.',
                route('admin.events.registrations', $event, false),
                'event',
                false,
                ['reference_id' => (string) $event->id, 'event_id' => (string) $event->id, 'action' => 'event_registration_cancelled']
            ));
        }

        return back()->with(
            'success',
            'Pendaftaran event berhasil dibatalkan. Jika sudah membayar langsung ke penyelenggara, hubungi penyelenggara untuk membahas pengembalian dana.'
        );
    }

    public function rewardWallet(Request $request): View
    {
        $request->merge(['tab' => 'wallet']);
        return $this->rewards($request);
    }

    public function rewards(Request $request): View
    {
        $user = $this->currentUser($request);

        $rewards = Reward::with(['venue', 'owner'])
            ->where('status', 'Aktif')
            ->orderBy('points_required')
            ->get();

        $redemptions = Redemption::with(['reward.venue', 'reward.owner', 'venue', 'owner'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $pointService = app(\App\Services\PointService::class);
        $pointBalances = \App\Models\UserPointBalance::with('venue')
            ->where('user_id', $user->id)
            ->orderByDesc('balance')
            ->get();

        $totalPoints = (int) $pointBalances->sum('balance');
        $totalSpentPoints = (int) $redemptions->sum('points_spent');
        $totalRedeemed = $redemptions->count();

        // For UI: map saldo yang berlaku per reward (global = total gabungan, venue = saldo venue).
        $rewardBalances = [];
        foreach ($rewards as $reward) {
            $rewardBalances[$reward->id] = $pointService->balanceForReward($user, $reward);
        }

        $tab = (string) $request->query('tab', 'catalog');
        return view('user.rewards', compact(
            'user',
            'rewards',
            'redemptions',
            'pointBalances',
            'totalPoints',
            'totalSpentPoints',
            'totalRedeemed',
            'rewardBalances',
            'tab'
        ));
    }

    public function redeem(
        Request $request,
        Reward $reward
    ): RedirectResponse {
        $user = $this->currentUser($request);

        $redemption = DB::transaction(function () use ($user, $reward) {
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedReward = Reward::with(['venue', 'owner'])->whereKey($reward->id)->lockForUpdate()->firstOrFail();

            if ($lockedReward->status !== 'Aktif') {
                abort(422, 'Reward sedang tidak tersedia.');
            }

            if (!is_null($lockedReward->stock) && (int) $lockedReward->stock <= 0) {
                abort(422, 'Stok reward ini sudah habis.');
            }

            $pointsRequired = (int) $lockedReward->points_required;
            $pointService = app(\App\Services\PointService::class);
            $available = $pointService->balanceForReward($lockedUser, $lockedReward);
            if ($available < $pointsRequired) {
                $scope = $lockedReward->venue_id ? 'venue ini' : 'ArenaSports (global)';
                abort(422, 'Poin untuk ' . $scope . ' belum mencukupi.');
            }

            // Cegah double submit: tolak jika ada redemption identik yang baru dibuat.
            $duplicate = Redemption::where('user_id', $lockedUser->id)
                ->where('reward_id', $lockedReward->id)
                ->where('created_at', '>=', now()->subSeconds(15))
                ->lockForUpdate()
                ->exists();
            if ($duplicate) {
                abort(422, 'Permintaan penukaran sedang diproses. Silakan cek riwayat penukaran Anda.');
            }

            $pointService->debitForReward($lockedUser, $lockedReward, $pointsRequired);

            if (!is_null($lockedReward->stock)) {
                $lockedReward->decrement('stock');
            }

            $expiresAt = $lockedReward->valid_days ? now()->addDays((int) $lockedReward->valid_days) : null;
            $code = 'AR-' . now()->format('ymd') . '-' . strtoupper(Str::random(8));
            // Voucher digital langsung aktif; barang fisik tetap menunggu pengambilan/verifikasi admin.
            $initialStatus = $lockedReward->is_voucher ? 'Aktif' : 'Menunggu Pengambilan';

            $redemption = Redemption::create([
                'user_id' => $lockedUser->id,
                'reward_id' => $lockedReward->id,
                'points_spent' => $pointsRequired,
                'owner_admin_id' => $lockedReward->owner_admin_id,
                'venue_id' => $lockedReward->venue_id,
                'redeemed_at' => now(),
                'expires_at' => $expiresAt,
                'qr_code' => $code,
                'status' => $initialStatus,
            ]);

            $venueLabel = $lockedReward->venue?->name ?: 'ArenaSports';
            $lockedUser->notify(new ArenaUserNotification(
                'Penukaran Reward Berhasil',
                'Reward ' . $lockedReward->title . ' berhasil ditukar. Kode: ' . $code . '. Berlaku di: ' . $venueLabel . '.',
                route('user.rewards', [], false),
                'reward',
                false,
                ['reference_id' => (string) $redemption->id, 'redemption_id' => (string) $redemption->id, 'reward_id' => (string) $lockedReward->id, 'action' => 'reward_redeemed']
            ));

            return $redemption;
        });

        return back()
            ->with('success', 'Reward berhasil ditukar. Simpan kode/QR penukaran Anda.')
            ->with('redeemed_code', $redemption->qr_code)
            ->with('redeemed_id', $redemption->id);
    }

    public function profile(Request $request): View
    {
        $user = $this->currentUser($request);
        $stats = [
            'bookings' => $user->bookings()->count(),
            'redemptions' => $user->redemptions()->count(),
            'member_since' => $user->created_at,
        ];

        $venueApplication = \App\Models\VenueApplication::where('user_id', $user->id)
            ->latest()
            ->first();

        return view('user.profile', compact('user', 'stats', 'venueApplication'));
    }

    public function profileUpdate(
        Request $request
    ): RedirectResponse {
        $user = $this->currentUser($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'profile_photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $phone = ! empty($data['phone'])
            ? app(FonnteWhatsAppService::class)
                ->normalizeNumber($data['phone'])
            : null;

        if (
            $phone &&
            User::where('phone', $phone)
                ->where('id', '!=', $user->id)
                ->exists()
        ) {
            return back()->withErrors([
                'phone' => 'Nomor WhatsApp sudah digunakan akun lain.',
            ])->withInput();
        }

        $oldEmail = $user->email;

        $updates = [
            'name' => $data['name'],
            'email' => $data['email'] ?: null,
            'phone' => $phone,
        ];

        if (($updates['email'] ?? null) !== $oldEmail) {
            $updates['email_verified_at'] = null;
        }

        if ($request->boolean('remove_photo') && $user->profile_photo) {
            $this->deleteProfilePhoto($user->profile_photo);
            $updates['profile_photo'] = null;
        }

        if ($request->hasFile('profile_photo')) {
            $this->deleteProfilePhoto($user->profile_photo);

            $updates['profile_photo'] = app(MediaStorage::class)
                ->store($request->file('profile_photo'), 'profiles');
        }

        $user->update($updates);

        return back()->with(
            'success',
            'Profil berhasil diperbarui.'
        );
    }

    public function passwordUpdate(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password lama tidak sesuai.',
            ])->withInput();
        }

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Password berhasil diubah.');
    }

    private function deleteProfilePhoto(?string $path): void
    {
        if (! $path) {
            return;
        }

        app(MediaStorage::class)->delete($path);
    }

    public function reviewStore(
        Request $request,
        Booking $booking
    ): RedirectResponse {
        $user = $this->currentUser($request);
        $booking->loadMissing('payment');

        abort_unless((int) $booking->user_id === (int) $user->id, 403, 'Booking ini bukan milik akun Anda.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'max:1500'],
        ]);

        $effectiveStatus = strtolower((string) $booking->effective_status);
        $isPaid = (bool) $booking->is_paid;
        $bookingEnd = $booking->booking_date
            ? \Carbon\Carbon::parse($booking->booking_date->toDateString() . ' ' . substr((string) $booking->end_time, 0, 5))
            : null;

        // Booking dianggap selesai jika status efektifnya "Selesai"/"Lunas"
        // dan waktu bermain sudah berakhir. Ini menyamakan aturan dengan tab
        // "Selesai" di halaman booking pengguna.
        if (! $isPaid || ! $bookingEnd || $bookingEnd->isFuture() || ! in_array($effectiveStatus, ['selesai', 'lunas'], true)) {
            return back()->with('error', 'Review hanya bisa diberikan setelah pembayaran lunas dan waktu bermain selesai.');
        }

        $hasBookingIdColumn = \Illuminate\Support\Facades\Schema::hasColumn('reviews', 'booking_id');

        if ($hasBookingIdColumn) {
            if (Review::where('booking_id', $booking->id)->exists()) {
                return back()->with('error', 'Booking ini sudah pernah direview.');
            }

            Review::create([
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'lapangan_id' => $booking->lapangan_id,
                'rating' => $data['rating'],
                'message' => $data['message'],
            ]);
        } else {
            // Fallback kompatibilitas sebelum migration booking_id.
            $existing = Review::where('user_id', $user->id)
                ->where('lapangan_id', $booking->lapangan_id)
                ->first();

            if ($existing) {
                return back()->with('error', 'Anda sudah memberikan review untuk lapangan ini.');
            }

            Review::create([
                'user_id' => $user->id,
                'lapangan_id' => $booking->lapangan_id,
                'rating' => $data['rating'],
                'message' => $data['message'],
            ]);
        }

        // Simpan rata-rata rating agar daftar/API lama tetap kompatibel.
        $averageRating = Review::where('lapangan_id', $booking->lapangan_id)
            ->where('is_visible', true)
            ->avg('rating');

        Lapangan::whereKey($booking->lapangan_id)->update([
            'rating' => round((float) ($averageRating ?? 0), 2),
        ]);

        // Notifikasi ke pemilik venue / superadmin jika ada review baru
        $booking->loadMissing('lapangan.venue');
        $venueOwnerId = $booking->lapangan?->owner_admin_id ?? $booking->lapangan?->venue?->owner_admin_id;
        if ($venueOwnerId) {
            $venueAdmin = User::find($venueOwnerId);
            if ($venueAdmin) {
                $venueAdmin->notify(new ArenaUserNotification(
                    'Ulasan Baru Diterima',
                    $user->name . ' memberikan rating ' . $data['rating'] . '/5 untuk lapangan ' . ($booking->lapangan?->nama ?? 'Lapangan') . ': "' . \Illuminate\Support\Str::limit($data['message'], 60) . '"',
                    route('admin.reviews', [], false)
                ));
            }
        }

        return back()->with('success', 'Review berhasil dikirim.');
    }
}