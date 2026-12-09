<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Notifications\ArenaUserNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendBookingReminders extends Command
{
    protected $signature = 'bookings:send-reminders';
    protected $description = 'Kirim notifikasi pengingat booking yang akan dimulai (H-60 menit) ke user pemilik.';

    public function handle(): int
    {
        $now = now();
        $from = $now->copy()->addMinutes(55);
        $to = $now->copy()->addMinutes(65);

        $bookings = Booking::with(['user', 'lapangan'])
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->whereDate('booking_date', $now->toDateString())
            ->get();

        $sent = 0;
        foreach ($bookings as $booking) {
            if (!$booking->user || (string) ($booking->user->role ?? '') !== 'user') {
                continue;
            }

            $start = Carbon::parse($booking->booking_date?->toDateString().' '.substr((string) $booking->start_time, 0, 5));
            if ($start->lt($from) || $start->gt($to)) {
                continue;
            }

            $cacheKey = 'booking_reminder_sent:'.$booking->id.':'.$start->format('YmdHi');
            if (!Cache::add($cacheKey, 1, now()->addHours(6))) {
                continue; // sudah pernah dikirim (idempotent)
            }

            try {
                $booking->user->notify(new ArenaUserNotification(
                    'Pengingat Jadwal Bermain',
                    'Booking '.($booking->lapangan?->nama ?? 'lapangan').' kamu akan dimulai pukul '.substr((string) $booking->start_time, 0, 5).'. Siap-siap ya!',
                    route('user.bookings', [], false),
                    'booking_reminder',
                    false,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'booking_reminder']
                ));
                $sent++;
            } catch (\Throwable $e) {
                Cache::forget($cacheKey);
                report($e);
            }
        }

        $this->info("Booking reminders sent: {$sent}");
        return self::SUCCESS;
    }
}
