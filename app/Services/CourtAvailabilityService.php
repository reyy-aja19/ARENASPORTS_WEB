<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\Lapangan;
use App\Models\Venue;
use App\Models\VenueScheduleBlock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CourtAvailabilityService
{
    public function __construct(
        private BookingExpiryService $expiry,
        private CourtPricingService $pricing
    ) {
    }

    public function todayWib(): string
    {
        return now('Asia/Jakarta')->toDateString();
    }

    public function nowMinutesWib(): int
    {
        $now = now('Asia/Jakarta');
        return ((int) $now->format('H')) * 60 + (int) $now->format('i');
    }

    public function isPastSlot(string $date, string $startTime): bool
    {
        if ($date !== $this->todayWib()) {
            return false;
        }

        $start = substr((string) $startTime, 0, 5);
        $minutes = ((int) substr($start, 0, 2)) * 60 + (int) substr($start, 3, 2);

        return $minutes <= $this->nowMinutesWib();
    }

    public function validBookingsForCourtDate(int $lapanganId, string $date): Collection
    {
        $bookings = Booking::with([
                'slots:id,booking_id,start_time,end_time',
                'payment:id,booking_id,status,method,expired_at,created_at',
            ])
            ->where('lapangan_id', $lapanganId)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->get(['id', 'start_time', 'end_time', 'hours', 'status']);

        return $bookings
            ->filter(fn (Booking $booking) => $this->expiry->isPendingBookingStillValid($booking))
            ->values();
    }

    public function scheduleBlocksForCourtDate(Lapangan $lapangan, string $date): Collection
    {
        if (! Schema::hasTable('venue_schedule_blocks')) {
            return collect();
        }

        $venueId = $lapangan->venue_id ?: $lapangan->venue?->id;

        return VenueScheduleBlock::whereDate('block_date', $date)
            ->where(function ($q) use ($lapangan, $venueId) {
                $q->where('lapangan_id', $lapangan->id);
                if ($venueId) {
                    $q->orWhere(function ($vq) use ($venueId) {
                        $vq->where('venue_id', $venueId)->whereNull('lapangan_id');
                    });
                }
            })
            ->get(['start_time', 'end_time']);
    }

    public function pendingExtensionIntervalsForCourtDate(Lapangan $lapangan, string $date): array
    {
        $extensions = BookingExtension::with('payment:id,booking_extension_id,status,method,expired_at,created_at')
            ->where('status', 'Menunggu')
            ->whereHas('booking', function ($query) use ($lapangan, $date) {
                $query->where('lapangan_id', $lapangan->id)
                    ->whereDate('booking_date', $date)
                    ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
            })
            ->get(['id', 'previous_end_time', 'new_end_time', 'status']);

        return $extensions
            ->filter(function ($ext) {
                $payment = $ext->payment;
                if (! $payment) {
                    return true;
                }
                $payStatus = strtolower((string) $payment->status);
                if (in_array($payStatus, $this->expiry->paidStatuses(), true)) {
                    return true;
                }
                if (! in_array($payStatus, $this->expiry->pendingStatuses(), true)) {
                    return false;
                }
                return ! $this->expiry->isPendingPaymentExpired($payment);
            })
            ->map(fn ($ext) => [
                'start_time' => substr((string) $ext->previous_end_time, 0, 5),
                'end_time' => substr((string) $ext->new_end_time, 0, 5),
                'status' => 'Perpanjangan',
            ])
            ->values()
            ->all();
    }

    public function bookingIntervals(Collection $validBookings): array
    {
        $intervals = [];

        foreach ($validBookings as $booking) {
            if ($booking->slots && $booking->slots->isNotEmpty()) {
                foreach ($booking->slots as $slot) {
                    $intervals[] = [
                        'start_time' => substr((string) $slot->start_time, 0, 5),
                        'end_time' => substr((string) $slot->end_time, 0, 5),
                        'status' => $booking->status,
                    ];
                }
            } else {
                $intervals[] = [
                    'start_time' => substr((string) $booking->start_time, 0, 5),
                    'end_time' => substr((string) $booking->end_time, 0, 5),
                    'status' => $booking->status,
                ];
            }
        }

        return $intervals;
    }

    public function intervalsOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        $aStart = substr($startA, 0, 5);
        $aEnd = substr($endA, 0, 5);
        $bStart = substr($startB, 0, 5);
        $bEnd = substr($endB, 0, 5);

        // Perlakukan 00:00 sebagai akhir hari agar slot 23:00-00:00 dihitung benar.
        $aEnd = $aEnd === '00:00' ? '24:00' : $aEnd;
        $bEnd = $bEnd === '00:00' ? '24:00' : $bEnd;

        return $aStart < $bEnd && $aEnd > $bStart;
    }

    public function isSlotBlocked(string $start, string $end, array $bookedIntervals, Collection $blocks): bool
    {
        foreach ($bookedIntervals as $interval) {
            if ($this->intervalsOverlap($start, $end, $interval['start_time'], $interval['end_time'])) {
                return true;
            }
        }

        foreach ($blocks as $block) {
            $bs = substr((string) $block->start_time, 0, 5);
            $be = substr((string) $block->end_time, 0, 5);
            if ($this->intervalsOverlap($start, $end, $bs, $be)) {
                return true;
            }
        }

        return false;
    }

    public function venueHours(?Venue $venue): array
    {
        $open = $venue?->opening_time
            ? substr((string) $venue->opening_time, 0, 5)
            : ($venue?->operating_hours_start ? substr((string) $venue->operating_hours_start, 0, 5) : '07:00');
        $close = $venue?->closing_time
            ? substr((string) $venue->closing_time, 0, 5)
            : ($venue?->operating_hours_end ? substr((string) $venue->operating_hours_end, 0, 5) : '23:00');

        return [$open, $close];
    }

    public function isOutsideOperatingHours(?Venue $venue, ?string $date = null): bool
    {
        $date = $date ?: $this->todayWib();

        if (! $this->pricing->isOperatingDay($venue, $date)) {
            return true;
        }

        if ($date !== $this->todayWib()) {
            return false;
        }

        [$open, $close] = $this->venueHours($venue);
        $now = $this->nowMinutesWib();
        $openMin = ((int) substr($open, 0, 2)) * 60 + ((int) substr($open, 3, 2));
        $closeMin = ((int) substr($close, 0, 2)) * 60 + ((int) substr($close, 3, 2));

        if ($closeMin <= $openMin) {
            $closeMin += 24 * 60; // 00:00 = tutup tengah malam (akhir hari)
        }

        return $now < $openMin || $now >= $closeMin;
    }

    /**
     * @return array{0:array<int,array<string,mixed>>,1:array<int,array<string,mixed>>,2:Collection<int,VenueScheduleBlock>,3:array<int,array<string,mixed>>}
     */
    public function buildDayContext(Lapangan $lapangan, string $date): array
    {
        $lapangan->loadMissing(['venue', 'priceRules']);
        $validBookings = $this->validBookingsForCourtDate((int) $lapangan->id, $date);
        $bookedIntervals = $this->bookingIntervals($validBookings);
        $pendingExtensions = $this->pendingExtensionIntervalsForCourtDate($lapangan, $date);
        $blocks = $this->scheduleBlocksForCourtDate($lapangan, $date);
        $allBookedIntervals = array_values(array_merge($bookedIntervals, $pendingExtensions));

        return [$allBookedIntervals, $bookedIntervals, $blocks, $pendingExtensions];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function buildSlots(Lapangan $lapangan, string $date, array $bookedIntervals, Collection $blocks): array
    {
        [$open, $close] = $this->venueHours($lapangan->venue);
        $cursor = strtotime('today ' . $open);
        $closingTimestamp = strtotime('today ' . $close);

        // Tangani jam tutup 00:00 (tengah malam) sebagai akhir hari.
        if ($closingTimestamp <= $cursor) {
            $closingTimestamp += 24 * 3600;
        }

        $slots = [];
        while ($cursor < $closingTimestamp) {
            $slotStart = date('H:i', $cursor);
            $slotEnd = date('H:i', $cursor + 3600);

            $isBooked = false;
            foreach ($bookedIntervals as $interval) {
                if ($this->intervalsOverlap($slotStart, $slotEnd, $interval['start_time'], $interval['end_time'])) {
                    $isBooked = true;
                    break;
                }
            }

            $isBlocked = false;
            foreach ($blocks as $block) {
                $bs = substr((string) $block->start_time, 0, 5);
                $be = substr((string) $block->end_time, 0, 5);
                if ($this->intervalsOverlap($slotStart, $slotEnd, $bs, $be)) {
                    $isBlocked = true;
                    break;
                }
            }

            $isPast = $this->isPastSlot($date, $slotStart);
            $price = (int) ($this->pricing->quote($lapangan, $date, $slotStart, 1)['items'][0]['price'] ?? $lapangan->harga ?? 0);

            $slots[] = [
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'price' => $price,
                'available' => ! $isBooked && ! $isBlocked && ! $isPast,
                'booked' => $isBooked,
                'blocked' => $isBlocked,
                'is_past' => $isPast,
            ];

            $cursor += 3600;
        }

        return $slots;
    }

    /**
     * @return array{availability_status:string,is_available:bool,availability_reason:?string,available_slots:int}
     */
    public function statusForDate(Lapangan $court, string $date, ?string $startTime = null, int $duration = 1): array
    {
        $court->loadMissing(['venue', 'priceRules']);

        $isBookable = (bool) ($court->is_bookable ?? true);
        if (! $isBookable) {
            $op = (string) ($court->operational_status ?: 'Tidak Beroperasi');
            $status = match (strtolower($op)) {
                'perawatan' => 'Perawatan',
                'perbaikan' => 'Perbaikan',
                'maintenance' => 'Maintenance',
                default => 'Tidak Beroperasi',
            };

            return [
                'availability_status' => $status,
                'is_available' => false,
                'availability_reason' => $court->maintenance_note ?: 'Lapangan sedang tidak dapat dipesan saat ini.',
                'available_slots' => 0,
            ];
        }

        if ($this->isOutsideOperatingHours($court->venue, $date)) {
            $isToday = $date === $this->todayWib();
            $reason = ! $this->pricing->isOperatingDay($court->venue, $date)
                ? 'Venue tidak beroperasi pada hari yang dipilih.'
                : ($isToday ? 'Venue sedang tutup (di luar jam operasional).' : 'Venue tutup pada tanggal ini.');
            return [
                'availability_status' => 'Tutup',
                'is_available' => false,
                'availability_reason' => $reason,
                'available_slots' => 0,
            ];
        }

        [$allBookedIntervals, , $blocks] = $this->buildDayContext($court, $date);

        if ($startTime) {
            $start = substr((string) $startTime, 0, 5);
            $isPast = $this->isPastSlot($date, $start);
            $end = Carbon::parse($start)->addHours(max(1, $duration))->format('H:i');
            $withinHours = $this->pricing->withinOperatingHours($court->venue, $start, max(1, $duration));

            $hasConflict = $this->isSlotBlocked($start, $end, $allBookedIntervals, $blocks);
            if (! $hasConflict && $duration > 1) {
                for ($i = 0; $i < $duration; $i++) {
                    $s = Carbon::parse($start)->addHours($i)->format('H:i');
                    $e = Carbon::parse($start)->addHours($i + 1)->format('H:i');
                    if ($this->isSlotBlocked($s, $e, $allBookedIntervals, $blocks)) {
                        $hasConflict = true;
                        break;
                    }
                }
            }

            if ($isPast || ! $withinHours || $hasConflict) {
                $reason = $isPast
                    ? 'Jam yang dipilih sudah lewat.'
                    : (! $withinHours ? 'Di luar jam operasional.' : 'Jadwal pada waktu yang dipilih sudah terisi.');
                return [
                    'availability_status' => 'Penuh',
                    'is_available' => false,
                    'availability_reason' => $reason,
                    'available_slots' => 0,
                ];
            }

            return [
                'availability_status' => 'Tersedia',
                'is_available' => true,
                'availability_reason' => null,
                'available_slots' => 1,
            ];
        }

        $slots = $this->buildSlots($court, $date, $allBookedIntervals, $blocks);
        $availableSlots = collect($slots)->where('available', true)->count();

        if ($availableSlots <= 0) {
            $reason = $date === $this->todayWib()
                ? 'Jadwal hari ini sudah penuh, diblokir, atau sudah lewat.'
                : 'Jadwal pada tanggal dipilih sudah penuh atau diblokir.';

            return [
                'availability_status' => 'Penuh',
                'is_available' => false,
                'availability_reason' => $reason,
                'available_slots' => 0,
            ];
        }

        return [
            'availability_status' => 'Tersedia',
            'is_available' => true,
            'availability_reason' => null,
            'available_slots' => $availableSlots,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public function availabilityPayload(Lapangan $lapangan, string $date): array
    {
        $lapangan->loadMissing(['venue', 'priceRules']);
        [$allBookedIntervals, $bookedIntervals, $blocks, $pendingExtensions] = $this->buildDayContext($lapangan, $date);

        [$open, $close] = $this->venueHours($lapangan->venue);
        $slots = $this->buildSlots($lapangan, $date, $allBookedIntervals, $blocks);
        $isOperatingDay = $this->pricing->isOperatingDay($lapangan->venue, $date);
        $availableCount = collect($slots)->where('available', true)->count();

        $bookedForResponse = array_values(array_merge($bookedIntervals, $pendingExtensions));

        return [
            'date' => $date,
            'opening' => $open,
            'closing' => $close,
            'operating_days' => $lapangan->venue?->operating_days_list ?? ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
            'operational_status' => $lapangan->operational_status ?: 'Beroperasi',
            'is_operating_day' => $isOperatingDay,
            'booked' => $bookedForResponse,
            'bookings' => $bookedForResponse,
            'booking_intervals' => $bookedIntervals,
            'pending_extensions' => $pendingExtensions,
            'blocked_slots' => $blocks->map(fn ($b) => [
                'start_time' => substr((string) $b->start_time, 0, 5),
                'end_time' => substr((string) $b->end_time, 0, 5),
            ])->values()->all(),
            'slots' => $slots,
            'available_slots_count' => $availableCount,
            'is_fully_booked' => $isOperatingDay && $availableCount === 0,
            'price' => $this->pricing->minimumPrice($lapangan),
        ];
    }
}
