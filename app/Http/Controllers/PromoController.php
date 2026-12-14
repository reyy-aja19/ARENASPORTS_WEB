<?php

namespace App\Http\Controllers;

use App\Models\Lapangan;
use App\Models\Promo;
use App\Models\PromoStat;
use App\Models\PromoUsage;
use App\Models\User;
use App\Models\Venue;
use App\Services\AdminLayoutDataService;
use App\Services\MediaStorage;
use App\Services\PromoNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromoController extends Controller
{
    private const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    private function adminUser(Request $request): ?User
    {
        return User::find($request->session()->get('admin_user_id'));
    }

    private function isSuperadmin(Request $request): bool
    {
        return $request->session()->get('admin_role') === 'superadmin';
    }

    private function layoutData(Request $request): array
    {
        $user = $this->adminUser($request);
        $layout = app(AdminLayoutDataService::class)->build($user, $this->isSuperadmin($request));

        return array_merge(['adminUser' => $user], $layout);
    }

    private function ownedVenues(Request $request)
    {
        if ($this->isSuperadmin($request)) {
            return Venue::orderBy('name')->get();
        }

        return Venue::where('owner_admin_id', $request->session()->get('admin_user_id'))
            ->orderBy('name')
            ->get();
    }

    private function ownedVenueIds(Request $request): array
    {
        return $this->ownedVenues($request)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function authorizePromo(Request $request, Promo $promo): void
    {
        if ($this->isSuperadmin($request)) {
            return;
        }

        $adminId = (int) $request->session()->get('admin_user_id');
        $ownsVenue = $promo->venue_id && in_array((int) $promo->venue_id, $this->ownedVenueIds($request), true);

        abort_unless($ownsVenue || (int) $promo->owner_admin_id === $adminId, 403, 'Anda tidak berhak mengelola promo ini.');
    }

    private function scopedPromos(Request $request)
    {
        $query = Promo::query()->with(['venue', 'venues']);

        if (!$this->isSuperadmin($request)) {
            $venueIds = $this->ownedVenueIds($request);
            $query->where(function ($q) use ($venueIds) {
                $q->whereIn('venue_id', $venueIds)
                    ->orWhere(function ($sub) use ($venueIds) {
                        $sub->whereNull('venue_id')
                            ->whereHas('venues', fn ($v) => $v->whereIn('venues.id', $venueIds));
                    });
            });
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $base = $this->scopedPromos($request);

        $total = (clone $base)->count();
        $active = (clone $base)->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->where(fn ($q) => $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota'))
            ->count();
        $draft = (clone $base)->where('status', 'draft')->count();
        $expired = (clone $base)->whereNotNull('end_date')->whereDate('end_date', '<', today())->count();

        $usageQuery = PromoUsage::whereIn('promo_id', (clone $base)->select('promos.id'));
        $totalUsage = (clone $usageQuery)->where('status', '!=', 'cancelled')->count();
        $totalDiscount = (int) (clone $usageQuery)->where('status', '!=', 'cancelled')->sum('discount_amount');
        $totalBookedValue = (int) (clone $usageQuery)->where('status', '!=', 'cancelled')->sum('final_amount');

        $query = $this->scopedPromos($request);

        if ($request->filled('venue_id')) {
            $venueId = (int) $request->query('venue_id');
            $query->where(function ($q) use ($venueId) {
                $q->where('venue_id', $venueId)
                    ->orWhere(function ($sub) use ($venueId) {
                        $sub->whereNull('venue_id')
                            ->whereHas('venues', fn ($v) => $v->where('venues.id', $venueId));
                    });
            });
        }

        if ($request->filled('status')) {
            $status = (string) $request->query('status');

            if ($status === 'expired') {
                $query->whereNotNull('end_date')->whereDate('end_date', '<', today());
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%"));
        }

        $promos = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        return view('admin.promos.index', $this->layoutData($request) + [
            'promos' => $promos,
            'venues' => $this->ownedVenues($request),
            'stats' => [
                'total' => $total,
                'active' => $active,
                'draft' => $draft,
                'expired' => $expired,
                'usage' => $totalUsage,
                'bookings' => $totalUsage,
                'discount' => $totalDiscount,
                'booked_value' => $totalBookedValue,
            ],
            'isSuperadmin' => $this->isSuperadmin($request),
            'types' => Promo::TYPES,
        ]);
    }

    public function create(Request $request): View
    {
        $venues = $this->ownedVenues($request);
        $courts = Lapangan::whereIn('venue_id', $venues->pluck('id'))
            ->orderBy('nama')
            ->get(['id', 'venue_id', 'nama', 'jenis']);

        return view('admin.promos.form', $this->layoutData($request) + [
            'promo' => new Promo([
                'type' => 'percentage',
                'status' => 'draft',
                'min_hours' => 1,
            ]),
            'venues' => $venues,
            'courts' => $courts,
            'types' => Promo::TYPES,
            'days' => self::DAYS,
            'isSuperadmin' => $this->isSuperadmin($request),
            'action' => route('admin.promos.store'),
            'method' => 'POST',
            'title' => 'Tambah Promo',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePromo($request);

        $promo = DB::transaction(function () use ($request, $data) {
            $promo = new Promo();
            $this->fillPromo($promo, $request, $data, true);
            $promo->save();
            $this->syncScopes($promo, $request, $data);

            return $promo;
        });

        if ($promo->status === 'active') {
            $this->notifyPromo($promo);
        }

        return redirect()
            ->route('admin.promos.show', $promo)
            ->with('success', 'Promo berhasil dibuat.');
    }

    public function show(Request $request, Promo $promo): View
    {
        $this->authorizePromo($request, $promo);
        $promo->load(['venue', 'venues', 'lapangans']);

        $usages = PromoUsage::with(['booking.user', 'booking.lapangan'])
            ->where('promo_id', $promo->id)
            ->latest()
            ->paginate(15);

        $summary = PromoUsage::where('promo_id', $promo->id)
            ->where('status', '!=', 'cancelled')
            ->selectRaw('COUNT(*) as total_usage, COALESCE(SUM(discount_amount),0) as total_discount, COALESCE(SUM(final_amount),0) as total_value')
            ->first();

        $stats = PromoStat::where('promo_id', $promo->id)
            ->orderByDesc('stat_date')
            ->take(14)
            ->get();

        return view('admin.promos.show', $this->layoutData($request) + [
            'promo' => $promo,
            'usages' => $usages,
            'summary' => $summary,
            'dailyStats' => $stats,
            'isSuperadmin' => $this->isSuperadmin($request),
        ]);
    }

    public function edit(Request $request, Promo $promo): View
    {
        $this->authorizePromo($request, $promo);
        $promo->load(['venues', 'lapangans']);

        $venues = $this->ownedVenues($request);
        $courts = Lapangan::whereIn('venue_id', $venues->pluck('id'))
            ->orderBy('nama')
            ->get(['id', 'venue_id', 'nama', 'jenis']);

        return view('admin.promos.form', $this->layoutData($request) + [
            'promo' => $promo,
            'venues' => $venues,
            'courts' => $courts,
            'types' => Promo::TYPES,
            'days' => self::DAYS,
            'isSuperadmin' => $this->isSuperadmin($request),
            'action' => route('admin.promos.update', $promo),
            'method' => 'PUT',
            'title' => 'Edit Promo',
        ]);
    }

    public function update(Request $request, Promo $promo): RedirectResponse
    {
        $this->authorizePromo($request, $promo);
        $data = $this->validatePromo($request, $promo);

        DB::transaction(function () use ($request, $promo, $data) {
            $this->fillPromo($promo, $request, $data, false);
            $promo->save();
            $this->syncScopes($promo, $request, $data);
        });

        if ($promo->status === 'active') {
            $this->notifyPromo($promo->fresh());
        }

        return redirect()
            ->route('admin.promos.show', $promo)
            ->with('success', 'Promo berhasil diperbarui.');
    }

    public function publish(Request $request, Promo $promo): RedirectResponse
    {
        $this->authorizePromo($request, $promo);

        if ($promo->end_date && $promo->end_date->endOfDay()->isPast()) {
            return back()->with('error', 'Promo sudah melewati tanggal berakhir. Perbarui periode terlebih dahulu.');
        }

        $promo->forceFill([
            'status' => 'active',
            'published_at' => $promo->published_at ?? now(),
        ])->save();

        $this->notifyPromo($promo->fresh());

        return back()->with('success', 'Promo dipublikasikan.');
    }

    public function activate(Request $request, Promo $promo): RedirectResponse
    {
        $this->authorizePromo($request, $promo);

        if ($promo->end_date && $promo->end_date->endOfDay()->isPast()) {
            return back()->with('error', 'Promo sudah berakhir. Perbarui periode terlebih dahulu.');
        }

        $promo->forceFill([
            'status' => 'active',
            'published_at' => $promo->published_at ?? now(),
        ])->save();

        return back()->with('success', 'Promo diaktifkan kembali.');
    }

    public function deactivate(Request $request, Promo $promo): RedirectResponse
    {
        $this->authorizePromo($request, $promo);
        $promo->forceFill(['status' => 'inactive'])->save();

        return back()->with('success', 'Promo dinonaktifkan.');
    }

    public function destroy(Request $request, Promo $promo): RedirectResponse
    {
        $this->authorizePromo($request, $promo);

        if (PromoUsage::where('promo_id', $promo->id)->exists()) {
            return back()->with('error', 'Promo sudah pernah digunakan pada transaksi. Nonaktifkan saja agar riwayat tetap aman.');
        }

        $promo->delete();

        return redirect()->route('admin.promos.index')->with('success', 'Promo dihapus.');
    }

    public function statistics(Request $request): View
    {
        $base = $this->scopedPromos($request);
        $promoIds = (clone $base)->select('promos.id');

        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();

        $usageQuery = PromoUsage::whereIn('promo_id', $promoIds)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$from, $to]);

        if ($request->filled('promo_id')) {
            $usageQuery->where('promo_id', (int) $request->query('promo_id'));
        }

        $summary = (clone $usageQuery)->selectRaw('COUNT(*) as usage_count, COALESCE(SUM(discount_amount),0) as discount_total, COALESCE(SUM(final_amount),0) as booking_value')->first();

        $statsQuery = PromoStat::whereIn('promo_id', $promoIds)
            ->whereBetween('stat_date', [$from->toDateString(), $to->toDateString()]);

        if ($request->filled('promo_id')) {
            $statsQuery->where('promo_id', (int) $request->query('promo_id'));
        }

        $viewStats = (clone $statsQuery)
            ->selectRaw('COALESCE(SUM(impressions),0) as impressions, COALESCE(SUM(detail_views),0) as detail_views, COALESCE(SUM(clicks),0) as clicks')
            ->first();

        $perPromo = PromoUsage::whereIn('promo_id', $promoIds)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('promo_id, COUNT(*) as usage_count, COALESCE(SUM(discount_amount),0) as discount_total, COALESCE(SUM(final_amount),0) as booking_value')
            ->groupBy('promo_id')
            ->with('promo')
            ->orderByDesc('usage_count')
            ->get();

        $promos = (clone $base)->orderBy('name')->get();

        $conversion = (int) ($viewStats->detail_views ?? 0) > 0
            ? round(((int) ($summary->usage_count ?? 0) / (int) $viewStats->detail_views) * 100, 1)
            : 0;

        return view('admin.promos.statistics', $this->layoutData($request) + [
            'promos' => $promos,
            'summary' => $summary,
            'viewStats' => $viewStats,
            'perPromo' => $perPromo,
            'conversion' => $conversion,
            'from' => $from,
            'to' => $to,
            'isSuperadmin' => $this->isSuperadmin($request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePromo(Request $request, ?Promo $promo = null): array
    {
        // Normalisasi input kosong agar tidak gagal "validation.string".
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'description' => is_string($request->input('description')) ? trim($request->input('description')) : $request->input('description'),
            'terms' => is_string($request->input('terms')) ? trim($request->input('terms')) : $request->input('terms'),
            'venue_id' => $request->filled('venue_id') ? $request->input('venue_id') : null,
            'quota' => $request->filled('quota') ? $request->input('quota') : null,
            'min_hours' => $request->filled('min_hours') ? $request->input('min_hours') : null,
            'min_transaction' => $request->filled('min_transaction') ? $request->input('min_transaction') : null,
            'max_discount' => $request->filled('max_discount') ? $request->input('max_discount') : null,
            'priority' => $request->filled('priority') ? $request->input('priority') : 0,
            'start_time' => $request->filled('start_time') ? $request->input('start_time') : null,
            'end_time' => $request->filled('end_time') ? $request->input('end_time') : null,
            'start_date' => $request->filled('start_date') ? $request->input('start_date') : null,
            'end_date' => $request->filled('end_date') ? $request->input('end_date') : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in(array_keys(Promo::TYPES))],
            'value' => ['required', 'integer', 'min:0', 'max:100000000'],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'is_global' => ['nullable', 'boolean'],
            'venue_ids' => ['nullable', 'array'],
            'venue_ids.*' => ['integer', 'exists:venues,id'],
            'lapangan_ids' => ['nullable', 'array'],
            'lapangan_ids.*' => ['integer', 'exists:lapangan,id'],
            'sports' => ['nullable', 'array'],
            'sports.*' => ['nullable', 'string', 'max:50'],
            'days' => ['nullable', 'array'],
            'days.*' => [Rule::in(self::DAYS)],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'min_hours' => ['nullable', 'integer', 'min:1', 'max:24'],
            'min_transaction' => ['nullable', 'integer', 'min:0'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'action' => ['nullable', Rule::in(['draft', 'publish'])],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_popup' => ['nullable', 'boolean'],
        ], [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus berupa angka.',
            'numeric' => ':attribute harus berupa angka.',
            'date' => 'Format :attribute tidak valid.',
            'date_format' => 'Format :attribute harus HH:MM.',
            'after_or_equal' => ':attribute harus sama atau setelah :date.',
            'max.file' => 'Ukuran :attribute maksimal 5 MB.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.numeric' => ':attribute terlalu besar.',
            'min.numeric' => ':attribute minimal :min.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => 'Format :attribute harus: :values.',
            'in' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'boolean' => ':attribute tidak valid.',
            'array' => ':attribute tidak valid.',
        ], [
            'name' => 'Nama promo',
            'description' => 'Deskripsi',
            'type' => 'Tipe promo',
            'value' => 'Nilai promo',
            'venue_id' => 'Venue',
            'venue_ids' => 'Venue peserta',
            'lapangan_ids' => 'Lapangan',
            'sports' => 'Cabang olahraga',
            'days' => 'Hari berlaku',
            'start_time' => 'Jam mulai',
            'end_time' => 'Jam selesai',
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Tanggal berakhir',
            'quota' => 'Kuota',
            'min_hours' => 'Minimal durasi',
            'min_transaction' => 'Minimal transaksi',
            'max_discount' => 'Maksimal diskon',
            'priority' => 'Prioritas',
            'terms' => 'Syarat & ketentuan',
            'action' => 'Aksi',
            'banner' => 'Banner promo',
        ]);

        $isSuper = $this->isSuperadmin($request);
        $isGlobal = $isSuper && $request->boolean('is_global');

        if (!$isSuper) {
            $ownVenueIds = $this->ownedVenueIds($request);
            $venueId = (int) ($data['venue_id'] ?? 0);
            if ($venueId <= 0 || !in_array($venueId, $ownVenueIds, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'venue_id' => 'Pilih venue milik Anda untuk promo ini.',
                ]);
            }
            $data['is_global'] = false;
            $data['venue_ids'] = [];
        } elseif ($isGlobal) {
            if (empty($data['venue_ids'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'venue_ids' => 'Pilih minimal satu venue untuk promo global.',
                ]);
            }
            $data['venue_id'] = null;
        } else {
            if (empty($data['venue_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'venue_id' => 'Pilih venue untuk promo ini.',
                ]);
            }
            $data['venue_ids'] = [];
        }

        if ($data['type'] === 'percentage' && ((int) $data['value'] < 1 || (int) $data['value'] > 100)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'value' => 'Diskon persentase harus antara 1 sampai 100.',
            ]);
        }

        if (in_array($data['type'], ['nominal', 'special_price', 'package'], true) && (int) $data['value'] < 1) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'value' => 'Nilai promo harus lebih dari 0.',
            ]);
        }

        if ($data['type'] === 'free_hour' && (int) $data['value'] < 1) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'value' => 'Jumlah jam gratis minimal 1.',
            ]);
        }

        $allowedVenueIds = $isSuper
            ? Venue::pluck('id')->map(fn ($id) => (int) $id)->all()
            : $this->ownedVenueIds($request);

        $lapanganIds = collect($data['lapangan_ids'] ?? [])->map(fn ($id) => (int) $id)->all();

        if ($lapanganIds !== []) {
            $validCourtIds = Lapangan::whereIn('id', $lapanganIds)
                ->whereIn('venue_id', $allowedVenueIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (count($validCourtIds) !== count($lapanganIds)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'lapangan_ids' => 'Ada lapangan yang bukan milik venue promo ini.',
                ]);
            }
        }

        return $data;
    }

    private function fillPromo(Promo $promo, Request $request, array $data, bool $creating): void
    {
        $promo->owner_admin_id = $request->session()->get('admin_user_id');
        $promo->venue_id = $data['venue_id'] ?? null;
        $promo->name = $data['name'];
        $promo->description = $data['description'] ?? null;
        $promo->type = $data['type'];
        $promo->value = (int) $data['value'];
        $promo->max_discount = $data['max_discount'] ?? null;
        $promo->min_transaction = $data['min_transaction'] ?? null;
        $promo->min_hours = $data['min_hours'] ?? null;
        $promo->days = array_values($data['days'] ?? []);
        $promo->sports = collect($data['sports'] ?? [])
            ->flatMap(fn ($sport) => explode(',', (string) $sport))
            ->map(fn ($sport) => trim($sport))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $promo->start_time = $data['start_time'] ?? null;
        $promo->end_time = $data['end_time'] ?? null;
        $promo->start_date = $data['start_date'] ?? null;
        $promo->end_date = $data['end_date'] ?? null;
        $promo->quota = $data['quota'] ?? null;
        $promo->priority = (int) ($data['priority'] ?? 0);
        $promo->terms = $data['terms'] ?? null;
        $promo->status = ($data['action'] ?? null) === 'publish' ? 'active' : ($creating ? 'draft' : $promo->status);
        $promo->is_popup = (bool) ($data['is_popup'] ?? false);

        if ($promo->status === 'active' && !$promo->published_at) {
            $promo->published_at = now();
        }

        if ($creating || blank($promo->slug)) {
            $promo->slug = $this->uniqueSlug($data['name'], $promo->id);
        }

        if ($request->hasFile('banner')) {
            $old = $promo->banner;
            $promo->banner = app(MediaStorage::class)->store($request->file('banner'), 'promos');

            if ($old && $promo->banner && $old !== $promo->banner) {
                app(MediaStorage::class)->delete($old);
            }
        } elseif ($request->boolean('remove_banner') && $promo->banner) {
            app(MediaStorage::class)->delete($promo->banner);
            $promo->banner = null;
        }
    }

    private function syncScopes(Promo $promo, Request $request, array $data): void
    {
        $venueIds = $promo->is_global ? array_map('intval', $data['venue_ids'] ?? []) : [];
        $promo->venues()->sync($venueIds);

        $lapanganIds = array_map('intval', $data['lapangan_ids'] ?? []);
        $promo->lapangans()->sync($lapanganIds);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'promo';
        $slug = $base;
        $counter = 2;

        while (Promo::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function notifyPromo(Promo $promo): void
    {
        try {
            app(PromoNotificationService::class)->notifyPublished($promo);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
