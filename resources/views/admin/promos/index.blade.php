@extends('layouts.admin', ['title' => 'Manajemen Promo', 'heading' => 'Manajemen Promo'])
@section('head')
<style>
.promo-page{display:grid;gap:18px}.promo-hero{padding:22px 24px;border-radius:18px;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}.promo-hero h2{margin:0 0 5px;font-size:21px}.promo-hero p{margin:0;color:#d1fae5;font-size:13px}.promo-hero .hero-actions{display:flex;gap:8px;flex-wrap:wrap}.promo-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.promo-kpi{background:#fff;border:1px solid #e4eee8;border-radius:15px;padding:14px 16px}.promo-kpi span{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#829087;font-weight:700}.promo-kpi strong{display:block;margin-top:5px;font-size:20px;color:#123d2b}.promo-section{background:#fff;border:1px solid #e5eee9;border-radius:16px;padding:18px}.promo-toolbar{display:flex;gap:9px;flex-wrap:wrap;margin-bottom:14px;align-items:center}.promo-toolbar .input-ui,.promo-toolbar .select-ui{max-width:220px}.promo-table{width:100%;border-collapse:collapse;font-size:13px}.promo-table th{ text-align:left;padding:10px 9px;color:#5c7266;font-size:11px;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #e8f0eb;white-space:nowrap}.promo-table td{padding:12px 9px;border-bottom:1px solid #f0f5f2;vertical-align:middle}.promo-table tr:hover td{background:#f8fbf9}.promo-name{font-weight:800;color:#173e2d;display:block}.promo-sub{color:#829087;font-size:11px}.promo-thumb{width:70px;height:46px;object-fit:cover;border-radius:9px;background:#eaf7ef}.promo-thumb-empty{width:70px;height:46px;border-radius:9px;background:linear-gradient(135deg,#d9f2e3,#b9e7ce);display:grid;place-items:center;color:#07834f;font-size:15px}.promo-badge{display:inline-flex;align-items:center;gap:5px;padding:5px 9px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}.promo-badge.live{background:#e3f8ec;color:#067a45}.promo-badge.upcoming{background:#e8f1ff;color:#2563c7}.promo-badge.done{background:#f1f3f2;color:#68786f}.promo-badge.full{background:#fff0e2;color:#b25c09}.promo-badge.draft{background:#f4f0fa;color:#6b46a8}.promo-actions{display:flex;gap:6px;flex-wrap:wrap}.promo-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 10px;border-radius:8px;font-size:11px;font-weight:700;border:1px solid #d7e6dd;background:#fff;color:#2c5a44;text-decoration:none;cursor:pointer}.promo-btn:hover{background:#f0f9f4}.promo-btn.primary{background:#07834f;border-color:#07834f;color:#fff}.promo-btn.danger{background:#fff2f2;border-color:#f3cccc;color:#b3261e}.promo-empty{padding:34px;text-align:center;color:#829087}
@media(max-width:900px){.promo-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.promo-kpis{grid-template-columns:1fr}.promo-table thead{display:none}.promo-table tr{display:block;border:1px solid #e8f0eb;border-radius:12px;margin-bottom:10px;padding:6px}.promo-table td{display:flex;justify-content:space-between;gap:10px;border:0;padding:7px 6px}.promo-table td::before{content:attr(data-label);font-weight:700;color:#829087;font-size:11px}}
</style>
@endsection
@section('content')
<div class="promo-page">
    <section class="promo-hero">
        <div>
            <h2><i class="fa-solid fa-tags"></i> Kelola Promosi Venue</h2>
            <p>Kelola promo venue, promo global, kuota, dan pantau performanya.</p>
        </div>
        <div class="hero-actions">
            <a class="promo-btn primary" href="{{ route('admin.promos.create') }}"><i class="fa-solid fa-plus"></i> Tambah Promo</a>
            <a class="promo-btn" href="{{ route('admin.promos.statistics') }}"><i class="fa-solid fa-chart-line"></i> Statistik</a>
        </div>
    </section>

    <div class="promo-kpis">
        <div class="promo-kpi"><span>Total Promo</span><strong>{{ number_format($stats['total'], 0, ',', '.') }}</strong></div>
        <div class="promo-kpi"><span>Aktif</span><strong>{{ number_format($stats['active'], 0, ',', '.') }}</strong></div>
        <div class="promo-kpi"><span>Total Penggunaan</span><strong>{{ number_format($stats['usage'], 0, ',', '.') }}</strong></div>
        <div class="promo-kpi"><span>Total Diskon</span><strong>Rp {{ number_format($stats['discount'], 0, ',', '.') }}</strong></div>
    </div>

    <section class="promo-section">
        <form class="promo-toolbar" method="GET" action="{{ route('admin.promos.index') }}">
            <input class="input-ui" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama promo...">
            <select class="select-ui" name="venue_id">
                <option value="">Semua venue</option>
                @foreach($venues as $venue)
                    <option value="{{ $venue->id }}" @selected((int) request('venue_id') === (int) $venue->id)>{{ $venue->name }}</option>
                @endforeach
            </select>
            <select class="select-ui" name="status">
                <option value="">Semua status</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="draft" @selected(request('status') === 'draft')>Draf</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                <option value="expired" @selected(request('status') === 'expired')>Berakhir</option>
            </select>
            <select class="select-ui" name="type">
                <option value="">Semua tipe</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="promo-btn primary" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
            @if(request()->hasAny(['q', 'venue_id', 'status', 'type']))
                <a class="promo-btn" href="{{ route('admin.promos.index') }}">Reset</a>
            @endif
        </form>

        @if($promos->isEmpty())
            <div class="promo-empty">
                <i class="fa-solid fa-tags" style="font-size:30px;color:#b9d8c7"></i>
                <p>Belum ada promo. Buat promo pertama untuk menarik pelanggan.</p>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table class="promo-table">
                    <thead>
                        <tr>
                            <th>Promo</th>
                            <th>Venue</th>
                            <th>Tipe</th>
                            <th>Periode</th>
                            <th>Kuota</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($promos as $promo)
                            <tr>
                                <td data-label="Promo">
                                    <div style="display:flex;gap:10px;align-items:center;min-width:180px;">
                                        @if($promo->banner_url)
                                            <img class="promo-thumb" src="{{ $promo->banner_url }}" alt="{{ $promo->name }}">
                                        @else
                                            <span class="promo-thumb-empty"><i class="fa-solid fa-bolt"></i></span>
                                        @endif
                                        <span>
                                            <span class="promo-name">
                                                {{ $promo->name }}
                                                @if($promo->is_popup)
                                                    <span class="promo-badge upcoming" style="margin-left:6px; vertical-align:middle;"><i class="fa-solid fa-mobile-screen-button"></i> Pop-up</span>
                                                @endif
                                            </span>
                                            <span class="promo-sub">{{ $promo->value_label }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Venue"><span class="promo-sub">{{ $promo->venue_label }}</span></td>
                                <td data-label="Tipe">{{ $promo->type_label }}</td>
                                <td data-label="Periode"><span class="promo-sub">{{ $promo->period_label }}</span></td>
                                <td data-label="Kuota">{{ $promo->quota !== null ? $promo->used_count.' / '.$promo->quota : 'Tanpa batas' }}</td>
                                <td data-label="Status"><span class="promo-badge {{ $promo->status_tone }}">{{ $promo->display_status }}</span></td>
                                <td data-label="Aksi">
                                    <div class="promo-actions">
                                        <a class="promo-btn" href="{{ route('admin.promos.show', $promo) }}"><i class="fa-solid fa-eye"></i></a>
                                        <a class="promo-btn" href="{{ route('admin.promos.edit', $promo) }}"><i class="fa-solid fa-pen"></i></a>
                                        @if($promo->status !== 'active')
                                            <form action="{{ route('admin.promos.activate', $promo) }}" method="POST">@csrf<button class="promo-btn" type="submit" title="Aktifkan"><i class="fa-solid fa-play"></i></button></form>
                                        @else
                                            <form action="{{ route('admin.promos.deactivate', $promo) }}" method="POST">@csrf<button class="promo-btn" type="submit" title="Nonaktifkan"><i class="fa-solid fa-pause"></i></button></form>
                                        @endif
                                        <form action="{{ route('admin.promos.destroy', $promo) }}" method="POST" data-confirm="Hapus promo ini? Promo yang sudah dipakai tidak dapat dihapus." data-confirm-title="Hapus Promo" data-confirm-variant="danger" data-confirm-button="Ya, Hapus">@csrf @method('DELETE')<button class="promo-btn danger" type="submit" title="Hapus"><i class="fa-solid fa-trash"></i></button></form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px;">{{ $promos->links() }}</div>
        @endif
    </section>
</div>
@endsection
