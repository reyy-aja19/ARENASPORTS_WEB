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

Schedule::command('extensions:expire-pending')->everyFiveMinutes();
