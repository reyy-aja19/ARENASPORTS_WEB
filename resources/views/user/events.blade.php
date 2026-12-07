@extends('layouts.user')

@section('content')
@php
    $filters = $filters ?? ['q'=>'','sport'=>'','location'=>'','date'=>'','status'=>''];
    $isAdmin = in_array(session('admin_role'), ['venue_admin','superadmin'], true);
@endphp
<style>
    .evx{--g:#15803D;--gd:#166534;--gm:#DCFCE7;--bg:#F8FAFC;--ink:#1F2937;--muted:#64748B;--line:#e6ece8;max-width:1400px;margin:0 auto;padding:0 0 40px}
    .evx *{box-sizing:border-box}.evx a{text-decoration:none}
    .evx-hero{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr);gap:24px;align-items:end;padding:34px;border-radius:24px;background:linear-gradient(135deg,#064E3B 0%,#166534 58%,#1a7a45 100%);color:#fff;box-shadow:0 14px 34px rgba(6,78,59,.18);overflow:hidden;position:relative}
    .evx-hero:before{content:"";position:absolute;right:-60px;top:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.05)}
    .evx-kicker{display:inline-flex;align-items:center;gap:8px;padding:7px 12px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#d7f2e2}
    .evx-hero h1{margin:16px 0 10px;font-size:clamp(30px,4vw,48px);line-height:1.08;font-weight:850;letter-spacing:-.03em}
    .evx-hero p{margin:0;max-width:680px;color:rgba(255,255,255,.84);font-size:15px;line-height:1.8}
    .evx-hero-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}
    .evx-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:46px;padding:0 18px;border-radius:12px;border:1px solid transparent;font:inherit;font-size:13px;font-weight:800;cursor:pointer;transition:.2s}
    .evx-btn.primary{background:#fff;color:#0f5a37}.evx-btn.ghost{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.22);color:#fff}
    .evx-btn.green{background:var(--g);color:#fff}.evx-btn.green:hover{background:var(--gd)}
    .evx-btn.soft{background:#f3f8f5;color:#166534;border-color:#dbe7e0}
    .evx-hero-side{position:relative;z-index:1;justify-self:end;width:min(100%,340px);padding:24px;border-radius:20px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);backdrop-filter:blur(4px)}
    .evx-hero-side .label{font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#cfead9}
    .evx-hero-side .big{margin-top:10px;font-size:40px;line-height:1;font-weight:900}.evx-hero-side .note{margin-top:14px;padding-top:14px;border-top:1px solid rgba(255,255,255,.14);color:rgba(255,255,255,.8);font-size:12px;line-height:1.7}
    .evx-feature{margin-top:20px;display:grid;grid-template-columns:minmax(0,.95fr) minmax(0,1.05fr);border:1px solid #dcece1;border-radius:22px;overflow:hidden;background:#fff;box-shadow:0 10px 28px rgba(13,81,55,.06)}
    .evx-feature-media{min-height:280px;background:linear-gradient(135deg,#dff1e6,#b8dbc8);position:relative}
    .evx-feature-media img{width:100%;height:100%;object-fit:cover;display:block;position:absolute;inset:0}
    .evx-feature-media .ph{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#5f8d73;font-size:56px}
    .evx-feature-body{padding:28px;display:flex;flex-direction:column;justify-content:center}
    .evx-badge{display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border-radius:999px;font-size:10px;font-weight:800}
    .evx-badge.open{background:#e8f7ec;color:#166534}.evx-badge.draft{background:#f1f5f9;color:#64748b}.evx-badge.full{background:#fff2d6;color:#8b5b00}.evx-badge.done{background:#eef2f7;color:#475569}.evx-badge.cancel{background:#fde8e7;color:#a52d2d}
    .evx-feature h2{margin:14px 0 10px;font-size:30px;line-height:1.2;color:#173b2b;font-weight:850;letter-spacing:-.02em}
    .evx-feature p{margin:0;color:#647e71;line-height:1.75;font-size:14px}
    .evx-feature-meta{display:flex;flex-wrap:wrap;gap:14px;margin:18px 0;color:#5f7268;font-size:13px}
    .evx-feature-meta span{display:inline-flex;align-items:center;gap:8px}.evx-feature-meta i{color:#15803D}
    .evx-panel{margin-top:20px;padding:18px;border:1px solid var(--line);border-radius:18px;background:#fff;box-shadow:0 6px 18px rgba(22,53,36,.04)}
    .evx-filters{display:grid;grid-template-columns:minmax(0,1.2fr) repeat(4,minmax(0,.65fr)) auto;gap:12px;align-items:end}
    .evx-field label{display:block;margin-bottom:7px;font-size:11px;font-weight:800;color:#5f7268;text-transform:uppercase;letter-spacing:.05em}
    .evx-input,.evx-select{width:100%;min-height:46px;padding:0 14px;border:1px solid #dbe5df;border-radius:12px;background:#fff;font:inherit;font-size:13px;color:var(--ink)}
    .evx-input:focus,.evx-select:focus{outline:none;border-color:#86c8a3;box-shadow:0 0 0 3px rgba(21,128,61,.08)}
    .evx-filter-actions{display:flex;gap:8px}
    .evx-section{margin-top:30px}.evx-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:18px;flex-wrap:wrap}
    .evx-k{display:block;margin-bottom:5px;color:var(--g);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .evx-title{margin:0;color:var(--ink);font-size:28px;font-weight:850;letter-spacing:-.02em}
    .evx-sub{margin:6px 0 0;color:var(--muted);font-size:13px;line-height:1.7}
    .evx-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
    .evx-card{display:flex;flex-direction:column;overflow:hidden;border:1px solid #e3ece6;border-radius:18px;background:#fff;box-shadow:0 6px 18px rgba(22,53,36,.05);transition:.2s}
    .evx-card:hover{transform:translateY(-3px);box-shadow:0 14px 28px rgba(22,53,36,.1)}
    .evx-media{position:relative;aspect-ratio:16/9;background:linear-gradient(135deg,#dff1e6,#b8dbc8);overflow:hidden}
    .evx-media img{width:100%;height:100%;object-fit:cover;display:block}
    .evx-media .ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#5f8d73;font-size:42px;background:linear-gradient(135deg,#e8f5ec,#cfe7d8)}
    .evx-status{position:absolute;top:12px;left:12px}
    .evx-body{padding:18px;display:flex;flex-direction:column;gap:12px;flex:1}
    .evx-tags{display:flex;gap:8px;flex-wrap:wrap}
    .evx-tag{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:#f3f8f5;color:#446a56;font-size:10px;font-weight:800}
    .evx-card h3{margin:0;color:var(--ink);font-size:19px;line-height:1.35;font-weight:850}
    .evx-meta{display:grid;gap:8px}
    .evx-meta span{display:flex;align-items:flex-start;gap:9px;color:#5f7268;font-size:12px;line-height:1.6}
    .evx-meta i{color:#15803D;margin-top:2px;width:14px;text-align:center;flex:0 0 14px}
    .evx-prize{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:12px;background:#fffaf0;border:1px solid #f2e3b8;color:#8a5a00;font-size:12px;font-weight:700}
    .evx-foot{display:flex;justify-content:space-between;align-items:center;gap:12px;padding-top:14px;border-top:1px solid #edf2ee;margin-top:auto;flex-wrap:wrap}
    .evx-price{font-size:14px;font-weight:850;color:#166534}
    .evx-price small{display:block;font-size:11px;color:#7b8a83;font-weight:700}
    .evx-empty{padding:34px 20px;text-align:center;border:1px dashed #cfe0d6;border-radius:18px;background:#fbfdfc;color:#74837a}
    .evx-empty i{display:block;font-size:34px;color:#9bb7a7;margin-bottom:10px}
    @media(max-width:1100px){.evx-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.evx-filters{grid-template-columns:1fr 1fr}.evx-feature{grid-template-columns:1fr}}
    @media(max-width:760px){.evx{padding:0 0 28px}.evx-hero{grid-template-columns:1fr;padding:24px}.evx-hero-side{justify-self:stretch;width:100%}.evx-filters{grid-template-columns:1fr}.evx-grid{grid-template-columns:1fr}.evx-filter-actions{width:100%}.evx-filter-actions .evx-btn{flex:1}.evx-feature-media{min-height:220px}}
</style>

<div class="evx">
    <section class="evx-hero">
        <div>
            <span class="evx-kicker"><i class="fa-solid fa-trophy"></i> Event & Turnamen</span>
            <h1>Ikuti Kompetisi Olahraga dan Raih Prestasi</h1>
            <p>Temukan event dan turnamen resmi dari venue rekanan ArenaSports. Cek detail, daftar, lalu konfirmasi ke penyelenggara.</p>
            <div class="evx-hero-actions">
                <a class="evx-btn primary" href="#daftar-event"><i class="fa-solid fa-magnifying-glass"></i> Jelajahi Event</a>
                @if($isAdmin)
                    <a class="evx-btn ghost" href="{{ route('admin.events.create') }}"><i class="fa-solid fa-plus"></i> Buat Event</a>
                @endif
            </div>
        </div>
        <div class="evx-hero-side">
            <div class="label">Event Tersedia</div>
            <div class="big">{{ $events->count() }}</div>
            <div class="note">Daftar event dan turnamen yang dipublikasikan. Gunakan filter untuk menemukan event sesuai cabang olahraga, lokasi, dan tanggal.</div>
        </div>
    </section>

    @if($featuredEvent)
        @php
            $f = $featuredEvent;
            $fStatus = $f->display_status;
            $fClass = match($fStatus){ 'Segera Dibuka' => 'draft', 'Penuh' => 'full', 'Selesai' => 'done', 'Dibatalkan' => 'cancel', default => 'open' };
            $fBanner = $f->venue?->image_url ?? null;
            $fVenue = $f->venue?->name ?? $f->creator?->venue?->name ?? ($f->creator?->name ?? 'Penyelenggara');
        @endphp
        <section class="evx-feature" aria-label="Event unggulan">
            <div class="evx-feature-media">
                @if($fBanner)
                    <img src="{{ $fBanner }}" alt="{{ $f->title }}" loading="lazy">
                @else
                    <div class="ph"><i class="fa-solid fa-trophy"></i></div>
                @endif
            </div>
            <div class="evx-feature-body">
                <span class="evx-badge {{ $fClass }}"><i class="fa-solid fa-circle" style="font-size:7px"></i> {{ $fStatus }}</span>
                <h2>{{ $f->title }}</h2>
                <p>{{ \Illuminate\Support\Str::limit($f->deskripsi ?: 'Kompetisi resmi dari penyelenggara rekanan ArenaSports. Lihat detail untuk informasi lengkap dan pendaftaran.', 160) }}</p>
                <div class="evx-feature-meta">
                    <span><i class="fa-solid fa-futbol"></i> {{ $f->jenis }}</span>
                    <span><i class="fa-regular fa-calendar"></i> {{ $f->tanggal?->translatedFormat('d M Y') ?? '-' }}</span>
                    <span><i class="fa-solid fa-location-dot"></i> {{ $fVenue }}</span>
                </div>
                <div><a class="evx-btn green" href="{{ route('user.events.detail', $f) }}">Lihat Detail Event</a></div>
            </div>
        </section>
    @endif

    <section class="evx-section" id="daftar-event">
        <div class="evx-head">
            <div>
                <span class="evx-k">Daftar Event</span>
                <h2 class="evx-title">Event & Turnamen Terbaru</h2>
                <p class="evx-sub">Pilih event yang kamu minati dan daftarkan diri atau timmu.</p>
            </div>
        </div>

        <div class="evx-panel" style="margin-top:0;margin-bottom:20px">
            <form method="GET" action="{{ route('user.events') }}" class="evx-filters">
                <div class="evx-field">
                    <label for="evq">Cari event</label>
                    <input class="evx-input" id="evq" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama event atau penyelenggara...">
                </div>
                <div class="evx-field">
                    <label for="evsport">Cabang olahraga</label>
                    <select class="evx-select" id="evsport" name="sport">
                        <option value="">Semua cabang</option>
                        @foreach($sports as $sportOption)
                            <option value="{{ $sportOption }}" @selected(($filters['sport'] ?? '') === $sportOption)>{{ $sportOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="evx-field">
                    <label for="evloc">Lokasi</label>
                    <input class="evx-input" id="evloc" type="text" name="location" value="{{ $filters['location'] ?? '' }}" placeholder="Kota/lokasi">
                </div>
                <div class="evx-field">
                    <label for="evdate">Tanggal</label>
                    <input class="evx-input" id="evdate" type="date" name="date" value="{{ $filters['date'] ?? '' }}">
                </div>
                <div class="evx-field">
                    <label for="evstatus">Status</label>
                    <select class="evx-select" id="evstatus" name="status">
                        <option value="">Semua status</option>
                        <option value="dibuka" @selected(($filters['status'] ?? '') === 'dibuka')>Pendaftaran Dibuka</option>
                        <option value="segera" @selected(($filters['status'] ?? '') === 'segera')>Segera Dimulai</option>
                        <option value="berlangsung" @selected(($filters['status'] ?? '') === 'berlangsung')>Berlangsung</option>
                        <option value="selesai" @selected(($filters['status'] ?? '') === 'selesai')>Selesai</option>
                    </select>
                </div>
                <div class="evx-filter-actions">
                    <button type="submit" class="evx-btn green"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('user.events') }}" class="evx-btn soft">Reset</a>
                </div>
            </form>
        </div>

        <div class="evx-grid">
            @forelse($events as $event)
                @php
                    $venueName = $event->venue?->name ?? $event->creator?->venue?->name ?? ($event->creator?->name ?? 'Penyelenggara');
                    $venueAddress = $event->venue_address ?: $event->lokasi;
                    $regCount = $event->registration_count;
                    $quota = (int) $event->kuota;
                    $remaining = $event->remaining_quota;
                    $percent = $quota > 0 ? min(100, round(($regCount / $quota) * 100)) : 0;
                    $statusLabel = $event->display_status;
                    $statusClass = match($statusLabel){ 'Segera Dibuka' => 'draft', 'Penuh' => 'full', 'Selesai' => 'done', 'Dibatalkan' => 'cancel', default => 'open' };
                    $banner = $event->venue?->image_url ?? null;
                    $fee = (int) ($event->registration_fee ?? 0);
                    $registration = $eventRegistrations[$event->id] ?? null;
                @endphp
                <article class="evx-card">
                    <div class="evx-media">
                        @if($banner)
                            <img src="{{ $banner }}" alt="{{ $event->title }}" loading="lazy">
                        @else
                            <div class="ph"><i class="fa-solid fa-trophy"></i></div>
                        @endif
                        <div class="evx-status"><span class="evx-badge {{ $statusClass }}"><i class="fa-solid fa-circle" style="font-size:7px"></i> {{ $statusLabel }}</span></div>
                    </div>
                    <div class="evx-body">
                        <div class="evx-tags">
                            <span class="evx-tag"><i class="fa-solid fa-futbol"></i> {{ $event->jenis }}</span>
                            <span class="evx-tag"><i class="fa-solid fa-users"></i> {{ $event->registration_type_label }}</span>
                        </div>
                        <h3>{{ $event->title }}</h3>
                        <div class="evx-meta">
                            <span><i class="fa-solid fa-location-dot"></i><span>{{ $venueName }}<br><small style="color:#7b8a83">{{ $venueAddress }}</small></span></span>
                            <span><i class="fa-regular fa-calendar"></i><span>{{ $event->tanggal?->translatedFormat('d M Y') ?? '-' }}{{ $event->start_time ? ' • '.substr($event->start_time,0,5).' WIB' : '' }}</span></span>
                            <span><i class="fa-solid fa-users"></i><span>{{ $regCount }}/{{ $quota }} {{ $event->quota_unit }} terdaftar</span></span>
                        </div>
                        @if($event->prize)
                            <div class="evx-prize"><i class="fa-solid fa-trophy"></i> Hadiah: {{ \Illuminate\Support\Str::limit($event->prize, 48) }}</div>
                        @endif
                        <div class="evx-foot">
                            <div class="evx-price">{{ $fee > 0 ? 'Rp '.number_format($fee,0,',','.') : 'Gratis' }}<small>{{ $fee > 0 ? 'per '.$event->quota_unit : 'Pendaftaran gratis' }}</small></div>
                            <a href="{{ route('user.events.detail', $event) }}" class="evx-btn green">Lihat Detail</a>
                        </div>
                        @if($registration)
                            <div style="font-size:11px;color:#5f7268"><i class="fa-solid fa-circle-check" style="color:#15803D"></i> Kamu sudah terdaftar.</div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="evx-empty" style="grid-column:1/-1">
                    <i class="fa-regular fa-calendar-xmark"></i>
                    <strong style="display:block;color:#294739;margin-bottom:4px">Belum ada event ditemukan</strong>
                    <div>Coba ubah filter pencarian atau cek kembali nanti.</div>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
