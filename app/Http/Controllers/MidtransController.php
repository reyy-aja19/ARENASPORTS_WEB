<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ArenaUserNotification;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class MidtransController extends Controller
{
    /**
     * CHECKOUT BOOKING AWAL
     */
    public function checkout(
        Request $request,
        Booking $booking
    ): RedirectResponse {
        $userId = (int) $request->session()->get('admin_user_id');

        abort_unless(
            $userId > 0 && (int) $booking->user_id === $userId,
            403
        );

        $serverKey = (string) config('services.midtrans.server_key');
        $clientKey = (string) config('services.midtrans.client_key');
        $isProduction = (bool) config('services.midtrans.is_production');

        abort_unless(
            $serverKey !== '' && $clientKey !== '',
            503,
            'Midtrans belum dikonfigurasi.'
        );

        // Ambil pembayaran booking awal saja.
        $payment = Payment::where('booking_id', $booking->id)
            ->whereNull('booking_extension_id')
            ->firstOrFail();

        abort_unless(
            strtolower((string) $payment->method) === 'midtrans',
            409,
            'Booking ini tidak menggunakan Midtrans.'
        );

        abort_if(
            $payment->status === 'Lunas'
                || $booking->status === 'Lunas',
            409,
            'Booking ini sudah lunas.'
        );

        abort_if(
            $booking->status === 'Dibatalkan',
            409,
            'Booking ini sudah dibatalkan.'
        );

        $amount = (int) $booking->total_price;

        abort_if(
            $amount < 1 || (int) $payment->amount !== $amount,
            422,
            'Nominal pembayaran tidak sesuai dengan total booking.'
        );

        $this->configureMidtrans($serverKey, $isProduction);

        if (
            $payment->snap_token
            && ($payment->midtrans_order_id || $payment->transaction_id)
        ) {
            // Token masih berlaku: tampilkan halaman Snap.js di website.
            return redirect()->route('user.payments.pay', $payment);
        }

        $customer = User::find($userId);

        $orderId = 'ARENA-PAY-' . $payment->id
            . '-TRY-' . now()->format('YmdHis')
            . '-' . bin2hex(random_bytes(3));

        $customerDetails = [
            'first_name' => $customer?->name ?? 'ArenaSports User',
            'email' => $customer?->email ?? '',
        ];

        if ($phone = $this->normalizePhone($customer?->phone)) {
            $customerDetails['phone'] = $phone;
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => $customerDetails,
            'callbacks' => [
                'finish' => route('user.payments.status', $payment),
            ],
            'expiry' => [
                'unit' => 'minutes',
                'duration' => (int) config('payments.booking_midtrans_ttl_minutes', 15),
            ],
            'item_details' => [[
                'id' => 'booking-' . $booking->id,
                'price' => $amount,
                'quantity' => 1,
                'name' => 'Booking ArenaSports',
            ]],
        ];

        try {
            $snap = \Midtrans\Snap::createTransaction($params);

            if (empty($snap->token) || empty($snap->redirect_url)) {
                throw new RuntimeException(
                    'Midtrans tidak mengembalikan Snap token atau URL.'
                );
            }

            DB::transaction(function () use (
                $payment,
                $amount,
                $orderId,
                $snap
            ): void {
                $locked = Payment::whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status === 'Lunas') {
                    return;
                }

                $locked->method = 'Midtrans';
                $locked->amount = $amount;
                $locked->status = 'Menunggu Pembayaran';
                $locked->midtrans_order_id = $orderId;
                $locked->snap_token = $snap->token;
                $locked->expired_at = now()->addMinutes((int) config('payments.booking_midtrans_ttl_minutes', 15));
                $locked->save();
            }, 3);

            $payment->refresh();

            if (
                $payment->midtrans_order_id !== $orderId
                || $payment->status === 'Lunas'
            ) {
                return back()->with(
                    'error',
                    'Data pembayaran berubah. Periksa status transaksi.'
                );
            }

            return redirect()->route('user.payments.pay', $payment);
        } catch (Throwable $e) {
            Log::error('Midtrans checkout booking error', [
                'payment_id' => $payment->id,
                'booking_id' => $booking->id,
                'order_id' => $orderId,
                'message' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'Gagal membuat pembayaran. Periksa log aplikasi.'
            );
        }
    }

    /**
     * CHECKOUT PERPANJANGAN BOOKING
     */
    public function extensionCheckout(
        Request $request,
        BookingExtension $extension
    ): RedirectResponse {
        $userId = (int) $request->session()->get('admin_user_id');

        abort_unless(
            $userId > 0 && (int) $extension->user_id === $userId,
            403
        );

        abort_unless(
            $extension->payment_method === 'Midtrans',
            409,
            'Perpanjangan ini bukan menggunakan Midtrans.'
        );

        abort_unless(
            $extension->status === 'Menunggu',
            409,
            'Perpanjangan ini tidak lagi menunggu pembayaran.'
        );

        $booking = Booking::findOrFail($extension->booking_id);

        $bookingStatus = strtolower((string) $booking->status);
        if (in_array($bookingStatus, ['dibatalkan', 'batal', 'ditolak', 'expired', 'kedaluwarsa', 'selesai', 'gagal'], true)) {
            abort(409, 'Perpanjangan tidak bisa dibayar karena booking sudah selesai atau dibatalkan.');
        }

        abort_unless(
            $bookingStatus === 'lunas',
            409,
            'Booking awal belum lunas atau sudah tidak aktif.'
        );

        $bookingEnd = \Carbon\Carbon::parse(
            $booking->booking_date->toDateString() . ' ' . substr((string) $booking->end_time, 0, 8)
        );
        if (now()->greaterThanOrEqualTo($bookingEnd)) {
            abort(409, 'Perpanjangan tidak bisa dibayar karena waktu booking sudah selesai.');
        }

        $payment = Payment::where('booking_extension_id', $extension->id)
            ->where('booking_id', $booking->id)
            ->firstOrFail();

        abort_if(
            $payment->status === 'Lunas',
            409,
            'Perpanjangan ini sudah dibayar.'
        );

        $serverKey = (string) config('services.midtrans.server_key');
        $clientKey = (string) config('services.midtrans.client_key');
        $isProduction = (bool) config('services.midtrans.is_production');

        abort_unless(
            $serverKey !== '' && $clientKey !== '',
            503,
            'Midtrans belum dikonfigurasi.'
        );

        $amount = (int) $extension->amount;

        abort_if(
            $amount < 1
                || (int) $payment->amount !== $amount,
            422,
            'Nominal pembayaran perpanjangan tidak sesuai.'
        );

        $this->configureMidtrans($serverKey, $isProduction);

        if (
            $payment->snap_token
            && ($payment->midtrans_order_id || $payment->transaction_id)
        ) {
            return redirect()->route('user.payments.pay', $payment);
        }

        $customer = User::find($userId);

        $orderId = 'ARENA-EXT-' . $payment->id
            . '-TRY-' . now()->format('YmdHis')
            . '-' . bin2hex(random_bytes(3));

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => array_filter([
                'first_name' => $customer?->name ?? 'ArenaSports User',
                'email' => $customer?->email ?? '',
                'phone' => $this->normalizePhone($customer?->phone),
            ]),
            'callbacks' => [
                'finish' => route('user.payments.status', $payment),
            ],
            'expiry' => [
                'unit' => 'minutes',
                'duration' => (int) config('payments.extension_ttl_minutes', 10),
            ],
            'item_details' => [[
                'id' => 'extension-' . $extension->id,
                'price' => $amount,
                'quantity' => 1,
                'name' => 'Perpanjangan Booking ArenaSports',
            ]],
        ];

        try {
            $snap = \Midtrans\Snap::createTransaction($params);

            if (empty($snap->token) || empty($snap->redirect_url)) {
                throw new RuntimeException(
                    'Midtrans tidak mengembalikan Snap token atau URL.'
                );
            }

            DB::transaction(function () use (
                $payment,
                $amount,
                $orderId,
                $snap
            ): void {
                $locked = Payment::whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status === 'Lunas') {
                    return;
                }

                $locked->method = 'Midtrans';
                $locked->amount = $amount;
                $locked->status = 'Menunggu Pembayaran';
                $locked->midtrans_order_id = $orderId;
                $locked->snap_token = $snap->token;
                $locked->expired_at = now()->addMinutes((int) config('payments.extension_ttl_minutes', 10));
                $locked->save();
            }, 3);

            $payment->refresh();

            if (
                $payment->midtrans_order_id !== $orderId
                || $payment->status === 'Lunas'
            ) {
                return back()->with(
                    'error',
                    'Data pembayaran perpanjangan berubah. Periksa status transaksi.'
                );
            }

            return redirect()->route('user.payments.pay', $payment);
        } catch (Throwable $e) {
            Log::error('Midtrans extension checkout error', [
                'extension_id' => $extension->id,
                'payment_id' => $payment->id,
                'order_id' => $orderId,
                'message' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'Gagal membuat pembayaran perpanjangan.'
            );
        }
    }

    private function redirectToReceipt(Payment $payment, ?string $message = null): RedirectResponse
    {
        // Selalu arahkan ke halaman status/struk pembayaran terlebih dahulu.
        // Dari halaman ini user bisa melihat status berhasil/gagal/menunggu,
        // lalu lanjut ke tiket (jika lunas).
        $redirect = redirect()->route('user.payments.success', $payment);

        return $message ? $redirect->with('success', $message) : $redirect;
    }

    /**
     * HALAMAN PEMBAYARAN SNAP.JS (TETAP DI WEBSITE)
     */
    public function paymentPage(
        Request $request,
        Payment $payment
    ): View|RedirectResponse {
        $this->authorizePayment($request, $payment);

        $payment->load([
            'booking.lapangan.venue',
            'booking.slots',
            'extension.booking.lapangan.venue',
        ]);

        if ($this->paymentIsPaid($payment)) {
            return $this->redirectToReceipt($payment);
        }

        if (!$payment->snap_token) {
            return redirect()->route('user.bookings')->with(
                'error',
                'Token pembayaran tidak ditemukan. Silakan ulangi pembayaran.'
            );
        }

        $clientKey = (string) config('services.midtrans.client_key');

        abort_if(
            $clientKey === '',
            503,
            'Midtrans belum dikonfigurasi.'
        );

        return view('user.midtrans-payment', [
            'payment' => $payment,
            'booking' => $payment->booking,
            'extension' => $payment->extension,
            'amount' => (int) $payment->amount,
            'clientKey' => $clientKey,
            'isProduction' => (bool) config(
                'services.midtrans.is_production'
            ),
            'statusUrl' => route('user.payments.status', $payment),
            'statusJsonUrl' => route('user.payments.status-json', $payment),
            'successUrl' => route('user.payments.success', $payment),
            'failureUrl' => route('user.payments.status', $payment),
        ]);
    }

    /**
     * SINKRONISASI MANUAL OLEH ADMIN/SUPERADMIN.
     */
    public function syncForAdmin(Payment $payment): Payment
    {
        $payment->refresh();

        if (strtolower((string) $payment->method) !== 'midtrans') {
            return $payment;
        }

        $this->refreshPaymentFromMidtrans($payment, true);
        $payment->refresh();

        return $payment;
    }

    /**
     * STATUS JSON UNTUK POLLING WEB.
     */
    public function paymentStatusJson(Request $request, Payment $payment): JsonResponse
    {
        $this->authorizePayment($request, $payment);

        $payment->refresh();
        if (strtolower((string) $payment->method) === 'midtrans' && ! $this->paymentIsPaid($payment)) {
            try {
                $this->refreshPaymentFromMidtrans($payment);
            } catch (Throwable $e) {
                Log::warning('Gagal sinkronisasi status Midtrans saat polling.', [
                    'payment_id' => $payment->id,
                    'message' => $e->getMessage(),
                ]);
            }
            $payment->refresh();
        }
        $payment->loadMissing('booking');

        return response()->json([
            'ok' => true,
            'paid' => $this->paymentIsPaid($payment),
            'status' => $payment->status,
            'redirect_url' => $this->paymentIsPaid($payment)
                ? ($payment->booking
                    ? route('user.bookings.ticket', $payment->booking)
                    : route('user.payments.success', $payment))
                : null,
        ]);
    }

    /**
     * SINKRONISASI STATUS SETELAH POPUP SNAP DITUTUP / HALAMAN STATUS PEMBAYARAN.
     */
    public function paymentStatus(
        Request $request,
        Payment $payment
    ): RedirectResponse {
        $this->authorizePayment($request, $payment);

        $payment->refresh();
        $syncError = null;
        if (strtolower((string) $payment->method) === 'midtrans' && ! $this->paymentIsPaid($payment)) {
            try {
                $this->refreshPaymentFromMidtrans($payment, true);
            } catch (Throwable $e) {
                $syncError = $e->getMessage();
                Log::warning('Gagal sinkronisasi status Midtrans saat return.', [
                    'payment_id' => $payment->id,
                    'message' => $e->getMessage(),
                ]);
            }
            $payment->refresh();
        }

        if ($this->paymentIsPaid($payment)) {
            return redirect()
                ->route('user.payments.success', $payment)
                ->with('success', 'Pembayaran berhasil diterima.');
        }

        $status = strtolower((string) $payment->status);
        if (in_array($status, ['menunggu', 'pending', 'menunggu pembayaran'], true)) {
            $message = 'Pembayaran masih menunggu / sedang diproses. Jika Anda sudah membayar (mis. DANA/QRIS), tunggu beberapa saat lalu klik "Cek Status Pembayaran".';
            if ($syncError && str_contains(strtolower($syncError), "transaction doesn't exist")) {
                $message .= ' Sistem belum menemukan transaksi ini di Midtrans. Pastikan MIDTRANS Server Key/Mode (Sandbox/Production) sesuai dengan transaksi yang dibuat.';
            }

            return redirect()
                ->route('user.payments.success', $payment)
                ->with('warning', $message);
        }

        $label = match ($status) {
            'kedaluwarsa', 'expired' => 'Pembayaran kedaluwarsa. Silakan buat pembayaran baru.',
            'gagal', 'deny', 'cancel', 'dibatalkan' => 'Pembayaran gagal atau dibatalkan.',
            default => 'Pembayaran belum selesai.',
        };

        return redirect()
            ->route('user.payments.success', $payment)
            ->with('error', $label);
    }

    /**
     * HALAMAN PEMBAYARAN BERHASIL.
     */
    public function paymentSuccess(
        Request $request,
        Payment $payment
    ): View|RedirectResponse {
        $this->authorizePayment($request, $payment);

        $payment->load([
            'booking.lapangan.venue',
            'booking.slots',
            'extension.booking.lapangan.venue',
        ]);

        if (!$this->paymentIsPaid($payment)) {
            return redirect()
                ->route('user.bookings')
                ->with(
                    'error',
                    'Pembayaran belum selesai. Status masih menunggu.'
                );
        }

        if ($payment->booking) {
            return redirect()->route('user.bookings.ticket', $payment->booking)
                ->with('success', 'Pembayaran berhasil. Bukti pembayaran siap ditampilkan.');
        }

        return view('user.payment-success', [
            'payment' => $payment,
            'booking' => $payment->booking,
            'extension' => $payment->extension,
            'amount' => (int) $payment->amount,
        ]);
    }

    /**
     * FINISH REDIRECT DARI DASHBOARD MIDTRANS
     *
     * Endpoint statis untuk transaksi yang tidak menyertakan callbacks.finish
     * (misalnya payment link dari dashboard). Midtrans menambahkan query
     * order_id, status_code, dan transaction_status secara otomatis.
     */
    public function finishRedirect(Request $request): RedirectResponse|View
    {
        $orderId = trim((string) $request->query('order_id', ''));
        $transactionId = trim((string) $request->query('transaction_id', ''));

        if ($orderId === '') {
            // Beberapa alur redirect Midtrans/mobile tidak selalu menyertakan
            // order_id. Tampilkan bridge aman agar WebView mobile tidak flash
            // ke login dan aplikasi dapat melanjutkan polling status via API.
            return $this->finishRedirectBridge(
                'Pembayaran sedang diproses. Jika kamu memakai aplikasi, status akan diperbarui otomatis.',
                true
            );
        }

        $payment = $this->locatePayment($orderId, $transactionId);

        if (! $payment) {
            Log::warning('Finish redirect Midtrans: pembayaran tidak ditemukan.', [
                'order_id' => $orderId,
                'transaction_id' => $transactionId,
            ]);

            return $this->finishRedirectBridge(
                'Pembayaran tidak ditemukan. Silakan periksa riwayat booking.',
                false
            );
        }

        $payment->loadMissing(['booking', 'extension']);

        $userId = (int) $request->session()->get('admin_user_id');
        $ownerId = (int) (
            $payment->user_id
            ?: ($payment->booking?->user_id ?? $payment->extension?->user_id)
        );

        if ($userId < 1 || $ownerId !== $userId) {
            // Jangan redirect ke login: mobile WebView akan menampilkan flash
            // halaman login. Tampilkan bridge page; app mobile mendeteksi /finish
            // dan mengecek status via API.
            return $this->finishRedirectBridge(
                'Pembayaran sedang diproses. Jika kamu memakai aplikasi, status akan diperbarui otomatis.',
                true,
                $payment
            );
        }

        return redirect()->route('user.payments.status', $payment);
    }

    private function finishRedirectBridge(
        string $message,
        bool $pending,
        ?Payment $payment = null
    ): View {
        return view('user.payment-finish-bridge', [
            'message' => $message,
            'pending' => $pending,
            'payment' => $payment,
            'loginUrl' => route('login'),
        ]);
    }

    /**
     * NOTIFIKASI MIDTRANS
     */
    public function notification(Request $request): JsonResponse
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            Log::error('Midtrans Server Key belum dikonfigurasi.');

            return response()->json(['ok' => false], 500);
        }

        $payload = $request->all();

        $orderId = (string) ($payload['order_id'] ?? '');
        $midtransTransactionId = (string) (
            $payload['transaction_id'] ?? ''
        );
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        $transactionStatus = (string) (
            $payload['transaction_status'] ?? ''
        );
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');

        if (
            $orderId === ''
            || $statusCode === ''
            || $grossAmount === ''
            || $signature === ''
            || $transactionStatus === ''
        ) {
            return response()->json([
                'ok' => false,
                'message' => 'Payload notifikasi tidak lengkap.',
            ], 400);
        }

        $expectedSignature = hash(
            'sha512',
            $orderId . $statusCode . $grossAmount . $serverKey
        );

        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Signature notifikasi Midtrans tidak valid.', [
                'order_id' => $orderId,
            ]);

            return response()->json(['ok' => false], 403);
        }

        if (!$this->locatePayment($orderId, $midtransTransactionId)) {
            // Notifikasi untuk order yang tidak ada di database (misalnya
            // test notification dari dashboard Midtrans). Tetap balas 2xx
            // agar Midtrans tidak menganggap endpoint gagal dan retry terus.
            Log::warning('Order ID Midtrans tidak ditemukan. Notifikasi diabaikan.', [
                'order_id' => $orderId,
                'transaction_id' => $midtransTransactionId,
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Pembayaran lokal tidak ditemukan; notifikasi diabaikan.',
            ]);
        }

        try {
            $this->configureMidtrans(
                $serverKey,
                (bool) config('services.midtrans.is_production')
            );

            $payment = $this->locatePayment($orderId, $midtransTransactionId);

            $verified = $this->fetchVerifiedStatus(
                $payment,
                $orderId,
                $midtransTransactionId
            );

            $verifiedOrderId = (string) ($verified->order_id ?? '');
            $verifiedTransactionId = (string) (
                $verified->transaction_id ?? ''
            );
            $verifiedStatusCode = (string) (
                $verified->status_code ?? ''
            );
            $verifiedGrossAmount = (string) (
                $verified->gross_amount ?? ''
            );
            $verifiedStatus = strtolower(
                (string) ($verified->transaction_status ?? '')
            );
            $verifiedFraud = strtolower(
                (string) ($verified->fraud_status ?? '')
            );

            if (
                $verifiedTransactionId === ''
                || $verifiedTransactionId !== $midtransTransactionId
            ) {
                throw new RuntimeException(
                    'Transaction ID dari API Midtrans tidak cocok.'
                );
            }

            // DANA (dan beberapa metode e-wallet lain) dapat mengirim
            // order_id yang sama dengan transaction_id. Terima bila salah satu
            // identitas yang tersimpan lokal cocok dengan payload terverifikasi.
            $allowedOrderIds = array_values(array_unique(array_filter([
                $payment->midtrans_order_id,
                $payment->transaction_id,
                $orderId,
                $midtransTransactionId,
            ])));

            if (!in_array($verifiedOrderId, $allowedOrderIds, true)) {
                throw new RuntimeException(
                    'Order ID dari API Midtrans tidak cocok.'
                );
            }

            if ($verifiedStatusCode !== $statusCode) {
                throw new RuntimeException(
                    'Status code notifikasi tidak cocok.'
                );
            }

            if (
                $this->toMinorUnits($verifiedGrossAmount)
                !== $this->toMinorUnits($grossAmount)
            ) {
                throw new RuntimeException(
                    'Nominal notifikasi tidak cocok dengan API Midtrans.'
                );
            }

            $transactionStatus = $verifiedStatus;
            $fraudStatus = $verifiedFraud;
            $statusCode = $verifiedStatusCode;
            $grossAmount = $verifiedGrossAmount;

            // Gunakan order_id asli milik transaksi agar helper pembayaran
            // tetap menemukan record yang benar, termasuk kasus DANA.
            $effectiveOrderId = (string) (
                $payment->midtrans_order_id
                ?: ($verifiedOrderId ?: $orderId)
            );

            if ($this->isSuccessfulStatus(
                $statusCode,
                $transactionStatus,
                $fraudStatus
            )) {
                if ($payment->booking_extension_id) {
                    $this->markExtensionPaymentAsPaid(
                        $effectiveOrderId,
                        $midtransTransactionId,
                        $grossAmount
                    );
                } else {
                    $this->markPaymentAsPaid(
                        $effectiveOrderId,
                        $midtransTransactionId,
                        $grossAmount
                    );
                }
            } else {
                $this->handleUnsuccessfulPayment(
                    $effectiveOrderId,
                    $midtransTransactionId,
                    $transactionStatus
                );
            }

            return response()->json(['ok' => true]);
        } catch (Throwable $e) {
            Log::error('Pemrosesan notifikasi Midtrans gagal.', [
                'order_id' => $orderId,
                'midtrans_transaction_id' => $midtransTransactionId,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Notifikasi gagal diproses.',
            ], 500);
        }
    }

    /**
     * PEMBAYARAN PERPANJANGAN BERHASIL
     *
     * Durasi booking hanya diperbarui satu kali.
     */
    private function markExtensionPaymentAsPaid(
        string $orderId,
        string $midtransTransactionId,
        string $grossAmount
    ): void {
        DB::transaction(function () use (
            $orderId,
            $midtransTransactionId,
            $grossAmount
        ): void {
            $payment = $this->findPaymentByOrderId($orderId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$payment->booking_extension_id) {
                throw new RuntimeException(
                    'Transaksi ini bukan pembayaran perpanjangan.'
                );
            }

            $extension = BookingExtension::whereKey(
                $payment->booking_extension_id
            )->lockForUpdate()->firstOrFail();

            $booking = Booking::whereKey($extension->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            $notifiedMinor = $this->toMinorUnits($grossAmount);
            $paymentMinor = $this->toMinorUnits(
                (string) $payment->amount
            );
            $extensionMinor = $this->toMinorUnits(
                (string) $extension->amount
            );

            if (
                $notifiedMinor !== $paymentMinor
                || $paymentMinor !== $extensionMinor
            ) {
                throw new RuntimeException(
                    'Nominal pembayaran perpanjangan tidak cocok.'
                );
            }

            $normalizeTime = static fn ($value): string => substr(trim((string) $value), 0, 5);

            // Callback sukses berulang / sinkronisasi ulang: jangan tambah jam lagi,
            // tapi pastikan status payment-extension tersinkron ke lunas.
            if (
                $extension->status === 'Lunas'
                && $extension->processed_at !== null
            ) {
                $payment->midtrans_order_id = $orderId;
                $payment->transaction_id = $midtransTransactionId;
                $payment->status = 'Lunas';
                $payment->paid_at = $payment->paid_at ?? ($extension->processed_at ?? now());

                if (!$payment->reward_points_awarded && (float) $extension->amount > 0) {
                    $user = User::whereKey($booking->user_id)->lockForUpdate()->first();
                    if ($user) {
                        $booking->loadMissing('lapangan');
                        $venueId = $booking->lapangan?->venue_id ? (int) $booking->lapangan->venue_id : null;
                        app(\App\Services\PointService::class)->awardBookingPoints($user, $venueId);
                    }
                    $payment->reward_points_awarded = true;
                }

                $payment->save();
                return;
            }

            if ($extension->status !== 'Menunggu') {
                throw new RuntimeException(
                    'Status perpanjangan tidak lagi menunggu pembayaran.'
                );
            }

            if (strtolower((string) $booking->status) !== 'lunas') {
                throw new RuntimeException(
                    'Booking awal tidak dalam status Lunas.'
                );
            }

            $bookingEnd = $normalizeTime($booking->end_time);
            $previousEnd = $normalizeTime($extension->previous_end_time);
            $newEnd = $normalizeTime($extension->new_end_time);

            // Pastikan waktu akhir booking belum berubah.
            if ($bookingEnd !== $previousEnd) {
                throw new RuntimeException(
                    'Waktu akhir booking sudah berubah. Perpanjangan perlu diperiksa.'
                );
            }

            $bookingEndAt = \Carbon\Carbon::parse(
                $booking->booking_date?->toDateString() . ' ' . $bookingEnd
            );
            if (now()->greaterThanOrEqualTo($bookingEndAt)) {
                throw new RuntimeException(
                    'Perpanjangan tidak dapat diterapkan karena waktu booking sudah selesai.'
                );
            }

            // Revalidasi konflik slot sebelum menerapkan perpanjangan.
            $bookingDate = $booking->booking_date?->toDateString();
            $extSlotItems = [];
            $confCursor = strtotime($previousEnd);
            $confEndTs = strtotime($newEnd);
            while ($confCursor < $confEndTs) {
                $s = date('H:i', $confCursor);
                $e = date('H:i', $confCursor + 3600);
                $extSlotItems[] = ['start_time' => $s, 'end_time' => $e];
                $confCursor += 3600;
            }

            $existingBookings = Booking::with('slots:id,booking_id,start_time,end_time')
                ->where('lapangan_id', $booking->lapangan_id)
                ->whereDate('booking_date', $bookingDate)
                ->where('id', '!=', $booking->id)
                ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
                ->get(['id', 'start_time', 'end_time']);
            foreach ($extSlotItems as $slot) {
                foreach ($existingBookings as $existingBooking) {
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
                        if ($es['start_time'] < $slot['end_time'] && $es['end_time'] > $slot['start_time']) {
                            throw new RuntimeException('Jadwal perpanjangan bentrok. Jam ' . $slot['start_time'] . ' sudah dibooking.');
                        }
                    }
                }

                $pendingOverlap = BookingExtension::where('status', 'Menunggu')
                    ->where('id', '!=', $extension->id)
                    ->where(function ($query) use ($slot) {
                        $query->whereRaw("SUBSTR(previous_end_time, 1, 5) < ?", [$slot['end_time']])
                            ->whereRaw("SUBSTR(new_end_time, 1, 5) > ?", [$slot['start_time']]);
                    })
                    ->whereHas('booking', function ($query) use ($booking, $bookingDate) {
                        $query->where('lapangan_id', $booking->lapangan_id)
                            ->whereDate('booking_date', $bookingDate)
                            ->where('id', '!=', $booking->id)
                            ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
                    })->exists();
                if ($pendingOverlap) {
                    throw new RuntimeException('Jam ' . $slot['start_time'] . ' sedang menunggu pembayaran perpanjangan lain.');
                }
            }

            // Pastikan booking lama punya slot rows agar extension slot-aware konsisten.
            $booking->loadMissing(['slots', 'lapangan.venue']);
            if ($booking->slots->isEmpty()) {
                $origStart = substr((string) $booking->start_time, 0, 5);
                $origEnd = $previousEnd;
                $cursor = strtotime($origStart);
                $origEndTs = strtotime($origEnd);
                $pricing = app(\App\Services\CourtPricingService::class);
                while ($cursor < $origEndTs) {
                    $s = date('H:i', $cursor);
                    $e = date('H:i', $cursor + 3600);
                    $slotPrice = (int) ($pricing->quote($booking->lapangan, $bookingDate, $s, 1)['items'][0]['price'] ?? 0);
                    \App\Models\BookingSlot::create([
                        'booking_id' => $booking->id,
                        'slot_date' => $bookingDate,
                        'start_time' => $s,
                        'end_time' => $e,
                        'price' => $slotPrice,
                    ]);
                    $cursor += 3600;
                }
            }

            // Buat slot untuk jam perpanjangan.
            $extCursor = strtotime($previousEnd);
            $extEndTs = strtotime($newEnd);
            $extHours = max(1, (int) $extension->hours);
            $remainingAmount = (int) $extension->amount;
            for ($i = 0; $i < $extHours && $extCursor < $extEndTs; $i++) {
                $s = date('H:i', $extCursor);
                $e = date('H:i', $extCursor + 3600);
                $slotPrice = ($i === $extHours - 1) ? $remainingAmount : (int) floor(((int) $extension->amount) / $extHours);
                $remainingAmount -= $slotPrice;
                \App\Models\BookingSlot::create([
                    'booking_id' => $booking->id,
                    'slot_date' => $bookingDate,
                    'start_time' => $s,
                    'end_time' => $e,
                    'price' => max(0, $slotPrice),
                ]);
                $extCursor += 3600;
            }

            // Terapkan tambahan durasi.
            $booking->end_time = $newEnd;
            $booking->hours = (int) $booking->hours
                + (int) $extension->hours;
            $booking->total_price = (float) $booking->total_price
                + (float) $extension->amount;
            $booking->save();

            $extension->status = 'Lunas';
            $extension->processed_at = now();
            $extension->save();

            $payment->midtrans_order_id = $orderId;
            $payment->transaction_id = $midtransTransactionId;
            $payment->status = 'Lunas';
            $payment->paid_at = $payment->paid_at ?? now();

            // Berikan reward points untuk perpanjangan lunas (10 poin) ke saldo venue terkait.
            if (!$payment->reward_points_awarded && (float) $extension->amount > 0) {
                $user = User::whereKey($booking->user_id)->lockForUpdate()->first();
                if ($user) {
                    $booking->loadMissing('lapangan');
                    $venueId = $booking->lapangan?->venue_id ? (int) $booking->lapangan->venue_id : null;
                    app(\App\Services\PointService::class)->awardBookingPoints($user, $venueId);
                }
                $payment->reward_points_awarded = true;
            }
            $payment->save();

            $user = User::find($booking->user_id);

            if ($user) {
                $user->notify(new ArenaUserNotification(
                    'Perpanjangan Booking Berhasil',
                    'Perpanjangan booking #' . $booking->id
                        . ' berhasil dibayar. Jam selesai sekarang '
                        . $extension->new_end_time . '.',
                    route('user.bookings', [], false),
                    'booking_extension',
                    true,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'extension_id' => (string) $extension->id, 'action' => 'extension_payment_success']
                ));
            }

            Log::info('Perpanjangan booking berhasil diterapkan.', [
                'extension_id' => $extension->id,
                'payment_id' => $payment->id,
                'booking_id' => $booking->id,
                'new_end_time' => $newEnd,
            ]);
        }, 3);
    }

    /**
     * PEMBAYARAN GAGAL / MENUNGGU
     */
    private function handleUnsuccessfulPayment(
        string $orderId,
        string $midtransTransactionId,
        string $transactionStatus
    ): void {
        DB::transaction(function () use (
            $orderId,
            $midtransTransactionId,
            $transactionStatus
        ): void {
            $payment = $this->findPaymentByOrderId($orderId)
                ->lockForUpdate()
                ->firstOrFail();

            // Pembayaran perpanjangan memiliki alur status sendiri.
            if ($payment->booking_extension_id) {
                $extension = BookingExtension::whereKey(
                    $payment->booking_extension_id
                )->lockForUpdate()->firstOrFail();

                if (
                    $extension->status === 'Lunas'
                    || $extension->processed_at !== null
                ) {
                    return;
                }

                $payment->midtrans_order_id = $orderId;
                $payment->transaction_id = $midtransTransactionId;

                if ($transactionStatus === 'pending') {
                    if ($extension->status === 'Menunggu') {
                        $payment->status = 'Menunggu Pembayaran';
                        $payment->save();
                    }

                    return;
                }

                if (in_array(
                    $transactionStatus,
                    ['deny', 'cancel', 'expire', 'failure'],
                    true
                )) {
                    $payment->status = $transactionStatus === 'expire' ? 'Kedaluwarsa' : 'Gagal';
                    $payment->save();

                    $extension->status = $transactionStatus === 'expire' ? 'Kedaluwarsa' : 'Gagal';
                    $extension->processed_at = $extension->processed_at ?? now();
                    $extension->save();

                    try {
                        app(\App\Services\BookingExpiryService::class)->restoreVoucherForExtension((int) $extension->id);
                    } catch (\Throwable $e) {
                        report($e);
                    }

                    // Booking awal tetap Lunas.
                    $user = User::find($extension->user_id);

                    if ($user) {
                        $user->notify(new ArenaUserNotification(
                            'Pembayaran Perpanjangan Gagal',
                            'Pembayaran perpanjangan booking #'
                                . $extension->booking_id
                                . ' gagal atau kedaluwarsa. Booking awal tetap berlaku.',
                            route('user.bookings', [], false),
                            'booking_extension',
                            true,
                            ['reference_id' => (string) $extension->booking_id, 'booking_id' => (string) $extension->booking_id, 'extension_id' => (string) $extension->id, 'action' => 'extension_payment_failed']
                        ));
                    }
                }

                return;
            }

            // Alur kegagalan booking awal tetap seperti sebelumnya.
            $booking = Booking::whereKey($payment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $payment->status === 'Lunas'
                || $booking->status === 'Lunas'
            ) {
                return;
            }

            $payment->midtrans_order_id = $orderId;
            $payment->transaction_id = $midtransTransactionId;

            if ($transactionStatus === 'pending') {
                if (
                    $payment->status === 'Gagal'
                    || $booking->status === 'Dibatalkan'
                ) {
                    return;
                }

                $payment->status = 'Menunggu';
                $payment->save();

                return;
            }

            if (in_array(
                $transactionStatus,
                ['deny', 'cancel', 'expire', 'failure'],
                true
            )) {
                if (
                    in_array($payment->status, ['Gagal', 'Expired', 'Kedaluwarsa'], true)
                    && in_array($booking->status, ['Dibatalkan', 'Expired'], true)
                ) {
                    return;
                }

                $payment->status = $transactionStatus === 'expire' ? 'Kedaluwarsa' : 'Gagal';
                $payment->save();

                $booking->status = 'Dibatalkan';
                $booking->save();

                // Kembalikan kuota promo dan simpan riwayat status.
                try {
                    app(\App\Services\PromoService::class)->releaseForBooking($booking);
                } catch (\Throwable $e) {
                    report($e);
                }
                try {
                    app(\App\Services\BookingExpiryService::class)->restoreVoucherForBooking((int) $booking->id);
                } catch (\Throwable $e) {
                    report($e);
                }
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('booking_status_logs')) {
                        \App\Models\BookingStatusLog::create([
                            'booking_id' => $booking->id,
                            'from_status' => 'Menunggu',
                            'to_status' => 'Dibatalkan',
                            'reason' => 'Midtrans mengirim status ' . $transactionStatus . '.',
                        ]);
                    }
                } catch (\Throwable $e) {
                    report($e);
                }

                // Lepaskan slot agar bisa dipesan user lain (idempotent)
                try {
                    if (class_exists(\App\Models\BookingSlot::class)) {
                        \App\Models\BookingSlot::where('booking_id', $booking->id)->delete();
                    }
                } catch (\Throwable $e) {
                    Log::warning('Gagal melepas booking slot saat pembayaran gagal/expire', [
                        'booking_id' => $booking->id,
                        'payment_id' => $payment->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                $user = User::find($booking->user_id);

                if ($user) {
                    $label = $transactionStatus === 'expire'
                        ? 'Kedaluwarsa'
                        : (
                            $transactionStatus === 'cancel'
                                ? 'Dibatalkan'
                                : 'Gagal'
                        );

                    $user->notify(new ArenaUserNotification(
                        'Pembayaran ' . $label,
                        'Pembayaran booking #' . $booking->id
                            . ' ' . strtolower($label) . '.',
                        route('user.bookings', [], false),
                        'payment',
                        true,
                        ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'payment_' . $transactionStatus]
                    ));
                }
            }
        }, 3);
    }

    /**
     * PEMBAYARAN BOOKING AWAL BERHASIL
     */
    private function markPaymentAsPaid(
        string $orderId,
        string $midtransTransactionId,
        string $grossAmount
    ): void {
        DB::transaction(function () use (
            $orderId,
            $midtransTransactionId,
            $grossAmount
        ): void {
            $payment = $this->findPaymentByOrderId($orderId)
                ->lockForUpdate()
                ->firstOrFail();

            // Mencegah pembayaran extension masuk ke alur poin booking awal.
            if ($payment->booking_extension_id) {
                throw new RuntimeException(
                    'Pembayaran ini merupakan pembayaran perpanjangan.'
                );
            }

            $booking = Booking::whereKey($payment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            $notifiedMinor = $this->toMinorUnits($grossAmount);
            $bookingMinor = $this->toMinorUnits(
                (string) $booking->total_price
            );
            $paymentMinor = $this->toMinorUnits(
                (string) $payment->amount
            );

            if (
                $notifiedMinor !== $bookingMinor
                || $paymentMinor !== $bookingMinor
            ) {
                throw new RuntimeException(
                    'Nominal Midtrans tidak cocok dengan total booking.'
                );
            }

            $user = User::whereKey($booking->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $alreadyPaid = $payment->status === 'Lunas'
                && $booking->status === 'Lunas';

            if ($alreadyPaid) {
                $payment->save();
                return;
            }

            // Pembayaran sukses datang setelah booking dibatalkan/kedaluwarsa.
            // Slot sudah dilepas untuk user lain, jadi booking TIDAK diaktifkan
            // kembali otomatis. Dana dicatat untuk rekonsiliasi manual.
            $bookingCancelled = in_array(
                strtolower((string) $booking->status),
                ['dibatalkan', 'batal', 'expired', 'kedaluwarsa'],
                true
            );

            if ($bookingCancelled) {
                $wasReconciliation = strtolower((string) $payment->status) === 'perlu rekonsiliasi';

                $payment->midtrans_order_id = $orderId;
                $payment->transaction_id = $midtransTransactionId;
                $payment->status = 'Perlu Rekonsiliasi';
                $payment->paid_at = $payment->paid_at ?? now();
                $payment->save();

                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('booking_status_logs')) {
                        \App\Models\BookingStatusLog::create([
                            'booking_id' => $booking->id,
                            'from_status' => (string) $booking->status,
                            'to_status' => (string) $booking->status,
                            'reason' => 'Pembayaran Midtrans sukses setelah booking dibatalkan/kedaluwarsa. Perlu rekonsiliasi manual oleh admin.',
                        ]);
                    }
                } catch (\Throwable $e) {
                    report($e);
                }

                if (! $wasReconciliation) {
                    try {
                        $user->notify(new ArenaUserNotification(
                            'Pembayaran Perlu Rekonsiliasi',
                            'Pembayaran booking #' . $booking->id . ' diterima setelah booking dibatalkan karena melewati batas waktu. Tim ArenaSports akan menghubungi Anda untuk penanganan lebih lanjut.',
                            route('user.bookings', [], false),
                            'payment',
                            true,
                            ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'payment_reconciliation']
                        ));
                    } catch (\Throwable $e) {
                        report($e);
                    }

                    $superadmins = User::where('role', 'superadmin')
                        ->where('status', 'Aktif')
                        ->get();

                    foreach ($superadmins as $superadmin) {
                        try {
                            $superadmin->notify(new ArenaUserNotification(
                                'Pembayaran Terlambat Perlu Rekonsiliasi',
                                'Booking #' . $booking->id . ' sudah dibatalkan, tetapi pembayaran Midtrans sebesar Rp ' . number_format((float) $payment->amount, 0, ',', '.') . ' tetap masuk. Periksa untuk rekonsiliasi manual.',
                                route('admin.payments', [], false),
                                'payment',
                                false,
                                ['reference_id' => (string) $payment->id, 'payment_id' => (string) $payment->id, 'action' => 'payment_reconciliation']
                            ));
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    }
                }

                Log::warning('Pembayaran Midtrans sukses untuk booking yang sudah dibatalkan.', [
                    'payment_id' => $payment->id,
                    'booking_id' => $booking->id,
                    'order_id' => $orderId,
                ]);

                return;
            }

            // Poin hanya diberikan sekali untuk pembayaran yang benar-benar mengaktifkan booking.
            if (! $payment->reward_points_awarded) {
                $booking->loadMissing('lapangan');
                $venueId = $booking->lapangan?->venue_id ? (int) $booking->lapangan->venue_id : null;
                app(\App\Services\PointService::class)->awardBookingPoints($user, $venueId);
                $payment->reward_points_awarded = true;
            }

            $payment->midtrans_order_id = $orderId;
            $payment->transaction_id = $midtransTransactionId;
            $payment->status = 'Lunas';
            $payment->paid_at = $payment->paid_at ?? now();
            $payment->save();

            $booking->status = 'Lunas';
            $booking->save();

            Log::info('Pembayaran booking berhasil disinkronkan.', [
                'payment_id' => $payment->id,
                'booking_id' => $booking->id,
                'order_id' => $orderId,
            ]);

            $user->notify(new ArenaUserNotification(
                'Pembayaran Berhasil',
                'Pembayaran booking #' . $booking->id
                    . ' berhasil. Anda mendapatkan 10 poin.',
                route('user.bookings', [], false),
                'payment',
                true,
                ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'payment_success']
            ));
        }, 3);
    }

    /**
     * CARI PEMBAYARAN BERDASARKAN ORDER ID / TRANSACTION ID
     */
    private function findPaymentByOrderId(string $orderId)
    {
        return Payment::where('midtrans_order_id', $orderId)
            ->orWhere('transaction_id', $orderId);
    }

    /**
     * Cari pembayaran lokal dari order_id maupun transaction_id.
     */
    private function locatePayment(
        string $orderId,
        string $transactionId = ''
    ): ?Payment {
        $query = Payment::query();

        $query->where(function ($inner) use ($orderId, $transactionId): void {
            $inner->where('midtrans_order_id', $orderId)
                ->orWhere('transaction_id', $orderId);

            if ($transactionId !== '') {
                $inner->orWhere('midtrans_order_id', $transactionId)
                    ->orWhere('transaction_id', $transactionId);
            }
        });

        return $query->latest('id')->first();
    }

    /**
     * Ambil status terverifikasi dari Midtrans dengan beberapa kandidat ID.
     */
    private function fetchVerifiedStatus(
        Payment $payment,
        string $orderId,
        string $transactionId
    ): object {
        $candidates = array_values(array_unique(array_filter([
            $payment->midtrans_order_id,
            $orderId,
            $payment->transaction_id,
            $transactionId,
        ])));

        $lastError = null;

        foreach ($candidates as $candidate) {
            try {
                $status = \Midtrans\Transaction::status((string) $candidate);
                $verifiedId = (string) ($status->transaction_id ?? '');

                if (
                    $transactionId !== ''
                    && $verifiedId !== ''
                    && $verifiedId !== $transactionId
                ) {
                    continue;
                }

                return $status;
            } catch (Throwable $e) {
                $lastError = $e;
            }
        }

        throw new RuntimeException(
            'Status Midtrans tidak dapat diverifikasi: '
            . ($lastError?->getMessage() ?? 'kandidat ID kosong.')
        );
    }

    /**
     * PASTIKAN PEMBAYARAN MILIK USER YANG SEDANG LOGIN.
     */
    private function authorizePayment(Request $request, Payment $payment): void
    {
        $payment->loadMissing(['booking', 'extension']);

        $userId = (int) $request->session()->get('admin_user_id');
        $ownerId = (int) (
            $payment->user_id
            ?: ($payment->booking?->user_id ?? $payment->extension?->user_id)
        );

        abort_unless($userId > 0 && $ownerId === $userId, 403);
    }

    private function paymentIsPaid(Payment $payment): bool
    {
        return in_array(
            strtolower((string) $payment->status),
            ['lunas', 'settlement', 'capture', 'success', 'selesai'],
            true
        );
    }

    /**
     * Ambil status terbaru dari Midtrans lalu sinkronkan ke database.
     */
    private function refreshPaymentFromMidtrans(Payment $payment, bool $throwOnError = false): void
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            if ($throwOnError) {
                throw new RuntimeException('Midtrans belum dikonfigurasi.');
            }
            return;
        }

        $this->configureMidtrans(
            $serverKey,
            (bool) config('services.midtrans.is_production')
        );

        try {
            $status = $this->fetchVerifiedStatus(
                $payment,
                (string) ($payment->midtrans_order_id ?? ''),
                (string) ($payment->transaction_id ?? '')
            );
        } catch (Throwable $e) {
            Log::warning('Gagal mengambil status Midtrans.', [
                'payment_id' => $payment->id,
                'message' => $e->getMessage(),
            ]);

            if ($throwOnError) {
                throw $e;
            }

            return;
        }

        $transactionId = (string) ($status->transaction_id ?? '');
        $orderId = (string) (
            $payment->midtrans_order_id
            ?: ($status->order_id ?? '')
        );
        $statusCode = (string) ($status->status_code ?? '');
        $grossAmount = (string) ($status->gross_amount ?? '');
        $transactionStatus = strtolower(
            (string) ($status->transaction_status ?? '')
        );
        $fraudStatus = strtolower(
            (string) ($status->fraud_status ?? '')
        );

        if ($orderId === '' || $transactionId === '') {
            return;
        }

        if ($this->isSuccessfulStatus(
            $statusCode,
            $transactionStatus,
            $fraudStatus
        )) {
            if ($payment->booking_extension_id) {
                $this->markExtensionPaymentAsPaid(
                    $orderId,
                    $transactionId,
                    $grossAmount
                );
            } else {
                $this->markPaymentAsPaid(
                    $orderId,
                    $transactionId,
                    $grossAmount
                );
            }

            return;
        }

        $this->handleUnsuccessfulPayment(
            $orderId,
            $transactionId,
            $transactionStatus
        );
    }

    /**
     * Normalisasi nomor telepon ke format 62xxxxxxxxxx.
     */
    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * KONFIGURASI MIDTRANS
     */
    private function configureMidtrans(
        string $serverKey,
        bool $isProduction
    ): void {
        \Midtrans\Config::$serverKey = $serverKey;
        \Midtrans\Config::$isProduction = $isProduction;
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;
    }

    /**
     * CEK STATUS BERHASIL
     */
    private function isSuccessfulStatus(
        string $statusCode,
        string $transactionStatus,
        string $fraudStatus
    ): bool {
        return (
            $transactionStatus === 'settlement'
            && $statusCode === '200'
        ) || (
            $transactionStatus === 'capture'
            && $statusCode === '200'
            && in_array($fraudStatus, ['', 'accept'], true)
        );
    }

    /**
     * KONVERSI NOMINAL KE SATUAN MINOR
     */
    private function toMinorUnits(string $amount): int
    {
        if (!is_numeric($amount)) {
            throw new RuntimeException(
                'Nominal Midtrans tidak valid.'
            );
        }

        return (int) round(((float) $amount) * 100);
    }
}


