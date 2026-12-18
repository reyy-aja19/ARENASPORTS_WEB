<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\BookingSlot;
use App\Models\BookingStatusLog;
use App\Models\Payment;
use App\Models\Redemption;
use App\Models\User;
use App\Notifications\ArenaUserNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Satu pintu untuk seluruh proses kedaluwarsa pembayaran.
 *
 * Dipakai oleh command scheduler, halaman admin, dan fallback saat halaman
 * booking dibuka. Semua operasi bersifat idempotent: aman dijalankan berkali-kali.
 */
class BookingExpiryService
{
    public function pendingStatuses(): array
    {
        return config('payments.pending_statuses', ['menunggu', 'pending']);
    }

    public function paidStatuses(): array
    {
        return config('payments.paid_statuses', ['lunas']);
    }

    /**
     * Ambil batas waktu efektif. Payment lama yang belum punya expired_at
     * dihitung dari created_at + TTL sesuai metode.
     */
    public function effectiveExpiry(Payment $payment): ?Carbon
    {
        if ($payment->expired_at) {
            return Carbon::parse($payment->expired_at);
        }

        if (! $payment->created_at) {
            return null;
        }

        $method = strtolower((string) $payment->method);
        $isExtension = !empty($payment->booking_extension_id);

        if ($isExtension) {
            $minutes = (int) config('payments.extension_ttl_minutes', 10);
        } else {
            $minutes = $method === 'midtrans'
                ? (int) config('payments.booking_midtrans_ttl_minutes', (int) config('payments.midtrans_ttl_minutes', 15))
                : (int) config('payments.booking_cash_ttl_minutes', (int) config('payments.cash_ttl_minutes', 30));
        }

        return Carbon::parse($payment->created_at)->addMinutes(max(1, $minutes));
    }

    public function isPendingPaymentExpired(Payment $payment): bool
    {
        if (! in_array(strtolower((string) $payment->status), $this->pendingStatuses(), true)) {
            return false;
        }

        $expiry = $this->effectiveExpiry($payment);

        return $expiry ? $expiry->isPast() : false;
    }

    /**
     * Booking Menunggu hanya dianggap memblokir slot jika reservasi/pembayarannya masih valid.
     * DP/Lunas tetap memblokir. Status batal/kedaluwarsa tidak memblokir.
     */
    public function isPendingBookingStillValid(Booking $booking): bool
    {
        $status = strtolower((string) $booking->status);

        if (in_array($status, ['dp', 'lunas', 'selesai'], true)) {
            return true;
        }

        if (in_array($status, ['dibatalkan', 'kedaluwarsa', 'gagal', 'expired', 'ditolak'], true)) {
            return false;
        }

        if ($status !== 'menunggu') {
            return false;
        }

        $payment = $booking->relationLoaded('payment') ? $booking->payment : $booking->payment()->first();
        if (! $payment) {
            // Tanpa payment, anggap masih valid sebagai reservasi sementara (konservatif).
            return true;
        }

        $paymentStatus = strtolower((string) $payment->status);
        if (in_array($paymentStatus, $this->paidStatuses(), true)) {
            return true;
        }

        if (! in_array($paymentStatus, $this->pendingStatuses(), true)) {
            return false;
        }

        return ! $this->isPendingPaymentExpired($payment);
    }

    /**
     * Proses semua pembayaran yang sudah melewati batas waktu.
     * Mengembalikan jumlah pembayaran yang benar-benar diubah menjadi kedaluwarsa.
     */
    public function expirePendingPayments(): int
    {
        $expired = 0;
        $now = now();

        Payment::query()
            ->whereIn(DB::raw('LOWER(status)'), $this->pendingStatuses())
            ->where(function ($query) use ($now): void {
                $query->where(function ($q) use ($now): void {
                    $q->whereNotNull('expired_at')->where('expired_at', '<=', $now);
                })->orWhere(function ($q) use ($now): void {
                    $minTtl = min(
                        (int) config('payments.booking_midtrans_ttl_minutes', (int) config('payments.midtrans_ttl_minutes', 15)),
                        (int) config('payments.booking_cash_ttl_minutes', (int) config('payments.cash_ttl_minutes', 30)),
                        (int) config('payments.extension_ttl_minutes', 10)
                    );
                    $q->whereNull('expired_at')
                        ->where('created_at', '<=', $now->copy()->subMinutes(max(1, $minTtl)));
                });
            })
            ->orderBy('id')
            ->chunkById(100, function ($payments) use (&$expired): void {
                foreach ($payments as $payment) {
                    try {
                        if ($this->expirePayment($payment)) {
                            $expired++;
                        }
                    } catch (\Throwable $e) {
                        report($e);
                        Log::warning('Gagal memproses kedaluwarsa pembayaran.', [
                            'payment_id' => $payment->id,
                            'message' => $e->getMessage(),
                        ]);
                    }
                }
            });

        return $expired;
    }

