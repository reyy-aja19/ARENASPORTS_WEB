<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\Lapangan;
use App\Models\Promo;
use App\Models\PromoStat;
use App\Models\PromoUsage;
use App\Models\Venue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu sumber perhitungan promo untuk web, admin, dan API mobile.
 *
 * Harga selalu dihitung backend. Frontend hanya menampilkan hasil quote.
 */
class PromoService
{
    public function __construct(private CourtPricingService $pricing)
    {
    }

    public function publicActiveQuery()
    {
        return Promo::query()
            ->active()
            ->with(['venue', 'venues'])
            ->orderByDesc('priority')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * Promo aktif yang berlaku untuk sebuah venue (termasuk promo global).
     */
    public function promosForVenue(int|Venue|null $venue): Collection
    {
        $venueId = $venue instanceof Venue ? (int) $venue->id : (int) $venue;

        if ($venueId <= 0) {
            return collect();
        }

        return $this->promoScopeQuery($venueId)
            ->active()
            ->with(['venue', 'venues'])
            ->orderByDesc('priority')
            ->orderBy('end_date')
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * Ringkasan promo aktif untuk banyak venue sekaligus (dipakai card & banner).
     * Menghindari query berulang dan memastikan satu promo hanya muncul sekali.
     *
     * @param  array<int, int|string>  $venueIds
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function promoSummariesForVenues(array $venueIds): Collection
    {
        $venueIds = collect($venueIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($venueIds === []) {
            return collect();
        }

        $promos = Promo::query()
            ->active()
            ->where(function ($query) use ($venueIds) {
                $query->whereIn('venue_id', $venueIds)
                    ->orWhere(function ($global) use ($venueIds) {
                        $global->whereNull('venue_id')
                            ->whereHas('venues', fn ($q) => $q->whereIn('venues.id', $venueIds));
                    });
            })
            ->with(['venues:id'])
            ->orderByDesc('priority')
            ->orderBy('end_date')
            ->get()
            ->unique('id');

        $summaries = [];

        foreach ($promos as $promo) {
            $targetVenueIds = $promo->venue_id
                ? [(int) $promo->venue_id]
                : $promo->venues->pluck('id')->map(fn ($id) => (int) $id)->all();

            foreach ($targetVenueIds as $venueId) {
                if (! in_array($venueId, $venueIds, true) || isset($summaries[$venueId])) {
                    continue;
                }

                $summaries[$venueId] = [
                    'id' => (int) $promo->id,
                    'name' => $promo->name,
                    'label' => $promo->value_label,
                    'type' => $promo->type,
                    'value' => (int) $promo->value,
                    'max_discount' => $promo->max_discount !== null ? (int) $promo->max_discount : null,
                    'min_transaction' => $promo->min_transaction !== null ? (int) $promo->min_transaction : null,
                    'end_date' => $promo->end_date?->toDateString(),
                    'is_global' => $promo->venue_id === null,
                    'venue_id' => $venueId,
                ];
            }
        }

        return collect($summaries);
    }

    /**
     * Promo aktif untuk banner halaman Cari Venue.
     */
    public function activeBanners(int $limit = 8): Collection
    {
        return $this->publicActiveQuery()
            ->limit(max(1, $limit))
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * Promo aktif untuk sebuah lapangan (scope lapangan + venue + global).
     */
    public function promosForCourt(Lapangan $court): Collection
    {
        $court->loadMissing('venue');

        if (!$court->venue_id) {
            return collect();
        }

        return $this->promoScopeQuery((int) $court->venue_id)
            ->active()
            ->where(function ($query) use ($court) {
                $query->whereDoesntHave('lapangans')
                    ->orWhereHas('lapangans', fn ($q) => $q->where('lapangan.id', $court->id));
            })
            ->with(['venue', 'venues'])
            ->orderByDesc('priority')
            ->orderBy('end_date')
            ->get()
            ->unique('id')
            ->filter(fn (Promo $promo) => $this->matchesSport($promo, $court))
            ->values();
    }

    private function promoScopeQuery(int $venueId)
    {
        return Promo::query()->where(function ($query) use ($venueId) {
            $query->where('venue_id', $venueId)
                ->orWhere(function ($global) use ($venueId) {
                    $global->whereNull('venue_id')
                        ->whereHas('venues', fn ($q) => $q->where('venues.id', $venueId));
                });
        });
    }

    /**
     * Hitung quote promo untuk kombinasi lapangan, tanggal, dan slot terpilih.
     *
     * @param  array<int, string>  $slotStarts  jam mulai slot terpilih (H:i)
     * @return array<string, mixed>
     */
    public function quote(Lapangan $court, string $date, array $slotStarts, ?int $promoId = null): array
    {
        $court->loadMissing(['venue', 'priceRules']);

        $slotStarts = collect($slotStarts)
            ->filter()
            ->map(fn ($slot) => substr((string) $slot, 0, 5))
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($slotStarts === []) {
            return $this->emptyQuote();
        }

        $paidSlots = [];
        $baseTotal = 0;

        foreach ($slotStarts as $start) {
            $end = $this->addHour($start);
            $price = (int) ($this->pricing->quote($court, $date, $start, 1)['items'][0]['price'] ?? $court->harga);
            $paidSlots[] = [
                'start_time' => $start,
                'end_time' => $end,
                'price' => $price,
            ];
            $baseTotal += $price;
        }

        $firstStart = $paidSlots[0]['start_time'];
        $lastEnd = collect($paidSlots)->pluck('end_time')->sort()->last();
        $hours = count($paidSlots);

        $candidates = $this->promosForCourt($court)
            ->map(fn (Promo $promo) => $this->evaluate($promo, $court, $date, $paidSlots, $baseTotal, $hours, $firstStart, $lastEnd))
            ->filter()
            ->values()
            ->sort(function (array $a, array $b) {
                // Promo venue selalu diprioritaskan di atas promo global.
                if ($a['is_global'] !== $b['is_global']) {
                    return $a['is_global'] ? 1 : -1;
                }

                if ($a['discount'] !== $b['discount']) {
                    return $b['discount'] <=> $a['discount'];
                }

                if ($a['priority'] !== $b['priority']) {
                    return $b['priority'] <=> $a['priority'];
                }

                return ($a['end_date'] ?? PHP_INT_MAX) <=> ($b['end_date'] ?? PHP_INT_MAX);
            })
            ->values();

        $selected = null;

        if ($promoId !== null && $promoId > 0) {
            $selected = $candidates->firstWhere('promo_id', (int) $promoId);
        } else {
            $selected = $candidates->first();
        }

        return [
            'slots' => $paidSlots,
            'base_total' => $baseTotal,
            'original_total' => $selected['original_total'] ?? $baseTotal,
            'discount' => $selected['discount'] ?? 0,
            'total' => $selected['total'] ?? $baseTotal,
            'bonus_hours' => $selected['bonus_hours'] ?? 0,
            'bonus_slots' => $selected['bonus_slots'] ?? [],
            'promo' => $selected['promo'] ?? null,
            'promo_id' => $selected['promo_id'] ?? null,
            'label' => $selected['label'] ?? null,
            'candidates' => $candidates,
        ];
    }

    private function emptyQuote(): array
    {
        return [
            'slots' => [],
            'base_total' => 0,
            'original_total' => 0,
            'discount' => 0,
            'total' => 0,
            'bonus_hours' => 0,
            'bonus_slots' => [],
            'promo' => null,
            'promo_id' => null,
            'label' => null,
            'candidates' => collect(),
        ];
    }

    /**
     * @param  array<int, array{start_time: string, end_time: string, price: int}>  $paidSlots
     * @return array<string, mixed>|null
     */
    private function evaluate(
        Promo $promo,
        Lapangan $court,
        string $date,
        array $paidSlots,
        int $baseTotal,
        int $hours,
        string $firstStart,
        string $lastEnd
    ): ?array {
        if (!$promo->isActiveNow()) {
            return null;
        }

        $day = Carbon::parse($date);
        $dayName = $day->locale('id')->dayName;
        $days = is_array($promo->days) ? array_values(array_filter($promo->days)) : [];

        if ($days !== [] && !in_array($dayName, $days, true)) {
            return null;
        }

        if (!$this->pricing->isOperatingDay($court->venue, $date)) {
            return null;
        }

        if (!$this->timeWindowCovers($promo, $date, $firstStart, $lastEnd)) {
            return null;
        }

        if ($promo->min_hours !== null && $hours < (int) $promo->min_hours) {
            return null;
        }

        if ($promo->min_transaction !== null && $baseTotal < (int) $promo->min_transaction) {
            return null;
        }

        if (!$this->matchesSport($promo, $court)) {
            return null;
        }

        $discount = 0;
        $originalTotal = $baseTotal;
        $bonusHours = 0;
        $bonusSlots = [];

        switch ($promo->type) {
            case 'percentage':
                $percent = max(1, min(100, (int) $promo->value));
                $discount = (int) floor($baseTotal * $percent / 100);
                break;

            case 'nominal':
                $discount = (int) $promo->value;
                break;

            case 'special_price':
                if ((int) $promo->value <= 0) {
                    return null;
                }
                $discount = collect($paidSlots)
                    ->sum(fn (array $slot) => max(0, (int) $slot['price'] - (int) $promo->value));
                break;

            case 'package':
                if ((int) $promo->value <= 0) {
                    return null;
                }
                $minimum = max(1, (int) ($promo->min_hours ?? 1));
                if ($hours < $minimum) {
                    return null;
                }
                $discount = max(0, $baseTotal - (int) $promo->value);
                break;

            case 'free_hour':
                $bonusHours = max(1, (int) $promo->value);
                $cursor = $lastEnd;
                $bonusPrice = 0;

                for ($i = 0; $i < $bonusHours; $i++) {
                    $bonusEnd = $this->addHour($cursor);

                    // Jangan melewati tengah malam (menghindari ambiguitas jadwal).
                    if ($this->toMinutes($bonusEnd) <= $this->toMinutes($cursor)) {
                        return null;
                    }

                    if (!$this->isSlotAvailable($court, $date, $cursor, $bonusEnd)) {
                        return null;
                    }

                    $price = (int) ($this->pricing->quote($court, $date, $cursor, 1)['items'][0]['price'] ?? $court->harga);

                    $bonusSlots[] = [
                        'start_time' => $cursor,
                        'end_time' => $bonusEnd,
                        'price' => 0,
                    ];

                    $bonusPrice += $price;
                    $cursor = $bonusEnd;
                }

                $originalTotal = $baseTotal + $bonusPrice;
                $discount = $bonusPrice;
                break;

            default:
                return null;
        }

        if ($promo->max_discount !== null) {
            $discount = min($discount, (int) $promo->max_discount);
        }

        if ($promo->type !== 'free_hour') {
            $discount = max(0, min($discount, $baseTotal));
        }

        $finalTotal = max(0, $originalTotal - $discount);

        if ($discount <= 0) {
            return null;
        }

        return [
            'promo' => $promo,
            'promo_id' => (int) $promo->id,
            'is_global' => $promo->is_global,
            'priority' => (int) $promo->priority,
            'end_date' => $promo->end_date?->timestamp,
            'original_total' => $originalTotal,
            'discount' => $discount,
            'total' => $finalTotal,
            'bonus_hours' => $bonusHours,
            'bonus_slots' => $bonusSlots,
            'label' => $this->benefitLabel($promo, $discount, $bonusHours),
        ];
    }

    private function benefitLabel(Promo $promo, int $discount, int $bonusHours): string
    {
        if ($promo->type === 'free_hour') {
            return 'Gratis ' . $bonusHours . ' jam bermain';
        }

        return $promo->value_label . ' (' . $promo->name . ')';
    }

    private function matchesSport(Promo $promo, Lapangan $court): bool
    {
        $sports = is_array($promo->sports) ? array_values(array_filter($promo->sports)) : [];

        if ($sports === []) {
            return true;
        }

        foreach ($sports as $sport) {
            if (strcasecmp(trim((string) $sport), trim((string) $court->jenis)) === 0) {
                return true;
            }
        }

        return false;
    }

    private function timeWindowCovers(Promo $promo, string $date, string $firstStart, string $lastEnd): bool
    {
        if (!$promo->start_time && !$promo->end_time) {
            return true;
        }

        $start = $this->toMinutes($promo->start_time);
        $end = $this->toMinutes($promo->end_time);

        if ($end <= $start) {
            $end += 24 * 60;
        }

        $slotStart = $this->toMinutes($firstStart);
        $slotEnd = $this->toMinutes($lastEnd);

        if ($end > 24 * 60 && $slotStart < $start) {
            $slotStart += 24 * 60;
            $slotEnd += 24 * 60;
        }

        return $slotStart >= $start && $slotEnd <= $end;
    }

    /**
     * Cek apakah satu slot tersedia (booking lain + perpanjangan menunggu).
     */
    public function isSlotAvailable(Lapangan $court, string $date, string $startTime, string $endTime): bool
    {
        if (!$this->pricing->withinOperatingHours($court->venue, $startTime, 1)) {
            return false;
        }

        $start = $this->toMinutes($startTime);
        $end = $this->toMinutes($endTime);
        if ($end <= $start) {
            $end += 24 * 60;
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
            $blocked = \App\Models\VenueScheduleBlock::whereDate('block_date', $date)
                ->where(function ($q) use ($court) {
                    $q->where('lapangan_id', $court->id);
                    if ($court->venue_id) {
                        $q->orWhere(function ($vq) use ($court) {
                            $vq->where('venue_id', $court->venue_id)->whereNull('lapangan_id');
                        });
                    }
                })
                ->get(['start_time', 'end_time']);

            foreach ($blocked as $block) {
                $rangeStart = $this->toMinutes($block->start_time);
                $rangeEnd = $this->toMinutes($block->end_time);
                if ($rangeEnd <= $rangeStart) {
                    $rangeEnd += 24 * 60;
                }
                if ($rangeStart < $end && $rangeEnd > $start) {
                    return false;
                }
            }
        }

        $bookings = Booking::with('slots')
            ->where('lapangan_id', $court->id)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas', 'Dikonfirmasi'])
            ->get(['id', 'start_time', 'end_time', 'status']);

        foreach ($bookings as $booking) {
            $ranges = [];

            if ($booking->slots && $booking->slots->isNotEmpty()) {
                foreach ($booking->slots as $slot) {
                    $ranges[] = [$slot->start_time, $slot->end_time];
                }
            } else {
                $ranges[] = [$booking->start_time, $booking->end_time];
            }

            foreach ($ranges as [$rangeStart, $rangeEnd]) {
                $rangeStart = $this->toMinutes($rangeStart);
                $rangeEnd = $this->toMinutes($rangeEnd);
                if ($rangeEnd <= $rangeStart) {
                    $rangeEnd += 24 * 60;
                }

                if ($rangeStart < $end && $rangeEnd > $start) {
                    return false;
                }
            }
        }

        $extensions = BookingExtension::where('status', 'Menunggu')
            ->whereHas('booking', function ($query) use ($court, $date) {
                $query->where('lapangan_id', $court->id)
                    ->whereDate('booking_date', $date)
                    ->whereIn('status', ['Menunggu', 'DP', 'Lunas', 'Dikonfirmasi']);
            })
            ->get(['previous_end_time', 'new_end_time']);

        foreach ($extensions as $extension) {
            $rangeStart = $this->toMinutes($extension->previous_end_time);
            $rangeEnd = $this->toMinutes($extension->new_end_time);
            if ($rangeEnd <= $rangeStart) {
                $rangeEnd += 24 * 60;
            }

            if ($rangeStart < $end && $rangeEnd > $start) {
                return false;
            }
        }

        return true;
    }

    /**
     * Reservasi kuota promo + simpan snapshot ke booking.
     * Harus dipanggil di dalam transaksi booking.
     *
     * @param  array<string, mixed>  $quote
     */
    public function reserve(Promo $promo, Booking $booking, array $quote): PromoUsage
    {
        return DB::transaction(function () use ($promo, $booking, $quote) {
            $locked = Promo::whereKey($promo->id)->lockForUpdate()->first();

            if (!$locked || !$locked->isActiveNow()) {
                throw ValidationException::withMessages([
                    'promo_id' => 'Promo tidak lagi aktif.',
                ]);
            }

            if ($locked->quota !== null && (int) $locked->used_count >= (int) $locked->quota) {
                throw ValidationException::withMessages([
                    'promo_id' => 'Kuota promo sudah habis.',
                ]);
            }

            if (PromoUsage::where('booking_id', $booking->id)->exists()) {
                throw ValidationException::withMessages([
                    'promo_id' => 'Promo sudah tercatat untuk booking ini.',
                ]);
            }

            $locked->increment('used_count');

            $usage = PromoUsage::create([
                'promo_id' => $locked->id,
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'venue_id' => $booking->lapangan?->venue_id,
                'lapangan_id' => $booking->lapangan_id,
                'status' => 'reserved',
                'original_amount' => (int) ($quote['original_total'] ?? $booking->total_price),
                'discount_amount' => (int) ($quote['discount'] ?? 0),
                'final_amount' => (int) ($quote['total'] ?? $booking->total_price),
                'bonus_hours' => (int) ($quote['bonus_hours'] ?? 0),
                'applied_at' => now(),
            ]);

            $booking->forceFill([
                'promo_id' => $locked->id,
                'original_price' => (int) ($quote['original_total'] ?? $booking->total_price),
                'discount_amount' => (int) ($quote['discount'] ?? 0),
                'bonus_hours' => (int) ($quote['bonus_hours'] ?? 0),
                'promo_snapshot' => $this->snapshot($locked, $quote),
            ])->save();

            return $usage;
        });
    }

    /**
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    public function snapshot(Promo $promo, array $quote): array
    {
        return [
            'id' => (int) $promo->id,
            'name' => $promo->name,
            'type' => $promo->type,
            'type_label' => $promo->type_label,
            'value' => (int) $promo->value,
            'value_label' => $promo->value_label,
            'discount' => (int) ($quote['discount'] ?? 0),
            'original_total' => (int) ($quote['original_total'] ?? 0),
            'final_total' => (int) ($quote['total'] ?? 0),
            'bonus_hours' => (int) ($quote['bonus_hours'] ?? 0),
            'label' => $quote['label'] ?? $promo->value_label,
        ];
    }

    /**
     * Kembalikan kuota ketika booking dibatalkan/kedaluwarsa. Idempotent.
     */
    public function releaseForBooking(?Booking $booking): void
    {
        if (!$booking || !$booking->exists) {
            return;
        }

        DB::transaction(function () use ($booking) {
            $usage = PromoUsage::where('booking_id', $booking->id)->lockForUpdate()->first();

            if (!$usage || $usage->status === 'cancelled') {
                return;
            }

            $usage->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            Promo::whereKey($usage->promo_id)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        });
    }

    /**
     * Catat statistik tayangan/kunjungan, dibatasi sekali per pengguna/sesi per hari.
     */
    public function recordStat(Promo $promo, string $column): void
    {
        if (!in_array($column, ['impressions', 'detail_views', 'clicks'], true)) {
            return;
        }

        $viewer = auth()->id() ?: (session()->getId() ?: 'guest');
        $cacheKey = 'promo-stat:' . $column . ':' . $promo->id . ':' . $viewer . ':' . today()->toDateString();

        if (!Cache::add($cacheKey, 1, now()->endOfDay())) {
            return;
        }

        $stat = PromoStat::firstOrCreate([
            'promo_id' => $promo->id,
            'stat_date' => today()->toDateString(),
        ]);

        $stat->increment($column);
    }

    public function addHour(string $time): string
    {
        $minutes = ($this->toMinutes($time) + 60) % (24 * 60);

        return str_pad((string) intdiv($minutes, 60), 2, '0', STR_PAD_LEFT)
            . ':'
            . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
    }

    public function recommendedVenues(int $limit = 4): Collection
    {
        $limit = max(1, min(12, $limit));

        $venues = \App\Models\Venue::query()
            ->where('status', 'Aktif')
            ->withCount([
                'lapangans as operational_courts_count' => fn ($q) => $q->operational(),
            ])
            ->withMin(['lapangans as min_price' => fn ($q) => $q->operational()], 'harga')
            ->get();

        if ($venues->isEmpty()) {
            return collect();
        }

        $venueIds = $venues->pluck('id')->all();
        $promoSummaries = $this->promoSummariesForVenues($venueIds);

        $ratingRows = \App\Models\Review::query()
            ->selectRaw('lapangan.venue_id, AVG(reviews.rating) as avg_rating, COUNT(reviews.id) as review_count')
            ->join('lapangan', 'lapangan.id', '=', 'reviews.lapangan_id')
            ->whereIn('lapangan.venue_id', $venueIds)
            ->where('reviews.is_visible', true)
            ->groupBy('lapangan.venue_id')
            ->get()
            ->keyBy('venue_id');

        $popularity = \App\Models\Booking::query()
            ->selectRaw('lapangan.venue_id, COUNT(bookings.id) as bookings_count')
            ->join('lapangan', 'lapangan.id', '=', 'bookings.lapangan_id')
            ->whereIn('lapangan.venue_id', $venueIds)
            ->whereIn(DB::raw('LOWER(bookings.status)'), ['lunas', 'paid', 'settlement', 'success', 'capture'])
            ->groupBy('lapangan.venue_id')
            ->pluck('bookings_count', 'venue_id');

        $ranked = $venues->map(function ($venue) use ($promoSummaries, $popularity, $ratingRows) {
            $promo = $promoSummaries->get($venue->id);
            $rating = $ratingRows->get($venue->id);
            $avgRating = $rating ? round((float) $rating->avg_rating, 1) : null;
            $reviewCount = $rating ? (int) $rating->review_count : 0;
            $bookingsCount = (int) ($popularity[$venue->id] ?? 0);

            $venue->setAttribute('promo_summary', $promo);
            $venue->setAttribute('has_active_promo', (bool) $promo);
            $venue->setAttribute('avg_rating', $avgRating);
            $venue->setAttribute('avg_rating_value', (float) ($avgRating ?? 0));
            $venue->setAttribute('review_count', $reviewCount);
            $venue->setAttribute('visible_reviews_count', $reviewCount);
            $venue->setAttribute('bookings_count', $bookingsCount);
            $venue->setAttribute('lapangans_count', $venue->lapangans_count ?? $venue->operational_courts_count ?? 0);
            $venue->setAttribute('recommendation_score',
                ((bool) $promo ? 1000 : 0)
                + (((float) ($avgRating ?? 0)) * 20)
                + min($reviewCount, 50) * 2
                + min($bookingsCount, 100)
            );
            return $venue;
        })->sort(function ($a, $b) {
            return [$b->recommendation_score, $b->avg_rating_value, $b->bookings_count, $b->id]
                <=> [$a->recommendation_score, $a->avg_rating_value, $a->bookings_count, $a->id];
        })->values();

        return $ranked->take($limit)->values();
    }

    public function toMinutes($value): int
    {
        if ($value instanceof \DateTimeInterface) {
            return ((int) $value->format('H')) * 60 + (int) $value->format('i');
        }

        $parts = explode(':', (string) $value);

        return ((int) ($parts[0] ?? 0)) * 60 + ((int) ($parts[1] ?? 0));
    }
}
