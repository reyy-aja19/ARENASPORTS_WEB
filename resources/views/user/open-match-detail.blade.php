@extends('layouts.user')

@section('content')
@php
    $venueName = $openMatch->venue?->name ?? 'Venue';
    $fieldName = $openMatch->resolved_lapangan?->nama ?? 'Lapangan';
    $venueAddress = $openMatch->venue_address ?: 'Lokasi belum tersedia';
    $host = $openMatch->booking?->user;
    $percent = $openMatch->jumlah_pemain > 0 ? min(100, round(($openMatch->jumlah_bergabung / $openMatch->jumlah_pemain) * 100)) : 0;
    $sortedParticipants = $openMatch->participants->sortBy(fn ($p) => strcasecmp((string) ($p->pivot?->role ?? ''), 'Host') === 0 ? 0 : 1);
    $banner = $openMatch->cover_image_url ?: ($openMatch->resolved_lapangan?->foto ?? null);
    $remaining = (int) $openMatch->remaining_slots;
    $statusLabel = $openMatch->display_status;
    $statusClass = 'open';
    if ($statusLabel === 'Berlangsung') { $statusClass = 'live'; }
    elseif ($statusLabel === 'Penuh' || $openMatch->is_full) { $statusLabel = 'Penuh'; $statusClass = 'penuh'; }
    elseif ($statusLabel === 'Selesai') { $statusClass = 'done'; }
    elseif ($statusLabel === 'Dibatalkan') { $statusClass = 'done'; }
    elseif ($remaining > 0 && $remaining <= 2) { $statusLabel = 'Hampir Penuh'; $statusClass = 'hampir'; }
    else { $statusLabel = 'Mencari Pemain'; $statusClass = 'open'; }
    $durationMinutes = null;
    try {
        $start = \Carbon\Carbon::parse($openMatch->start_time);
        $end = \Carbon\Carbon::parse($openMatch->end_time);
        $durationMinutes = $start->diffInMinutes($end);
    } catch (\Throwable $e) { $durationMinutes = null; }
