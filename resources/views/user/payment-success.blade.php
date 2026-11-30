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
.success-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px;justify-content:center}
.success-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:11px;padding:12px 18px;background:#13785f;color:#fff;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none}
.success-btn:hover{filter:brightness(.94);color:#fff}
.success-btn.secondary{background:#edf5f2;color:#176e5b}
@media print{
  body *{visibility:hidden!important}
  .receipt,.receipt *{visibility:visible!important}
  .receipt{position:absolute;left:0;top:0;width:80mm;max-width:none;border:0;margin:0;padding:4mm}
  @page{size:80mm auto;margin:0}
}
@media(max-width:600px){.success-actions .success-btn{width:100%}}
</style>

@php
    $isPaid = in_array(strtolower((string) $payment->status), ['lunas','settlement','capture','success','paid','selesai'], true);
    $slots = $booking?->slots && $booking->slots->count() ? $booking->slots : collect();
    $timeLabel = $slots->isNotEmpty()
        ? $slots->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->implode(', ')
        : ($booking ? substr((string) $booking->start_time,0,5) . ' - ' . substr((string) $booking->end_time,0,5) : '-');
    $hours = $slots->isNotEmpty() ? $slots->count() : (int) ($booking?->hours ?? 1);
    $venueName = $booking?->lapangan?->venue?->name ?? $booking?->lapangan?->venue?->nama ?? 'ArenaSports';
    $address = $booking?->lapangan?->venue?->address ?? '';
    $customer = $booking?->user?->name ?? auth()->user()?->name ?? '-';
    $method = strtoupper((string) ($payment->method ?? 'Midtrans'));
    if ($method === 'CASH') $method = 'CASH / TUNAI';
@endphp

<div class="success-shell">
    <div class="success-hero">
        <div class="success-icon"><i class="fa-solid fa-check"></i></div>
        <h2>{{ __('Pembayaran Berhasil!') }}</h2>
        <p>{{ __('Pembayaran sudah terverifikasi. Simpan struk ini sebagai bukti pembayaran.') }}</p>
    </div>

    <main class="receipt">
        <div class="center">
            <p class="brand">ARENASPORTS</p>
            <div class="subtitle">STRUK BUKTI PEMBAYARAN</div>
            <div class="muted">Booking #{{ $booking?->id ?? '-' }}</div>
        </div>

        <div class="dash"></div>
        <div class="row"><div class="label">Tanggal Cetak</div><div class="sep">:</div><div class="value">{{ now()->format('d/m/Y H:i') }}</div></div>
        <div class="row"><div class="label">Status</div><div class="sep">:</div><div class="value">{{ strtoupper((string) ($payment->status ?? '-')) }}</div></div>
        <div class="dash"></div>

        <div class="row"><div class="label">Pemesan</div><div class="sep">:</div><div class="value">{{ $customer }}</div></div>
        <div class="row"><div class="label">Venue</div><div class="sep">:</div><div class="value">{{ $venueName }}</div></div>
        <div class="row"><div class="label">Lapangan</div><div class="sep">:</div><div class="value">{{ $booking?->lapangan?->nama ?? '-' }}</div></div>
        @if($address)
        <div class="row"><div class="label">Alamat</div><div class="sep">:</div><div class="value">{{ $address }}</div></div>
        @endif
        <div class="dash"></div>

        <div class="row"><div class="label">Tgl Booking</div><div class="sep">:</div><div class="value">{{ $booking?->booking_date?->format('d/m/Y') ?? '-' }}</div></div>
        <div class="row"><div class="label">Waktu</div><div class="sep">:</div><div class="value">{{ $timeLabel }}</div></div>
        <div class="row"><div class="label">Durasi</div><div class="sep">:</div><div class="value">{{ $hours }} jam</div></div>
        <div class="row"><div class="label">Metode</div><div class="sep">:</div><div class="value">{{ $method }}</div></div>
        <div class="dash"></div>

        <div class="total"><span>TOTAL</span><span>Rp {{ number_format((float) ($amount ?? $payment->amount), 0, ',', '.') }}</span></div>
        <div class="status">{{ $isPaid ? '*** LUNAS ***' : '*** BELUM LUNAS ***' }}</div>
        <div class="dash"></div>

        <div class="thanks">Terima kasih</div>
        <div class="note">Simpan struk ini sebagai bukti booking/pembayaran.</div>
    </main>

    <div class="success-actions">
        @if($booking)
            <a class="success-btn" href="{{ route('user.bookings.ticket', $booking) }}">
                <i class="fa-solid fa-ticket"></i> {{ __('Lihat Tiket & QR') }}
            </a>
        @endif
        <button class="success-btn secondary" type="button" onclick="window.print()">
            <i class="fa-solid fa-print"></i> {{ __('Cetak Struk') }}
        </button>
        <a class="success-btn secondary" href="{{ route('user.bookings') }}">
            <i class="fa-solid fa-calendar-check"></i> {{ __('Booking Saya') }}
        </a>
    </div>
</div>
@endsection
