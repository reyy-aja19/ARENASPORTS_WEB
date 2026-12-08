@extends('layouts.user')

@section('content')
<style>
.success-shell{max-width:760px;margin:0 auto;padding-bottom:40px}
.success-hero{padding:28px 20px 8px;text-align:center}
.success-icon{width:72px;height:72px;margin:0 auto 14px;display:grid;place-items:center;border-radius:50%;background:#16a06a;color:#fff;font-size:32px;box-shadow:0 10px 24px rgba(22,160,106,.28)}
.success-hero h2{margin:0 0 6px;font-size:clamp(24px,3vw,30px);font-weight:800;color:#113a28}
.success-hero p{margin:0;color:#537567;font-size:14px}
.receipt{width:100%;max-width:320px;margin:20px auto 0;background:#fff;padding:18px 14px;border:1px solid #e5e7eb;font-family:"Courier New",Courier,monospace;color:#111827}
.receipt .center{text-align:center}
.receipt .brand{font-size:18px;font-weight:700;letter-spacing:1px;margin:0}
.receipt .subtitle{font-size:11px;font-weight:700;margin:4px 0 2px}
.receipt .muted{font-size:10px;color:#374151}
.receipt .dash{margin:10px 0;border-top:1px dashed #6b7280}
.receipt .row{display:flex;justify-content:space-between;gap:10px;font-size:10.5px;margin-bottom:4px;align-items:flex-start}
.receipt .row .label{width:34%;flex:0 0 34%;color:#374151}
.receipt .row .sep{width:8px;flex:0 0 8px}
.receipt .row .value{flex:1;text-align:right;font-weight:700;word-break:break-word}
.receipt .total{display:flex;justify-content:space-between;gap:10px;font-size:13px;font-weight:700;margin-top:2px}
.receipt .status{margin:8px 0 2px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px}
.receipt .thanks{margin-top:2px;text-align:center;font-size:11px;font-weight:700}
.receipt .note{text-align:center;font-size:9px;color:#374151;line-height:1.5;margin-top:4px}
.success-actions{max-width:760px;margin:18px auto 0;display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.success-btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:10px;padding:11px 16px;font-weight:700;cursor:pointer;font-size:13px;text-decoration:none;background:#087847;color:#fff}
.success-btn.secondary{background:#e5e7eb;color:#111827}
.success-btn.warn{background:#d97706;color:#fff}
@media print{
    body{padding:0;background:#fff}
    .receipt{max-width:none;border:0;margin:0}
    .no-print,.success-shell .success-actions{display:none!important}
    .success-shell{padding-bottom:0}
    .success-hero{display:none!important}
}
@page{margin:0}
</style>

@php
    $booking = $booking ?? $payment->booking;
    $paidStatuses = ['lunas', 'settlement', 'capture', 'success', 'paid', 'selesai'];
    $isExtension = (bool) ($payment->booking_extension_id || $payment->extension);

    $isPaid = in_array(strtolower((string) $payment->status), $paidStatuses, true);
    if (! $isExtension && ! $isPaid) {
        $isPaid = in_array(strtolower((string) ($booking?->status ?? '')), ['lunas', 'selesai'], true);
    }

    $extension = $payment->extension;
    if ($isExtension && $extension) {
        $timeLabel = trim(
            substr((string) $extension->previous_end_time, 0, 5) . ' - ' .
            substr((string) $extension->new_end_time, 0, 5),
            ' -'
        );
        $hours = (int) $extension->hours;
    } else {
        $timeLabel = trim(
            substr((string) ($booking?->start_time ?? ''), 0, 5) . ' - ' .
            substr((string) ($booking?->end_time ?? ''), 0, 5),
            ' -'
        );
        $hours = (int) ($booking?->hours ?? 1);
    }

    $methodRaw = strtolower((string) ($payment->method ?: $booking?->payment_method ?: 'cash'));
    $method = match ($methodRaw) {
        'cash' => 'CASH / TUNAI',
        'midtrans' => 'MIDTRANS',
        default => strtoupper($methodRaw),
    };

    $receiptNumber = (string) (
        $payment->transaction_id
        ?: (($isExtension ? 'EXT-' : 'PAY-') . str_pad((string) $payment->id, 8, '0', STR_PAD_LEFT))
    );
    $receiptTitle = $isPaid ? 'STRUK BUKTI PEMBAYARAN' : 'STATUS PEMBAYARAN';

    $venueName = $booking?->lapangan?->venue?->name
        ?? $booking?->lapangan?->venue?->nama
        ?? '-';
    $address = $booking?->lapangan?->venue?->address ?? '';
    $customer = $booking?->user?->name ?? $payment->user?->name ?? $user->name ?? '-';
    $amount = (float) ($payment->amount ?? $booking?->total_price ?? 0);
    $statusRaw = strtolower((string) ($payment->status ?? ''));
    $isPending = in_array($statusRaw, ['menunggu', 'pending', 'menunggu pembayaran'], true);
    $isFailed = in_array($statusRaw, ['gagal', 'deny', 'cancel', 'dibatalkan', 'expired', 'kedaluwarsa'], true);
    $statusText = $isPaid ? 'LUNAS' : ($isPending ? 'MENUNGGU PEMBAYARAN' : 'BELUM LUNAS / GAGAL');
    $heroIcon = $isPaid ? '✓' : ($isPending ? '⏳' : '!');
    $heroTitle = $isPaid ? 'Pembayaran Berhasil!' : ($isPending ? 'Menunggu Pembayaran' : 'Pembayaran Belum Berhasil');
    $heroDesc = $isPaid
        ? ($isExtension ? __('Pembayaran perpanjangan booking telah dikonfirmasi.') : __('Pembayaran Anda berhasil. Tiket booking sudah tersedia.'))
        : ($isPending
            ? __('Pembayaran Anda belum terkonfirmasi. Jika sudah membayar (mis. DANA/QRIS), status bisa butuh beberapa saat untuk diperbarui.'))
            : __('Pembayaran belum selesai, dibatalkan, atau kedaluwarsa. Silakan buat pembayaran baru jika masih ingin booking.'));
    $heroBg = $isPaid ? '#16a06a' : ($isPending ? '#d97706' : '#dc2626');
@endphp

<div class="success-shell no-print">
    <div class="success-hero">
        <div class="success-icon" style="background:{{ $heroBg }};box-shadow:0 10px 24px rgba(0,0,0,.12)">{{ $heroIcon }}</div>
        <h2>{{ $heroTitle }}</h2>
        <p>{{ $heroDesc }}</p>
        @if(session('warning'))
            <div style="margin:14px auto 0;max-width:560px;padding:12px 14px;border-radius:10px;background:#fff8e8;border:1px solid #f2dfb3;color:#805a12;font-size:13px;line-height:1.6;text-align:left;">
                {{ session('warning') }}
            </div>
        @endif
        @if(session('error'))
            <div style="margin:14px auto 0;max-width:560px;padding:12px 14px;border-radius:10px;background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;font-size:13px;line-height:1.6;text-align:left;">
                {{ session('error') }}
            </div>
        @endif
        @if(session('success'))
            <div style="margin:14px auto 0;max-width:560px;padding:12px 14px;border-radius:10px;background:#ecfdf5;border:1px solid #bbf7d0;color:#166534;font-size:13px;line-height:1.6;text-align:left;">
                {{ session('success') }}
            </div>
        @endif
    </div>
</div>

<main class="receipt">
    <div class="center">
        <p class="brand">ARENASPORTS</p>
        <div class="subtitle">{{ $receiptTitle }}</div>
        <div class="muted">No. {{ $receiptNumber }}</div>
        <div class="muted">Booking #{{ $booking?->id ?? '-' }}{{ $isExtension ? ' (Perpanjangan)' : '' }}</div>
    </div>

    <div class="dash"></div>
    <div class="row"><div class="label">Tanggal Cetak</div><div class="sep">:</div><div class="value">{{ now()->format('d/m/Y H:i') }}</div></div>
    <div class="row"><div class="label">Tgl Bayar</div><div class="sep">:</div><div class="value">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</div></div>
    <div class="row"><div class="label">Status</div><div class="sep">:</div><div class="value">{{ $statusText }}</div></div>
    <div class="dash"></div>

    <div class="row"><div class="label">Pemesan</div><div class="sep">:</div><div class="value">{{ $customer }}</div></div>
    <div class="row"><div class="label">Venue</div><div class="sep">:</div><div class="value">{{ $venueName }}</div></div>
    <div class="row"><div class="label">Lapangan</div><div class="sep">:</div><div class="value">{{ $booking?->lapangan?->nama ?? '-' }}</div></div>
    @if($address)
    <div class="row"><div class="label">Alamat</div><div class="sep">:</div><div class="value">{{ $address }}</div></div>
    @endif
    <div class="row"><div class="label">Tanggal Main</div><div class="sep">:</div><div class="value">{{ $booking?->booking_date?->format('d/m/Y') ?? '-' }}</div></div>
    <div class="row"><div class="label">Jam</div><div class="sep">:</div><div class="value">{{ $timeLabel ?: '-' }}</div></div>
    <div class="row"><div class="label">Durasi</div><div class="sep">:</div><div class="value">{{ $hours }} Jam</div></div>
    <div class="row"><div class="label">Metode</div><div class="sep">:</div><div class="value">{{ $method }}</div></div>

    <div class="dash"></div>
    <div class="total"><span>TOTAL</span><span>Rp {{ number_format($amount, 0, ',', '.') }}</span></div>
    <div class="status">{{ $statusText }}</div>
    <div class="thanks">{{ $isPaid ? 'TERIMA KASIH' : 'SIMPAN BUKTI INI' }}</div>
    <div class="note">{{ $isPaid ? 'Struk ini adalah bukti pembayaran yang sah.' : 'Status pembayaran belum lunas. Jika sudah membayar, lakukan cek status.' }}</div>
</main>

<div class="success-shell no-print">
    <div class="success-actions">
        @if($isPending && strtolower((string) $payment->method) === 'midtrans')
            <a class="success-btn warn" href="{{ route('user.payments.status', $payment) }}">
                <i class="fa-solid fa-rotate"></i> {{ __('Cek Status Pembayaran') }}
            </a>
        @endif
        @if($booking && $isPaid)
            <a class="success-btn" href="{{ route('user.bookings.ticket', $booking) }}">
                <i class="fa-solid fa-ticket"></i> {{ __('Lihat Tiket & QR') }}
            </a>
        @endif
        <button class="success-btn secondary" type="button" onclick="window.print()">
            <i class="fa-solid fa-print"></i> {{ __('Cetak Struk') }}
        </button>
        @if($booking)
            <a class="success-btn secondary" href="{{ route('user.bookings') }}">
                <i class="fa-solid fa-calendar-check"></i> {{ __('Booking Saya') }}
            </a>
        @else
            <a class="success-btn secondary" href="{{ route('user.bookings') }}">
                <i class="fa-solid fa-calendar-check"></i> {{ __('Booking Saya') }}
            </a>
        @endif
    </div>
</div>
@endsection
