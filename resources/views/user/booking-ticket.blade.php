@extends('layouts.user')
@section('content')
<style>
.ticket-detail{max-width:900px;margin:0 auto;padding:10px 0 36px;color:#1d2b39}.ticket-paper{background:#fff;border:1px solid #e2e8ee;border-radius:22px;overflow:hidden;box-shadow:0 10px 35px rgba(25,42,60,.07)}.ticket-banner{padding:24px;background:#e8f7f1;display:flex;justify-content:space-between;gap:18px;align-items:center}.ticket-banner h1{margin:5px 0;font-size:28px}.ticket-banner p{margin:0;color:#617184}.ticket-code{font-weight:800;letter-spacing:.12em;color:#14785e}.ticket-content{display:grid;grid-template-columns:1fr 250px;gap:25px;padding:26px}.ticket-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.ticket-grid div{background:#f6f8fa;padding:14px;border-radius:12px}.ticket-grid small{display:block;color:#718096;margin-bottom:5px;font-size:11px}.ticket-grid strong{overflow-wrap:anywhere}.ticket-qr{text-align:center;border:1px dashed #cbd5df;border-radius:16px;padding:16px;align-self:start}.ticket-qr img{width:180px;height:180px;max-width:100%}.ticket-qr code{display:block;margin-top:10px;font-weight:800;overflow-wrap:anywhere}.ticket-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}.ticket-btn{display:inline-flex;padding:11px 15px;border-radius:10px;background:#13785f;color:white;text-decoration:none;font-weight:700;border:0;cursor:pointer}.ticket-btn.alt{background:#edf5f2;color:#176e5b}.ticket-note{padding:15px 26px;background:#fcfdfd;border-top:1px dashed #cbd5df;color:#687385;font-size:13px}@media(max-width:650px){.ticket-content{grid-template-columns:1fr}.ticket-banner{align-items:flex-start;flex-direction:column}.ticket-grid{grid-template-columns:1fr 1fr}}@page{size:A4;margin:12mm}@media print{.no-print,header,nav,footer,.u-chat{display:none!important}.ticket-detail{max-width:none;padding:0}.ticket-paper{box-shadow:none;border:1px solid #cbd5df}.ticket-banner,.ticket-grid div{-webkit-print-color-adjust:exact;print-color-adjust:exact}}

.cash-print-receipt{display:none}
@media print{
    @page{size:A4;margin:12mm}
    body{background:#fff!important}
    .ticket-detail.cash-booking{display:none!important}
    .cash-print-receipt{display:block!important;max-width:150mm;margin:0 auto;color:#172b25;font-family:Arial,sans-serif}
    .cash-receipt-card{border:1px solid #dce8e1;border-radius:16px;padding:10mm;background:#fff;break-inside:avoid}
    .cash-receipt-brand{text-align:center;font-size:25pt;font-weight:800;letter-spacing:.5px;color:#08784d}
    .cash-receipt-subtitle{text-align:center;font-size:11pt;color:#718096;margin-top:3px}
    .cash-receipt-rule{border-top:1px dashed #9bb9a8;margin:7mm 0}
    .cash-receipt-status{text-align:center;background:#e8f7ef;color:#08784d;font-size:16pt;font-weight:800;letter-spacing:1px;padding:4mm;border-radius:9px;margin-bottom:7mm;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .cash-receipt-rows{display:grid;gap:4mm}
    .cash-receipt-rows>div{display:flex;justify-content:space-between;align-items:flex-start;gap:8mm;font-size:11pt;line-height:1.35}
    .cash-receipt-rows span,.cash-receipt-total span{color:#718096}
    .cash-receipt-rows strong{text-align:right;color:#172b25;overflow-wrap:anywhere;max-width:58%}
    .cash-receipt-total{border-top:1px dashed #9bb9a8;margin-top:6mm;padding-top:5mm;display:flex;justify-content:space-between;align-items:center;font-size:14pt}
    .cash-receipt-total strong{font-size:19pt;color:#08784d}
    .cash-receipt-footer{border-top:1px dashed #9bb9a8;margin-top:8mm;padding-top:6mm;text-align:center;color:#718096;font-size:10pt;line-height:1.6}
}

</style>
@php
    $isCashReceipt = strtolower((string) $booking->payment?->method) === 'cash';
    $receiptTransactionId = (string) ($booking->payment?->transaction_id ?: ('CASH-' . str_pad((string) ($booking->payment?->id ?? $booking->id), 8, '0', STR_PAD_LEFT)));
    $receiptNumber = 'AS-' . strtoupper($receiptTransactionId);
    $receiptPaidAt = $booking->payment?->paid_at ?? $booking->updated_at;
@endphp

@if($isCashReceipt)
<section class="cash-print-receipt" aria-hidden="true">
    <div class="cash-receipt-card">
        <div class="cash-receipt-brand">ARENASPORTS</div>
        <div class="cash-receipt-subtitle">BUKTI PEMBAYARAN RESMI</div>
        <div class="cash-receipt-rule"></div>
        <div class="cash-receipt-status">PEMBAYARAN LUNAS</div>
        <div class="cash-receipt-rows">
            <div><span>No. Struk</span><strong>{{ $receiptNumber }}</strong></div>
            <div><span>No. Booking</span><strong>#{{ $booking->id }}</strong></div>
            <div><span>Tanggal transaksi</span><strong>{{ $receiptPaidAt?->format('d/m/Y H:i') ?? '-' }}</strong></div>
            <div><span>Nama pemesan</span><strong>{{ $user->name ?? '-' }}</strong></div>
            <div><span>Venue</span><strong>{{ $booking->lapangan?->venue?->name ?? $booking->lapangan?->venue?->nama ?? '-' }}</strong></div>
            <div><span>Lapangan</span><strong>{{ $booking->lapangan?->nama ?? 'Lapangan' }}</strong></div>
            <div><span>Tanggal bermain</span><strong>{{ $booking->booking_date?->format('d/m/Y') ?? '-' }}</strong></div>
            <div><span>Jam bermain</span><strong>{{ $booking->slots && $booking->slots->count() ? $booking->slots->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->implode(', ') : substr((string) $booking->start_time, 0, 5) . ' - ' . substr((string) $booking->end_time, 0, 5) }}</strong></div>
            <div><span>Metode pembayaran</span><strong>CASH / TUNAI</strong></div>
            <div><span>ID transaksi</span><strong>{{ strtoupper($receiptTransactionId) }}</strong></div>
        </div>
        <div class="cash-receipt-total"><span>Total dibayar</span><strong>Rp {{ number_format((float) ($booking->payment?->amount ?? $booking->total_price), 0, ',', '.') }}</strong></div>
        <div class="cash-receipt-footer">
            Terima kasih telah menggunakan ArenaSports.<br>
            Struk ini merupakan bukti pembayaran untuk satu transaksi booking.
        </div>
    </div>
</section>
@endif

<div class="ticket-detail {{ $isCashReceipt ? 'cash-booking' : '' }}">
  <a class="ticket-btn alt no-print" href="{{ route('user.bookings') }}">← Kembali ke Booking Saya</a>
  <section class="ticket-paper" style="margin-top:18px">
    <header class="ticket-banner"><div><div class="ticket-code">ARENASPORTS · {{ strtolower((string) $booking->payment?->method) === 'cash' ? 'STRUK BUKTI PEMBAYARAN' : 'E-TICKET' }}</div><h1>{{ $booking->lapangan?->nama ?? 'Lapangan' }}</h1><p>{{ strtolower((string) $booking->payment?->method) === 'cash' ? __('Bukti pembayaran tunai yang telah dikonfirmasi oleh Admin Venue.') : __('Tunjukkan QR atau kode ini kepada petugas venue.') }}</p></div><strong style="color:#13785f">✓ {{ strtolower((string) $booking->payment?->method) === 'cash' ? 'CASH DITERIMA' : 'LUNAS' }}</strong></header>
    <div class="ticket-content">
      <div>
        <div class="ticket-grid">
          <div><small>{{ __('KODE TIKET') }}</small><strong>{{ $ticketCode }}</strong></div>
          <div><small>{{ __('NAMA PEMESAN') }}</small><strong>{{ $user->name }}</strong></div>
          <div><small>{{ __('TANGGAL BERMAIN') }}</small><strong>{{ $booking->booking_date?->format('d M Y') ?? '-' }}</strong></div>
          <div><small>{{ __('JAM BERMAIN') }}</small><strong>{{ $booking->slots && $booking->slots->count() ? $booking->slots->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->implode(', ') : substr((string) $booking->start_time, 0, 5) . ' - ' . substr((string) $booking->end_time, 0, 5) }}</strong></div>
          <div><small>{{ __('DURASI') }}</small><strong>{{ $booking->hours ?? 1 }} jam</strong></div>
          <div><small>{{ __('TOTAL DIBAYAR') }}</small><strong>Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</strong></div>
          <div><small>{{ __('STATUS PEMBAYARAN') }}</small><strong>{{ $booking->payment?->status ?? $booking->status }}</strong></div>
          <div><small>{{ __('ID PEMBAYARAN') }}</small><strong>{{ $booking->payment?->transaction_id ?? '-' }}</strong></div>
          <div><small>{{ __('METODE PEMBAYARAN') }}</small><strong>{{ strtoupper((string) ($booking->payment?->method ?? '-')) }}</strong></div>
          <div><small>{{ __('TANGGAL PEMBAYARAN') }}</small><strong>{{ $booking->payment?->paid_at?->format('d M Y H:i') ?? '-' }}</strong></div>
        </div>
        <div class="ticket-actions no-print"><button class="ticket-btn" onclick="window.print()">{{ strtolower((string) $booking->payment?->method) === 'cash' ? __('Cetak Struk / Simpan PDF') : __('Cetak Tiket / Simpan PDF') }}</button><a class="ticket-btn alt" href="{{ route('user.bookings') }}">{{ __('Booking Saya') }}</a></div>
      </div>
      @php
        $ticketQrText = "ArenaSports E-Ticket\n"
            . "Lapangan: " . ($booking->lapangan?->nama ?? '-') . "\n"
            . "Pemesan: " . ($user->name ?? '-') . "\n"
            . "Tanggal: " . ($booking->booking_date?->format('d M Y') ?? '-') . "\n"
            . "Jam: " . ($booking->slots && $booking->slots->count() ? $booking->slots->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->implode(', ') : substr((string) $booking->start_time, 0, 5) . '-' . substr((string) $booking->end_time, 0, 5)) . "\n"
            . "Metode: " . strtoupper((string) ($booking->payment?->method ?? '-')) . "\n"
            . "Pembayaran: " . ($booking->payment?->paid_at?->format('d-m-Y H:i') ?? '-') . "\n"
            . "Nominal: Rp " . number_format((float) $booking->total_price, 0, ',', '.') . "\n"
            . "Kode: " . $ticketCode;
      @endphp
      <aside class="ticket-qr"><div style="background:#fff;padding:10px;border-radius:12px;display:inline-block"><img src="https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=10&ecc=M&data={{ urlencode($ticketQrText) }}" alt="QR tiket {{ $ticketCode }}" style="width:180px;height:180px;display:block;image-rendering:pixelated"></div><small style="display:block;margin-top:10px;color:#4b5563;font-weight:700">{{ __('SCAN KODE TIKET') }}</small><code>{{ $ticketCode }}</code></aside>
    </div>
    <div class="ticket-note">{{ __('QR ini adalah identitas tiket booking. Petugas perlu mencocokkan kode dengan sistem ArenaSports sebelum menerima tiket.') }}</div>
  </section>
</div>
@endsection
