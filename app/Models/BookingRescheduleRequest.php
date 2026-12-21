<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BookingRescheduleRequest extends Model
{
    protected $fillable = [
        'booking_id',
        'user_id',
        'requested_date',
        'requested_start_time',
        'requested_end_time',
        'note',
        'status',
        'admin_note',
        'processed_by_admin_id',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'processed_at' => 'datetime',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by_admin_id');
    }

    public static function isOriginalBookingStarted(Booking $booking): bool
    {
        if (! $booking->booking_date) {
            return true;
        }

        $start = Carbon::parse(
            $booking->booking_date->toDateString() . ' ' . substr((string) $booking->start_time, 0, 5),
            'Asia/Jakarta'
        );

        return Carbon::now('Asia/Jakarta')->greaterThanOrEqualTo($start);
    }

    /**
     * Tandai permintaan reschedule pending sebagai Kedaluwarsa ketika jadwal booking awal
     * sudah dimulai/terlewat. Riwayat tetap disimpan (tidak dihapus).
     */
    public static function expireOverduePending(?array $bookingIds = null): int
    {
        $query = static::query()
            ->where('status', 'Menunggu')
            ->with(['booking:id,booking_date,start_time,status']);

        if (! empty($bookingIds)) {
            $query->whereIn('booking_id', $bookingIds);
        }

        $now = Carbon::now('Asia/Jakarta');
        $reason = 'Kedaluwarsa otomatis karena jadwal booking awal sudah dimulai atau terlewat.';
        $count = 0;

        foreach ($query->get() as $req) {
            $booking = $req->booking;
            if (! $booking) {
                continue;
            }

            if (! self::isOriginalBookingStarted($booking)) {
                continue;
            }

            $updated = static::whereKey($req->id)
                ->where('status', 'Menunggu')
                ->update([
                    'status' => 'Kedaluwarsa',
                    'admin_note' => $req->admin_note ?: $reason,
                    'processed_at' => $now,
                ]);

            if ($updated) {
                $count++;
            }
        }

        return $count;
    }

    public static function autoRejectConflictingReschedules(int $fieldId, string $date, string $startTime, string $endTime, ?int $excludeBookingId = null): int
    {
        $startTime = substr((string) $startTime, 0, 5);
        $endTime = substr((string) $endTime, 0, 5);
        $query = static::query()
            ->where('status', 'Menunggu')
            ->whereDate('requested_date', $date)
            ->where('requested_start_time', '<', $endTime)
            ->where('requested_end_time', '>', $startTime)
            ->whereHas('booking', function ($q) use ($fieldId) {
                $q->where('lapangan_id', $fieldId);
            });

        if ($excludeBookingId) {
            $query->where('booking_id', '!=', $excludeBookingId);
        }

        $now = Carbon::now('Asia/Jakarta');
        $reason = 'Ditolak otomatis karena slot jadwal tujuan sudah dibooking pengguna lain.';

        $affected = $query->get();
        $count = 0;
        foreach ($affected as $req) {
            $updated = static::whereKey($req->id)
                ->where('status', 'Menunggu')
                ->update([
                    'status' => 'Ditolak',
                    'admin_note' => $req->admin_note ?: $reason,
                    'processed_at' => $now,
                ]);
            if ($updated) {
                $count++;
            }
        }

        return $count;
    }

    public static function syncPendingConflicts(?array $bookingIds = null): int
    {
        // Kedaluwarsa dulu agar permintaan yang sudah tidak relevan tidak ikut diproses.
        self::expireOverduePending($bookingIds);

        $query = static::query()
            ->where('status', 'Menunggu')
            ->with(['booking:id,lapangan_id,booking_date,start_time,end_time,status']);

        if (! empty($bookingIds)) {
            $query->whereIn('booking_id', $bookingIds);
        }

        $pending = $query->get();
        $rejected = 0;

        foreach ($pending as $req) {
            $booking = $req->booking;
            if (! $booking || ! $booking->lapangan_id) {
                continue;
            }

            $conflict = static::hasTargetSlotConflict(
                (int) $booking->lapangan_id,
                (string) $req->requested_date?->toDateString(),
                substr((string) $req->requested_start_time, 0, 5),
                substr((string) $req->requested_end_time, 0, 5),
                (int) $booking->id
            );

            if ($conflict) {
                $updated = static::whereKey($req->id)
                    ->where('status', 'Menunggu')
                    ->update([
                        'status' => 'Ditolak',
                        'admin_note' => $req->admin_note ?: 'Ditolak otomatis karena slot jadwal tujuan sudah dibooking pengguna lain.',
                        'processed_at' => Carbon::now('Asia/Jakarta'),
                    ]);
                if ($updated) {
                    $rejected++;
                }
            }
        }

        return $rejected;
    }

    public static function hasTargetSlotConflict(int $fieldId, string $date, string $startTime, string $endTime, ?int $excludeBookingId = null): bool
    {
        $startTime = substr((string) $startTime, 0, 5);
        $endTime = substr((string) $endTime, 0, 5);

        $bookings = \App\Models\Booking::with(['slots:id,booking_id,start_time,end_time', 'payment:id,booking_id,status,method,expired_at,created_at'])
            ->where('lapangan_id', $fieldId)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->get(['id', 'start_time', 'end_time', 'status']);

        $expiry = app(\App\Services\BookingExpiryService::class);
        $bookings = $bookings->filter(fn ($booking) => $expiry->isPendingBookingStillValid($booking))->values();

        foreach ($bookings as $existingBooking) {
            $existingSlots = $existingBooking->slots && $existingBooking->slots->isNotEmpty()
                ? $existingBooking->slots->map(fn ($s) => [
                    'start_time' => substr((string) $s->start_time, 0, 5),
                    'end_time' => substr((string) $s->end_time, 0, 5),
                ])->all()
                : [[
                    'start_time' => substr((string) $existingBooking->start_time, 0, 5),
                    'end_time' => substr((string) $existingBooking->end_time, 0, 5),
                ]];

            foreach ($existingSlots as $es) {
                if ($es['start_time'] < $endTime && $es['end_time'] > $startTime) {
                    return true;
                }
            }
        }

        $pendingExt = \App\Models\BookingExtension::where('status', 'Menunggu')
            ->where('previous_end_time', '<', $endTime)
            ->where('new_end_time', '>', $startTime)
            ->whereHas('booking', fn ($q) => $q->where('lapangan_id', $fieldId)->whereDate('booking_date', $date)->whereIn('status', ['Menunggu', 'DP', 'Lunas'])->when($excludeBookingId, fn ($qq) => $qq->where('id', '!=', $excludeBookingId)))
            ->exists();

        return $pendingExt;
    }
}
