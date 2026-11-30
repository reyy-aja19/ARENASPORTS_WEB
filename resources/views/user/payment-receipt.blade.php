@php
    $booking = $booking ?? $payment->booking;
    $paidStatuses = ['lunas', 'settlement', 'capture', 'success', 'paid', 'selesai'];
    $isExtension = (bool) ($payment->booking_extension_id || $payment->extension);

    // Pembayaran perpanjangan TIDAK boleh ikut status booking induk, karena
    // booking induk sudah Lunas tetapi pembayaran perpanjangannya bisa masih
    // Menunggu.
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
    $receiptTitle = $isPaid ? 'STRUK BUKTI PEMBAYARAN' : 'BUKTI PEMESANAN';

    $venueName = $booking?->lapangan?->venue?->name
        ?? $booking?->lapangan?->venue?->nama
        ?? '-';
    $address = $booking?->lapangan?->venue?->address ?? '';
    $customer = $booking?->user?->name ?? $payment->user?->name ?? $user->name ?? '-';
    $amount = (float) ($payment->amount ?? $booking?->total_price ?? 0);
    $statusText = $isPaid ? 'LUNAS' : 'BELUM LUNAS';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $receiptTitle }} {{ $receiptNumber }} - ArenaSports</title>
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
        .actions{max-width:320px;margin:14px auto 0;display:flex;gap:8px;justify-content:center}
        .btn{border:0;border-radius:8px;padding:10px 14px;font-weight:700;cursor:pointer;font-family:Arial,sans-serif;font-size:12px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
        .btn-print{background:#087847;color:#fff}
        .btn-close{background:#e5e7eb;color:#111827}
        @media print{body{padding:0;background:#fff}.receipt{max-width:none;border:0;width:80mm;margin:0;padding:4mm}.actions{display:none!important}@page{size:80mm auto;margin:0}}
    </style>
</head>
<body>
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
    <div class="dash"></div>

    <div class="row"><div class="label">Tgl Booking</div><div class="sep">:</div><div class="value">{{ $booking?->booking_date?->format('d/m/Y') ?? '-' }}</div></div>
    <div class="row"><div class="label">Waktu</div><div class="sep">:</div><div class="value">{{ $timeLabel ?: '-' }}</div></div>
    <div class="row"><div class="label">Durasi</div><div class="sep">:</div><div class="value">{{ $hours }} jam</div></div>
    <div class="row"><div class="label">Metode</div><div class="sep">:</div><div class="value">{{ $method }}</div></div>
    @if($isExtension)
    <div class="row"><div class="label">Jenis</div><div class="sep">:</div><div class="value">PERPANJANGAN</div></div>
    @endif
    <div class="dash"></div>

    <div class="total"><span>TOTAL</span><span>Rp {{ number_format($amount, 0, ',', '.') }}</span></div>
    <div class="status">*** {{ $statusText }} ***</div>
    <div class="dash"></div>

    <div class="thanks">Terima kasih</div>
    <div class="note">
        @if($isPaid)
            Simpan struk ini sebagai bukti booking/pembayaran.
        @else
            Struk pembayaran diterbitkan otomatis setelah pembayaran dikonfirmasi lunas.
        @endif
    </div>
</main>

<div class="actions">
    <button class="btn btn-print" type="button" onclick="window.print()">{{ $isPaid ? 'Cetak Struk' : 'Cetak Tagihan' }}</button>
    <button class="btn btn-close" type="button" onclick="window.close()">Tutup</button>
</div>
</body>
</html>