    /**
     * Kedaluwarsakan satu pembayaran. Return true jika status berubah.
     */
    public function expirePayment(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment): bool {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if (! $locked) {
                return false;
            }

            if (! in_array(strtolower((string) $locked->status), $this->pendingStatuses(), true)) {
                return false;
            }

            $expiry = $this->effectiveExpiry($locked);
            if ($expiry && $expiry->isFuture()) {
                return false;
            }

            // Pastikan Midtrans tidak sebenarnya sudah dibayar sebelum dibatalkan.
            if (strtolower((string) $locked->method) === 'midtrans' && ($locked->midtrans_order_id || $locked->transaction_id)) {
                try {
                    app(\App\Http\Controllers\MidtransController::class)->syncForAdmin($locked);
                    $locked->refresh();
                    if (in_array(strtolower((string) $locked->status), $this->paidStatuses(), true)) {
                        return false;
                    }
                } catch (\Throwable $e) {
                    // Jika sinkronisasi gagal, tetap expire lokal; webhook tetap aman.
                    report($e);
                }
            }

            $locked->status = 'Kedaluwarsa';
            $locked->save();

            if ($locked->booking_extension_id) {
                $this->expireExtension($locked);
            } else {
                $this->expireBooking($locked);
            }

            return true;
        });
    }

    private function expireExtension(Payment $payment): void
    {
        $extension = BookingExtension::whereKey($payment->booking_extension_id)
            ->lockForUpdate()
            ->first();

        if (! $extension) {
            return;
        }

        if (in_array(strtolower((string) $extension->status), ['menunggu', 'pending', 'menunggu pembayaran'], true)) {
            $extension->status = 'Gagal';
            $extension->processed_at = $extension->processed_at ?? now();
            $extension->note = trim((string) $extension->note . ' | Kedaluwarsa: pembayaran tidak diselesaikan dalam batas waktu.');
            $extension->save();

            // Lepaskan slot tambahan yang ditahan untuk perpanjangan.
            try {
                $booking = Booking::find($extension->booking_id);
                if ($booking && Schema::hasTable('booking_slots') && $extension->previous_end_time && $extension->new_end_time) {
                    $date = $booking->booking_date?->toDateString();
                    $start = Carbon::parse((string) $extension->previous_end_time)->format('H:i:s');
                    $end = Carbon::parse((string) $extension->new_end_time)->format('H:i:s');
                    BookingSlot::where('booking_id', $extension->booking_id)
                        ->when($date, fn ($q) => $q->whereDate('slot_date', $date))
                        ->whereTime('start_time', '>=', $start)
                        ->whereTime('end_time', '<=', $end)
                        ->delete();
                }
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                $this->restoreVoucherForExtension((int) $extension->id);
            } catch (\Throwable $e) {
                report($e);
            }

            $this->notifyUser(
                $extension->user_id,
                'Perpanjangan Booking Kedaluwarsa',
                'Pengajuan perpanjangan untuk booking #' . $extension->booking_id . ' dibatalkan otomatis karena pembayaran melewati batas waktu.'
            );
        }
    }

    private function expireBooking(Payment $payment): void
    {
        $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->first();
        if (! $booking) {
            return;
        }

        $status = (string) $booking->status;
        if (in_array(strtolower($status), ['lunas', 'selesai', 'dibatalkan'], true)) {
            return;
        }

        $from = $status;
        $booking->status = 'Dibatalkan';
        $booking->save();

        // Slot kembali tersedia untuk user lain.
        if (Schema::hasTable('booking_slots')) {
            BookingSlot::where('booking_id', $booking->id)->delete();
        }

        // Kembalikan kuota promo.
        try {
            app(PromoService::class)->releaseForBooking($booking);
        } catch (\Throwable $e) {
            report($e);
        }

        // Kembalikan voucher diskon yang dipakai pada booking ini.
        try {
            $this->restoreVoucherForBooking($booking->id);
        } catch (\Throwable $e) {
            report($e);
        }

        // Simpan riwayat perubahan status (jangan hapus histori).
        try {
            if (Schema::hasTable('booking_status_logs')) {
                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $from,
                    'to_status' => 'Dibatalkan',
                    'reason' => 'Dibatalkan otomatis karena batas pembayaran habis.',
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $this->notifyUser(
            $booking->user_id,
            'Booking Dibatalkan Otomatis',
            'Booking #' . $booking->id . ' dibatalkan otomatis karena pembayaran melewati batas waktu. Slot sudah tersedia kembali.'
        );

        // Beri tahu admin venue agar daftar booking/pembayaran ikut rapi.
        try {
            $booking->loadMissing('lapangan.venue.owner');
            $owner = $booking->lapangan?->venue?->owner;
            if ($owner) {
                $owner->notify(new ArenaUserNotification(
                    'Booking Dibatalkan Otomatis',
                    'Booking #' . $booking->id . ' untuk ' . ($booking->lapangan?->nama ?? 'lapangan') . ' dibatalkan karena pembayaran melewati batas waktu.',
                    route('admin.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'booking_expired']
                ));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function notifyUser(?int $userId, string $title, string $message): void
    {
        if (! $userId) {
            return;
        }

        $user = User::find($userId);
        if (! $user) {
            return;
        }

        try {
            $user->notify(new ArenaUserNotification(
                $title,
                $message,
                route('user.bookings', [], false),
                'booking',
                false,
                ['action' => 'booking_expired']
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function restoreVoucherForBooking(int $bookingId): void
    {
        $redemptions = Redemption::where('used_on_booking_id', $bookingId)
            ->lockForUpdate()
            ->get();

        foreach ($redemptions as $redemption) {
            $isExpired = $redemption->expires_at && $redemption->expires_at->isPast();

            $redemption->update([
                'used_at' => null,
                'used_on_booking_id' => null,
                'discount_amount' => null,
                'status' => $isExpired ? 'Kedaluwarsa' : 'Aktif',
            ]);
        }
    }

    public function restoreVoucherForExtension(int $extensionId): void
    {
        $redemptions = Redemption::where('used_on_booking_extension_id', $extensionId)
            ->lockForUpdate()
            ->get();

        foreach ($redemptions as $redemption) {
            $isExpired = $redemption->expires_at && $redemption->expires_at->isPast();

            $redemption->update([
                'used_at' => null,
                'used_on_booking_extension_id' => null,
                'discount_amount' => null,
                'status' => $isExpired ? 'Kedaluwarsa' : 'Aktif',
            ]);
        }
    }
}
