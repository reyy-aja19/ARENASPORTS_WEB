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
@endphp

<style>
.ed-page{display:grid;gap:18px}
.ed-hero{background:linear-gradient(135deg,#0f5132 0%,#168653 55%,#1f9d63 100%);color:#fff;border-radius:20px;padding:28px;box-shadow:0 14px 34px rgba(15,81,50,.2);position:relative;overflow:hidden}
.ed-hero:after{content:"";position:absolute;right:-40px;top:-40px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.08)}
.ed-hero h1{margin:10px 0 8px;font-size:clamp(24px,4vw,34px);line-height:1.2;color:#fff}
.ed-hero p{margin:0;color:rgba(255,255,255,.88);max-width:760px}
.ed-badges{display:flex;flex-wrap:wrap;gap:8px}
.ed-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:999px;font-size:11px;font-weight:800;letter-spacing:.02em;background:rgba(255,255,255,.16);color:#fff;border:1px solid rgba(255,255,255,.18)}
.ed-badge.light{background:#fff;color:#0f5132;border-color:#fff}

.ed-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(320px,.95fr);gap:18px;align-items:start}
.ed-card{background:#fff;border:1px solid #dcece1;border-radius:18px;box-shadow:0 10px 28px rgba(13,81,55,.06);padding:22px}
.ed-card h2{margin:0 0 14px;font-size:18px;color:#143e26;display:flex;align-items:center;gap:9px}
.ed-card h2 i{color:#168653}
.ed-sub{margin:-6px 0 16px;color:#647e71;font-size:13px;line-height:1.6}

.ed-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.ed-stat{padding:14px;border-radius:14px;background:#f4faf6;border:1px solid #deebe3}
.ed-stat .k{font-size:11px;font-weight:800;color:#6a8074;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px}
.ed-stat .v{font-size:18px;font-weight:800;color:#143e26;line-height:1.3}
.ed-stat .v small{font-size:12px;font-weight:700;color:#5d7266}
.ed-stat.highlight{background:#e9f9f1;border-color:#cfead9}
.ed-stat.highlight .v{color:#0f5132}

.ed-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.ed-info-item{display:flex;gap:12px;padding:14px;border-radius:14px;background:#f8fbf9;border:1px solid #e3ece6}
.ed-info-icon{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;background:#e7f5ee;color:#168653;flex-shrink:0}
.ed-info-item .label{font-size:11px;font-weight:800;color:#6a8074;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px}
.ed-info-item .value{font-size:14px;font-weight:700;color:#1b3d2d;line-height:1.45}
.ed-info-item .muted{font-size:12px;color:#6b7d71;font-weight:500;margin-top:2px}

.ed-progress{margin-top:14px;padding:16px;border-radius:14px;background:#f8fbf9;border:1px solid #e3ece6}
.ed-progress-head{display:flex;justify-content:space-between;gap:10px;font-size:13px;color:#526b5c;margin-bottom:8px;flex-wrap:wrap}
.ed-progress-head strong{color:#143e26}
.ed-bar{height:10px;border-radius:999px;background:#e4eee8;overflow:hidden}
.ed-bar span{display:block;height:100%;background:linear-gradient(90deg,#22c55e,#168653);border-radius:999px}
.ed-progress-meta{display:flex;flex-wrap:wrap;gap:10px;margin-top:10px;font-size:12px;color:#5d7266}
.ed-progress-meta span{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:#fff;border:1px solid #deebe3}

.ed-desc{white-space:pre-line;line-height:1.75;color:#42584c;font-size:14px;padding:16px;border-radius:14px;background:#f8fbf9;border:1px solid #e3ece6}
.ed-empty-note{padding:14px 16px;border-radius:12px;background:#f8fbf9;border:1px dashed #ccdcd2;color:#6b7d71;font-size:13px}

.ed-map{border-radius:14px;overflow:hidden;border:1px solid #dcece1;background:#eef4f1}
.ed-map iframe{display:block;width:100%;height:260px;border:0}
.ed-map-actions{display:flex;gap:8px;flex-wrap:wrap;padding:12px;background:#fff;border-top:1px solid #e3ece6}
.ed-map-actions a{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border-radius:10px;border:1px solid #d7e2da;background:#fff;color:#146c43;font-size:12px;font-weight:700;text-decoration:none}
.ed-map-actions a.primary{background:#168653;border-color:#168653;color:#fff}

.ed-side{position:sticky;top:16px;display:grid;gap:16px}
.ed-fee{padding:18px;border-radius:16px;background:linear-gradient(180deg,#f3fbf6,#fff);border:1px solid #cfead9}
.ed-fee .label{font-size:11px;font-weight:800;color:#5d7266;text-transform:uppercase;letter-spacing:.04em}
.ed-fee .price{font-size:30px;font-weight:800;color:#0f5132;margin:6px 0 2px;line-height:1.1}
.ed-fee .price small{font-size:14px;font-weight:700;color:#5d7266}
.ed-fee .note{font-size:12px;color:#5d7266;line-height:1.6;margin-top:8px}
.ed-fee-row{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px dashed #d4e6dc;font-size:13px;color:#42584c}
.ed-fee-row:last-child{border-bottom:0;padding-bottom:0}
.ed-fee-row strong{color:#143e26;text-align:right}

.ed-alert{padding:13px 14px;border-radius:12px;font-size:13px;line-height:1.6;margin-bottom:14px}
.ed-alert.success{background:#e9f9f1;border:1px solid #c8ead9;color:#156b45}
.ed-alert.warn{background:#fff7e6;border:1px solid #f0ddb8;color:#7a5200}
.ed-alert.danger{background:#fdeceb;border:1px solid #f4cbc7;color:#8f2020}
.ed-alert.info{background:#eff6ff;border:1px solid #cfe0fb;color:#24548f}
.ed-alert strong{display:block;margin-bottom:2px}

.ed-form{display:grid;gap:14px}
.ed-form .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.ed-form label{display:block;font-size:12px;font-weight:700;color:#3d5a4c;margin-bottom:6px}
.ed-form input,.ed-form textarea{width:100%;box-sizing:border-box;border:1px solid #d7e2da;border-radius:11px;padding:11px 12px;font:inherit;background:#fff}
.ed-form input:focus,.ed-form textarea:focus{outline:none;border-color:#168653;box-shadow:0 0 0 3px rgba(22,134,83,.12)}
.ed-form textarea{min-height:88px;resize:vertical}
.ed-form small{display:block;margin-top:5px;color:#7b8c83;font-size:11px;line-height:1.5}
.ed-check{display:flex;align-items:flex-start;gap:9px;font-size:12px;color:#5a7264;line-height:1.6;padding:12px;border-radius:12px;background:#f8fbf9;border:1px solid #e3ece6}
.ed-check input{width:auto;margin-top:2px}
.ed-submit{width:100%;justify-content:center;padding:13px 16px;font-size:14px}

.ed-participants{display:grid;gap:10px}
.ed-participant{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:12px;background:#f8fbf9;border:1px solid #e3ece6}
.ed-participant strong{display:block;color:#1c3d2d;font-size:13px}
.ed-participant small{color:#718078;font-size:12px}
.ed-pill{display:inline-flex;align-items:center;padding:4px 9px;border-radius:999px;font-size:10px;font-weight:800;white-space:nowrap}
.ed-pill.ok{background:#e4f7ed;color:#167348}
.ed-pill.wait{background:#fff2d6;color:#8b5b00}
.ed-pill.no{background:#fde8e7;color:#a52d2d}
.ed-pill.neutral{background:#eef2f7;color:#475569}

@media(max-width:980px){.ed-grid{grid-template-columns:1fr}.ed-side{position:static}}
@media(max-width:720px){.ed-stats{grid-template-columns:1fr 1fr}.ed-info{grid-template-columns:1fr}.ed-form .row{grid-template-columns:1fr}}
@media(max-width:480px){.ed-stats{grid-template-columns:1fr}.ed-hero{padding:22px}}
</style>

<div class="ed-page">
    <a href="{{ route('user.openmatches') }}" class="u-meta" style="text-decoration:none;display:inline-flex;align-items:center;gap:7px;font-weight:700;color:#168653;">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Open Match & Event
    </a>

    @if(session('event_registration_success'))
        @php $registered = session('event_registration_success'); @endphp
        <div class="ed-alert success" id="eventRegistrationSuccess">
            <strong><i class="fa-solid fa-circle-check"></i> Pendaftaran berhasil disimpan</strong>
            {{ $event->is_individual ? 'Data peserta' : 'Data tim' }} <b>{{ $registered['team_name'] }}</b> untuk event "{{ $registered['event_title'] }}" sudah tercatat.
            Silakan lanjutkan konfirmasi ke penyelenggara.
            @if($registered['wa_url'])
                <div style="margin-top:10px">
                    <a href="{{ $registered['wa_url'] }}" target="_blank" rel="noopener" id="eventWaLink" class="u-btn u-btn-green" style="text-decoration:none">
                        <i class="fa-brands fa-whatsapp"></i> Lanjut ke WhatsApp {{ $registered['organizer'] }}
                    </a>
                </div>
            @endif
        </div>
    @endif

    @if($errors->any())
        <div class="ed-alert danger">
            <strong><i class="fa-solid fa-triangle-exclamation"></i> Periksa kembali data pendaftaran</strong>
            {{ $errors->first() }}
        </div>
    @endif

    <section class="ed-hero">
        <div class="ed-badges">
            <span class="ed-badge light"><i class="fa-solid fa-trophy"></i> Event Resmi</span>
            <span class="ed-badge"><i class="fa-solid fa-futbol"></i> {{ $event->jenis }}</span>
            <span class="ed-badge"><i class="fa-solid fa-users"></i> {{ $event->registration_type_label }}</span>
            <span class="ed-badge"><i class="fa-solid fa-circle-info"></i> {{ $event->display_status }}</span>
        </div>
        <h1>{{ $event->title }}</h1>
        <p>Diselenggarakan oleh <strong>{{ $venueName }}</strong>. Cek detail kuota, biaya, hadiah, lokasi, lalu daftar langsung dari halaman ini.</p>
    </section>

    <div class="ed-stats">
        <div class="ed-stat highlight">
            <div class="k">Biaya Registrasi</div>
            <div class="v">{{ $fee > 0 ? 'Rp ' . number_format($fee, 0, ',', '.') : 'Gratis' }} @if($fee > 0)<small>/ {{ $quotaUnit }}</small>@endif</div>
        </div>
        <div class="ed-stat">
            <div class="k">Kuota</div>
            <div class="v">{{ $registrationCount }}/{{ $event->kuota }} <small>{{ $quotaUnit }}</small></div>
        </div>
        <div class="ed-stat">
            <div class="k">Sisa Slot</div>
            <div class="v">{{ $remaining }} <small>{{ $quotaUnit }}</small></div>
        </div>
        <div class="ed-stat">
            <div class="k">Hadiah</div>
            <div class="v" style="font-size:15px">{{ $event->prize ?: 'Belum diumumkan' }}</div>
        </div>
    </div>

    <div class="ed-grid">
        <div style="display:grid;gap:18px">
            <section class="ed-card">
                <h2><i class="fa-solid fa-circle-info"></i> Informasi Event</h2>
                <p class="ed-sub">Detail utama event agar peserta paham jadwal, lokasi, kuota, dan penyelenggara sebelum mendaftar.</p>

                <div class="ed-info">
                    <div class="ed-info-item">
                        <div class="ed-info-icon"><i class="fa-regular fa-calendar"></i></div>
                        <div>
                            <div class="label">Tanggal & Waktu</div>
                            <div class="value">{{ $event->tanggal?->translatedFormat('l, d M Y') ?? '-' }}</div>
                            <div class="muted">{{ $event->start_time ? substr($event->start_time, 0, 5) : '08:00' }} - {{ $event->end_time ? substr($event->end_time, 0, 5) : 'Selesai' }} WIB</div>
                        </div>
                    </div>
                    <div class="ed-info-item">
                        <div class="ed-info-icon"><i class="fa-solid fa-location-dot"></i></div>
                        <div>
                            <div class="label">Lokasi</div>
                            <div class="value">{{ $venueName }}</div>
                            <div class="muted">{{ $venueAddress }}</div>
                        </div>
                    </div>
                    <div class="ed-info-item">
                        <div class="ed-info-icon"><i class="fa-solid fa-user-group"></i></div>
                        <div>
                            <div class="label">Jenis Pendaftaran</div>
                            <div class="value">{{ $event->registration_type_label }}</div>
                            <div class="muted">{{ $event->is_individual ? '1 peserta = 1 slot' : '1 tim = 1 slot' }}</div>
                        </div>
                    </div>
                    <div class="ed-info-item">
                        <div class="ed-info-icon"><i class="fa-regular fa-clock"></i></div>
                        <div>
                            <div class="label">Batas Pendaftaran</div>
                            <div class="value">{{ $event->registration_deadline?->translatedFormat('d M Y') ?? 'Sampai hari acara' }}</div>
                            <div class="muted">{{ $event->registration_deadline ? 'Daftar sebelum tanggal ini' : 'Selama kuota masih tersedia' }}</div>
                        </div>
                    </div>
                </div>

                <div class="ed-progress">
                    <div class="ed-progress-head">
                        <strong>{{ $registrationCount }} dari {{ $event->kuota }} {{ $quotaUnit }} terdaftar</strong>
                        <span>{{ $quotaPercent }}% terisi</span>
                    </div>
                    <div class="ed-bar"><span style="width:{{ $quotaPercent }}%"></span></div>
                    <div class="ed-progress-meta">
                        <span><i class="fa-solid fa-circle-check" style="color:#168653"></i> Terdaftar: {{ $registrationCount }}</span>
                        <span><i class="fa-solid fa-door-open" style="color:#168653"></i> Sisa: {{ $remaining }}</span>
                        <span><i class="fa-solid fa-tag" style="color:#168653"></i> Status: {{ $event->display_status }}</span>
                    </div>
                </div>
            </section>

            <section class="ed-card">
                <h2><i class="fa-solid fa-money-bill-wave"></i> Biaya & Pembayaran</h2>
                <p class="ed-sub">Informasi biaya dipisah jelas agar peserta tahu apa yang perlu dibayar sebelum mendaftar.</p>
                <div class="ed-fee-row">
                    <span>Biaya registrasi</span>
                    <strong>{{ $fee > 0 ? 'Rp ' . number_format($fee, 0, ',', '.') . ' / ' . $quotaUnit : 'Gratis' }}</strong>
                </div>
                <div class="ed-fee-row">
                    <span>Status pembayaran</span>
                    <strong>{{ $fee > 0 ? 'Dikonfirmasi ke penyelenggara' : 'Tidak ada pembayaran' }}</strong>
                </div>
                <div class="ed-fee-row">
                    <span>Kontak penyelenggara</span>
                    <strong>{{ $event->contact_phone ?: 'Hubungi lewat tombol WhatsApp' }}</strong>
                </div>
                <div class="ed-alert info" style="margin:14px 0 0">
                    <strong><i class="fa-solid fa-circle-info"></i> Cara pembayaran</strong>
                    @if($fee > 0)
                        Pembayaran registrasi dilakukan langsung ke penyelenggara event. Setelah kirim formulir pendaftaran, klik tombol WhatsApp untuk konfirmasi slot, nominal, dan metode pembayaran.
                    @else
                        Event ini gratis. Tetap kirim formulir pendaftaran agar kuota dan data peserta tercatat oleh penyelenggara.
                    @endif
                </div>
            </section>

            <section class="ed-card">
                <h2><i class="fa-solid fa-align-left"></i> Deskripsi & Ketentuan</h2>
                @if($event->deskripsi)
                    <div class="ed-desc">{{ $event->deskripsi }}</div>
                @else
                    <div class="ed-empty-note">Penyelenggara belum menambahkan deskripsi detail. Hubungi penyelenggara untuk informasi teknis tambahan.</div>
                @endif
            </section>

            <section class="ed-card">
                <h2><i class="fa-solid fa-map-location-dot"></i> Lokasi Event</h2>
                <p class="ed-sub">{{ $venueAddress }}</p>
                @if($event->maps_embed_url)
                    <div class="ed-map">
                        <iframe src="{{ $event->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                        <div class="ed-map-actions">
                            @if($event->maps_url)
                                <a href="{{ $event->maps_url }}" target="_blank" rel="noopener" class="primary"><i class="fa-solid fa-map-location-dot"></i> Buka Google Maps</a>
                            @endif
                            @if($event->whatsapp_number)
                                <a href="https://wa.me/{{ $event->whatsapp_number }}?text={{ urlencode('Halo, saya ingin bertanya tentang event: ' . $event->title) }}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Tanya Penyelenggara</a>
                            @endif
                        </div>
                    </div>
                @elseif($event->maps_url)
                    <div class="ed-map-actions" style="padding:0;border:0">
                        <a href="{{ $event->maps_url }}" target="_blank" rel="noopener" class="primary"><i class="fa-solid fa-map-location-dot"></i> Buka Google Maps</a>
                    </div>
                @else
                    <div class="ed-empty-note">Peta belum tersedia untuk event ini.</div>
                @endif
            </section>

            <section class="ed-card">
                <h2><i class="fa-solid fa-clipboard-list"></i> Peserta Terdaftar</h2>
                <p class="ed-sub">Daftar {{ $quotaUnit }} yang sudah mendaftar. Status akhir dikonfirmasi oleh penyelenggara.</p>
                <div class="ed-participants">
                    @forelse($recentRegistrations as $r)
                        @php
                            $pillClass = match($r->status) {
                                'Terkonfirmasi' => 'ok',
                                'Dihubungi' => 'wait',
                                'Ditolak' => 'no',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="ed-participant">
                            <div>
                                <strong>{{ $r->display_name }}</strong>
                                <small>{{ $r->is_individual ? 'Peserta individu' : ((int) $r->member_count . ' anggota') }} &middot; {{ $r->created_at?->format('d M Y') }}</small>
                            </div>
                            <span class="ed-pill {{ $pillClass }}">{{ strtoupper($r->status) }}</span>
                        </div>
                    @empty
                        <div class="ed-empty-note">Belum ada peserta terdaftar. Jadilah yang pertama!</div>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="ed-side">
            <section class="ed-card ed-fee">
                <div class="label">Ringkasan Pendaftaran</div>
                <div class="price">{{ $fee > 0 ? 'Rp ' . number_format($fee, 0, ',', '.') : 'Gratis' }} @if($fee > 0)<small>/ {{ $quotaUnit }}</small>@endif</div>
                <div class="note">{{ $event->is_individual ? 'Pendaftaran individu.' : 'Pendaftaran tim/kelompok.' }} Pastikan data yang diisi benar untuk memudahkan konfirmasi.</div>
                <div style="margin-top:14px">
                    <div class="ed-fee-row"><span>Sisa kuota</span><strong>{{ $remaining }} {{ $quotaUnit }}</strong></div>
                    <div class="ed-fee-row"><span>Deadline</span><strong>{{ $event->registration_deadline?->format('d M Y') ?? 'Hari acara' }}</strong></div>
                    <div class="ed-fee-row"><span>Status</span><strong>{{ $event->display_status }}</strong></div>
                </div>
            </section>

            <section class="ed-card" id="daftar">
                <h2><i class="fa-solid fa-pen-to-square"></i> Form Pendaftaran</h2>
                <p class="ed-sub">Isi data di bawah ini. Setelah tersimpan, Anda akan diarahkan untuk konfirmasi WhatsApp ke penyelenggara.</p>

                @if($registration)
                    <div class="ed-alert success">
                        <strong><i class="fa-solid fa-circle-check"></i> Anda sudah terdaftar</strong>
                        {{ $registration->is_individual ? 'Nama' : 'Tim' }}: <b>{{ $registration->display_name }}</b><br>
                        Status: <b>{{ $registration->status }}</b> &middot; {{ $registration->is_individual ? 'Peserta individu' : ((int) $registration->member_count . ' anggota') }}
                    </div>
                    @if($event->whatsapp_number)
                        <a href="https://wa.me/{{ $event->whatsapp_number }}?text={{ urlencode('Halo, saya ' . $registration->captain_name . ' yang mendaftar event \"' . $event->title . '\". Mohon informasi teknis dan pembayaran selanjutnya.') }}" target="_blank" rel="noopener" class="u-btn u-btn-green ed-submit" style="text-decoration:none">
                            <i class="fa-brands fa-whatsapp"></i> Hubungi Penyelenggara
                        </a>
                    @endif
                @elseif($isClosed)
                    <div class="ed-alert {{ $event->display_status === 'Segera Dibuka' ? 'warn' : 'danger' }}">
                        <strong><i class="fa-solid fa-lock"></i> Pendaftaran tidak tersedia</strong>
                        @if($event->display_status === 'Segera Dibuka')
                            Event ini belum dibuka. Cek kembali nanti.
                        @elseif($event->is_full)
                            Kuota {{ $quotaUnit }} sudah penuh.
                        @elseif($event->is_finished)
                            Event ini sudah selesai.
                        @else
                            Batas pendaftaran sudah lewat atau event ditutup.
                        @endif
                    </div>
                @else
                    @if(!$user)
                        <div class="ed-alert warn">
                            <strong><i class="fa-solid fa-right-to-bracket"></i> Login diperlukan</strong>
                            Silakan login terlebih dahulu untuk mendaftar event.
                        </div>
                        <a href="{{ route('login') }}" class="u-btn ed-submit" style="text-decoration:none">Login untuk Mendaftar</a>
                    @else
                        <form method="POST" action="{{ route('user.events.register', $event) }}" class="ed-form">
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
                                    <textarea id="member_names" name="member_names" maxlength="3000" placeholder="Tulis satu nama per baris, contoh:&#10;Budi - Kapten&#10;Andi - Pemain&#10;Rizky - Pemain">{{ old('member_names') }}</textarea>
                                    <small>Membantu penyelenggara verifikasi tim. Bisa dilengkapi nanti via WhatsApp.</small>
                                </div>
                            @endif

                            <div>
                                <label for="notes">Catatan Tambahan (opsional)</label>
                                <textarea id="notes" name="notes" maxlength="2000" placeholder="{{ $event->is_individual ? 'Kebutuhan khusus atau pertanyaan.' : 'Kebutuhan khusus, pertanyaan, atau info tambahan.' }}">{{ old('notes') }}</textarea>
                            </div>

                            @if($fee > 0)
                                <div class="ed-alert warn" style="margin:0">
                                    <strong><i class="fa-solid fa-wallet"></i> Biaya registrasi: Rp {{ number_format($fee, 0, ',', '.') }} / {{ $quotaUnit }}</strong>
                                    Pembayaran dilakukan ke penyelenggara setelah pendaftaran. Simpan bukti pembayaran saat diminta.
                                </div>
                            @endif

                            <label class="ed-check" for="agree">
                                <input id="agree" type="checkbox" name="agree" value="1" required {{ old('agree') ? 'checked' : '' }}>
                                <span>Saya menyatakan data yang diisi benar, setuju data dibagikan ke penyelenggara event, dan akan melanjutkan konfirmasi/pembayaran melalui WhatsApp.</span>
                            </label>

                            <button type="submit" class="u-btn ed-submit">
                                <i class="fa-solid fa-paper-plane"></i> {{ $event->is_individual ? 'Daftar sebagai Peserta' : 'Daftarkan Tim' }}
                            </button>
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
