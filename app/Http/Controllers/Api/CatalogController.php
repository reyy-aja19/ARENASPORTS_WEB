<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\Lapangan;
use App\Models\Venue;
use App\Services\PromoService;
use Illuminate\Http\Request;

class CatalogController extends BaseApiController
{
    public function venues(Request $request)
    {
        $query = Venue::withCount([
            'lapangans' => fn ($q) => $q->where(function ($inner) {
                $inner->whereNull('operational_status')
                    ->orWhereIn('operational_status', ['Beroperasi', 'Perbaikan', 'Perawatan', 'Maintenance']);
            }),
        ])->where('status', 'Aktif');

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('company_name', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%")
                    ->orWhere('province', 'like', "%{$term}%");
            });
        }

        $venues = $query->latest()->get();

        $lat = is_numeric($request->query('lat')) ? (float) $request->query('lat') : null;
        $lng = is_numeric($request->query('lng')) ? (float) $request->query('lng') : null;

        $payload = $venues
            ->map(fn (Venue $venue) => $this->venuePayload($venue, $lat, $lng))
            ->when($lat !== null && $lng !== null, fn ($collection) => $collection
                ->sortBy(fn ($venue) => $venue['distance_km'] ?? INF)
                ->values())
            ->values();

        return $this->ok([
            'venues' => $payload,
            'total' => $payload->count(),
        ]);
    }

    public function venueDetail(Request $request, Venue $venue)
    {
        abort_unless($venue->status === 'Aktif', 404, 'Venue tidak ditemukan atau belum aktif.');

        $lat = is_numeric($request->query('lat')) ? (float) $request->query('lat') : null;
        $lng = is_numeric($request->query('lng')) ? (float) $request->query('lng') : null;

        $promos = app(PromoService::class)->promosForVenue($venue);

        return $this->ok([
            'venue' => $this->venuePayload($venue, $lat, $lng, true),
            'promos' => $promos->map(fn ($promo) => $this->promoPayload($promo))->values()->all(),
        ]);
    }

    public function courts(Request $request)
    {
        // Tampilkan lapangan yang bisa dibooking + yang sedang perbaikan (jangan disembunyikan di mobile).
        $query = Lapangan::with(['venue', 'priceRules'])
            ->where(function ($query) {
                $query->whereNull('venue_id')
                    ->orWhereHas('venue', fn ($v) => $v->where('status', 'Aktif'));
            })
            ->where(function ($q) {
                $q->whereNull('operational_status')
                    ->orWhereIn('operational_status', ['Beroperasi', 'Perbaikan', 'Perawatan', 'Maintenance']);
            });

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($term) {
                $sub->where('nama', 'like', "%{$term}%")
                    ->orWhere('lokasi', 'like', "%{$term}%")
                    ->orWhere('jenis', 'like', "%{$term}%");
            });
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->query('jenis'));
        }

        if ($request->filled('venue_id')) {
            $query->where('venue_id', (int) $request->query('venue_id'));
        }

        $lat = is_numeric($request->query('lat')) ? (float) $request->query('lat') : null;
        $lng = is_numeric($request->query('lng')) ? (float) $request->query('lng') : null;

        $courts = $query->latest()->get()
            ->map(fn (Lapangan $court) => $this->courtPayload($court, $lat, $lng))
            ->when($lat !== null && $lng !== null, fn ($collection) => $collection
                ->sortBy(fn ($court) => $court['distance_km'] ?? INF)
                ->values())
            ->values();

        return $this->ok([
            'courts' => $courts,
            'total' => $courts->count(),
        ]);
    }

    public function courtDetail(Request $request, Lapangan $lapangan)
    {
        $lapangan->loadMissing('venue');

        abort_unless(
            !$lapangan->venue_id || $lapangan->venue?->status === 'Aktif',
            404,
            'Lapangan tidak tersedia.'
        );

        $lat = is_numeric($request->query('lat')) ? (float) $request->query('lat') : null;
        $lng = is_numeric($request->query('lng')) ? (float) $request->query('lng') : null;

        return $this->ok([
            'court' => $this->courtPayload($lapangan, $lat, $lng, true),
        ]);
    }

    public function availability(Request $request, Lapangan $lapangan)
    {
        $lapangan->loadMissing(['venue', 'priceRules']);

        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $date = $data['date'];

        $bookings = Booking::with([
                'slots:id,booking_id,start_time,end_time',
                'payment:id,booking_id,status,method,expired_at,created_at',
            ])
            ->where('lapangan_id', $lapangan->id)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->orderBy('start_time')
            ->get(['id', 'start_time', 'end_time', 'hours', 'status']);

        $expiry = app(\App\Services\BookingExpiryService::class);
        $bookings = $bookings->filter(fn ($booking) => $expiry->isPendingBookingStillValid($booking))->values();

        $extensions = BookingExtension::with('payment:id,booking_extension_id,status,method,expired_at,created_at')
            ->where('status', 'Menunggu')
            ->whereHas('booking', function ($query) use ($lapangan, $date) {
                $query->where('lapangan_id', $lapangan->id)
                    ->whereDate('booking_date', $date)
                    ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
            })
            ->get(['id', 'previous_end_time', 'new_end_time', 'status']);

        $extensions = $extensions->filter(function ($ext) use ($expiry) {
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

        $booked = [];
        foreach ($bookings as $booking) {
            if ($booking->slots && $booking->slots->isNotEmpty()) {
                foreach ($booking->slots as $slot) {
                    $booked[] = [
                        'start_time' => substr((string) $slot->start_time, 0, 5),
                        'end_time' => substr((string) $slot->end_time, 0, 5),
                        'hours' => 1,
                        'status' => $booking->status,
                    ];
                }
            } else {
                $booked[] = [
                    'start_time' => substr((string) $booking->start_time, 0, 5),
                    'end_time' => substr((string) $booking->end_time, 0, 5),
                    'hours' => (int) $booking->hours,
                    'status' => $booking->status,
                ];
            }
        }

        foreach ($extensions as $extension) {
            $booked[] = [
                'start_time' => substr((string) $extension->previous_end_time, 0, 5),
                'end_time' => substr((string) $extension->new_end_time, 0, 5),
                'hours' => 0,
                'status' => 'Perpanjangan',
            ];
        }

        $bookingRanges = $booked;
        $scheduleBlocks = collect();

        if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
            $scheduleBlocks = \App\Models\VenueScheduleBlock::whereDate('block_date', $date)
                ->where(function ($q) use ($lapangan) {
                    $q->where('lapangan_id', $lapangan->id);
                    if ($lapangan->venue_id) {
                        $q->orWhere(function ($vq) use ($lapangan) {
                            $vq->where('venue_id', $lapangan->venue_id)->whereNull('lapangan_id');
                        });
                    }
                })
                ->get(['start_time', 'end_time']);

            foreach ($scheduleBlocks as $block) {
                $booked[] = [
                    'start_time' => substr((string) $block->start_time, 0, 5),
                    'end_time' => substr((string) $block->end_time, 0, 5),
                    'hours' => 0,
                    'status' => 'Diblokir',
                ];
            }
        }

        $opening = $lapangan->venue?->opening_time
            ? substr((string) $lapangan->venue->opening_time, 0, 5)
            : '07:00';
        $closing = $lapangan->venue?->closing_time
            ? substr((string) $lapangan->venue->closing_time, 0, 5)
            : '23:00';
        $pricing = app(\App\Services\CourtPricingService::class);
        $slots = [];

        $cursor = strtotime('today '.$opening);
        $closingTimestamp = strtotime('today '.$closing);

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

            $isBooked = false;
            foreach ($bookingRanges as $range) {
                $rangeEndCmp = ($range['end_time'] ?? '') === '00:00' ? '24:00' : ($range['end_time'] ?? '');
                if (($range['start_time'] ?? '') < $slotEndCmp && $rangeEndCmp > $slotStart) {
                    $isBooked = true;
                    break;
                }
            }

            $isBlocked = false;
            foreach ($scheduleBlocks as $block) {
                $blockStart = substr((string) $block->start_time, 0, 5);
                $blockEnd = substr((string) $block->end_time, 0, 5);
                $blockEndCmp = $blockEnd === '00:00' ? '24:00' : $blockEnd;
                if ($blockStart < $slotEndCmp && $blockEndCmp > $slotStart) {
                    $isBlocked = true;
                    break;
                }
            }

            $slotStartMin = ((int) substr($slotStart, 0, 2)) * 60 + (int) substr($slotStart, 3, 2);
            $isPast = ($date === $todayWib) && ($slotStartMin <= $nowMinutesWib);

            $slots[] = [
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'available' => ! $isBooked && ! $isBlocked && ! $isPast,
                // Pertahankan booked=true untuk blokir agar aplikasi mobile lama tetap menonaktifkan slot.
                'booked' => $isBooked || $isBlocked,
                'is_booked' => $isBooked,
                'blocked' => $isBlocked,
                'is_past' => $isPast,
                'price' => $pricing->quote($lapangan, $date, $slotStart, 1)['total'],
            ];

            $cursor += 3600;
        }

        return $this->ok([
            'date' => $date,
            'opening' => $opening,
            'closing' => $closing,
            'operational_status' => $lapangan->operational_status ?: 'Beroperasi',
            'is_operating_day' => $pricing->isOperatingDay($lapangan->venue, $date),
            'booked' => $booked,
            'blocked_slots' => $scheduleBlocks->map(fn ($block) => [
                'start_time' => substr((string) $block->start_time, 0, 5),
                'end_time' => substr((string) $block->end_time, 0, 5),
            ])->values()->all(),
            'slots' => $slots,
            'price' => $pricing->minimumPrice($lapangan),
            'promos' => app(PromoService::class)->promosForCourt($lapangan)
                ->map(fn ($promo) => $this->promoPayload($promo))
                ->values()
                ->all(),
            'promo_quote' => $this->promoQuotePayload($request, $lapangan, $date),
        ]);
    }

    private function promoQuotePayload(Request $request, Lapangan $lapangan, string $date): ?array
    {
        $rawSlots = $request->query('selected_slots', []);
        if (!is_array($rawSlots)) $rawSlots = [$rawSlots];
        $slotStarts = collect($rawSlots)
            ->filter()
            ->map(fn ($slot) => substr((string) $slot, 0, 5))
            ->unique()
            ->sort()
            ->values();

        if ($slotStarts->isEmpty() && $request->filled('start_time')) {
            $service = app(PromoService::class);
            $cursor = substr((string) $request->query('start_time'), 0, 5);
            $hours = max(1, (int) $request->query('hours', 1));

            for ($i = 0; $i < $hours; $i++) {
                $slotStarts->push($cursor);
                $cursor = $service->addHour($cursor);
            }

            $slotStarts = $slotStarts->unique()->sort()->values();
        }

        if ($slotStarts->isEmpty()) {
            return null;
        }

        $promoInput = $request->query('promo_id');
        $explicitPromoId = null;
        $autoBest = false;
        if ($promoInput === 'auto') {
            $autoBest = true;
        } elseif ($promoInput !== null && $promoInput !== '') {
            $explicitPromoId = is_numeric($promoInput) ? (int) $promoInput : null;
        }

        // Default: jangan auto-terapkan promo hanya karena slot dipilih.
        // Promo hanya diterapkan bila user memilih promo eksplisit (atau mode auto yang memang diminta).
        $quote = app(PromoService::class)->quote(
            $lapangan,
            $date,
            $slotStarts->all(),
            $explicitPromoId
        );

        if (!$autoBest && $explicitPromoId === null) {
            $quote['original_total'] = $quote['base_total'];
            $quote['discount'] = 0;
            $quote['total'] = $quote['base_total'];
            $quote['bonus_hours'] = 0;
            $quote['bonus_slots'] = [];
            $quote['promo'] = null;
            $quote['promo_id'] = null;
            $quote['label'] = null;
        }

        return [
            'base_total' => (int) $quote['base_total'],
            'original_total' => (int) $quote['original_total'],
            'discount' => (int) $quote['discount'],
            'total' => (int) $quote['total'],
            'bonus_hours' => (int) $quote['bonus_hours'],
            'bonus_slots' => $quote['bonus_slots'],
            'promo_id' => $quote['promo_id'] ? (int) $quote['promo_id'] : null,
            'label' => $quote['label'],
            'candidates' => collect($quote['candidates'])->map(fn ($candidate) => [
                'promo_id' => (int) $candidate['promo_id'],
                'name' => $candidate['promo']->name,
                'type' => $candidate['promo']->type,
                'type_label' => $candidate['promo']->type_label,
                'value_label' => $candidate['promo']->value_label,
                'discount' => (int) $candidate['discount'],
                'total' => (int) $candidate['total'],
                'bonus_hours' => (int) $candidate['bonus_hours'],
                'label' => $candidate['label'],
            ])->values()->all(),
        ];
    }
}
