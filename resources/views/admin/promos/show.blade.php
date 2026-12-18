@extends('layouts.admin', ['title' => 'Detail Promo', 'heading' => 'Detail Promo'])
@section('head')
<style>
.promo-detail{display:grid;gap:16px}.promo-detail-hero{border-radius:18px;overflow:hidden;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff;display:grid;grid-template-columns:1.2fr .8fr;min-height:180px}.promo-detail-hero .copy{padding:24px}.promo-detail-hero h2{margin:0 0 6px;font-size:22px}.promo-detail-hero p{margin:0;color:#d1fae5;font-size:13px;line-height:1.6}.promo-detail-hero .banner{background:#0a6b45;min-height:180px}.promo-detail-hero .banner img{width:100%;height:100%;object-fit:cover;display:block}.promo-detail-hero .banner .ph{height:100%;display:grid;place-items:center;font-size:44px;color:#6fd3a4}.promo-info-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.promo-info{background:#fff;border:1px solid #e5eee9;border-radius:14px;padding:13px 15px}.promo-info span{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#829087;font-weight:700}.promo-info strong{display:block;margin-top:5px;font-size:15px;color:#173e2d;word-break:break-word}.promo-panel{background:#fff;border:1px solid #e5eee9;border-radius:16px;padding:18px}.promo-panel h3{margin:0 0 12px;font-size:15px;color:#173e2d}.promo-panel table{width:100%;border-collapse:collapse;font-size:13px}.promo-panel th{text-align:left;padding:9px;color:#5c7266;font-size:11px;text-transform:uppercase;border-bottom:1px solid #e8f0eb}.promo-panel td{padding:10px 9px;border-bottom:1px solid #f0f5f2}.promo-panel .empty{padding:24px;text-align:center;color:#829087}.promo-actions{display:flex;gap:8px;flex-wrap:wrap}.promo-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 13px;border-radius:9px;font-size:12px;font-weight:700;border:1px solid #d7e6dd;background:#fff;color:#2c5a44;text-decoration:none;cursor:pointer}.promo-btn.primary{background:#07834f;border-color:#07834f;color:#fff}.promo-btn.info{background:#eff6ff;border-color:#bfdbfe;color:#1d4ed8}.promo-btn.warn{background:#fffbeb;border-color:#fde68a;color:#b45309}.promo-btn.danger{background:#fff2f2;border-color:#f3cccc;color:#b3261e}.promo-terms{white-space:pre-line;color:#4a6558;font-size:13px;line-height:1.7}
@media(max-width:900px){.promo-detail-hero{grid-template-columns:1fr}.promo-info-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.promo-info-grid{grid-template-columns:1fr}}
</style>
@endsection
@section('content')
<div class="promo-detail">
    <section class="promo-detail-hero">
        <div class="copy">
            <div style="margin-bottom:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <span class="promo-badge {{ $promo->status_tone ?? 'draft' }}" style="background:rgba(255,255,255,.16);color:#fff;">{{ $promo->display_status }}</span>
                <span style="font-size:11px;color:#c7f3dc;">{{ $promo->type_label }}</span>
            </div>
            <h2>{{ $promo->name }}</h2>
            <p>{{ $promo->description ?: 'Tanpa deskripsi.' }}</p>
            <div class="promo-actions" style="margin-top:16px;">
                <a class="promo-btn info" href="{{ route('admin.promos.edit', $promo) }}"><i class="fa-solid fa-pen"></i> Edit</a>
                @if($promo->status === 'active')
                    <form action="{{ route('admin.promos.deactivate', $promo) }}" method="POST">@csrf<button class="promo-btn warn" type="submit"><i class="fa-solid fa-pause"></i> Nonaktifkan</button></form>
                @else
                    <form action="{{ route('admin.promos.activate', $promo) }}" method="POST">@csrf<button class="promo-btn primary" type="submit"><i class="fa-solid fa-play"></i> Aktifkan</button></form>
                @endif
            </div>
        </div>
        <div class="banner">
            @if($promo->banner_url)
                <img src="{{ $promo->banner_url }}" alt="{{ $promo->name }}">
            @else
                <div class="ph"><i class="fa-solid fa-bolt"></i></div>
            @endif
        </div>
    </section>

    <div class="promo-info-grid">
        <div class="promo-info"><span>Nilai Promo</span><strong>{{ $promo->value_label }}</strong></div>
        <div class="promo-info"><span>Venue</span><strong>{{ $promo->venue_label }}</strong></div>
        <div class="promo-info"><span>Periode</span><strong>{{ $promo->period_label }}</strong></div>
        <div class="promo-info"><span>Jam Berlaku</span><strong>{{ $promo->time_label }}</strong></div>
        <div class="promo-info"><span>Hari Berlaku</span><strong>{{ $promo->days_label }}</strong></div>
        <div class="promo-info"><span>Kuota</span><strong>{{ $promo->quota !== null ? $promo->used_count.' / '.$promo->quota : 'Tanpa batas' }}</strong></div>
        <div class="promo-info"><span>Min. Transaksi</span><strong>{{ $promo->min_transaction ? 'Rp '.number_format($promo->min_transaction, 0, ',', '.') : '-' }}</strong></div>
        <div class="promo-info"><span>Maks. Diskon</span><strong>{{ $promo->max_discount ? 'Rp '.number_format($promo->max_discount, 0, ',', '.') : '-' }}</strong></div>
    </div>

    <div class="promo-info-grid" style="grid-template-columns:repeat(3,minmax(0,1fr));">
        <div class="promo-info"><span>Total Penggunaan</span><strong>{{ number_format((int) ($summary->total_usage ?? 0), 0, ',', '.') }}</strong></div>
        <div class="promo-info"><span>Total Diskon</span><strong>Rp {{ number_format((int) ($summary->total_discount ?? 0), 0, ',', '.') }}</strong></div>
        <div class="promo-info"><span>Nilai Booking</span><strong>Rp {{ number_format((int) ($summary->total_value ?? 0), 0, ',', '.') }}</strong></div>
    </div>

    @if($promo->terms)
        <div class="promo-panel">
            <h3><i class="fa-solid fa-file-lines" style="color:#07834f"></i> Syarat & Ketentuan</h3>
            <div class="promo-terms">{{ $promo->terms }}</div>
        </div>
    @endif

    <div class="promo-panel">
        <h3><i class="fa-solid fa-clock-rotate-left" style="color:#07834f"></i> Riwayat Penggunaan</h3>
        @if($usages->isEmpty())
            <div class="empty">Promo ini belum pernah digunakan.</div>
        @else
            <div style="overflow-x:auto;">
                <table>
                    <thead><tr><th>Booking</th><th>Pengguna</th><th>Lapangan</th><th>Diskon</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($usages as $usage)
                            <tr>
                                <td>#{{ $usage->booking_id }}</td>
                                <td>{{ $usage->booking?->user?->name ?? '-' }}</td>
                                <td>{{ $usage->booking?->lapangan?->nama ?? '-' }}</td>
                                <td>Rp {{ number_format((int) $usage->discount_amount, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((int) $usage->final_amount, 0, ',', '.') }}</td>
                                <td>{{ $usage->status }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px;">{{ $usages->links() }}</div>
        @endif
    </div>
</div>
@endsection
