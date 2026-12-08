@extends('layouts.admin', ['title' => 'Pembayaran', 'heading' => 'Pembayaran'])

@section('head')
<style>
.payment-page{display:grid;gap:20px}.payment-hero{padding:24px;border-radius:20px;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;box-shadow:0 12px 28px rgba(5,95,61,.16)}
.payment-hero h2{margin:0 0 6px;font-size:22px}.payment-hero p{margin:0;color:#d1fae5;font-size:13px}.payment-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.payment-stat{background:#fff;border:1px solid #e5eee9;border-radius:16px;padding:17px;display:flex;gap:13px;align-items:center;min-width:0}.payment-stat .ico{width:42px;height:42px;border-radius:13px;background:#e8f7ef;color:#07834f;display:grid;place-items:center;font-size:17px}.payment-stat small{display:block;color:#718078;font-size:12px}.payment-stat strong{display:block;color:#123c2b;font-size:19px;margin-top:3px}.payment-table{background:#fff;border:1px solid #e5eee9;border-radius:17px;overflow:hidden}.payment-table-head{padding:17px 19px;border-bottom:1px solid #edf2ef;display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}.payment-table-head h3{margin:0;color:#123c2b;font-size:16px}.payment-table .data-table{overflow-x:auto}.payment-table table{min-width:940px;width:100%;border-collapse:collapse}.payment-table th{background:#f5faf7;color:#557064;font-size:11px;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}.payment-table td,.payment-table th{padding:13px 14px;border-bottom:1px solid #edf2ef;text-align:left;vertical-align:middle}.payment-table tbody tr:hover{background:#fbfefc}.payment-user{font-weight:700;color:#183e2e}.payment-sub{font-size:11px;color:#829087;margin-top:3px}.payment-amount{font-weight:800;color:#087847;white-space:nowrap}.payment-pill{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}.payment-pill.paid{background:#e7f8ee;color:#087847}.payment-pill.pending{background:#fff5df;color:#9a6500}.payment-pill.other{background:#f1f3f5;color:#64748b}.payment-action form{margin:0}.payment-action .btn-ui{white-space:nowrap}.payment-empty{text-align:center;padding:38px 16px;color:#718078}.payment-empty i{font-size:26px;color:#9bb5a7;display:block;margin-bottom:10px}
@media(max-width:760px){.payment-stats{grid-template-columns:1fr}.payment-hero{padding:20px}.payment-hero h2{font-size:19px}}
</style>
@endsection

@section('content')
@php
    $paymentRows = collect($payments);
    $paidRows = $paymentRows->filter(fn ($p) => in_array(strtolower((string) $p->status), ['lunas','settlement','capture','success','paid','gratis'], true));
    $pendingRows = $paymentRows->filter(fn ($p) => in_array(strtolower((string) $p->status), ['menunggu','pending','menunggu pembayaran','menunggu konfirmasi'], true));
    $totalPaid = $paidRows->sum(fn ($p) => (float) $p->amount);
@endphp
<div class="payment-page">
    <section class="payment-hero">
        <div><h2><i class="fa-solid fa-wallet"></i> Pusat Pembayaran</h2><p>Pantau transaksi booking, status pembayaran, dan konfirmasi pembayaran tunai.</p></div>
        <div style="font-size:12px;color:#d1fae5"><i class="fa-regular fa-calendar"></i> Data transaksi terbaru</div>
    </section>

    <section class="payment-stats">
        <div class="payment-stat"><div class="ico"><i class="fa-solid fa-receipt"></i></div><div><small>Total transaksi</small><strong>{{ number_format($paymentRows->count(), 0, ',', '.') }}</strong></div></div>
        <div class="payment-stat"><div class="ico"><i class="fa-solid fa-circle-check"></i></div><div><small>Transaksi lunas</small><strong>{{ number_format($paidRows->count(), 0, ',', '.') }}</strong></div></div>
        <div class="payment-stat"><div class="ico"><i class="fa-solid fa-money-bill-wave"></i></div><div><small>Total pembayaran diterima</small><strong style="font-size:17px">Rp {{ number_format($totalPaid, 0, ',', '.') }}</strong></div></div>
    </section>

    <section class="payment-table">
        <div class="payment-table-head"><h3><i class="fa-solid fa-list-check" style="color:#07834f;margin-right:7px"></i> Riwayat Transaksi</h3><span class="muted" style="font-size:12px">{{ $pendingRows->count() }} transaksi menunggu</span></div>
        <div class="data-table">
            <table>
                <thead><tr><th>No</th><th>Pengguna</th><th>Lapangan</th><th>Jadwal</th><th>Metode</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse($paymentRows as $i => $payment)
                    @php
                        $paymentStatus = strtolower((string) $payment->status);
                        $isFree = $paymentStatus === 'gratis' || ((float) $payment->amount <= 0 && in_array($paymentStatus, ['lunas','paid','success'], true));
                        $isPaid = $isFree || in_array($paymentStatus, ['lunas','settlement','capture','success','paid'], true);
                        $isPending = in_array($paymentStatus, ['menunggu','pending','menunggu konfirmasi'], true);
                        $isExtension = !empty($payment->booking_extension_id);
                    @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><div class="payment-user">{{ $payment->user?->name ?? 'Pengguna' }}</div><div class="payment-sub">ID #{{ $payment->id }}@if($isExtension) · Perpanjangan @endif</div></td>
                        <td><div class="payment-user">{{ $payment->booking?->lapangan?->nama ?? '-' }}</div>@if($isExtension)<div class="payment-sub">Booking #{{ $payment->booking_id }}</div>@endif</td>
                        <td><div>{{ optional($payment->booking?->booking_date)->format('d M Y') ?? '-' }}</div><div class="payment-sub">{{ $payment->booking?->start_time ?? '' }}</div></td>
                        <td>{{ strtoupper((string) $payment->method) }}</td>
                        <td class="payment-amount">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                        <td>@if($isFree)<span class="payment-pill paid" style="background:#ecfeff;color:#0f766e"><i class="fa-solid fa-gift"></i> Gratis</span>@elseif($isPaid)<span class="payment-pill paid"><i class="fa-solid fa-check"></i> Lunas</span>@elseif($isPending)<span class="payment-pill pending"><i class="fa-regular fa-clock"></i> {{ $payment->status }}</span>@elseif(in_array($paymentStatus,['kedaluwarsa','expired']))<span class="payment-pill other" style="background:#fff7ed;color:#b45309">{{ $payment->status }}</span>@else<span class="payment-pill other">{{ $payment->status }}</span>@endif</td>
                        <td class="payment-action">
                            @php($isCashLike = in_array(strtolower((string) $payment->method), ['cash', 'tunai'], true))
                            @if($isCashLike && $isPending)
                                <div style="display:flex;gap:8px;flex-wrap:wrap">
                                    <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" onsubmit="return confirm('Konfirmasi bahwa uang tunai sudah diterima?')">
                                        @csrf
                                        <button type="submit" class="btn-ui btn-green"><i class="fa-solid fa-check"></i> Konfirmasi</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" onsubmit="return confirm('{{ $isExtension ? 'Tolak pengajuan perpanjangan booking ini? Jadwal booking tidak akan berubah.' : 'Tolak pembayaran tunai ini?' }}')">
                                        @csrf
                                        <button type="submit" class="btn-ui btn-red"><i class="fa-solid fa-xmark"></i> Tolak</button>
                                    </form>
                                </div>
                            @elseif($isCashLike && $isPaid)
                                <a class="btn-ui btn-green" href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> Cetak Struk</a>
                            @elseif(!$isCashLike && $isPaid)
                                <a class="btn-ui btn-green" href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> Cetak Struk</a>
                            @elseif(!$isCashLike)
                                <form method="POST" action="{{ route('admin.payments.sync', $payment) }}">@csrf<button type="submit" class="btn-ui btn-gray"><i class="fa-solid fa-rotate"></i> Cek status</button></form>
                            @else<span class="muted">—</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="payment-empty"><i class="fa-regular fa-folder-open"></i><strong>Belum ada transaksi</strong><div>Transaksi pembayaran akan muncul di halaman ini.</div></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
