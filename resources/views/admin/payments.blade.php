@extends('layouts.admin', ['title' => 'Pembayaran', 'heading' => 'Pembayaran'])

@section('head')
<style>
.payment-page{display:grid;gap:20px}.payment-hero{padding:24px;border-radius:20px;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;box-shadow:0 12px 28px rgba(5,95,61,.16)}
.payment-hero h2{margin:0 0 6px;font-size:22px}.payment-hero p{margin:0;color:#d1fae5;font-size:13px}.payment-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.payment-stat{background:#fff;border:1px solid #e5eee9;border-radius:16px;padding:17px;display:flex;gap:13px;align-items:center;min-width:0}.payment-stat .ico{width:42px;height:42px;border-radius:13px;background:#e8f7ef;color:#07834f;display:grid;place-items:center;font-size:17px}.payment-stat small{display:block;color:#718078;font-size:12px}.payment-stat strong{display:block;color:#123c2b;font-size:19px;margin-top:3px}.payment-table{background:#fff;border:1px solid #e5eee9;border-radius:17px;overflow:hidden}.payment-table-head{padding:17px 19px;border-bottom:1px solid #edf2ef;display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}.payment-table-head h3{margin:0;color:#123c2b;font-size:16px}.payment-tools{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;padding:16px 19px;border-bottom:1px solid #edf2ef;background:#fbfdfc}.payment-tools .f{display:grid;gap:5px}.payment-tools label{font-size:11px;font-weight:700;color:#5f7168}.payment-tools input,.payment-tools select{border:1px solid #dbe7e1;border-radius:10px;padding:10px 12px;font:inherit;font-size:13px;min-width:170px;background:#fff}.payment-tools .actions{display:flex;gap:8px;align-items:flex-end}.payment-table .data-table{overflow-x:auto}.payment-table table{min-width:1220px;width:100%;border-collapse:collapse}.payment-table th{background:#f5faf7;color:#557064;font-size:11px;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}.payment-table td,.payment-table th{padding:12px 12px;border-bottom:1px solid #edf2ef;text-align:left;vertical-align:middle}.payment-table tbody tr:hover{background:#fbfefc}.payment-user{font-weight:700;color:#183e2e}.payment-sub{font-size:11px;color:#829087;margin-top:3px;line-height:1.35}.payment-amount{font-weight:800;color:#087847;white-space:nowrap}.payment-pill{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}.payment-pill.paid{background:#e7f8ee;color:#087847}.payment-pill.pending{background:#fff5df;color:#9a6500}.payment-pill.wait{background:#eef4ff;color:#2457a6}.payment-pill.fail{background:#fdecec;color:#b42318}.payment-pill.other{background:#f1f3f5;color:#64748b}.payment-action{white-space:nowrap}.payment-action form{margin:0}.payment-action .row-actions{display:flex;gap:8px;flex-wrap:wrap}.payment-empty{text-align:center;padding:38px 16px;color:#718078}.payment-empty i{font-size:26px;color:#9bb5a7;display:block;margin-bottom:10px}.type-badge{display:inline-flex;padding:5px 9px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}.type-booking{background:#ecfdf3;color:#157347}.type-extension{background:#eff6ff;color:#1d4ed8}.pay-modal{position:fixed;inset:0;background:rgba(15,23,42,.45);display:none;align-items:center;justify-content:center;padding:16px;z-index:1200}.pay-modal.show{display:flex}.pay-modal-card{width:min(720px,100%);max-height:calc(100vh - 32px);overflow:auto;background:#fff;border-radius:18px;border:1px solid #e5eee9;box-shadow:0 20px 50px rgba(0,0,0,.18)}.pay-modal-head{padding:16px 18px;border-bottom:1px solid #edf2ef;display:flex;justify-content:space-between;gap:10px;align-items:center}.pay-modal-head h3{margin:0;font-size:17px;color:#123c2b}.pay-modal-close{border:none;background:#f3f6f5;color:#42544d;width:34px;height:34px;border-radius:10px;cursor:pointer;font-size:16px}.pay-modal-body{padding:18px}.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px}.detail-item small{display:block;font-size:11px;color:#6b7c75;margin-bottom:4px;text-transform:uppercase;letter-spacing:.03em}.detail-item strong{display:block;color:#183e2e;font-size:14px;line-height:1.45;word-break:break-word}.detail-note{margin-top:14px;padding:12px 13px;background:#f8faf9;border:1px solid #edf2ef;border-radius:12px;color:#50635b;font-size:13px;line-height:1.5}
@media(max-width:900px){.payment-stats{grid-template-columns:1fr}.detail-grid{grid-template-columns:1fr}}
@media(max-width:760px){.payment-hero{padding:20px}.payment-hero h2{font-size:19px}.payment-tools input,.payment-tools select{min-width:0;width:100%}.payment-tools .f,.payment-tools .actions{width:100%}.payment-tools .actions .btn-ui{flex:1;justify-content:center}}
</style>
@endsection

@section('content')
@php
    $paymentRows = collect($payments);
    $paidRows = $paymentRows->filter(fn ($p) => in_array(strtolower((string) $p->status), ['lunas','settlement','capture','success','paid','gratis','selesai'], true));
    $pendingRows = $paymentRows->filter(fn ($p) => in_array(strtolower((string) $p->status), ['menunggu','pending','menunggu pembayaran','menunggu konfirmasi'], true));
    $totalPaid = $paidRows->sum(fn ($p) => (float) $p->amount);
    $filters = $filters ?? ['method' => '', 'status' => '', 'q' => ''];
@endphp
<div class="payment-page">
    <section class="payment-hero">
        <div>
            <h2><i class="fa-solid fa-wallet"></i> Pusat Pembayaran</h2>
            <p>Pantau transaksi booking dan perpanjangan, cek status Midtrans, serta konfirmasi pembayaran tunai dengan aman.</p>
        </div>
        <div style="font-size:12px;color:#d1fae5"><i class="fa-regular fa-calendar"></i> Data transaksi terbaru</div>
    </section>

    <section class="payment-stats">
        <div class="payment-stat"><div class="ico"><i class="fa-solid fa-receipt"></i></div><div><small>Total transaksi</small><strong>{{ number_format($paymentRows->count(), 0, ',', '.') }}</strong></div></div>
        <div class="payment-stat"><div class="ico"><i class="fa-solid fa-circle-check"></i></div><div><small>Transaksi lunas</small><strong>{{ number_format($paidRows->count(), 0, ',', '.') }}</strong></div></div>
        <div class="payment-stat"><div class="ico"><i class="fa-solid fa-money-bill-wave"></i></div><div><small>Total pembayaran diterima</small><strong style="font-size:17px">Rp {{ number_format($totalPaid, 0, ',', '.') }}</strong></div></div>
    </section>

    <section class="payment-table">
        <div class="payment-table-head">
            <h3><i class="fa-solid fa-list-check" style="color:#07834f;margin-right:7px"></i> Riwayat Transaksi</h3>
            <span class="muted" style="font-size:12px">{{ $pendingRows->count() }} transaksi menunggu</span>
        </div>

        <form method="GET" action="{{ route('admin.payments') }}" class="payment-tools">
            <div class="f" style="flex:1;min-width:220px">
                <label for="q">Cari kode transaksi / booking / user</label>
                <input id="q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Contoh: TRX-12, 45, Midtrans order, nama user">
            </div>
            <div class="f">
                <label for="method">Metode</label>
                <select id="method" name="method">
                    <option value="">Semua metode</option>
                    <option value="midtrans" @selected(($filters['method'] ?? '') === 'midtrans')>Midtrans</option>
                    <option value="tunai" @selected(in_array(($filters['method'] ?? ''), ['tunai','cash'], true))>Tunai</option>
                </select>
            </div>
            <div class="f">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="menunggu" @selected(($filters['status'] ?? '') === 'menunggu')>Menunggu</option>
                    <option value="menunggu-konfirmasi" @selected(in_array(($filters['status'] ?? ''), ['menunggu-konfirmasi','belum-verifikasi'], true))>Menunggu Konfirmasi / Belum Diverifikasi</option>
                    <option value="lunas" @selected(($filters['status'] ?? '') === 'lunas')>Lunas</option>
                    <option value="gagal" @selected(($filters['status'] ?? '') === 'gagal')>Gagal/Ditolak/Kedaluwarsa</option>
                </select>
            </div>
            <div class="actions">
                <button type="submit" class="btn-ui btn-green"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="{{ route('admin.payments') }}" class="btn-ui btn-gray">Reset</a>
            </div>
        </form>

        <div class="data-table">
            <table>
                <thead>
                    <tr>
                        <th>Kode Transaksi</th>
                        <th>Kode Booking</th>
                        <th>Nama User</th>
                        <th>Venue</th>
                        <th>Lapangan</th>
                        <th>Jenis</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Tanggal Transaksi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($paymentRows as $payment)
                    @php
                        $paymentStatus = strtolower((string) $payment->status);
                        $method = strtolower((string) $payment->method);
                        $isCashLike = in_array($method, ['cash', 'tunai'], true);
                        $isMidtrans = $method === 'midtrans';
                        $isFree = $paymentStatus === 'gratis' || ((float) $payment->amount <= 0 && in_array($paymentStatus, ['lunas','paid','success','settlement','capture'], true) && !$isMidtrans && !$isCashLike);
                        $isPaid = $isFree || in_array($paymentStatus, ['lunas','settlement','capture','success','paid','selesai'], true);
                        $isPendingCash = $isCashLike && in_array($paymentStatus, ['menunggu', 'pending', 'menunggu konfirmasi', 'menunggu pembayaran'], true);
                        $isPendingMidtrans = $isMidtrans && in_array($paymentStatus, ['menunggu', 'pending', 'menunggu pembayaran', 'menunggu konfirmasi'], true);
                        $isFailed = in_array($paymentStatus, ['gagal', 'failed', 'deny', 'cancel', 'ditolak', 'dibatalkan', 'kedaluwarsa', 'expired'], true);
                        $isExtension = !empty($payment->booking_extension_id);
                        $booking = $payment->booking;
                        $lapangan = $booking?->lapangan;
                        $venue = $lapangan?->venue;
                        $trxCode = $payment->transaction_id ?: ($payment->midtrans_order_id ?: ('TRX-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)));
                        $bookingCode = $booking ? ('BK-' . str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT)) : '-';
                        $detailPayload = [
                            'trx' => $trxCode,
                            'booking' => $bookingCode,
                            'user' => $payment->user?->name ?? '-',
                            'venue' => $venue?->name ?? '-',
                            'lapangan' => $lapangan?->nama ?? '-',
                            'jenis' => $isExtension ? 'Perpanjangan' : 'Booking Awal',
                            'metode' => strtoupper((string) $payment->method),
                            'total' => 'Rp ' . number_format((float) $payment->amount, 0, ',', '.'),
                            'tanggal' => optional($payment->created_at)->format('d M Y H:i') ?? '-',
                            'status' => (string) $payment->status,
                            'midtrans_order' => $payment->midtrans_order_id ?: '-',
                            'catatan' => $isExtension ? ($payment->extension?->note ?: '-') : '-',
                        ];
                    @endphp
                    <tr>
                        <td>
                            <div class="payment-user">{{ $trxCode }}</div>
                            <div class="payment-sub">ID: #{{ $payment->id }}@if($payment->midtrans_order_id)<br>Order: {{ $payment->midtrans_order_id }}@endif</div>
                        </td>
                        <td>
                            <div class="payment-user">{{ $bookingCode }}</div>
                            @if($booking)<div class="payment-sub">{{ optional($booking->booking_date)->format('d M Y') ?? '-' }} {{ $booking->start_time ? '- ' . substr((string) $booking->start_time, 0, 5) : '' }}</div>@endif
                        </td>
                        <td><div class="payment-user">{{ $payment->user?->name ?? 'Pengguna' }}</div><div class="payment-sub">{{ $payment->user?->email ?? '' }}</div></td>
                        <td>{{ $venue?->name ?? '-' }}</td>
                        <td>{{ $lapangan?->nama ?? '-' }}</td>
                        <td>
                            <span class="type-badge {{ $isExtension ? 'type-extension' : 'type-booking' }}">
                                {{ $isExtension ? 'Perpanjangan' : 'Booking Awal' }}
                            </span>
                        </td>
                        <td>{{ strtoupper((string) $payment->method) }}</td>
                        <td class="payment-amount">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        <td><div>{{ optional($payment->created_at)->format('d M Y') }}</div><div class="payment-sub">{{ optional($payment->created_at)->format('H:i') }} WIB</div></td>
                        <td>
                            @if($isPaid)
                                <span class="payment-pill paid"><i class="fa-solid fa-circle-check"></i> Lunas</span>
                            @elseif($isPendingCash)
                                <span class="payment-pill wait"><i class="fa-regular fa-clock"></i> Menunggu Konfirmasi</span>
                            @elseif($isPendingMidtrans)
                                <span class="payment-pill pending"><i class="fa-regular fa-clock"></i> Menunggu</span>
                            @elseif($isFailed)
                                <span class="payment-pill fail"><i class="fa-solid fa-circle-xmark"></i> {{ $payment->status }}</span>
                            @else
                                <span class="payment-pill other">{{ $payment->status }}</span>
                            @endif
                        </td>
                        <td class="payment-action">
                            <div class="row-actions">
                                @if($isMidtrans && $isPendingMidtrans)
                                    <form method="POST" action="{{ route('admin.payments.sync', $payment) }}" data-confirm="Cek status pembayaran ini ke Midtrans sekarang?" data-confirm-title="Cek Status Midtrans" data-confirm-variant="neutral" data-confirm-button="Ya, Cek Status" data-confirm-icon="fa-solid fa-rotate">
                                        @csrf
                                        <button type="submit" class="btn-ui btn-gray"><i class="fa-solid fa-rotate"></i> Cek Status</button>
                                    </form>
                                @elseif($isCashLike && $isPendingCash)
                                    <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" data-confirm="Konfirmasi pembayaran tunai ini? Pastikan uang sudah diterima.{{ $isExtension ? ' Perpanjangan akan diaktifkan dan jam booking diperbarui.' : '' }}" data-confirm-title="Konfirmasi Pembayaran Tunai" data-confirm-variant="success" data-confirm-button="Ya, Konfirmasi">
                                        @csrf
                                        <button type="submit" class="btn-ui btn-green"><i class="fa-solid fa-check"></i> Konfirmasi</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" data-confirm="{{ $isExtension ? 'Tolak pengajuan perpanjangan booking ini? Jadwal booking tidak akan berubah.' : 'Tolak pembayaran tunai ini?' }}" data-confirm-title="Tolak Pembayaran" data-confirm-variant="danger" data-confirm-button="Ya, Tolak">
                                        @csrf
                                        <button type="submit" class="btn-ui btn-red"><i class="fa-solid fa-xmark"></i> Tolak</button>
                                    </form>
                                @elseif($isPaid)
                                    <button type="button" class="btn-ui btn-green js-payment-detail" data-detail="@json($detailPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)"><i class="fa-solid fa-circle-info"></i> Detail</button>
                                    <a class="btn-ui btn-gray" href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> Struk</a>
                                @else
                                    <button type="button" class="btn-ui btn-gray js-payment-detail" data-detail="@json($detailPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)"><i class="fa-solid fa-circle-info"></i> Detail</button>
                                    @if($isMidtrans)
                                        <form method="POST" action="{{ route('admin.payments.sync', $payment) }}">
                                            @csrf
                                            <button type="submit" class="btn-ui btn-gray"><i class="fa-solid fa-rotate"></i> Cek Status</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">
                            <div class="payment-empty">
                                <i class="fa-regular fa-folder-open"></i>
                                <strong>Belum ada transaksi</strong>
                                <div>Transaksi pembayaran akan muncul di halaman ini.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="pay-modal" id="paymentDetailModal" aria-hidden="true">
    <div class="pay-modal-card" role="dialog" aria-modal="true" aria-labelledby="paymentDetailTitle">
        <div class="pay-modal-head">
            <h3 id="paymentDetailTitle"><i class="fa-solid fa-receipt" style="color:#07834f"></i> Detail Transaksi</h3>
            <button type="button" class="pay-modal-close" id="paymentDetailClose" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="pay-modal-body">
            <div class="detail-grid">
                <div class="detail-item"><small>Kode Transaksi</small><strong id="d-trx">-</strong></div>
                <div class="detail-item"><small>Kode Booking</small><strong id="d-booking">-</strong></div>
                <div class="detail-item"><small>Nama User</small><strong id="d-user">-</strong></div>
                <div class="detail-item"><small>Venue</small><strong id="d-venue">-</strong></div>
                <div class="detail-item"><small>Lapangan</small><strong id="d-lapangan">-</strong></div>
                <div class="detail-item"><small>Jenis Transaksi</small><strong id="d-jenis">-</strong></div>
                <div class="detail-item"><small>Metode Pembayaran</small><strong id="d-metode">-</strong></div>
                <div class="detail-item"><small>Total Pembayaran</small><strong id="d-total">-</strong></div>
                <div class="detail-item"><small>Tanggal Transaksi</small><strong id="d-tanggal">-</strong></div>
                <div class="detail-item"><small>Status</small><strong id="d-status">-</strong></div>
                <div class="detail-item" style="grid-column:1/-1"><small>Order ID Midtrans</small><strong id="d-midtrans">-</strong></div>
            </div>
            <div class="detail-note"><strong>Catatan:</strong> <span id="d-catatan">-</span></div>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('paymentDetailModal');
    const closeBtn = document.getElementById('paymentDetailClose');
    if (!modal) return;

    const setText = (id, value) => {
        const el = document.getElementById(id);
        if (el) el.textContent = value || '-';
    };

    const close = () => {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
    };

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-payment-detail');
        if (btn) {
            let data = {};
            try { data = JSON.parse(btn.getAttribute('data-detail') || '{}'); } catch (err) { data = {}; }
            setText('d-trx', data.trx);
            setText('d-booking', data.booking);
            setText('d-user', data.user);
            setText('d-venue', data.venue);
            setText('d-lapangan', data.lapangan);
            setText('d-jenis', data.jenis);
            setText('d-metode', data.metode);
            setText('d-total', data.total);
            setText('d-tanggal', data.tanggal);
            setText('d-status', data.status);
            setText('d-midtrans', data.midtrans_order);
            setText('d-catatan', data.catatan);
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
            return;
        }
        if (e.target === modal) close();
    });

    closeBtn && closeBtn.addEventListener('click', close);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') close();
    });
})();
</script>
@endsection
