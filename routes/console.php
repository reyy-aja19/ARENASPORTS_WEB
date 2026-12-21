<?php

use App\Models\BookingExtension;
use App\Models\BookingRescheduleRequest;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ArenaUserNotification;
use App\Services\BookingExpiryService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payments:expire-pending', function () {
    $expired = app(BookingExpiryService::class)->expirePendingPayments();

    $this->info("Expired payments: {$expired}");
})->purpose('Expire pending Midtrans/cash payments whose expired_at has passed');

Artisan::command('extensions:expire-pending', function () {
    $expiredCount = 0;

    BookingExtension::query()
        ->where('status', 'Menunggu')
        ->orderBy('id')
        ->chunkById(100, function ($extensions) use (&$expiredCount) {
            foreach ($extensions as $extension) {
                DB::transaction(function () use ($extension, &$expiredCount) {
                    $locked = BookingExtension::whereKey($extension->id)->lockForUpdate()->first();
                    if (!$locked || $locked->status !== 'Menunggu') {
                        return;
                    }

                    $payment = Payment::where('booking_extension_id', $locked->id)->latest('id')->first();
                    $method = strtolower((string) ($locked->payment_method ?: $payment?->method ?: 'midtrans'));
                    $ttl = $method === 'cash' || $method === 'tunai'
                        ? (int) config('payments.cash_ttl_minutes', 30)
                        : (int) config('payments.midtrans_ttl_minutes', 10);
                    $expiresAt = $payment?->expired_at ? \Illuminate\Support\Carbon::parse($payment->expired_at) : $locked->created_at?->copy()->addMinutes(max(1, $ttl));
                    if (!$expiresAt || $expiresAt->isFuture()) {
                        return;
                    }

                    $locked->status = 'Gagal';
                    $locked->note = trim((string) $locked->note . ' | Kedaluwarsa: pembayaran tidak diselesaikan dalam batas waktu.');
                    $locked->processed_at = now();
                    $locked->save();

                    Payment::where('booking_extension_id', $locked->id)
                        ->whereIn(DB::raw('LOWER(status)'), ['menunggu', 'pending'])
                        ->update([
                            'status' => 'Kedaluwarsa',
                            'updated_at' => now(),
                        ]);

                    $expiredCount++;

                    $user = User::find($locked->user_id);
                    if ($user) {
                        try {
                            $user->notify(new ArenaUserNotification(
                                'Perpanjangan Booking Kedaluwarsa',
                                'Pengajuan perpanjangan untuk booking #' . $locked->booking_id . ' dibatalkan otomatis karena melewati batas waktu pembayaran.',
                                route('user.bookings', [], false),
                                'booking_extension',
                                false,
                                ['reference_id' => (string) $locked->id, 'booking_id' => (string) $locked->booking_id, 'extension_id' => (string) $locked->id, 'action' => 'extension_expired']
                            ));
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    }
                });
            }
        });

    $this->info("Expired extensions: {$expiredCount}");
})->purpose('Batalkan perpanjangan yang melewati batas waktu pembayaran');

Artisan::command('app:audit-utf8', function () {
    $this->info('Audit charset database:');

    $db = DB::selectOne('SELECT DEFAULT_CHARACTER_SET_NAME cs, DEFAULT_COLLATION_NAME col FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = DATABASE()');
    $this->line('Database default: ' . ($db->cs ?? '-') . ' / ' . ($db->col ?? '-'));

    $tables = DB::select("SELECT TABLE_NAME t, TABLE_COLLATION c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_COLLATION NOT LIKE 'utf8mb4%'");
    if ($tables === []) {
        $this->info('Semua tabel sudah memakai utf8mb4.');
    } else {
        $this->warn('Tabel belum utf8mb4:');
        foreach ($tables as $table) {
            $this->line(' - ' . $table->t . ' (' . $table->c . ')');
        }
    }
})->purpose('Audit charset/collation database untuk notifikasi dan teks Indonesia');

Artisan::command('reschedules:expire-pending', function () {
    $expired = BookingRescheduleRequest::expireOverduePending();

    $this->info("Expired reschedule requests: {$expired}");
})->purpose('Tandai permintaan reschedule pending yang jadwal booking awalnya sudah dimulai/terlewat sebagai Kedaluwarsa');

Schedule::command('payments:expire-pending')->everyMinute()->withoutOverlapping();
Schedule::command('extensions:expire-pending')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('reschedules:expire-pending')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('bookings:send-reminders')->everyFiveMinutes()->withoutOverlapping();
