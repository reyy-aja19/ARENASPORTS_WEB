<?php

use App\Models\BookingExtension;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ArenaUserNotification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payments:expire-pending', function () {
    $expired = 0;
    $now = now();

    \App\Models\Payment::query()
        ->whereNotNull('expired_at')
        ->where('expired_at', '<=', $now)
        ->whereIn(DB::raw('LOWER(status)'), ['menunggu', 'pending', 'menunggu pembayaran', 'menunggu konfirmasi', 'unpaid'])
        ->orderBy('id')
        ->chunkById(100, function ($payments) use (&$expired, $now) {
            foreach ($payments as $payment) {
                DB::transaction(function () use ($payment, &$expired, $now) {
                    $locked = \App\Models\Payment::whereKey($payment->id)->lockForUpdate()->first();
                    if (!$locked) return;

                    $status = strtolower((string) $locked->status);
                    if (!in_array($status, ['menunggu', 'pending', 'menunggu pembayaran', 'menunggu konfirmasi', 'unpaid'], true)) {
                        return;
                    }
                    if (!$locked->expired_at || $locked->expired_at->isFuture()) {
                        return;
                    }

                    // Jika Midtrans, cek status terakhir sekali sebelum expire (idempotent/safe)
                    $method = strtolower((string) $locked->method);
                    if ($method === 'midtrans' && ($locked->midtrans_order_id || $locked->transaction_id)) {
                        try {
                            $midtrans = new \App\Http\Controllers\MidtransController();
                            $midtrans->syncForAdmin($locked);
                            $locked->refresh();
                            $statusAfter = strtolower((string) $locked->status);
                            if (in_array($statusAfter, ['lunas', 'paid', 'settlement', 'capture', 'success', 'selesai'], true)) {
                                return; // sudah dibayar
                            }
                        } catch (\Throwable $e) {
                            report($e);
                            // lanjutkan proses expire lokal; webhook/sync berikutnya tetap aman
                        }
                    }

                    $locked->status = 'Kedaluwarsa';
                    $locked->save();
                    $expired++;

                    // Booking utama
                    if (!$locked->booking_extension_id && $locked->booking_id) {
                        $booking = \App\Models\Booking::whereKey($locked->booking_id)->lockForUpdate()->first();
                        if ($booking && !in_array((string) $booking->status, ['Lunas', 'Selesai'], true)) {
                            $booking->status = 'Dibatalkan';
                            $booking->save();
                            app(\App\Services\PromoService::class)->releaseForBooking($booking);
                        }
                        // Lepaskan slot booking pending agar bisa dipesan lagi
                        try {
                            \Illuminate\Support\Facades\Schema::hasTable('booking_slots')
                                && \App\Models\BookingSlot::where('booking_id', $locked->booking_id)->delete();
                        } catch (\Throwable $e) { report($e); }
                    }

                    // Perpanjangan
                    if ($locked->booking_extension_id) {
                        $ext = \App\Models\BookingExtension::whereKey($locked->booking_extension_id)->lockForUpdate()->first();
                        if ($ext && strtolower((string) $ext->status) === 'menunggu') {
                            $ext->status = 'Gagal';
                            $ext->note = trim((string) $ext->note . ' | Kedaluwarsa: pembayaran tidak diselesaikan dalam batas waktu.');
                            $ext->processed_at = $now;
                            $ext->save();
                        }
                        // Lepaskan slot tambahan yang ditahan untuk extension (jika ada)
                        try {
                            if (\Illuminate\Support\Facades\Schema::hasTable('booking_slots') && $ext && $ext->booking_id) {
                                $booking = \App\Models\Booking::find($ext->booking_id);
                                $lapanganId = $booking?->lapangan_id;
                                if ($lapanganId && $ext->previous_end_time && $ext->new_end_time) {
                                    $date = $booking?->booking_date?->toDateString();
                                    $start = \Carbon\Carbon::parse((string)$ext->previous_end_time)->format('H:i:s');
                                    $end = \Carbon\Carbon::parse((string)$ext->new_end_time)->format('H:i:s');
                                    // hapus slot tambahan yang berada pada rentang extension
                                    \App\Models\BookingSlot::where('lapangan_id', $lapanganId)
                                        ->where('booking_id', $ext->booking_id)
                                        ->when($date, fn($q)=>$q->whereDate('slot_date', $date))
                                        ->whereTime('start_time', '>=', $start)
                                        ->whereTime('end_time', '<=', $end)
                                        ->delete();
                                }
                            }
                        } catch (\Throwable $e) { report($e); }
                    }
                });
            }
        });

    $this->info("Expired payments: {$expired}");
})->purpose('Expire pending Midtrans/cash payments whose expired_at has passed');

Schedule::command('payments:expire-pending')->everyMinute()->withoutOverlapping();
Schedule::command('extensions:expire-pending')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('extensions:expire-pending', function () {
    $expiredCount = 0;

    BookingExtension::query()
        ->where('status', 'Menunggu')
        ->where('payment_method', 'Tunai')
        ->where('created_at', '<=', now()->subMinutes(60))
        ->orderBy('id')
        ->chunkById(100, function ($extensions) use (&$expiredCount) {
            foreach ($extensions as $extension) {
                DB::transaction(function () use ($extension, &$expiredCount) {
                    $locked = BookingExtension::whereKey($extension->id)->lockForUpdate()->first();
                    if (!$locked || $locked->status !== 'Menunggu') {
                        return;
                    }

                    $locked->status = 'Gagal';
                    $locked->note = trim((string) $locked->note . ' | Kedaluwarsa: tidak dikonfirmasi dalam 60 menit.');
                    $locked->processed_at = now();
                    $locked->save();

                    Payment::where('booking_extension_id', $locked->id)
                        ->whereIn(DB::raw('LOWER(status)'), ['menunggu', 'pending'])
                        ->update([
                            'status' => 'Gagal',
                            'updated_at' => now(),
                        ]);

                    $expiredCount++;

                    $user = User::find($locked->user_id);
                    if ($user) {
                        try {
                            $user->notify(new ArenaUserNotification(
                                'Perpanjangan Booking Kedaluwarsa',
                                'Pengajuan perpanjangan tunai untuk booking #' . $locked->booking_id . ' dibatalkan otomatis karena tidak dikonfirmasi dalam 60 menit.',
                                route('user.bookings', [], false)
                            ));
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    }
                });
            }
        });

    $this->info("Expired extensions: {$expiredCount}");
})->purpose('Batalkan perpanjangan tunai yang menunggu lebih dari 60 menit');


Schedule::command('bookings:send-reminders')->everyFiveMinutes()->withoutOverlapping();
