<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran #{{ $payment->id }} - ArenaSports</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:28px;background:#f3f6f4;color:#172b22;font-family:Arial,Helvetica,sans-serif}
        .receipt{width:100%;max-width:430px;margin:0 auto;background:#fff;border:1px solid #dce7e0;border-radius:14px;padding:26px;box-shadow:0 8px 28px rgba(15,60,40,.08)}
        .brand{text-align:center;border-bottom:1px dashed #aabbb0;padding-bottom:18px}.brand h1{margin:0;color:#087847;font-size:24px;letter-spacing:.5px}.brand p{margin:6px 0 0;color:#718078;font-size:12px}
        .paid{text-align:center;margin:18px 0;padding:9px;border-radius:8px;background:#e8f7ee;color:#087847;font-weight:800;letter-spacing:1px}
        .line{display:flex;justify-content:space-between;gap:16px;padding:8px 0;font-size:13px}.line span:first-child{color:#718078}.line strong{text-align:right;overflow-wrap:anywhere}
        .total{border-top:1px dashed #aabbb0;margin-top:10px;padding-top:15px;font-size:16px}.total strong{color:#087847;font-size:20px}
        .foot{text-align:center;border-top:1px dashed #aabbb0;margin-top:18px;padding-top:16px;color:#718078;font-size:11px;line-height:1.6}
        .actions{max-width:430px;margin:16px auto 0;display:flex;justify-content:center;gap:10px}.btn{border:0;border-radius:8px;padding:11px 17px;background:#087847;color:white;font-weight:700;cursor:pointer;text-decoration:none;font-size:13px}
        @media print{body{padding:0;background:#fff}.receipt{max-width:none;border:0;border-radius:0;box-shadow:none;padding:12mm}.actions{display:none!important}@page{size:auto;margin:8mm}}
    </style>
</head>
<body>
    <main class="receipt">
        <header class="brand"><h1>ARENASPORTS</h1><p>BUKTI PEMBAYARAN RESMI</p></header>
        <div class="paid">PEMBAYARAN LUNAS</div>
        <div class="line"><span>No. Struk</span><strong>AS-CASH-{{ str_pad((string) $payment->id, 8, '0', STR_PAD_LEFT) }}</strong></div>
        <div class="line"><span>No. Booking</span><strong>#{{ $payment->booking->id }}</strong></div>
        <div class="line"><span>Tanggal transaksi</span><strong>{{ optional($payment->paid_at ?? $payment->updated_at)->format('d/m/Y H:i') ?? '-' }}</strong></div>
        <div class="line"><span>Nama pemesan</span><strong>{{ $payment->booking->user?->name ?? $payment->user?->name ?? '-' }}</strong></div>
        <div class="line"><span>Venue</span><strong>{{ $payment->booking->lapangan?->venue?->name ?? '-' }}</strong></div>
        <div class="line"><span>Lapangan</span><strong>{{ $payment->booking->lapangan?->nama ?? '-' }}</strong></div>
        <div class="line"><span>Tanggal bermain</span><strong>{{ $payment->booking->booking_date?->format('d/m/Y') ?? '-' }}</strong></div>
        <div class="line"><span>Jam bermain</span><strong>{{ $payment->booking->slots && $payment->booking->slots->count() ? $payment->booking->slots->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->implode(', ') : substr((string) $payment->booking->start_time,0,5) . ' - ' . substr((string) $payment->booking->end_time,0,5) }}</strong></div>
        <div class="line"><span>Metode pembayaran</span><strong>CASH / TUNAI</strong></div>
        <div class="line"><span>ID transaksi</span><strong>{{ $payment->transaction_id ?: 'CASH-' . str_pad((string) $payment->id, 8, '0', STR_PAD_LEFT) }}</strong></div>
        <div class="line total"><span>Total dibayar</span><strong>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong></div>
        <footer class="foot">Terima kasih telah menggunakan ArenaSports.<br>Struk ini merupakan bukti pembayaran untuk satu transaksi booking.</footer>
    </main>
    <div class="actions"><button class="btn" onclick="window.print()">Cetak Struk Ini</button><button class="btn" style="background:#64748b" onclick="window.close()">Tutup</button></div>
</body>
</html>
