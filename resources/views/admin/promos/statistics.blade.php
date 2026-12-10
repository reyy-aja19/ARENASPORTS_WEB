@extends('layouts.admin', ['title' => 'Statistik Promo', 'heading' => 'Statistik Promo'])
@section('head')
<style>
.promo-stat-page{display:grid;gap:16px}.promo-stat-hero{padding:22px 24px;border-radius:18px;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff}.promo-stat-hero h2{margin:0 0 5px;font-size:21px}.promo-stat-hero p{margin:0;color:#d1fae5;font-size:13px}.promo-stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.promo-stat-card{background:#fff;border:1px solid #e5eee9;border-radius:15px;padding:16px}.promo-stat-card span{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#829087;font-weight:700}.promo-stat-card strong{display:block;margin-top:6px;font-size:21px;color:#123d2b}.promo-stat-card small{display:block;margin-top:4px;color:#829087;font-size:11px}.promo-panel{background:#fff;border:1px solid #e5eee9;border-radius:16px;padding:18px}.promo-panel h3{margin:0 0 12px;font-size:15px;color:#173e2d}.promo-filter{display:flex;gap:9px;flex-wrap:wrap;align-items:center;margin-bottom:14px}.promo-filter .input-ui,.promo-filter .select-ui{max-width:200px}.promo-table{width:100%;border-collapse:collapse;font-size:13px}.promo-table th{text-align:left;padding:9px;color:#5c7266;font-size:11px;text-transform:uppercase;border-bottom:1px solid #e8f0eb}.promo-table td{padding:10px 9px;border-bottom:1px solid #f0f5f2}.promo-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 13px;border-radius:9px;font-size:12px;font-weight:700;border:1px solid #d7e6dd;background:#fff;color:#2c5a44;text-decoration:none;cursor:pointer}.promo-btn.primary{background:#07834f;border-color:#07834f;color:#fff}.promo-empty{padding:30px;text-align:center;color:#829087}
@media(max-width:900px){.promo-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.promo-stat-grid{grid-template-columns:1fr}}
</style>
@endsection
@section('content')
<div class="promo-stat-page">
    <section class="promo-stat-hero">
        <h2><i class="fa-solid fa-chart-line"></i> Statistik Promo</h2>
        <p>Data aktual tayangan, kunjungan, penggunaan, dan nilai booking dari promo yang Anda kelola.</p>
    </section>

    <form class="promo-panel" method="GET" action="{{ route('admin.promos.statistics') }}">
        <div class="promo-filter">
            <input class="input-ui" type="date" name="from" value="{{ $from->toDateString() }}">
            <input class="input-ui" type="date" name="to" value="{{ $to->toDateString() }}">
            <select class="select-ui" name="promo_id">
                <option value="">Semua promo</option>
                @foreach($promos as $promo)
                    <option value="{{ $promo->id }}" @selected((int) request('promo_id') === (int) $promo->id)>{{ $promo->name }}</option>
                @endforeach
            </select>
            <button class="promo-btn primary" type="submit"><i class="fa-solid fa-filter"></i> Terapkan</button>
            <a class="promo-btn" href="{{ route('admin.promos.index') }}">Kembali</a>
        </div>
    </form>

    <div class="promo-stat-grid">
        <div class="promo-stat-card"><span>Tayangan</span><strong>{{ number_format((int) ($viewStats->impressions ?? 0), 0, ',', '.') }}</strong><small>Impresi daftar & kartu promo</small></div>
        <div class="promo-stat-card"><span>Kunjungan Detail</span><strong>{{ number_format((int) ($viewStats->detail_views ?? 0), 0, ',', '.') }}</strong><small>Halaman detail promo dibuka</small></div>
        <div class="promo-stat-card"><span>Booking Promo</span><strong>{{ number_format((int) ($summary->usage_count ?? 0), 0, ',', '.') }}</strong><small>Penggunaan promo terkonfirmasi</small></div>
        <div class="promo-stat-card"><span>Konversi</span><strong>{{ $conversion }}%</strong><small>Booking dibagi kunjungan detail</small></div>
    </div>

    <div class="promo-stat-grid" style="grid-template-columns:repeat(2,minmax(0,1fr));">
        <div class="promo-stat-card"><span>Total Diskon</span><strong>Rp {{ number_format((int) ($summary->discount_total ?? 0), 0, ',', '.') }}</strong><small>Diskon aktual yang diberikan</small></div>
        <div class="promo-stat-card"><span>Nilai Booking</span><strong>Rp {{ number_format((int) ($summary->booking_value ?? 0), 0, ',', '.') }}</strong><small>Total dibayar setelah promo</small></div>
    </div>

    <div class="promo-panel">
        <h3><i class="fa-solid fa-ranking-star" style="color:#07834f"></i> Performa per Promo</h3>
        @if($perPromo->isEmpty())
            <div class="promo-empty">Belum ada penggunaan promo pada periode ini.</div>
        @else
            <div style="overflow-x:auto;">
                <table class="promo-table">
                    <thead><tr><th>Promo</th><th>Penggunaan</th><th>Total Diskon</th><th>Nilai Booking</th></tr></thead>
                    <tbody>
                        @foreach($perPromo as $row)
                            <tr>
                                <td style="font-weight:700;color:#173e2d;">{{ $row->promo?->name ?? 'Promo #'.$row->promo_id }}</td>
                                <td>{{ number_format((int) $row->usage_count, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((int) $row->discount_total, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((int) $row->booking_value, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
