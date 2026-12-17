@extends('layouts.user')

@section('content')
@php
    $venueName = $event->venue?->name ?? $event->creator?->venue?->name ?? ($event->creator?->name ?? 'Penyelenggara');
    $venueAddress = $event->venue_address ?: $event->lokasi;
    $quotaUnit = $event->quota_unit;
    $registrationCount = $event->registration_count;
    $remaining = $event->remaining_quota;
    $quotaPercent = $event->kuota > 0 ? min(100, round(($registrationCount / $event->kuota) * 100)) : 0;
    $isClosed = ! $event->is_registration_open;
    $fee = (int) ($event->registration_fee ?? 0);
    $statusLabel = $event->display_status;
    $statusClass = match($statusLabel){ 'Segera Dibuka' => 'draft', 'Penuh' => 'full', 'Berlangsung', 'Selesai' => 'done', 'Dibatalkan' => 'cancel', default => 'open' };
    $banner = $event->cover_image_url;
@endphp
<style>
    .evd{--g:#15803D;--gd:#166534;--line:#e6ece8;--ink:#1F2937;--muted:#64748B;max-width:1400px;margin:0 auto;padding:0 0 40px}
    .evd *{box-sizing:border-box}
    .evd-back{display:inline-flex;align-items:center;gap:8px;color:#166534;font-size:13px;font-weight:700;text-decoration:none;margin-bottom:16px}
    .evd-hero{position:relative;border-radius:24px;overflow:hidden;min-height:360px;background:#dcefe3;border:1px solid #dcece1;box-shadow:0 12px 30px rgba(13,81,55,.08)}
    .evd-hero img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0;display:block}
    .evd-hero .ph{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:64px;color:#6a9a7d;background:linear-gradient(135deg,#e8f5ec,#cfe7d8)}
    .evd-hero-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(10,25,18,.18) 0%,rgba(10,25,18,.25) 35%,rgba(10,25,18,.74) 100%)}
    .evd-hero-content{position:absolute;left:28px;right:28px;bottom:28px;color:#fff;max-width:860px}
    .evd-badge{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;font-size:10px;font-weight:800;background:#fff}
    .evd-badge.open{color:#166534}.evd-badge.draft{color:#475569}.evd-badge.full{color:#a16207}.evd-badge.done{color:#475569}.evd-badge.cancel{color:#b91c1c}
    .evd-hero h1{margin:14px 0 8px;font-size:clamp(28px,4vw,44px);line-height:1.1;font-weight:850;letter-spacing:-.03em}
    .evd-hero-meta{display:flex;flex-wrap:wrap;gap:10px 18px;color:rgba(255,255,255,.9);font-size:13px}
    .evd-hero-meta span{display:inline-flex;align-items:center;gap:8px}
    .evd-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(320px,.85fr);gap:24px;align-items:start;margin-top:24px}
    .evd-card{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 6px 18px rgba(22,53,36,.04);padding:22px}
    .evd-card h2{margin:0 0 14px;font-size:18px;color:#173b2b;display:flex;align-items:center;gap:10px;font-weight:800}
    .evd-card h2 i{color:#15803D}
    .evd-sub{margin:-6px 0 16px;color:#708079;font-size:13px;line-height:1.7}
    .evd-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .evd-info-item{display:flex;gap:12px;padding:14px;border-radius:14px;background:#f8fbf9;border:1px solid #e8efea}
    .evd-icon{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;background:#edf7f0;color:#15803D;flex:0 0 38px}
    .evd-info-item .label{font-size:11px;font-weight:800;color:#6a8074;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px}
    .evd-info-item .value{font-size:14px;font-weight:700;color:#1b3d2d;line-height:1.45}
    .evd-info-item .muted{font-size:12px;color:#6b7d71;font-weight:500;margin-top:2px}
    .evd-desc{white-space:pre-line;line-height:1.8;color:#42584c;font-size:14px;padding:16px;border-radius:14px;background:#f8fbf9;border:1px solid #e8efea}
    .evd-empty{padding:14px 16px;border-radius:12px;background:#f8fbf9;border:1px dashed #ccdcd2;color:#6b7d71;font-size:13px}
    .evd-progress{padding:16px;border-radius:14px;background:#f8fbf9;border:1px solid #e8efea}
    .evd-progress-head{display:flex;justify-content:space-between;gap:10px;font-size:13px;color:#526b5c;margin-bottom:8px;flex-wrap:wrap}
    .evd-progress-head strong{color:#143e26}.evd-bar{height:10px;border-radius:999px;background:#e4eee8;overflow:hidden}
    .evd-bar span{display:block;height:100%;background:linear-gradient(90deg,#22c55e,#15803D);border-radius:999px}
    .evd-progress-meta{display:flex;flex-wrap:wrap;gap:10px;margin-top:10px;font-size:12px;color:#5d7266}
    .evd-progress-meta span{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:#fff;border:1px solid #deebe3}
    .evd-participants{display:grid;gap:10px}
    .evd-participant{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:12px;background:#f8fbf9;border:1px solid #e8efea}
    .evd-participant strong{display:block;color:#1c3d2d;font-size:13px}.evd-participant small{color:#718078;font-size:12px}
    .evd-pill{display:inline-flex;align-items:center;padding:4px 9px;border-radius:999px;font-size:10px;font-weight:800;white-space:nowrap}
    .evd-pill.ok{background:#e4f7ed;color:#167348}.evd-pill.wait{background:#fff2d6;color:#8b5b00}.evd-pill.no{background:#fde8e7;color:#a52d2d}.evd-pill.neutral{background:#eef2f7;color:#475569}
    .evd-side{position:sticky;top:16px;display:grid;gap:16px}
    .evd-fee{padding:22px;border-radius:18px;background:linear-gradient(180deg,#f3fbf6,#fff);border:1px solid #cfead9;box-shadow:0 6px 18px rgba(22,53,36,.04)}
    .evd-fee .label{font-size:11px;font-weight:800;color:#5d7266;text-transform:uppercase;letter-spacing:.04em}
    .evd-fee .price{font-size:32px;font-weight:850;color:#0f5132;margin:8px 0 4px;line-height:1.1}
    .evd-fee .price small{font-size:14px;font-weight:700;color:#5d7266}
    .evd-prize{margin-top:12px;padding:12px 14px;border-radius:12px;background:#fffaf0;border:1px solid #f2e3b8;color:#8a5a00;font-size:13px;font-weight:700}
    .evd-row{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px dashed #d4e6dc;font-size:13px;color:#42584c}
    .evd-row:last-child{border-bottom:0;padding-bottom:0}.evd-row strong{color:#143e26;text-align:right}
    .evd-alert{padding:13px 14px;border-radius:12px;font-size:13px;line-height:1.6;margin-bottom:14px}
    .evd-alert.success{background:#e9f9f1;border:1px solid #c8ead9;color:#156b45}
    .evd-alert.warn{background:#fff7e6;border:1px solid #f0ddb8;color:#7a5200}
    .evd-alert.danger{background:#fdeceb;border:1px solid #f4cbc7;color:#8f2020}
    .evd-alert.info{background:#eff6ff;border:1px solid #cfe0fb;color:#24548f}
    .evd-alert strong{display:block;margin-bottom:2px}
    .evd-form{display:grid;gap:14px}.evd-form .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .evd-form label{display:block;font-size:12px;font-weight:700;color:#3d5a4c;margin-bottom:6px}
    .evd-form input,.evd-form textarea{width:100%;box-sizing:border-box;border:1px solid #d7e2da;border-radius:11px;padding:11px 12px;font:inherit;background:#fff}
    .evd-form input:focus,.evd-form textarea:focus{outline:none;border-color:#168653;box-shadow:0 0 0 3px rgba(22,134,83,.12)}
    .evd-form textarea{min-height:88px;resize:vertical}.evd-form small{display:block;margin-top:5px;color:#7b8c83;font-size:11px;line-height:1.5}
    .evd-check{display:flex;align-items:flex-start;gap:9px;font-size:12px;color:#5a7264;line-height:1.6;padding:12px;border-radius:12px;background:#f8fbf9;border:1px solid #e3ece6}
    .evd-check input{width:auto;margin-top:2px}
    .evd-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:48px;padding:0 18px;border-radius:12px;border:1px solid transparent;font:inherit;font-size:14px;font-weight:800;cursor:pointer;text-decoration:none;width:100%}
    .evd-btn.green{background:#15803D;color:#fff}.evd-btn.green:hover{background:#166534}
    .evd-btn.wa{background:#25d366;color:#0b3d1c}
    .evd-btn.cancel{background:#fff;color:#b42318;border-color:#f0c7c3}.evd-btn.cancel:hover{background:#fff5f4}
    @media(max-width:980px){.evd-grid{grid-template-columns:1fr}.evd-side{position:static}}
    @media(max-width:720px){.evd-info,.evd-form .row{grid-template-columns:1fr}.evd-hero{min-height:300px}.evd-hero-content{left:20px;right:20px;bottom:20px}}
</style>

<div class="evd">
    <a href="{{ route('user.openmatches') }}#event-resmi" class="evd-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Open Match & Event</a>

    @if(session('event_registration_success'))
        @php $registered = session('event_registration_success'); @endphp
        <div class="evd-alert success" id="eventRegistrationSuccess" style="margin-bottom:16px">
            <strong><i class="fa-solid fa-circle-check"></i> Pendaftaran berhasil disimpan</strong>
            {{ $event->is_individual ? 'Data peserta' : 'Data tim' }} <b>{{ $registered['team_name'] }}</b> untuk event "{{ $registered['event_title'] }}" sudah tercatat. Silakan lanjutkan konfirmasi ke penyelenggara.
            @if($registered['wa_url'])
                <div style="margin-top:10px"><a href="{{ $registered['wa_url'] }}" target="_blank" rel="noopener" id="eventWaLink" class="evd-btn wa" style="width:auto;display:inline-flex"><i class="fa-brands fa-whatsapp"></i> Lanjut ke WhatsApp {{ $registered['organizer'] }}</a></div>
            @endif
        </div>
    @endif
    @if(session('success') && !session('event_registration_success'))
        <div class="evd-alert success" style="margin-bottom:16px">
            <strong><i class="fa-solid fa-circle-check"></i> Berhasil</strong>
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="evd-alert danger" style="margin-bottom:16px"><strong><i class="fa-solid fa-triangle-exclamation"></i> Periksa kembali data pendaftaran</strong>{{ $errors->first() }}</div>
    @endif

    <section class="evd-hero">
        @if($banner)
            <img src="{{ $banner }}" alt="{{ $event->title }}">
        @else
            <div class="ph"><i class="fa-solid fa-trophy"></i></div>
        @endif
        <div class="evd-hero-overlay"></div>
        <div class="evd-hero-content">
            <span class="evd-badge {{ $statusClass }}"><i class="fa-solid fa-circle" style="font-size:7px"></i> {{ $statusLabel }}</span>
            <h1>{{ $event->title }}</h1>
            <div class="evd-hero-meta">
                <span><i class="fa-solid fa-futbol"></i> {{ $event->jenis }}</span>
                <span><i class="fa-solid fa-location-dot"></i> {{ $venueName }}</span>
                <span><i class="fa-regular fa-calendar"></i> {{ $event->tanggal?->translatedFormat('d M Y') ?? '-' }}</span>
            </div>
        </div>
    </section>

    <div class="evd-grid">
        <div style="display:grid;gap:18px">
            <section class="evd-card">
                <h2><i class="fa-solid fa-circle-info"></i> Informasi Event</h2>
                <p class="evd-sub">Detail utama event agar peserta paham jadwal, lokasi, kuota, dan ketentuan sebelum mendaftar.</p>
                <div class="evd-info">
                    <div class="evd-info-item"><div class="evd-icon"><i class="fa-regular fa-calendar"></i></div><div><div class="label">Tanggal & Waktu</div><div class="value">{{ $event->tanggal?->translatedFormat('l, d M Y') ?? '-' }}</div><div class="muted">{{ $event->start_time ? substr($event->start_time,0,5) : '08:00' }} - {{ $event->end_time ? substr($event->end_time,0,5) : 'Selesai' }} WIB</div></div></div>
                    <div class="evd-info-item"><div class="evd-icon"><i class="fa-solid fa-location-dot"></i></div><div><div class="label">Lokasi</div><div class="value">{{ $venueName }}</div><div class="muted">{{ $venueAddress }}</div></div></div>
                    <div class="evd-info-item"><div class="evd-icon"><i class="fa-solid fa-users"></i></div><div><div class="label">Kategori Pendaftaran</div><div class="value">{{ $event->registration_type_label }}</div><div class="muted">{{ $event->is_individual ? '1 peserta = 1 slot' : '1 tim = 1 slot' }}</div></div></div>
                    <div class="evd-info-item"><div class="evd-icon"><i class="fa-regular fa-clock"></i></div><div><div class="label">Batas Pendaftaran</div><div class="value">{{ $event->registration_deadline?->translatedFormat('d M Y') ?? 'Sampai hari acara' }}</div><div class="muted">{{ $event->registration_deadline ? 'Daftar sebelum tanggal ini' : 'Selama kuota masih tersedia' }}</div></div></div>
                </div>
                <div class="evd-progress" style="margin-top:14px">
                    <div class="evd-progress-head"><strong>{{ $registrationCount }} dari {{ $event->kuota }} {{ $quotaUnit }} terdaftar</strong><span>{{ $quotaPercent }}%</span></div>
                    <div class="evd-bar"><span style="width:{{ $quotaPercent }}%"></span></div>
                    <div class="evd-progress-meta">
                        <span><i class="fa-solid fa-circle-check" style="color:#168653"></i> Terdaftar: {{ $registrationCount }}</span>
                        <span><i class="fa-solid fa-door-open" style="color:#168653"></i> Sisa: {{ $remaining }}</span>
                        <span><i class="fa-solid fa-tag" style="color:#168653"></i> Status: {{ $statusLabel }}</span>
                    </div>
                </div>
            </section>

            <section class="evd-card">
                <h2><i class="fa-solid fa-align-left"></i> Deskripsi & Ketentuan</h2>
                @if($event->deskripsi)
                    <div class="evd-desc">{{ $event->deskripsi }}</div>
                @else
                    <div class="evd-empty">Penyelenggara belum menambahkan deskripsi detail. Hubungi penyelenggara untuk informasi teknis tambahan.</div>
                @endif
            </section>

            <section class="evd-card">
                <h2><i class="fa-solid fa-money-bill-wave"></i> Biaya & Pembayaran</h2>
                <p class="evd-sub">Biaya pendaftaran dan cara konfirmasi pembayaran.</p>
                <div class="evd-row"><span>Biaya registrasi</span><strong>{{ $fee > 0 ? 'Rp ' . number_format($fee, 0, ',', '.') . ' / ' . $quotaUnit : 'Gratis' }}</strong></div>
                <div class="evd-row"><span>Status pembayaran</span><strong>{{ $fee > 0 ? 'Dikonfirmasi ke penyelenggara' : 'Tidak ada pembayaran' }}</strong></div>
                <div class="evd-row"><span>Kontak penyelenggara</span><strong>{{ $event->contact_phone ?: 'Hubungi lewat WhatsApp' }}</strong></div>
                <div class="evd-alert info" style="margin:14px 0 0"><strong><i class="fa-solid fa-circle-info"></i> Cara pembayaran</strong>{{ $fee > 0 ? 'Pembayaran registrasi dilakukan langsung ke penyelenggara event. Setelah kirim formulir pendaftaran, lanjutkan konfirmasi via WhatsApp untuk nominal dan metode pembayaran.' : 'Event ini gratis. Tetap kirim formulir pendaftaran agar kuota dan data peserta tercatat oleh penyelenggara.' }}</div>
            </section>

            @if(($event->map_latitude && $event->map_longitude) || $event->maps_url)
            <section class="evd-card">
                <h2><i class="fa-solid fa-map-location-dot"></i> Lokasi Event</h2>
                <p class="evd-sub">{{ $venueAddress }}</p>
                @if($event->map_latitude && $event->map_longitude)
                    <div id="event-map" data-lat="{{ $event->map_latitude }}" data-lng="{{ $event->map_longitude }}" data-label="{{ e($event->venue?->name ?? $event->title) }}" style="border-radius:14px;overflow:hidden;border:1px solid #dcece1;background:#eef4f1;width:100%;height:260px"></div>
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
                    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
                    <script>
                        (function () {
                            var el = document.getElementById('event-map');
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
                @elseif($event->maps_embed_url)
                    <div style="border-radius:14px;overflow:hidden;border:1px solid #dcece1;background:#eef4f1">
                        <iframe src="{{ $event->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="display:block;width:100%;height:260px;border:0"></iframe>
                    </div>
                @endif
                <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
                    @if($event->maps_url)<a href="{{ $event->maps_url }}" target="_blank" rel="noopener" class="evd-btn green" style="width:auto;display:inline-flex"><i class="fa-solid fa-diamond-turn-right"></i> Petunjuk Lokasi (Google Maps)</a>@endif
                    @if($event->whatsapp_number)<a href="https://wa.me/{{ $event->whatsapp_number }}?text={{ urlencode('Halo, saya ingin bertanya tentang event: ' . $event->title) }}" target="_blank" rel="noopener" class="evd-btn wa" style="width:auto;display:inline-flex"><i class="fa-brands fa-whatsapp"></i> Tanya Penyelenggara</a>@endif
                </div>
            </section>
            @endif

            <section class="evd-card">
                <h2><i class="fa-solid fa-clipboard-list"></i> Peserta / Tim Terdaftar</h2>
                <p class="evd-sub">Daftar {{ $quotaUnit }} yang sudah mendaftar. Status akhir dikonfirmasi oleh penyelenggara.</p>
                <div class="evd-participants">
                    @forelse($recentRegistrations as $r)
                        @php $pillClass = match($r->status) { 'Terkonfirmasi' => 'ok', 'Dihubungi' => 'wait', 'Ditolak' => 'no', default => 'neutral' }; @endphp
                        <div class="evd-participant">
                            <div>
                                <strong>{{ $r->display_name }}</strong>
                                <small>{{ $r->is_individual ? 'Peserta individu' : ((int) $r->member_count . ' anggota') }} - {{ $r->created_at?->format('d M Y') }}</small>
                            </div>
                            <span class="evd-pill {{ $pillClass }}">{{ strtoupper($r->status) }}</span>
                        </div>
                    @empty
                        <div class="evd-empty">Belum ada peserta terdaftar. Jadilah yang pertama!</div>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="evd-side">
            <section class="evd-fee">
                <div class="label">Ringkasan Pendaftaran</div>
                <div class="price">{{ $fee > 0 ? 'Rp ' . number_format($fee, 0, ',', '.') : 'Gratis' }} @if($fee > 0)<small>/ {{ $quotaUnit }}</small>@endif</div>
                @if($event->prize)<div class="evd-prize"><i class="fa-solid fa-trophy"></i> Total hadiah: {{ $event->prize }}</div>@endif
                <div style="margin-top:14px">
                    <div class="evd-row"><span>Sisa kuota</span><strong>{{ $remaining }} {{ $quotaUnit }}</strong></div>
                    <div class="evd-row"><span>Terdaftar</span><strong>{{ $registrationCount }}/{{ $event->kuota }} {{ $quotaUnit }}</strong></div>
                    <div class="evd-row"><span>Batas daftar</span><strong>{{ $event->registration_deadline?->format('d M Y') ?? 'Hari acara' }}</strong></div>
                    <div class="evd-row"><span>Status</span><strong>{{ $statusLabel }}</strong></div>
                </div>
            </section>

            <section class="evd-card" id="daftar">
                <h2><i class="fa-solid fa-pen-to-square"></i> Daftar Event</h2>
                <p class="evd-sub">Isi data pendaftaran. Setelah tersimpan, kamu bisa lanjut konfirmasi WhatsApp ke penyelenggara.</p>

                @if($registration)
                    <div class="evd-alert success">
                        <strong><i class="fa-solid fa-circle-check"></i> Anda sudah terdaftar</strong>
                        {{ $registration->is_individual ? 'Nama' : 'Tim' }}: <b>{{ $registration->display_name }}</b><br>
                        Status: <b>{{ $registration->status }}</b> - {{ $registration->is_individual ? 'Peserta individu' : ((int) $registration->member_count . ' anggota') }}
                    </div>
                    @if($event->whatsapp_number)
                        <a href="https://wa.me/{{ $event->whatsapp_number }}?text={{ urlencode('Halo, saya ' . $registration->captain_name . ' yang mendaftar event "' . $event->title . '". Mohon informasi teknis dan pembayaran selanjutnya.') }}" target="_blank" rel="noopener" class="evd-btn wa"><i class="fa-brands fa-whatsapp"></i> Hubungi Penyelenggara</a>
                    @endif
                    @if($canCancelRegistration)
                        <form method="POST" action="{{ route('user.events.cancel', $event) }}" style="margin-top:12px" onsubmit="return confirm('Batalkan pendaftaran Anda dari event ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="evd-btn cancel"><i class="fa-solid fa-xmark"></i> Batalkan Pendaftaran</button>
                        </form>
                        <p style="margin:8px 0 0;font-size:11px;color:#7b8c83;line-height:1.6">Jika sudah membayar langsung ke penyelenggara, hubungi penyelenggara untuk membahas pengembalian dana.</p>
                    @else
                        <div class="evd-alert info" style="margin-top:12px">
                            <strong><i class="fa-solid fa-lock"></i> Pembatalan ditutup</strong>
                            Event sudah dimulai sehingga pendaftaran tidak dapat dibatalkan.
                        </div>
                    @endif
                @elseif($isClosed)
                    <div class="evd-alert {{ $event->display_status === 'Segera Dibuka' ? 'warn' : 'danger' }}">
                        <strong><i class="fa-solid fa-lock"></i> Pendaftaran tidak tersedia</strong>
                        @if($event->display_status === 'Segera Dibuka')
                            Event ini belum dibuka. Cek kembali nanti.
                        @elseif($event->is_full)
                            Kuota {{ $quotaUnit }} sudah penuh.
                        @elseif($event->has_started)
                            Event ini sudah dimulai.
                        @elseif($event->is_finished)
                            Event ini sudah selesai.
                        @else
                            Batas pendaftaran sudah lewat atau event ditutup.
                        @endif
                    </div>
                @else
                    @if(!$user)
                        <div class="evd-alert warn"><strong><i class="fa-solid fa-right-to-bracket"></i> Login diperlukan</strong>Silakan login terlebih dahulu untuk mendaftar event.</div>
                        <a href="{{ route('login') }}" class="evd-btn green">Login untuk Mendaftar</a>
                    @else
                        <form method="POST" action="{{ route('user.events.register', $event) }}" class="evd-form">
                            @csrf
                            @if(! $event->is_individual)
                                <div>
                                    <label for="team_name">Nama Tim / Kelompok <span style="color:#dc2626">*</span></label>
                                    <input id="team_name" name="team_name" maxlength="150" required value="{{ old('team_name') }}" placeholder="Contoh: Garuda FC">
                                </div>
                            @endif
                            <div class="row">
                                <div>
                                    <label for="captain_name">{{ $event->is_individual ? 'Nama Peserta' : 'Nama Ketua Tim' }} <span style="color:#dc2626">*</span></label>
                                    <input id="captain_name" name="captain_name" maxlength="150" required value="{{ old('captain_name', $user?->name) }}">
                                </div>
                                <div>
                                    <label for="captain_phone">No. WhatsApp <span style="color:#dc2626">*</span></label>
                                    <input id="captain_phone" name="captain_phone" maxlength="30" required value="{{ old('captain_phone', $user?->phone) }}" placeholder="08xxxxxxxxxx">
                                    <small>Untuk konfirmasi dari penyelenggara.</small>
                                </div>
                            </div>
                            @if(! $event->is_individual)
                                <div>
                                    <label for="member_count">Jumlah Anggota Tim <span style="color:#dc2626">*</span></label>
                                    <input id="member_count" type="number" name="member_count" min="1" max="1000" required value="{{ old('member_count', 5) }}">
                                    <small>Termasuk ketua tim.</small>
                                </div>
                                <div>
                                    <label for="member_names">Daftar Nama Anggota (opsional)</label>
                                    <textarea id="member_names" name="member_names" maxlength="3000" placeholder="Tulis satu nama per baris">{{ old('member_names') }}</textarea>
                                </div>
                            @endif
                            <div>
                                <label for="notes">Catatan Tambahan (opsional)</label>
                                <textarea id="notes" name="notes" maxlength="2000" placeholder="Catatan untuk penyelenggara">{{ old('notes') }}</textarea>
                            </div>
                            @if($fee > 0)
                                <div class="evd-alert warn" style="margin:0"><strong><i class="fa-solid fa-wallet"></i> Biaya registrasi: Rp {{ number_format($fee, 0, ',', '.') }} / {{ $quotaUnit }}</strong>Pembayaran dilakukan ke penyelenggara setelah pendaftaran.</div>
                            @endif
                            <label class="evd-check" for="agree">
                                <input id="agree" type="checkbox" name="agree" value="1" required {{ old('agree') ? 'checked' : '' }}>
                                <span>Saya menyatakan data yang diisi benar, setuju data dibagikan ke penyelenggara event, dan akan melanjutkan konfirmasi/pembayaran melalui WhatsApp.</span>
                            </label>
                            <button type="submit" class="evd-btn green"><i class="fa-solid fa-paper-plane"></i> {{ $event->is_individual ? 'Daftar Sekarang' : 'Daftarkan Tim' }}</button>
                        </form>
                    @endif
                @endif
            </section>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const waLink = document.getElementById('eventWaLink');
    if (waLink) {
        setTimeout(function () { try { window.open(waLink.href, '_blank'); } catch (e) {} }, 600);
    }
});
</script>
@endsection