@endphp
<style>
    .omd{--g:#15803D;--gd:#166534;--line:#e6ece8;--ink:#1F2937;--muted:#64748B;max-width:1400px;margin:0 auto;padding:0 0 40px}
    .omd *{box-sizing:border-box}
    .omd-back{display:inline-flex;align-items:center;gap:8px;color:#166534;font-size:13px;font-weight:700;text-decoration:none;margin-bottom:16px}
    .omd-hero{position:relative;border-radius:24px;overflow:hidden;min-height:360px;background:#dcefe3;border:1px solid #dcece1;box-shadow:0 12px 30px rgba(13,81,55,.08)}
    .omd-hero img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0;display:block}
    .omd-hero .ph{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:64px;color:#6a9a7d;background:linear-gradient(135deg,#e8f5ec,#cfe7d8)}
    .omd-hero-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(10,25,18,.18) 0%,rgba(10,25,18,.25) 35%,rgba(10,25,18,.72) 100%)}
    .omd-hero-content{position:absolute;left:28px;right:28px;bottom:28px;color:#fff;max-width:860px}
    .omd-badge{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;font-size:10px;font-weight:800;background:#fff}
    .omd-badge.open{color:#166534}.omd-badge.hampir{color:#a16207}.omd-badge.penuh{color:#b91c1c}.omd-badge.live{color:#b45309}.omd-badge.done{color:#475569}
    .omd-hero h1{margin:14px 0 8px;font-size:clamp(28px,4vw,44px);line-height:1.1;font-weight:850;letter-spacing:-.03em}
    .omd-hero-meta{display:flex;flex-wrap:wrap;gap:10px 18px;color:rgba(255,255,255,.9);font-size:13px}
    .omd-hero-meta span{display:inline-flex;align-items:center;gap:8px}
    .omd-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(320px,.85fr);gap:24px;align-items:start;margin-top:24px}
    .omd-card{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 6px 18px rgba(22,53,36,.04);padding:22px}
    .omd-card h2{margin:0 0 14px;font-size:18px;color:#173b2b;display:flex;align-items:center;gap:10px;font-weight:800}
    .omd-card h2 i{color:#15803D}
    .omd-sub{margin:-6px 0 16px;color:#708079;font-size:13px;line-height:1.7}
    .omd-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .omd-info-item{display:flex;gap:12px;padding:14px;border-radius:14px;background:#f8fbf9;border:1px solid #e8efea}
    .omd-icon{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;background:#edf7f0;color:#15803D;flex:0 0 38px}
    .omd-info-item .label{font-size:11px;font-weight:800;color:#6a8074;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px}
    .omd-info-item .value{font-size:14px;font-weight:700;color:#1b3d2d;line-height:1.45}
    .omd-info-item .muted{font-size:12px;color:#6b7d71;font-weight:500;margin-top:2px}
    .omd-desc{white-space:pre-line;line-height:1.8;color:#42584c;font-size:14px;padding:16px;border-radius:14px;background:#f8fbf9;border:1px solid #e8efea}
    .omd-empty{padding:14px 16px;border-radius:12px;background:#f8fbf9;border:1px dashed #ccdcd2;color:#6b7d71;font-size:13px}
    .omd-progress{padding:16px;border-radius:14px;background:#f8fbf9;border:1px solid #e8efea}
    .omd-progress-head{display:flex;justify-content:space-between;gap:10px;font-size:13px;color:#526b5c;margin-bottom:8px;flex-wrap:wrap}
    .omd-progress-head strong{color:#143e26}
    .omd-bar{height:10px;border-radius:999px;background:#e4eee8;overflow:hidden}
    .omd-bar span{display:block;height:100%;background:linear-gradient(90deg,#22c55e,#15803D);border-radius:999px}
    .omd-participants{display:grid;gap:10px}
    .omd-participant{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:12px;background:#f8fbf9;border:1px solid #e8efea}
    .omd-p-left{display:flex;align-items:center;gap:12px;min-width:0}
    .omd-avatar{width:40px;height:40px;border-radius:50%;background:#dcefe3;color:#166534;display:grid;place-items:center;font-weight:800;font-size:14px;overflow:hidden;flex:0 0 40px}
    .omd-avatar img{width:100%;height:100%;object-fit:cover}
    .omd-participant strong{display:block;color:#1c3d2d;font-size:13px}
    .omd-participant small{color:#718078;font-size:12px}
    .omd-pill{display:inline-flex;align-items:center;padding:4px 9px;border-radius:999px;font-size:10px;font-weight:800;white-space:nowrap}
    .omd-pill.host{background:#dcfce7;color:#166534}.omd-pill.away{background:#eef6ff;color:#2b5c8a}
    .omd-side{position:sticky;top:16px;display:grid;gap:16px}
    .omd-fee{padding:22px;border-radius:18px;background:linear-gradient(180deg,#f3fbf6,#fff);border:1px solid #cfead9;box-shadow:0 6px 18px rgba(22,53,36,.04)}
    .omd-fee .label{font-size:11px;font-weight:800;color:#5d7266;text-transform:uppercase;letter-spacing:.04em}
    .omd-fee .price{font-size:32px;font-weight:850;color:#0f5132;margin:8px 0 4px;line-height:1.1}
    .omd-fee .price small{font-size:14px;font-weight:700;color:#5d7266}
    .omd-row{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px dashed #d4e6dc;font-size:13px;color:#42584c}
    .omd-row:last-child{border-bottom:0;padding-bottom:0}.omd-row strong{color:#143e26;text-align:right}
    .omd-alert{padding:13px 14px;border-radius:12px;font-size:13px;line-height:1.6;margin-bottom:14px}
    .omd-alert.success{background:#e9f9f1;border:1px solid #c8ead9;color:#156b45}
    .omd-alert.warn{background:#fff7e6;border:1px solid #f0ddb8;color:#7a5200}
    .omd-alert.danger{background:#fdeceb;border:1px solid #f4cbc7;color:#8f2020}
    .omd-alert strong{display:block;margin-bottom:2px}
    .omd-form{display:grid;gap:12px}.omd-form label{display:block;font-size:12px;font-weight:700;color:#3d5a4c;margin-bottom:6px}
    .omd-form input{width:100%;box-sizing:border-box;border:1px solid #d7e2da;border-radius:11px;padding:11px 12px;font:inherit}
    .omd-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:48px;padding:0 18px;border-radius:12px;border:1px solid transparent;font:inherit;font-size:14px;font-weight:800;cursor:pointer;text-decoration:none;width:100%}
    .omd-btn.green,.omd-btn.primary{background:#15803D;color:#fff}.omd-btn.green:hover,.omd-btn.primary:hover{background:#166534}
    .omd-btn.dark{background:#14532d;color:#fff}
    .omd-btn.cancel{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}.omd-btn.cancel:hover{background:#fee2e2}
    .omd-btn.gray{background:#e5e7eb;color:#6b7280;cursor:not-allowed}
    .omd-edit-box{margin-top:14px;border:1px solid #d5e6dc;border-radius:16px;background:#f8fcfa;overflow:hidden}
    .omd-edit-summary{cursor:pointer;font-weight:800;font-size:13.5px;color:#14532d;list-style:none;padding:13px 16px;display:flex;align-items:center;gap:9px;background:linear-gradient(135deg,#f0fdf4,#f7fbf8);user-select:none}
    .omd-edit-summary::-webkit-details-marker{display:none}
    .omd-edit-summary::after{content:"\f078";font-family:"Font Awesome 6 Free";font-weight:900;margin-left:auto;font-size:11px;color:#15803D;transition:transform .2s ease}
    .omd-edit-box[open] .omd-edit-summary{border-bottom:1px solid #dcebe2}
    .omd-edit-box[open] .omd-edit-summary::after{transform:rotate(180deg)}
    .omd-edit-form{padding:16px;display:grid;gap:12px}
    .omd-edit-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .omd-edit-field label{display:block;font-size:11.5px;font-weight:800;color:#2f4f3e;margin-bottom:5px}
    .omd-join-input,.omd-join-select{width:100%;box-sizing:border-box;border:1px solid #cfe0d6;border-radius:10px;padding:9px 11px;font:inherit;font-size:13px;color:#173b2b;background:#fff;transition:border-color .15s,box-shadow .15s}
    .omd-join-input:focus,.omd-join-select:focus{outline:none;border-color:#15803D;box-shadow:0 0 0 3px rgba(21,128,61,.12)}
    .omd-edit-cover{padding:11px;border:1px solid #dcebe2;border-radius:12px;background:#fff;display:grid;gap:8px}
    .omd-edit-cover label.radio-opt{display:flex;align-items:center;gap:8px;margin:0;font-size:12.5px;font-weight:600;color:#334155;cursor:pointer}
    .omd-edit-cover input[type="radio"]{width:auto;margin:0;accent-color:#15803D}
    @media(max-width:980px){.omd-grid{grid-template-columns:1fr}.omd-side{position:static}}
    @media(max-width:720px){.omd-info,.omd-edit-grid{grid-template-columns:1fr}.omd-hero{min-height:300px}.omd-hero-content{left:20px;right:20px;bottom:20px}}
</style>

<div class="omd">
    <a href="{{ route('user.openmatches') }}" class="omd-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Open Match</a>

    @if(session('success'))
        <div class="omd-alert success" style="margin-bottom:16px"><strong><i class="fa-solid fa-circle-check"></i> Berhasil</strong>{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="omd-alert danger" style="margin-bottom:16px"><strong><i class="fa-solid fa-triangle-exclamation"></i> Gagal</strong>{{ $errors->first() }}</div>
    @endif

    <section class="omd-hero">
        @if($banner)
            <img src="{{ \App\Support\Media::url($banner) }}" alt="{{ $openMatch->title }}">
        @else
            <div class="ph"><i class="fa-solid fa-futbol"></i></div>
        @endif
        <div class="omd-hero-overlay"></div>
        <div class="omd-hero-content">
            <span class="omd-badge {{ $statusClass }}"><i class="fa-solid fa-circle" style="font-size:7px"></i> {{ $statusLabel }}</span>
            <h1>{{ $openMatch->title }}</h1>
            <div class="omd-hero-meta">
                <span><i class="fa-solid fa-futbol"></i> {{ $openMatch->jenis }}</span>
                <span><i class="fa-solid fa-location-dot"></i> {{ $fieldName }}, {{ $venueName }}</span>
                <span><i class="fa-regular fa-calendar"></i> {{ $openMatch->tanggal?->translatedFormat('d M Y') ?? '-' }}</span>
            </div>
        </div>
    </section>

    <div class="omd-grid">
        <div style="display:grid;gap:18px">
            <section class="omd-card">
                <h2><i class="fa-solid fa-circle-info"></i> Detail Pertandingan</h2>
                <p class="omd-sub">Informasi lengkap sebelum kamu bergabung ke open match ini.</p>
                <div class="omd-info">
                    <div class="omd-info-item"><div class="omd-icon"><i class="fa-solid fa-futbol"></i></div><div><div class="label">Cabang Olahraga</div><div class="value">{{ $openMatch->jenis }}</div><div class="muted">Level: {{ $openMatch->level ?: 'Semua level' }}</div></div></div>
                    <div class="omd-info-item"><div class="omd-icon"><i class="fa-solid fa-users"></i></div><div><div class="label">Jenis Pendaftaran</div><div class="value">{{ $openMatch->registration_type_label }}</div><div class="muted">{{ $openMatch->is_group ? '1 kelompok = 1 slot' : '1 pemain = 1 slot' }}{{ $openMatch->is_group && $openMatch->host?->pivot?->team_name ? ' ? Host: '.$openMatch->host?->pivot?->team_name : '' }}</div></div></div>
                    <div class="omd-info-item"><div class="omd-icon"><i class="fa-solid fa-location-dot"></i></div><div><div class="label">Lokasi</div><div class="value">{{ $venueName }}</div><div class="muted">{{ $venueAddress }}</div></div></div>
                    <div class="omd-info-item"><div class="omd-icon"><i class="fa-regular fa-calendar"></i></div><div><div class="label">Tanggal & Jam</div><div class="value">{{ $openMatch->tanggal?->translatedFormat('l, d M Y') ?? '-' }}</div><div class="muted">{{ substr((string) $openMatch->start_time, 0, 5) }} - {{ substr((string) $openMatch->end_time, 0, 5) }} WIB{{ $durationMinutes ? ' ('.$durationMinutes.' menit)' : '' }}</div></div></div>
                </div>
                <div class="omd-progress" style="margin-top:14px">
                    <div class="omd-progress-head"><strong>{{ $openMatch->jumlah_bergabung }} dari {{ $openMatch->jumlah_pemain }} slot {{ $openMatch->capacity_label }} terisi</strong><span>{{ $percent }}%</span></div>
                    <div class="omd-bar"><span style="width:{{ $percent }}%"></span></div>
                </div>
            </section>

            <section class="omd-card">
                <h2><i class="fa-solid fa-align-left"></i> Deskripsi & Aturan</h2>
                @if($openMatch->deskripsi)
                    <div class="omd-desc">{{ $openMatch->deskripsi }}</div>
                @else
                    <div class="omd-empty">Host belum menambahkan deskripsi. Gunakan obrolan peserta untuk menanyakan aturan atau detail tambahan.</div>
                @endif
            </section>

            <section class="omd-card">
                <h2><i class="fa-solid fa-users"></i> Peserta Terdaftar</h2>
                <p class="omd-sub">Host dan peserta yang sudah bergabung.</p>
                <div class="omd-participants">
                    @forelse($sortedParticipants as $p)
                        @php $isHost = strcasecmp((string) ($p->pivot?->role ?? ''), 'Host') === 0; @endphp
                        <div class="omd-participant">
                            <div class="omd-p-left">
                                <div class="omd-avatar">@if($p->profile_photo)<img src="{{ \App\Support\Media::url($p->profile_photo) }}" alt="{{ $p->name }}">@else{{ strtoupper(substr($p->name ?? 'U',0,1)) }}@endif</div>
                                <div>
                                    <strong>{{ $p->name }} @if($isHost)<span style="color:#718078;font-weight:600">(Host)</span>@endif</strong>
                                    <small>{{ $isHost ? 'Pembuat match' : 'Peserta' }}@if($p->pivot?->team_name) - {{ $p->pivot->team_name }}@endif @if($openMatch->is_group) - {{ (int) ($p->pivot?->member_count ?? 1) }} anggota @endif</small>
                                </div>
                            </div>
                            <span class="omd-pill {{ $isHost ? 'host' : 'away' }}">{{ $isHost ? 'HOST' : 'GABUNG' }}</span>
                        </div>
                    @empty
                        <div class="omd-empty">Belum ada data peserta.</div>
                    @endforelse
                </div>
            </section>

            @if(($openMatch->map_latitude && $openMatch->map_longitude) || $openMatch->maps_url)
            <section class="omd-card">
                <h2><i class="fa-solid fa-map-location-dot"></i> Lokasi</h2>
                <p class="omd-sub">{{ $venueAddress }}</p>
                @if($openMatch->map_latitude && $openMatch->map_longitude)
                    <div id="open-match-map" data-lat="{{ $openMatch->map_latitude }}" data-lng="{{ $openMatch->map_longitude }}" data-label="{{ e($openMatch->venue?->name ?? $openMatch->title) }}" style="border-radius:14px;overflow:hidden;border:1px solid #dcece1;background:#eef4f1;width:100%;height:260px"></div>
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
                    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
                    <script>
                        (function () {
                            var el = document.getElementById('open-match-map');
                            if (!el || el.dataset.ready || typeof L === 'undefined') return;
                            el.dataset.ready = '1';
                            var lat = parseFloat(el.dataset.lat);
                            var lng = parseFloat(el.dataset.lng);
                            var map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], 16);
                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 19,
                                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                            }).addTo(map);
                            L.marker([lat, lng]).addTo(map).bindPopup(el.dataset.label || 'Lokasi');
                        })();
                    </script>
                @elseif($openMatch->maps_embed_url)
                    <div style="border-radius:14px;overflow:hidden;border:1px solid #dcece1;background:#eef4f1">
                        <iframe src="{{ $openMatch->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="display:block;width:100%;height:260px;border:0"></iframe>
                    </div>
                @endif
                @if($openMatch->maps_url)
                    <div style="margin-top:12px"><a href="{{ $openMatch->maps_url }}" target="_blank" rel="noopener" class="omd-btn green" style="width:auto;display:inline-flex"><i class="fa-solid fa-diamond-turn-right"></i> Petunjuk Lokasi (Google Maps)</a></div>
                @endif
            </section>
            @endif
        </div>

        <aside class="omd-side">
            <section class="omd-fee">
                <div class="label">Ringkasan Pertandingan</div>
                <div class="price">{{ $openMatch->is_free ? 'Gratis' : 'Rp ' . number_format((int) $openMatch->biaya_per_pemain, 0, ',', '.') }} @if(! $openMatch->is_free)<small>/ {{ $openMatch->is_group ? 'kelompok' : 'pemain' }}</small>@endif</div>
                <div style="margin-top:14px">
                    <div class="omd-row"><span>Status</span><strong>{{ $statusLabel }}</strong></div>
                    <div class="omd-row"><span>Jenis</span><strong>{{ $openMatch->registration_type_label }}</strong></div>
                    <div class="omd-row"><span>Level</span><strong>{{ $openMatch->level ?: 'Semua level' }}</strong></div>
                    <div class="omd-row"><span>Sisa slot</span><strong>{{ $remaining }} {{ $openMatch->capacity_label }}</strong></div>
                    <div class="omd-row"><span>Target Slot</span><strong>{{ $openMatch->jumlah_pemain }} {{ $openMatch->capacity_label }}</strong></div>
                    <div class="omd-row"><span>Jadwal</span><strong>{{ $openMatch->tanggal?->format('d M Y') ?? '-' }}, {{ substr((string) $openMatch->start_time, 0, 5) }}-{{ substr((string) $openMatch->end_time, 0, 5) }}</strong></div>
                    <div class="omd-row"><span>Pembayaran</span><strong>{{ $openMatch->is_free ? 'Gratis / tidak ada' : 'Patungan ke host' }}</strong></div>
                </div>
                @if($openMatch->whatsapp_number)
                    <a href="https://wa.me/{{ $openMatch->whatsapp_number }}" target="_blank" rel="noopener" style="margin-top:12px;display:inline-flex;align-items:center;gap:8px;padding:11px 14px;border-radius:12px;background:#ecfdf3;color:#166534;border:1px solid #cfe7d8;text-decoration:none;font-weight:700;font-size:13px"><i class="fa-brands fa-whatsapp"></i> WhatsApp Host</a>
                @endif
            </section>

            <section class="omd-card">
                <h2><i class="fa-solid fa-user-plus"></i> Gabung Match</h2>
                @if($isMatchMember)
                    @if($isHost ?? false)
                        <div class="omd-alert success"><strong><i class="fa-solid fa-crown"></i> Anda pembuat match</strong>Anda adalah host/pembuat open match ini. Anda bisa mengelola koordinasi dan membatalkan match jika diperlukan.</div>
                    @else
                        <div class="omd-alert success"><strong><i class="fa-solid fa-check"></i> Anda sudah bergabung</strong>Anda terdaftar di match ini. Gunakan obrolan untuk koordinasi dengan peserta.</div>
                    @endif
                    <a href="{{ route('user.openmatches.chat', $openMatch) }}" class="omd-btn dark"><i class="fa-solid fa-comments"></i> Buka Obrolan</a>
                    @if($canCancelJoin)
                        <form method="POST" action="{{ route('user.openmatches.leave', $openMatch) }}" style="margin-top:12px" onsubmit="return confirm('Batalkan keikutsertaan Anda dari Open Match ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="omd-btn cancel"><i class="fa-solid fa-user-minus"></i> Batal Ikut Match</button>
                        </form>
                        <p style="margin:8px 0 0;font-size:11px;color:#7b8a83;line-height:1.6">Jika sudah membayar langsung ke host, hubungi host untuk membahas pengembalian dana.</p>
                    @endif
                    @if($canEditMatch ?? false)
                        <details class="omd-edit-box" @if($errors->any()) open @endif>
                            <summary class="omd-edit-summary"><i class="fa-solid fa-pen-to-square"></i> Edit Open Match</summary>
                            <form method="POST" action="{{ route('user.openmatches.update', $openMatch) }}" enctype="multipart/form-data" class="omd-edit-form">
                                @csrf
                                @method('PUT')
                                <div class="omd-edit-field">
                                    <label>Judul Match</label>
                                    <input name="title" class="omd-join-input" value="{{ old('title', $openMatch->title) }}" required maxlength="255">
                                </div>
                                <div class="omd-edit-grid">
                                    <div class="omd-edit-field">
                                        <label>Jenis Pendaftaran</label>
                                        <select name="registration_type" class="omd-join-select">
                                            @foreach(['Individu','Kelompok'] as $rt)
                                                <option value="{{ $rt }}" @selected(old('registration_type', $openMatch->registration_type) === $rt)>{{ $rt }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="omd-edit-field">
                                        <label>Level</label>
                                        <input name="level" class="omd-join-input" value="{{ old('level', $openMatch->level) }}" maxlength="50" placeholder="Semua level">
                                    </div>
                                </div>
                                <div class="omd-edit-grid">
                                    <div class="omd-edit-field">
                                        <label>Target Slot/Pemain</label>
                                        <input type="number" name="jumlah_pemain" class="omd-join-input" min="2" max="99" value="{{ old('jumlah_pemain', $openMatch->jumlah_pemain) }}" required>
                                    </div>
                                    <div class="omd-edit-field">
                                        <label>Biaya</label>
                                        <select name="biaya_mode" class="omd-join-select">
                                            <option value="Gratis" @selected(old('biaya_mode', $openMatch->is_free ? 'Gratis' : 'Patungan') === 'Gratis')>Gratis</option>
                                            <option value="Patungan" @selected(old('biaya_mode', $openMatch->is_free ? 'Gratis' : 'Patungan') === 'Patungan')>Patungan</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="omd-edit-field">
                                    <label>Biaya per Slot/Pemain (jika patungan)</label>
                                    <input type="number" name="biaya_per_pemain" class="omd-join-input" min="0" max="10000000" value="{{ old('biaya_per_pemain', $openMatch->biaya_per_pemain) }}">
                                </div>
                                <div class="omd-edit-field">
                                    <label>WhatsApp Host</label>
                                    <input name="contact_phone" class="omd-join-input" value="{{ old('contact_phone', $openMatch->contact_phone) }}" maxlength="30" placeholder="628...">
                                </div>
                                <div class="omd-edit-field">
                                    <label>Foto Card Open Match</label>
                                    <div class="omd-edit-cover">
                                        <label class="radio-opt"><input type="radio" name="cover_image_source" value="keep" checked> Pertahankan foto saat ini</label>
                                        <label class="radio-opt"><input type="radio" name="cover_image_source" value="default"> Gunakan foto default lapangan</label>
                                        <label class="radio-opt"><input type="radio" name="cover_image_source" value="upload"> Upload foto baru</label>
                                        <input type="file" name="cover_image" id="omdEditCoverInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" style="display:none;font-size:12px">
                                    </div>
                                </div>
                                <div class="omd-edit-field">
                                    <label>Deskripsi</label>
                                    <textarea name="deskripsi" class="omd-join-input" rows="3" maxlength="1500" style="resize:vertical">{{ old('deskripsi', $openMatch->deskripsi) }}</textarea>
                                </div>
                                <button type="submit" class="omd-btn primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
                            </form>
                        </details>
                        <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            const radios = document.querySelectorAll('input[name="cover_image_source"]');
                            const fileInput = document.getElementById('omdEditCoverInput');
                            if (!radios.length || !fileInput) return;
                            const sync = () => {
                                const checked = document.querySelector('input[name="cover_image_source"]:checked');
                                fileInput.style.display = checked && checked.value === 'upload' ? 'block' : 'none';
                            };
                            radios.forEach(r => r.addEventListener('change', sync));
                            sync();
                        });
                        </script>
                    @endif
                    @if($canCancelMatch ?? false)
                        <form method="POST" action="{{ route('user.openmatches.cancel', $openMatch) }}" style="margin-top:12px" onsubmit="return confirm('Batalkan Open Match ini? Status match akan menjadi Dibatalkan dan peserta tidak bisa bergabung lagi.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="omd-btn cancel"><i class="fa-solid fa-ban"></i> Batalkan Open Match</button>
                        </form>
                    @endif
                @elseif(! $canJoin)
                    <div class="omd-alert warn"><strong><i class="fa-solid fa-lock"></i> Tidak dapat bergabung</strong>Match ini berstatus {{ $statusLabel }} atau slot tidak tersedia.</div>
                    @if($canAccessChat)
                        <a href="{{ route('user.openmatches.chat', $openMatch) }}" class="omd-btn dark"><i class="fa-solid fa-comments"></i> Buka Obrolan</a>
                    @endif
                @else
                    @if(!$user)
                        <div class="omd-alert warn"><strong>Login diperlukan</strong>Silakan login untuk bergabung ke open match.</div>
                        <a href="{{ route('login') }}" class="omd-btn green">Login untuk Gabung</a>
                    @else
                        <form method="POST" action="{{ route('user.openmatches.join', $openMatch) }}" class="omd-form">
                            @csrf
                            @if($openMatch->is_group)
                                <div>
                                    <label for="team_name">Nama Kelompok / Tim <span style="color:#dc2626">*</span></label>
                                    <input id="team_name" name="team_name" maxlength="150" required value="{{ old('team_name') }}" placeholder="Contoh: Garuda FC">
                                </div>
                                <div>
                                    <label for="member_count">Jumlah Anggota <span style="color:#dc2626">*</span></label>
                                    <input id="member_count" type="number" name="member_count" min="1" max="1000" required value="{{ old('member_count', 1) }}">
                                </div>
                            @endif
                            <button type="submit" class="omd-btn green"><i class="fa-solid fa-user-plus"></i> Gabung Sekarang</button>
                        </form>
                        <p style="margin:10px 0 0;font-size:11px;color:#7b8a83;line-height:1.6">Dengan bergabung, kamu setuju mengikuti aturan yang ditetapkan host.</p>
                    @endif
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
