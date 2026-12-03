@php
    $booking = $payment->booking;
    $extension = $payment->extension;
    $isExtension = (bool) ($payment->booking_extension_id || $extension);
    $isPaid = in_array(strtolower((string) $payment->status), ['lunas', 'settlement', 'capture', 'success', 'paid', 'selesai'], true);

    if ($isExtension && $extension) {
        $timeLabel = trim(
            substr((string) $extension->previous_end_time, 0, 5) . ' - ' .
            substr((string) $extension->new_end_time, 0, 5),
            ' -'
        );
        $hours = (int) $extension->hours;
    } else {
        $slots = $booking?->slots && $booking->slots->count() ? $booking->slots : collect();
        $timeLabel = $slots->isNotEmpty()
            ? $slots->pluck('start_time')->map(fn ($t) => substr((string) $t, 0, 5))->implode(', ')
            : trim(substr((string) ($booking?->start_time ?? ''), 0, 5) . ' - ' . substr((string) ($booking?->end_time ?? ''), 0, 5), ' -');
        $hours = $slots->isNotEmpty() ? $slots->count() : (int) ($booking?->hours ?? 1);
    }

    $venueName = $booking?->lapangan?->venue?->name ?? $booking?->lapangan?->venue?->nama ?? '-';
    $address = $booking?->lapangan?->venue?->address ?? '';
    $customer = $booking?->user?->name ?? $payment->user?->name ?? '-';
    $method = strtoupper((string) ($payment->method ?: 'CASH'));
    if ($method === 'CASH') $method = 'CASH / TUNAI';

    $receiptNumber = (string) (
        $payment->transaction_id
        ?: (($isExtension ? 'EXT-' : 'PAY-') . str_pad((string) $payment->id, 8, '0', STR_PAD_LEFT))
    );
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran {{ $receiptNumber }} - ArenaSports</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;padding:20px;background:#f3f4f6;color:#111827;font-family:"Courier New",Courier,monospace}
        .receipt{width:100%;max-width:320px;margin:0 auto;background:#fff;padding:18px 14px;border:1px solid #e5e7eb}
        .center{text-align:center}
        .brand{font-size:18px;font-weight:700;letter-spacing:1px;margin:0}
        .subtitle{font-size:11px;font-weight:700;margin:4px 0 2px}
        .muted{font-size:10px;color:#374151}
        .dash{margin:10px 0;border-top:1px dashed #6b7280}
        .row{display:flex;justify-content:space-between;gap:10px;font-size:10.5px;margin-bottom:4px;align-items:flex-start}
        .row .label{width:34%;flex:0 0 34%;color:#374151}
        .row .sep{width:8px;flex:0 0 8px}
        .row .value{flex:1;text-align:right;font-weight:700;word-break:break-word}
        .total{display:flex;justify-content:space-between;gap:10px;font-size:13px;font-weight:700;margin-top:2px}
        .status{margin:8px 0 2px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px}
        .thanks{margin-top:2px;text-align:center;font-size:11px;font-weight:700}
        .note{text-align:center;font-size:9px;color:#374151;line-height:1.5;margin-top:4px}
        .actions{max-width:760px;margin:14px auto 0;display:flex;gap:8px;justify-content:center;flex-wrap:wrap;font-family:Arial,sans-serif}
        .btn{border:0;border-radius:8px;padding:10px 14px;font-weight:700;cursor:pointer;font-family:Arial,sans-serif;font-size:12px}
        .btn-print{background:#087847;color:#fff}
        .btn-pdf{background:#0f766e;color:#fff}
        .btn-close{background:#e5e7eb;color:#111827}
        .btn-size{background:#fff;border:1px solid #cbd5e1;color:#334155}
        .btn-size.active{background:#087847;color:#fff;border-color:#087847}
        body.size-58 .receipt{max-width:220px;padding:12px 8px}
        body.size-58 .brand{font-size:15px}
        body.size-58 .row,body.size-58 .muted,body.size-58 .note{font-size:9px}
        body.size-58 .total{font-size:11px}
        body.size-a4 .receipt{max-width:720px;padding:28px;font-family:Arial,sans-serif}
        body.size-a4 .row,body.size-a4 .muted,body.size-a4 .note,body.size-a4 .subtitle{font-size:13px}
        body.size-a4 .brand{font-size:28px}
        body.size-a4 .total{font-size:18px}
        @media print{body{padding:0;background:#fff}.receipt{max-width:none;border:0;margin:0}.actions{display:none!important}body.size-58 .receipt{width:58mm;padding:3mm}body.size-80 .receipt{width:80mm;padding:4mm}body.size-a4 .receipt{width:auto;max-width:none;padding:10mm;font-family:Arial,sans-serif}}
        @page{margin:0}
    </style>
</head>
<body class="size-80">
<main class="receipt">
    <div class="center">
        <p class="brand">ARENASPORTS</p>
        <div class="subtitle">STRUK BUKTI PEMBAYARAN</div>
        <div class="muted">No. {{ $receiptNumber }}</div>
        <div class="muted">Booking #{{ $booking?->id ?? '-' }}{{ $isExtension ? ' (Perpanjangan)' : '' }}</div>
    </div>

    <div class="dash"></div>
    <div class="row"><div class="label">Tanggal Cetak</div><div class="sep">:</div><div class="value">{{ now()->format('d/m/Y H:i') }}</div></div>
    <div class="row"><div class="label">Tgl Bayar</div><div class="sep">:</div><div class="value">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</div></div>
    <div class="row"><div class="label">Status</div><div class="sep">:</div><div class="value">{{ $isPaid ? 'LUNAS' : strtoupper((string) ($payment->status ?? '-')) }}</div></div>
    <div class="dash"></div>

    <div class="row"><div class="label">Pemesan</div><div class="sep">:</div><div class="value">{{ $customer }}</div></div>
    <div class="row"><div class="label">Venue</div><div class="sep">:</div><div class="value">{{ $venueName }}</div></div>
    <div class="row"><div class="label">Lapangan</div><div class="sep">:</div><div class="value">{{ $booking?->lapangan?->nama ?? '-' }}</div></div>
    @if($address)
    <div class="row"><div class="label">Alamat</div><div class="sep">:</div><div class="value">{{ $address }}</div></div>
    @endif
    <div class="dash"></div>

    <div class="row"><div class="label">Tgl Booking</div><div class="sep">:</div><div class="value">{{ $booking?->booking_date?->format('d/m/Y') ?? '-' }}</div></div>
    <div class="row"><div class="label">Waktu</div><div class="sep">:</div><div class="value">{{ $timeLabel ?: '-' }}</div></div>
    <div class="row"><div class="label">Durasi</div><div class="sep">:</div><div class="value">{{ $hours }} jam</div></div>
    <div class="row"><div class="label">Metode</div><div class="sep">:</div><div class="value">{{ $method }}</div></div>
    @if($isExtension)
    <div class="row"><div class="label">Jenis</div><div class="sep">:</div><div class="value">PERPANJANGAN</div></div>
    @endif
    <div class="dash"></div>

    <div class="total"><span>TOTAL</span><span>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span></div>
    <div class="status">{{ $isPaid ? '*** LUNAS ***' : '*** BELUM LUNAS ***' }}</div>
    <div class="dash"></div>

    <div class="thanks">Terima kasih</div>
    <div class="note">Simpan struk ini sebagai bukti booking/pembayaran.</div>
</main>

<div class="actions">
    <button class="btn btn-size" type="button" data-size="58" onclick="setReceiptSize('58')">58mm</button>
    <button class="btn btn-size active" type="button" data-size="80" onclick="setReceiptSize('80')">80mm</button>
    <button class="btn btn-size" type="button" data-size="a4" onclick="setReceiptSize('a4')">A4</button>
    <button class="btn btn-print" type="button" onclick="window.print()">Cetak Struk</button>
    <button class="btn btn-pdf" type="button" onclick="setReceiptSize('a4'); window.print()">Download PDF</button>
    <button class="btn btn-close" type="button" onclick="window.close()">Tutup</button>
</div>
<script>
function setReceiptSize(size) {
    document.body.classList.remove('size-58','size-80','size-a4');
    document.body.classList.add('size-' + size);
    document.querySelectorAll('.btn-size').forEach(function(btn){
        btn.classList.toggle('active', btn.dataset.size === String(size));
    });
    const styleId = 'receipt-page-size';
    let style = document.getElementById(styleId);
    if (!style) { style = document.createElement('style'); style.id = styleId; document.head.appendChild(style); }
    const pageSize = size === '58' ? '58mm auto' : (size === 'a4' ? 'A4' : '80mm auto');
    const margin = size === 'a4' ? '10mm' : '0';
    style.textContent = '@media print { @page { size: ' + pageSize + '; margin: ' + margin + '; } }';
}
setReceiptSize('80');
</script>
</body>
</html>
