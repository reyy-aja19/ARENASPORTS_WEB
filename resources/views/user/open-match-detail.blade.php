@extends('layouts.user')

@section('content')
@php
    $venueName = $openMatch->booking?->lapangan?->venue?->name ?? 'Venue';
    $fieldName = $openMatch->booking?->lapangan?->nama ?? 'Lapangan';
    $venueAddress = $openMatch->booking?->lapangan?->venue?->address ?: ($openMatch->booking?->lapangan?->lokasi ?? 'Lokasi belum tersedia');
    $host = $openMatch->booking?->user;
    $percent = $openMatch->jumlah_pemain > 0 ? min(100, round(($openMatch->jumlah_bergabung / $openMatch->jumlah_pemain) * 100)) : 0;
    $sortedParticipants = $openMatch->participants->sortBy(fn ($p) => strcasecmp((string) ($p->pivot?->role ?? ''), 'Host') === 0 ? 0 : 1);
@endphp

<style>
.od-page{display:grid;gap:18px}
.od-hero{background:linear-gradient(135deg,#0f5132 0%,#168653 55%,#1f9d63 100%);color:#fff;border-radius:20px;padding:28px;box-shadow:0 14px 34px rgba(15,81,50,.2);position:relative;overflow:hidden}
.od-hero:after{content:"";position:absolute;right:-40px;top:-40px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.08)}
.od-hero h1{margin:10px 0 8px;font-size:clamp(24px,4vw,34px);line-height:1.2;color:#fff}
.od-hero p{margin:0;color:rgba(255,255,255,.88)}
.od-badges{display:flex;flex-wrap:wrap;gap:8px}
.od-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:999px;font-size:11px;font-weight:800;background:rgba(255,255,255,.16);color:#fff;border:1px solid rgba(255,255,255,.18)}
.od-badge.light{background:#fff;color:#0f5132;border-color:#fff}
.od-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(320px,.95fr);gap:18px;align-items:start}
.od-card{background:#fff;border:1px solid #dcece1;border-radius:18px;box-shadow:0 10px 28px rgba(13,81,55,.06);padding:22px}
.od-card h2{margin:0 0 14px;font-size:18px;color:#143e26;display:flex;align-items:center;gap:9px}
.od-card h2 i{color:#168653}
.od-sub{margin:-6px 0 16px;color:#647e71;font-size:13px;line-height:1.6}
.od-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.od-stat{padding:14px;border-radius:14px;background:#f4faf6;border:1px solid #deebe3}
.od-stat .k{font-size:11px;font-weight:800;color:#6a8074;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px}
.od-stat .v{font-size:18px;font-weight:800;color:#143e26;line-height:1.3}
.od-stat .v small{font-size:12px;font-weight:700;color:#5d7266}
.od-stat.highlight{background:#e9f9f1;border-color:#cfead9}
.od-stat.highlight .v{color:#0f5132}
.od-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.od-info-item{display:flex;gap:12px;padding:14px;border-radius:14px;background:#f8fbf9;border:1px solid #e3ece6}
.od-info-icon{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;background:#e7f5ee;color:#168653;flex-shrink:0}
.od-info-item .label{font-size:11px;font-weight:800;color:#6a8074;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px}
.od-info-item .value{font-size:14px;font-weight:700;color:#1b3d2d;line-height:1.45}
.od-info-item .muted{font-size:12px;color:#6b7d71;font-weight:500;margin-top:2px}
.od-progress{margin-top:14px;padding:16px;border-radius:14px;background:#f8fbf9;border:1px solid #e3ece6}
.od-progress-head{display:flex;justify-content:space-between;gap:10px;font-size:13px;color:#526b5c;margin-bottom:8px;flex-wrap:wrap}
.od-progress-head strong{color:#143e26}
.od-bar{height:10px;border-radius:999px;background:#e4eee8;overflow:hidden}
.od-bar span{display:block;height:100%;background:linear-gradient(90deg,#22c55e,#168653);border-radius:999px}
.od-desc{white-space:pre-line;line-height:1.75;color:#42584c;font-size:14px;padding:16px;border-radius:14px;background:#f8fbf9;border:1px solid #e3ece6}
.od-empty{padding:14px 16px;border-radius:12px;background:#f8fbf9;border:1px dashed #ccdcd2;color:#6b7d71;font-size:13px}
.od-map{border-radius:14px;overflow:hidden;border:1px solid #dcece1;background:#eef4f1}
.od-map iframe{display:block;width:100%;height:260px;border:0}
.od-map-actions{display:flex;gap:8px;flex-wrap:wrap;padding:12px;background:#fff;border-top:1px solid #e3ece6}
.od-map-actions a{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border-radius:10px;border:1px solid #d7e2da;background:#fff;color:#146c43;font-size:12px;font-weight:700;text-decoration:none}
.od-map-actions a.primary{background:#168653;border-color:#168653;color:#fff}
.od-side{position:sticky;top:16px;display:grid;gap:16px}
.od-fee{padding:18px;border-radius:16px;background:linear-gradient(180deg,#f3fbf6,#fff);border:1px solid #cfead9}
.od-fee .label{font-size:11px;font-weight:800;color:#5d7266;text-transform:uppercase;letter-spacing:.04em}
.od-fee .price{font-size:30px;font-weight:800;color:#0f5132;margin:6px 0 2px;line-height:1.1}
.od-fee .price small{font-size:14px;font-weight:700;color:#5d7266}
.od-fee-row{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px dashed #d4e6dc;font-size:13px;color:#42584c}
.od-fee-row:last-child{border-bottom:0;padding-bottom:0}
.od-fee-row strong{color:#143e26;text-align:right}
.od-alert{padding:13px 14px;border-radius:12px;font-size:13px;line-height:1.6;margin-bottom:14px}
.od-alert.success{background:#e9f9f1;border:1px solid #c8ead9;color:#156b45}
.od-alert.warn{background:#fff7e6;border:1px solid #f0ddb8;color:#7a5200}
.od-alert.danger{background:#fdeceb;border:1px solid #f4cbc7;color:#8f2020}
.od-alert strong{display:block;margin-bottom:2px}
.od-form{display:grid;gap:12px}
.od-form label{display:block;font-size:12px;font-weight:700;color:#3d5a4c;margin-bottom:6px}
.od-form input{width:100%;box-sizing:border-box;border:1px solid #d7e2da;border-radius:11px;padding:11px 12px;font:inherit}
.od-form input:focus{outline:none;border-color:#168653;box-shadow:0 0 0 3px rgba(22,134,83,.12)}
.od-submit{width:100%;justify-content:center;padding:13px 16px}
.od-participants{display:grid;gap:10px}
.od-participant{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:12px;background:#f8fbf9;border:1px solid #e3ece6}
.od-participant strong{display:block;color:#1c3d2d;font-size:13px}
.od-participant small{color:#718078;font-size:12px}
.od-pill{display:inline-flex;align-items:center;padding:4px 9px;border-radius:999px;font-size:10px;font-weight:800;white-space:nowrap}
.od-pill.host{background:#dcfce7;color:#166534}
.od-pill.away{background:#eef6ff;color:#2b5c8a}
@media(max-width:980px){.od-grid{grid-template-columns:1fr}.od-side{position:static}}
@media(max-width:720px){.od-stats{grid-template-columns:1fr 1fr}.od-info{grid-template-columns:1fr}}
@media(max-width:480px){.od-stats{grid-template-columns:1fr}.od-hero{padding:22px}}
</style>

<div class="od-page">
    <a href="{{ route('user.openmatches') }}" class="u-meta" style="text-decoration:none;display:inline-flex;align-items:center;gap:7px;font-weight:700;color:#168653;">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Open Match & Event
    </a>

    @if(session('success'))
        <div class="od-alert success"><strong><i class="fa-solid fa-circle-check"></i> Berhasil</strong>{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="od-alert danger"><strong><i class="fa-solid fa-triangle-exclamation"></i> Gagal</strong>{{ $errors->first() }}</div>
    @endif

    <section class="od-hero">
        <div class="od-badges">
            <span class="od-badge light"><i class="fa-solid fa-people-group"></i> Open Match</span>
            <span class="od-badge"><i class="fa-solid fa-futbol"></i> {{ $openMatch->jenis }}</span>
            <span class="od-badge"><i class="fa-solid fa-user-group"></i> {{ $openMatch->registration_type_label }}</span>
            <span class="od-badge"><i class="fa-solid fa-circle-info"></i> {{ $openMatch->display_status }}</span>
        </div>
        <h1>{{ $openMatch->title }}</h1>
        <p>{{ $fieldName }} &middot; {{ $venueName }} &middot; Host: {{ $host?->name ?? 'Pengguna ArenaSports' }}</p>
    </section>

    <div class="od-stats">
        <div class="od-stat highlight">
            <div class="k">Biaya</div>
            <div class="v">{{ $openMatch->is_free ? 'Gratis' : 'Rp ' . number_format((int) $openMatch->biaya_per_pemain, 0, ',', '.') }} @if(! $openMatch->is_free)<small>/ {{ $openMatch->is_group ? 'kelompok' : 'pemain' }}</small>@endif</div>
        </div>
        <div class="od-stat">
            <div class="k">Slot Terisi</div>
            <div class="v">{{ $openMatch->jumlah_bergabung }}/{{ $openMatch->jumlah_pemain }} <small>{{ $openMatch->capacity_label }}</small></div>
        </div>
        <div class="od-stat">
            <div class="k">Sisa Slot</div>
            <div class="v">{{ $openMatch->remaining_slots }} <small>{{ $openMatch->capacity_label }}</small></div>
        </div>
        <div class="od-stat">
            <div class="k">Level</div>
            <div class="v" style="font-size:16px">{{ $openMatch->level ?: 'Semua level' }}</div>
        </div>
    </div>

    <div class="od-grid">
        <div style="display:grid;gap:18px">
            <section class="od-card">
                <h2><i class="fa-solid fa-circle-info"></i> Detail Open Match</h2>
                <p class="od-sub">Informasi lengkap jadwal, lokasi, kapasitas, dan biaya sebelum bergabung.</p>

                <div class="od-info">
                    <div class="od-info-item">
                        <div class="od-info-icon"><i class="fa-regular fa-calendar"></i></div>
                        <div>
                            <div class="label">Tanggal & Waktu</div>
                            <div class="value">{{ $openMatch->tanggal?->translatedFormat('l, d M Y') ?? '-' }}</div>
                            <div class="muted">{{ substr((string) $openMatch->start_time, 0, 5) }} - {{ substr((string) $openMatch->end_time, 0, 5) }} WIB</div>
                        </div>
                    </div>
                    <div class="od-info-item">
                        <div class="od-info-icon"><i class="fa-solid fa-location-dot"></i></div>
                        <div>
                            <div class="label">Lokasi</div>
                            <div class="value">{{ $venueName }}</div>
                            <div class="muted">{{ $venueAddress }}</div>
                        </div>
                    </div>
                    <div class="od-info-item">
                        <div class="od-info-icon"><i class="fa-solid fa-futbol"></i></div>
                        <div>
                            <div class="label">Lapangan / Cabang</div>
                            <div class="value">{{ $fieldName }}</div>
                            <div class="muted">{{ $openMatch->jenis }}</div>
                        </div>
                    </div>
                    <div class="od-info-item">
                        <div class="od-info-icon"><i class="fa-solid fa-user-group"></i></div>
                        <div>
                            <div class="label">Tipe Pendaftaran</div>
                            <div class="value">{{ $openMatch->registration_type_label }}</div>
                            <div class="muted">{{ $openMatch->is_group ? '1 kelompok = 1 slot' : '1 pemain = 1 slot' }}</div>
                        </div>
                    </div>
                </div>

                <div class="od-progress">
                    <div class="od-progress-head">
                        <strong>{{ $openMatch->jumlah_bergabung }} dari {{ $openMatch->jumlah_pemain }} slot {{ $openMatch->capacity_label }} terisi</strong>
                        <span>{{ $percent }}%</span>
                    </div>
                    <div class="od-bar"><span style="width:{{ $percent }}%"></span></div>
                </div>
            </section>

            <section class="od-card">
                <h2><i class="fa-solid fa-money-bill-wave"></i> Biaya & Pembayaran</h2>
                <p class="od-sub">Biaya bermain dibuat jelas sebelum Anda bergabung.</p>
                <div class="od-fee-row"><span>Biaya</span><strong>{{ $openMatch->is_free ? 'Gratis' : 'Rp ' . number_format((int) $openMatch->biaya_per_pemain, 0, ',', '.') . ' / ' . ($openMatch->is_group ? 'kelompok' : 'pemain') }}</strong></div>
                <div class="od-fee-row"><span>Metode pembayaran</span><strong>{{ $openMatch->is_free ? 'Tidak ada pembayaran' : 'Dibayar ke host/venue sesuai kesepakatan' }}</strong></div>
                <div class="od-fee-row"><span>Catatan</span><strong>{{ $openMatch->is_free ? 'Bawa perlengkapan pribadi' : 'Konfirmasi nominal ke host lewat obrolan' }}</strong></div>
            </section>

            <section class="od-card">
                <h2><i class="fa-solid fa-align-left"></i> Deskripsi & Aturan</h2>
                @if($openMatch->deskripsi)
                    <div class="od-desc">{{ $openMatch->deskripsi }}</div>
                @else
                    <div class="od-empty">Host belum menambahkan deskripsi. Gunakan obrolan peserta untuk menanyakan aturan atau detail tambahan.</div>
                @endif
            </section>

            <section class="od-card">
                <h2><i class="fa-solid fa-map-location-dot"></i> Lokasi</h2>
                <p class="od-sub">{{ $venueAddress }}</p>
                @if($openMatch->maps_embed_url)
                    <div class="od-map">
                        <iframe src="{{ $openMatch->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                        <div class="od-map-actions">
                            @if($openMatch->maps_url)
                                <a href="{{ $openMatch->maps_url }}" target="_blank" rel="noopener" class="primary"><i class="fa-solid fa-map-location-dot"></i> Buka Google Maps</a>
                            @endif
                        </div>
                    </div>
                @elseif($openMatch->maps_url)
                    <a href="{{ $openMatch->maps_url }}" target="_blank" rel="noopener" class="u-btn" style="text-decoration:none"><i class="fa-solid fa-map-location-dot"></i> Buka Google Maps</a>
                @else
                    <div class="od-empty">Peta belum tersedia.</div>
                @endif
            </section>

            <section class="od-card">
                <h2><i class="fa-solid fa-users"></i> Peserta Terdaftar</h2>
                <p class="od-sub">Daftar host dan peserta yang sudah bergabung.</p>
                <div class="od-participants">
                    @forelse($sortedParticipants as $p)
                        @php $isHost = strcasecmp((string) ($p->pivot?->role ?? ''), 'Host') === 0; @endphp
                        <div class="od-participant">
                            <div>
                                <strong>{{ $p->name }} @if($isHost)<span style="color:#718078;font-weight:600">(Host)</span>@endif</strong>
                                <small>
                                    {{ $isHost ? 'Pembuat match' : 'Peserta' }}
                                    @if($p->pivot?->team_name) &middot; {{ $p->pivot->team_name }} @endif
                                    @if($openMatch->is_group) &middot; {{ (int) ($p->pivot?->member_count ?? 1) }} anggota @endif
                                </small>
                            </div>
                            <span class="od-pill {{ $isHost ? 'host' : 'away' }}">{{ $isHost ? 'HOST' : 'GABUNG' }}</span>
                        </div>
                    @empty
                        <div class="od-empty">Belum ada data peserta.</div>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="od-side">
            <section class="od-card od-fee">
                <div class="label">Ringkasan</div>
                <div class="price">{{ $openMatch->is_free ? 'Gratis' : 'Rp ' . number_format((int) $openMatch->biaya_per_pemain, 0, ',', '.') }} @if(! $openMatch->is_free)<small>/ {{ $openMatch->is_group ? 'kelompok' : 'pemain' }}</small>@endif</div>
                <div style="margin-top:14px">
                    <div class="od-fee-row"><span>Status</span><strong>{{ $openMatch->display_status }}</strong></div>
                    <div class="od-fee-row"><span>Sisa slot</span><strong>{{ $openMatch->remaining_slots }} {{ $openMatch->capacity_label }}</strong></div>
                    <div class="od-fee-row"><span>Jadwal</span><strong>{{ $openMatch->tanggal?->format('d M Y') }}</strong></div>
                </div>
            </section>

            <section class="od-card">
                <h2><i class="fa-solid fa-user-plus"></i> Gabung Match</h2>
                @if($isMatchMember)
                    <div class="od-alert success"><strong><i class="fa-solid fa-check"></i> Anda sudah bergabung</strong>Anda terdaftar sebagai {{ $openMatch->is_group ? 'kelompok' : 'pemain' }} di match ini.</div>
                @elseif(! $canJoin)
                    <div class="od-alert warn"><strong><i class="fa-solid fa-lock"></i> Tidak dapat bergabung</strong>Match ini berstatus {{ $openMatch->display_status }} atau slot sudah penuh.</div>
                @else
                    @guest
                        <div class="od-alert warn"><strong>Login diperlukan</strong>Silakan login untuk bergabung ke open match.</div>
                        <a href="{{ route('login') }}" class="u-btn od-submit" style="text-decoration:none">Login untuk Gabung</a>
                    @else
                        <form method="POST" action="{{ route('user.openmatches.join', $openMatch) }}" class="od-form">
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
                            <button type="submit" class="u-btn od-submit"><i class="fa-solid fa-user-plus"></i> Gabung sebagai {{ $openMatch->is_group ? 'Kelompok' : 'Pemain' }}</button>
                        </form>
                    @endguest
                @endif

                <div style="margin-top:12px;display:grid;gap:8px">
                    @if($canAccessChat)
                        <a href="{{ route('user.openmatches.chat', $openMatch) }}" class="u-btn" style="text-decoration:none;justify-content:center;background:#14532d"><i class="fa-solid fa-comments"></i> Buka Obrolan Peserta</a>
                    @else
                        <div class="od-alert" style="background:#f4f6f5;border:1px solid #e2e8e4;color:#5a6b60;margin:0"><i class="fa-solid fa-lock"></i> Obrolan hanya untuk host dan peserta yang sudah bergabung.</div>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
