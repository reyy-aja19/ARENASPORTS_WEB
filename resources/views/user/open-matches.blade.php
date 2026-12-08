@extends('layouts.user')

@section('content')
@php
    $filters = $filters ?? ['q' => '', 'sport' => '', 'date' => '', 'status' => ''];
    $currentUid = (int) (session('admin_user_id') ?? 0);
    $currentUserRole = session('admin_role');
@endphp
<style>
    .omx{--g:#15803D;--gd:#166534;--gm:#DCFCE7;--bg:#F8FAFC;--ink:#1F2937;--muted:#64748B;--line:#e6ece8;max-width:1400px;margin:0 auto;padding:0 0 40px}
    .omx *{box-sizing:border-box}.omx a{text-decoration:none}
    .omx-hero{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr);gap:24px;align-items:end;padding:34px;border-radius:24px;background:linear-gradient(135deg,#064E3B 0%,#166534 58%,#1a7a45 100%);color:#fff;box-shadow:0 14px 34px rgba(6,78,59,.18);overflow:hidden;position:relative}
    .omx-hero:before{content:"";position:absolute;right:-60px;top:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.05)}
    .omx-kicker{display:inline-flex;align-items:center;gap:8px;padding:7px 12px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#d7f2e2}
    .omx-hero h1{margin:16px 0 10px;font-size:clamp(30px,4vw,48px);line-height:1.08;font-weight:850;letter-spacing:-.03em}
    .omx-hero p{margin:0;max-width:680px;color:rgba(255,255,255,.84);font-size:15px;line-height:1.8}
    .omx-hero-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}
    .omx-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:46px;padding:0 18px;border-radius:12px;border:1px solid transparent;font:inherit;font-size:13px;font-weight:800;cursor:pointer;transition:.2s}
    .omx-btn.primary{background:#fff;color:#0f5a37}.omx-btn.primary:hover{transform:translateY(-1px)}
    .omx-btn.ghost{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.22);color:#fff}
    .omx-btn.green{background:var(--g);color:#fff}.omx-btn.green:hover{background:var(--gd)}
    .omx-btn.soft{background:#f3f8f5;color:#166534;border-color:#dbe7e0}
    .omx-hero-side{position:relative;z-index:1;justify-self:end;width:min(100%,340px);padding:24px;border-radius:20px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);backdrop-filter:blur(4px)}
    .omx-hero-side .label{font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#cfead9}
    .omx-hero-side .big{margin-top:10px;font-size:40px;line-height:1;font-weight:900}.omx-hero-side .note{margin-top:14px;padding-top:14px;border-top:1px solid rgba(255,255,255,.14);color:rgba(255,255,255,.8);font-size:12px;line-height:1.7}
    .omx-panel{margin-top:20px;padding:18px;border:1px solid var(--line);border-radius:18px;background:#fff;box-shadow:0 6px 18px rgba(22,53,36,.04)}
    .omx-filters{display:grid;grid-template-columns:minmax(0,1.4fr) repeat(3,minmax(0,.7fr)) auto;gap:12px;align-items:end}
    .omx-field label{display:block;margin-bottom:7px;font-size:11px;font-weight:800;color:#5f7268;text-transform:uppercase;letter-spacing:.05em}
    .omx-input,.omx-select{width:100%;min-height:46px;padding:0 14px;border:1px solid #dbe5df;border-radius:12px;background:#fff;font:inherit;font-size:13px;color:var(--ink)}
    .omx-input:focus,.omx-select:focus{outline:none;border-color:#86c8a3;box-shadow:0 0 0 3px rgba(21,128,61,.08)}
    .omx-filter-actions{display:flex;gap:8px}
    .omx-section{margin-top:30px}.omx-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:18px;flex-wrap:wrap}
    .omx-k{display:block;margin-bottom:5px;color:var(--g);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .omx-title{margin:0;color:var(--ink);font-size:28px;font-weight:850;letter-spacing:-.02em}
    .omx-sub{margin:6px 0 0;color:var(--muted);font-size:13px;line-height:1.7}
    .omx-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
    .omx-card{display:flex;flex-direction:column;overflow:hidden;border:1px solid #e3ece6;border-radius:18px;background:#fff;box-shadow:0 6px 18px rgba(22,53,36,.05);transition:.2s}
    .omx-card:hover{transform:translateY(-3px);box-shadow:0 14px 28px rgba(22,53,36,.1)}
    .omx-media{position:relative;aspect-ratio:16/9;background:linear-gradient(135deg,#dff1e6,#b8dbc8);overflow:hidden}
    .omx-media img{width:100%;height:100%;object-fit:cover;display:block}
    .omx-media .ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#5f8d73;font-size:42px;background:linear-gradient(135deg,#e8f5ec,#cfe7d8)}
    .omx-status{position:absolute;top:12px;left:12px;display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border-radius:999px;font-size:10px;font-weight:800;background:#fff;box-shadow:0 4px 10px rgba(0,0,0,.06)}
    .omx-status.open{color:#166534}.omx-status.hampir{color:#a16207}.omx-status.penuh{color:#b91c1c}.omx-status.done{color:#475569}
    .omx-body{padding:18px;display:flex;flex-direction:column;gap:12px;flex:1}
    .omx-tags{display:flex;gap:8px;flex-wrap:wrap}
    .omx-tag{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:#f3f8f5;color:#446a56;font-size:10px;font-weight:800}
    .omx-card h3{margin:0;color:var(--ink);font-size:19px;line-height:1.35;font-weight:850}
    .omx-meta{display:grid;gap:8px}
    .omx-meta span{display:flex;align-items:flex-start;gap:9px;color:#5f7268;font-size:12px;line-height:1.6}
    .omx-meta i{color:#15803D;margin-top:2px;width:14px;text-align:center;flex:0 0 14px}
    .omx-progress{margin-top:auto;padding-top:10px}
    .omx-progress-head{display:flex;justify-content:space-between;gap:10px;font-size:12px;color:#5f7268;margin-bottom:7px}
    .omx-progress-head strong{color:#173b2b}
    .omx-bar{height:8px;border-radius:999px;background:#e8f0eb;overflow:hidden}
    .omx-bar span{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#22c55e,#15803D)}
    .omx-foot{display:flex;justify-content:space-between;align-items:center;gap:12px;padding-top:14px;border-top:1px solid #edf2ee;margin-top:4px;flex-wrap:wrap}
    .omx-price{font-size:14px;font-weight:850;color:#166534}
    .omx-price small{display:block;font-size:11px;color:#7b8a83;font-weight:700}
    .omx-avatars{display:flex;align-items:center}
    .omx-avatar{width:28px;height:28px;border-radius:50%;border:2px solid #fff;margin-left:-8px;background:#dcefe3;color:#166534;display:grid;place-items:center;font-size:10px;font-weight:800;overflow:hidden}
    .omx-avatar:first-child{margin-left:0}.omx-avatar img{width:100%;height:100%;object-fit:cover}
    .omx-empty{padding:34px 20px;text-align:center;border:1px dashed #cfe0d6;border-radius:18px;background:#fbfdfc;color:#74837a}
    .omx-empty i{display:block;font-size:34px;color:#9bb7a7;margin-bottom:10px}
    /* create form */
    .omx-create{margin-top:20px;border:1px solid #cfe7d8;border-radius:18px;background:#fff;overflow:hidden;box-shadow:0 6px 18px rgba(22,53,36,.04)}
    .omx-create-toggle{width:100%;display:flex;align-items:center;justify-content:space-between;gap:14px;padding:20px 22px;background:linear-gradient(135deg,#edf9f1,#f8fcfa);border:0;cursor:pointer;text-align:left}
    .omx-create-icon{width:44px;height:44px;border-radius:12px;background:#15803D;color:#fff;display:grid;place-items:center;font-size:20px;flex:0 0 44px}
    .omx-create-body{padding:22px;border-top:1px solid #e3efe8}
    .omx-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
    .omx-form-grid .full{grid-column:1/-1}
    .omx-form-grid label{display:block;font-size:12px;font-weight:700;color:#3d5a4c;margin-bottom:7px}
    .omx-form-grid input,.omx-form-grid select,.omx-form-grid textarea{width:100%;box-sizing:border-box;border:1px solid #d7e2da;border-radius:10px;padding:11px 12px;background:#fff;font:inherit}
    .omx-form-grid textarea{min-height:88px;resize:vertical}
    .omx-form-grid small{display:block;margin-top:6px;color:#7b8c83;font-size:11px}
    .omx-preview{margin-top:14px;padding:15px;border-radius:14px;border:1px dashed #c7ddd2;background:#f8fcfa;display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .omx-preview[hidden]{display:none}.omx-preview div{font-size:12px;color:#4c6557}.omx-preview strong{display:block;color:#1c3d2d;font-size:13px}.omx-preview .full{grid-column:1/-1}
    .omx-cost-box{padding:14px;border-radius:12px;background:#f4faf6;border:1px solid #dcebe2}
    .omx-mode{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}
    .omx-mode label{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border:1px solid #d7e2da;border-radius:999px;background:#fff;font-size:12px;font-weight:700;cursor:pointer;margin:0}
    .omx-mode input{width:auto;margin:0}.omx-cost-input[hidden]{display:none}
    @media(max-width:1100px){.omx-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.omx-filters{grid-template-columns:1fr 1fr}}
    @media(max-width:760px){.omx{padding:0 0 28px}.omx-hero{grid-template-columns:1fr;padding:24px}.omx-hero-side{justify-self:stretch;width:100%}.omx-filters,.omx-form-grid,.omx-preview{grid-template-columns:1fr}.omx-grid{grid-template-columns:1fr}.omx-filter-actions{width:100%}.omx-filter-actions .omx-btn{flex:1}}
</style>

<div class="omx">
    <section class="omx-hero">
        <div>
            <span class="omx-kicker"><i class="fa-solid fa-people-group"></i> Open Match</span>
            <h1>Temukan Teman Bermain &amp; Gabung Pertandingan</h1>
            <p>Cari open match yang sesuai, lihat detailnya, lalu gabung untuk sparing seru bersama komunitas ArenaSports.</p>
            <div class="omx-hero-actions">
                <a class="omx-btn primary" href="#daftar-open-match"><i class="fa-solid fa-magnifying-glass"></i> Cari Open Match</a>
                <button type="button" class="omx-btn ghost" id="openCreateBtn"><i class="fa-solid fa-plus"></i> Buat Open Match</button>
            </div>
        </div>
        <div class="omx-hero-side">
            <div class="label">Match Tersedia</div>
            <div class="big">{{ $matches->count() }}</div>
            <div class="note">Open match aktif yang bisa kamu ikuti. Gunakan filter untuk menemukan pertandingan berdasarkan olahraga, tanggal, atau status.</div>
        </div>
    </section>

    @if(session('success'))
        <div class="omx-panel" style="margin-top:16px;border-color:#cfe7d8;background:#f3fbf6;color:#166534"><strong><i class="fa-solid fa-circle-check"></i> Berhasil.</strong> {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="omx-panel" style="margin-top:16px;border-color:#f3d2d2;background:#fff8f8;color:#a12626"><strong><i class="fa-solid fa-triangle-exclamation"></i> Periksa input.</strong> {{ $errors->first() }}</div>
    @endif

    <div class="omx-create" id="createOpenMatch">
        <button type="button" id="toggleOpenMatch" class="omx-create-toggle" aria-expanded="false" aria-controls="formOpenMatch">
            <span style="display:flex;align-items:center;gap:14px">
                <span class="omx-create-icon"><i class="fa-solid fa-plus"></i></span>
                <span>
                    <strong style="display:block;font-size:17px;color:#173b2b">Buat Open Match</strong>
                    <small style="display:block;margin-top:5px;color:#5f7268">Pilih booking aktif kamu, atur biaya, lalu publikasikan ke komunitas.</small>
                </span>
            </span>
            <i class="fa-solid fa-chevron-down" id="iconOpenMatch" style="color:#166534"></i>
        </button>
        <div id="formOpenMatch" class="omx-create-body" hidden>
            @if ($eligibleBookings->isEmpty())
                <div style="padding:14px 16px;background:#fff9e8;border:1px solid #f2e3b8;border-radius:12px;color:#7a5a00">
                    <strong>Belum ada booking yang memenuhi syarat.</strong>
                    <p style="margin:6px 0 0;font-size:13px;line-height:1.7">Buat booking lapangan terlebih dahulu dan pastikan status booking sudah DP atau Lunas.</p>
                </div>
            @else
                <form method="POST" action="{{ route('user.openmatches.store') }}" id="openMatchForm" enctype="multipart/form-data">
                    @csrf
                    <div class="omx-form-grid">
                        <div class="full">
                            <label for="booking_id">Booking milik Anda</label>
                            <select name="booking_id" id="booking_id" required>
                                <option value="">-- Pilih booking lapangan --</option>
                                @foreach ($eligibleBookings as $booking)
                                    <option value="{{ $booking->id }}" data-title="{{ $booking->lapangan?->nama }}" data-venue="{{ $booking->lapangan?->venue?->name ?? 'Venue' }}" data-field="{{ $booking->lapangan?->nama ?? 'Lapangan' }}" data-address="{{ $booking->lapangan?->venue?->address ?: $booking->lapangan?->lokasi }}" data-sport="{{ $booking->lapangan?->jenis ?? 'Olahraga' }}" data-date="{{ $booking->booking_date?->translatedFormat('d M Y') }}" data-time="{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }}" data-total="{{ (int) $booking->total_price }}" {{ old('booking_id') == $booking->id ? 'selected' : '' }}>
                                        {{ $booking->lapangan?->nama }} - {{ $booking->booking_date?->format('d M Y') }} {{ substr((string) $booking->start_time, 0, 5) }}-{{ substr((string) $booking->end_time, 0, 5) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="omx-preview" id="bookingPreview" hidden>
                        <div class="full"><small style="color:#7b8c83">VENUE</small><strong id="previewVenue">-</strong></div>
                        <div><small style="color:#7b8c83">LAPANGAN</small><strong id="previewField">-</strong></div>
                        <div><small style="color:#7b8c83">CABANG</small><strong id="previewSport">-</strong></div>
                        <div><small style="color:#7b8c83">JADWAL</small><strong id="previewSchedule">-</strong></div>
                        <div><small style="color:#7b8c83">TOTAL BOOKING</small><strong id="previewTotal">-</strong></div>
                        <div class="full"><small style="color:#7b8c83">LOKASI</small><strong id="previewAddress">-</strong></div>
                    </div>
                    <div class="omx-form-grid" style="margin-top:16px">
                        <div class="full">
                            <label>Jenis pendaftaran</label>
                            <div class="omx-mode">
                                <label><input type="radio" name="registration_type" value="Individu" {{ old('registration_type', 'Individu') === 'Individu' ? 'checked' : '' }}> Individu</label>
                                <label><input type="radio" name="registration_type" value="Kelompok" {{ old('registration_type') === 'Kelompok' ? 'checked' : '' }}> Kelompok</label>
                            </div>
                            <small id="registrationTypeHint">Individu: 1 orang = 1 slot.</small>
                        </div>
                        <div class="full" id="groupHostFields" hidden>
                            <div class="omx-form-grid" style="gap:12px">
                                <div><label for="host_team_name">Nama kelompok / tim host</label><input type="text" id="host_team_name" name="host_team_name" maxlength="150" value="{{ old('host_team_name') }}" placeholder="Contoh: Garuda FC"></div>
                                <div><label for="host_member_count">Jumlah anggota kelompok host</label><input type="number" id="host_member_count" name="host_member_count" min="1" max="1000" value="{{ old('host_member_count', 1) }}"></div>
                            </div>
                        </div>
                        <div class="full"><label for="title">Judul pertandingan</label><input type="text" id="title" name="title" maxlength="255" value="{{ old('title') }}" required placeholder="Contoh: Cari lawan futsal malam ini"></div>
                        <div><label for="jumlah_pemain" id="capacityLabel">Kapasitas slot pemain</label><input type="number" id="jumlah_pemain" name="jumlah_pemain" min="2" max="99" value="{{ old('jumlah_pemain', 10) }}" required><small id="capacityHint">Termasuk kamu sebagai host.</small></div>
                        <div><label for="level">Level permainan</label><select id="level" name="level">@foreach(['Santai','Pemula','Menengah','Mahir','Kompetitif'] as $level)<option value="{{ $level }}" {{ old('level') === $level ? 'selected' : '' }}>{{ $level }}</option>@endforeach</select></div>
                        <div class="full"><label>Biaya bermain</label><div class="omx-cost-box"><div class="omx-mode"><label><input type="radio" name="biaya_mode" value="Gratis" {{ old('biaya_mode', 'Gratis') === 'Gratis' ? 'checked' : '' }}> Gratis</label><label><input type="radio" name="biaya_mode" value="Patungan" {{ old('biaya_mode') === 'Patungan' ? 'checked' : '' }}> Patungan</label></div><div class="omx-cost-input" id="costInput" hidden><label for="biaya_per_pemain">Biaya patungan per pemain</label><input type="number" id="biaya_per_pemain" name="biaya_per_pemain" min="0" max="10000000" value="{{ old('biaya_per_pemain') }}" placeholder="0"><small id="costHint">Otomatis dihitung dari total booking dibagi target pemain.</small></div></div></div>
                        <div class="full">
                            <label>Foto open match (opsional)</label>
                            <div style="display:grid;gap:10px">
                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#334155;margin:0">
                                    <input type="radio" name="cover_image_source" value="default" {{ old('cover_image_source', 'default') === 'default' ? 'checked' : '' }} style="width:auto">
                                    Gunakan foto default lapangan dari booking
                                </label>
                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#334155;margin:0">
                                    <input type="radio" name="cover_image_source" value="upload" {{ old('cover_image_source') === 'upload' ? 'checked' : '' }} style="width:auto">
                                    Upload foto sendiri
                                </label>
                                <div id="coverDefaultWrap" style="padding:10px 12px;border:1px solid #e3ece6;border-radius:10px;background:#f8fcfa">
                                    <small style="display:block;color:#64748b;margin-bottom:8px">Foto default mengikuti lapangan yang dipilih pada booking.</small>
                                    <img id="coverDefaultPreview" src="" alt="Preview foto default" style="width:100%;max-width:260px;aspect-ratio:16/9;object-fit:cover;border-radius:10px;border:1px solid #dbe5df;display:none;background:#eef5f0">
                                    <div id="coverDefaultEmpty" style="font-size:12px;color:#7b8a83">Pilih booking untuk melihat foto default lapangan.</div>
                                    <input type="hidden" name="cover_image_default" id="cover_image_default" value="{{ old('cover_image_default') }}">
                                </div>
                                <div id="coverUploadWrap" style="display:none">
                                    <input type="file" id="cover_image" name="cover_image" accept="image/png,image/jpeg,image/webp">
                                    <small>JPG/PNG/WEBP, maks 3MB.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="omx-btn green" style="margin-top:18px;width:100%"><i class="fa-solid fa-bullhorn"></i> Publikasikan Open Match</button>
                </form>
            @endif
        </div>
    </div>

    <section class="omx-section" id="daftar-open-match">
        <div class="omx-head">
            <div>
                <span class="omx-k">Daftar Open Match</span>
                <h2 class="omx-title">Match yang Sedang Mencari Pemain</h2>
                <p class="omx-sub">Pilih match yang cocok, lihat detailnya, lalu gabung.</p>
            </div>
        </div>

        <div class="omx-panel" style="margin-top:0;margin-bottom:20px">
            <form method="GET" action="{{ route('user.openmatches') }}" class="omx-filters">
                <div class="omx-field">
                    <label for="omq">Cari pertandingan / lokasi</label>
                    <input class="omx-input" id="omq" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama match, venue, atau lokasi...">
                </div>
                <div class="omx-field">
                    <label for="omsport">Cabang olahraga</label>
                    <select class="omx-select" id="omsport" name="sport">
                        <option value="">Semua cabang</option>
                        @foreach($sports as $sportOption)
                            <option value="{{ $sportOption }}" @selected(($filters['sport'] ?? '') === $sportOption)>{{ $sportOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="omx-field">
                    <label for="omdate">Tanggal</label>
                    <input class="omx-input" id="omdate" type="date" name="date" value="{{ $filters['date'] ?? '' }}">
                </div>
                <div class="omx-field">
                    <label for="omstatus">Status</label>
                    <select class="omx-select" id="omstatus" name="status">
                        <option value="">Semua status</option>
                        <option value="mencari" @selected(($filters['status'] ?? '') === 'mencari')>Mencari Pemain</option>
                        <option value="hampir_penuh" @selected(($filters['status'] ?? '') === 'hampir_penuh')>Hampir Penuh</option>
                        <option value="penuh" @selected(($filters['status'] ?? '') === 'penuh')>Penuh</option>
                    </select>
                </div>
                <div class="omx-filter-actions">
                    <button type="submit" class="omx-btn green"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('user.openmatches') }}" class="omx-btn soft">Reset</a>
                </div>
            </form>
        </div>

        <div class="omx-grid">
            @forelse ($matches as $match)
                @php
                    $hostUid = (int) ($match->booking?->user_id ?? 0);
                    $isParticipant = $currentUid > 0 && $match->participants->contains(fn ($p) => (int) $p->id === $currentUid);
                    $isMatchMember = $currentUid > 0 && ($hostUid === $currentUid || $isParticipant);
                    $isFull = $match->is_full || $match->display_status === 'Penuh';
                    $canJoin = $match->status === 'Open' && ! $match->has_ended && ! $isFull;
                    $percent = $match->jumlah_pemain > 0 ? min(100, round(($match->jumlah_bergabung / $match->jumlah_pemain) * 100)) : 0;
                    $remaining = (int) $match->remaining_slots;
                    $statusLabel = $match->display_status;
                    $statusClass = 'open';
                    if ($statusLabel === 'Penuh' || $isFull) { $statusLabel = 'Penuh'; $statusClass = 'penuh'; }
                    elseif ($statusLabel === 'Selesai') { $statusClass = 'done'; }
                    elseif ($statusLabel === 'Dibatalkan') { $statusClass = 'done'; }
                    elseif ($remaining > 0 && $remaining <= 2) { $statusLabel = 'Hampir Penuh'; $statusClass = 'hampir'; }
                    else { $statusLabel = 'Mencari Pemain'; $statusClass = 'open'; }
                    $banner = $match->cover_image_url;
                    $venueName = $match->venue?->name ?? 'Venue';
                    $venueAddress = $match->venue_address ?? '-';
                    $participantAvatars = $match->participants->take(4);
                @endphp
                <article class="omx-card">
                    <div class="omx-media">
                        @if($banner)
                            <img src="{{ $banner }}" alt="{{ $match->title }}" loading="lazy">
                        @else
                            <div class="ph"><i class="fa-solid fa-futbol"></i></div>
                        @endif
                        <span class="omx-status {{ $statusClass }}"><i class="fa-solid fa-circle" style="font-size:7px"></i> {{ $statusLabel }}</span>
                    </div>
                    <div class="omx-body">
                        <div class="omx-tags">
                            <span class="omx-tag"><i class="fa-solid fa-futbol"></i> {{ $match->jenis }}</span>
                            <span class="omx-tag"><i class="fa-solid fa-user-group"></i> {{ $match->registration_type_label }}</span>
                            @if($match->level)<span class="omx-tag"><i class="fa-solid fa-signal"></i> {{ $match->level }}</span>@endif
                        </div>
                        <h3>{{ $match->title }}</h3>
                        <div class="omx-meta">
                            <span><i class="fa-solid fa-location-dot"></i><span>{{ $match->resolved_lapangan?->nama ?? 'Lapangan' }} - {{ $venueName }}<br><small style="color:#7b8a83">{{ $venueAddress }}</small></span></span>
                            <span><i class="fa-regular fa-calendar"></i><span>{{ $match->tanggal?->translatedFormat('d M Y') ?? '-' }}</span></span>
                            <span><i class="fa-regular fa-clock"></i><span>{{ substr((string) $match->start_time, 0, 5) }} - {{ substr((string) $match->end_time, 0, 5) }} WIB</span></span>
                        </div>

                        <div class="omx-progress">
                            <div class="omx-progress-head">
                                <strong>{{ $match->jumlah_bergabung }}/{{ $match->jumlah_pemain }} {{ $match->capacity_label }}</strong>
                                <span>Sisa {{ $remaining }} slot</span>
                            </div>
                            <div class="omx-bar"><span style="width:{{ $percent }}%"></span></div>
                        </div>

                        <div class="omx-foot">
                            <div>
                                <div class="omx-price">{{ $match->is_free ? 'Gratis' : 'Rp ' . number_format((int) $match->biaya_per_pemain, 0, ',', '.') }}
                                    <small>{{ $match->is_free ? 'Tanpa biaya patungan' : 'per ' . ($match->is_group ? 'kelompok' : 'pemain') }}</small>
                                </div>
                            </div>
                            <div class="omx-avatars" aria-label="Peserta">
                                @foreach($participantAvatars as $p)
                                    <span class="omx-avatar" title="{{ $p->name }}">
                                        @if($p->profile_photo)<img src="{{ \App\Support\Media::url($p->profile_photo) }}" alt="{{ $p->name }}">@else{{ strtoupper(substr($p->name ?? 'U',0,1)) }}@endif
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:2px">
                            <a href="{{ route('user.openmatches.detail', $match) }}" class="omx-btn green" style="flex:1">Lihat Detail</a>
                            @if($isMatchMember)
                                <a href="{{ route('user.openmatches.chat', $match) }}" class="omx-btn soft" style="min-width:46px" title="Obrolan"><i class="fa-solid fa-comments"></i></a>
                            @endif
                        </div>
                        @if($isMatchMember)
                            <div style="font-size:11px;color:#5f7268"><i class="fa-solid fa-circle-check" style="color:#15803D"></i> Kamu sudah bergabung di match ini.</div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="omx-empty" style="grid-column:1/-1">
                    <i class="fa-regular fa-futbol"></i>
                    <strong style="display:block;color:#294739;margin-bottom:4px">Belum ada open match ditemukan</strong>
                    <div>Coba ubah filter, atau buat open match baru dari booking kamu.</div>
                </div>
            @endforelse
        </div>
    </section>

    <section class="omx-section" id="event-resmi" style="margin-top:42px">
        <div class="omx-head">
            <div>
                <span class="omx-k"><i class="fa-solid fa-trophy"></i> Event & Turnamen</span>
                <h2 class="omx-title">Event & Turnamen Resmi</h2>
                <p class="omx-sub">Ikuti kompetisi olahraga resmi dari venue rekanan ArenaSports dan raih prestasi.</p>
            </div>
            @if(in_array(session('admin_role'), ['venue_admin','superadmin'], true))
                <a class="omx-btn green" href="{{ route('admin.events.create') }}"><i class="fa-solid fa-plus"></i> Buat Event</a>
            @endif
        </div>

        <div class="omx-grid">
            @forelse ($events as $event)
                @php
                    $venueName = $event->venue?->name ?? $event->creator?->venue?->name ?? ($event->creator?->name ?? 'Penyelenggara');
                    $venueAddress = $event->venue_address ?: $event->lokasi;
                    $regCount = $event->registration_count;
                    $quota = (int) $event->kuota;
                    $percent = $quota > 0 ? min(100, round(($regCount / $quota) * 100)) : 0;
                    $statusLabel = $event->display_status;
                    $statusClass = match($statusLabel){ 'Segera Dibuka' => 'draft', 'Penuh' => 'full', 'Selesai' => 'done', 'Dibatalkan' => 'cancel', default => 'open' };
                    $banner = $event->cover_image_url;
                    $fee = (int) ($event->registration_fee ?? 0);
                    $registration = $eventRegistrations[$event->id] ?? null;
                    $badgeStyle = match($statusClass){
                        'open' => 'background:#e8f7ec;color:#166534',
                        'draft' => 'background:#f1f5f9;color:#64748b',
                        'full' => 'background:#fff2d6;color:#8b5b00',
                        'done' => 'background:#eef2f7;color:#475569',
                        'cancel' => 'background:#fde8e7;color:#a52d2d',
                        default => 'background:#e8f7ec;color:#166534'
                    };
                @endphp
                <article class="omx-card">
                    <div class="omx-media">
                        @if($banner)
                            <img src="{{ $banner }}" alt="{{ $event->title }}" loading="lazy">
                        @else
                            <div class="ph"><i class="fa-solid fa-trophy"></i></div>
                        @endif
                        <span class="omx-status" style="{{ $badgeStyle }}"><i class="fa-solid fa-circle" style="font-size:7px"></i> {{ $statusLabel }}</span>
                    </div>
                    <div class="omx-body">
                        <div class="omx-tags">
                            <span class="omx-tag"><i class="fa-solid fa-futbol"></i> {{ $event->jenis }}</span>
                            <span class="omx-tag"><i class="fa-solid fa-users"></i> {{ $event->registration_type_label }}</span>
                        </div>
                        <h3>{{ $event->title }}</h3>
                        <div class="omx-meta">
                            <span><i class="fa-solid fa-location-dot"></i><span>{{ $venueName }}<br><small style="color:#7b8a83">{{ $venueAddress }}</small></span></span>
                            <span><i class="fa-regular fa-calendar"></i><span>{{ $event->tanggal?->translatedFormat('d M Y') ?? '-' }}{{ $event->start_time ? ' • '.substr($event->start_time,0,5).' WIB' : '' }}</span></span>
                            <span><i class="fa-solid fa-users"></i><span>{{ $regCount }}/{{ $quota }} {{ $event->quota_unit }} terdaftar</span></span>
                        </div>
                        @if($event->prize)
                            <div style="display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:12px;background:#fffaf0;border:1px solid #f2e3b8;color:#8a5a00;font-size:12px;font-weight:700"><i class="fa-solid fa-trophy"></i> Hadiah: {{ \Illuminate\Support\Str::limit($event->prize, 48) }}</div>
                        @endif
                        <div class="omx-foot">
                            <div>
                                <div class="omx-price">{{ $fee > 0 ? 'Rp '.number_format($fee,0,',','.') : 'Gratis' }}
                                    <small>{{ $fee > 0 ? 'per '.$event->quota_unit : 'Pendaftaran gratis' }}</small>
                                </div>
                            </div>
                            <a href="{{ route('user.events.detail', $event) }}" class="omx-btn green">Lihat Detail</a>
                        </div>
                        @if($registration)
                            <div style="font-size:11px;color:#5f7268"><i class="fa-solid fa-circle-check" style="color:#15803D"></i> Kamu sudah terdaftar.</div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="omx-empty" style="grid-column:1/-1">
                    <i class="fa-solid fa-trophy"></i>
                    <strong style="display:block;color:#294739;margin-bottom:4px">Belum ada event resmi dipublikasikan</strong>
                    <div>Event turnamen dari venue rekanan akan tampil di sini.</div>
                </div>
            @endforelse
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('toggleOpenMatch');
    const form = document.getElementById('formOpenMatch');
    const icon = document.getElementById('iconOpenMatch');
    const openBtn = document.getElementById('openCreateBtn');

    function setOpen(open) {
        if (!form || !toggle) return;
        form.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (icon) icon.className = open ? 'fa-solid fa-chevron-up' : 'fa-solid fa-chevron-down';
    }

    if (toggle && form) {
        toggle.addEventListener('click', function () { setOpen(form.hidden); });
        @if ($errors->any() || request('form'))
            setOpen(true);
        @endif
    }
    if (openBtn) {
        openBtn.addEventListener('click', function () {
            setOpen(true);
            document.getElementById('createOpenMatch')?.scrollIntoView({behavior:'smooth', block:'start'});
        });
    }

    const bookingSelect = document.getElementById('booking_id');
    const preview = document.getElementById('bookingPreview');
    const playersInput = document.getElementById('jumlah_pemain');
    const modeRadios = document.querySelectorAll('input[name="biaya_mode"]');
    const registrationTypeRadios = document.querySelectorAll('input[name="registration_type"]');
    const costInput = document.getElementById('costInput');
    const costField = document.getElementById('biaya_per_pemain');
    const costHint = document.getElementById('costHint');
    const groupHostFields = document.getElementById('groupHostFields');
    const hostTeamName = document.getElementById('host_team_name');
    const hostMemberCount = document.getElementById('host_member_count');
    const capacityLabel = document.getElementById('capacityLabel');
    const capacityHint = document.getElementById('capacityHint');
    const registrationTypeHint = document.getElementById('registrationTypeHint');
    let bookingTotal = 0;

    function formatRupiah(value) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(value || 0))); }
    function selectedBookingData() {
        if (!bookingSelect) return null;
        const option = bookingSelect.options[bookingSelect.selectedIndex];
        if (!option || !option.value) return null;
        return option.dataset;
    }
    function updatePreview() {
        const data = selectedBookingData();
        if (!preview) return;
        if (!data) { preview.hidden = true; bookingTotal = 0; return; }
        preview.hidden = false;
        bookingTotal = Number(data.total || 0);
        const set = (id, value) => { const el = document.getElementById(id); if (el) el.textContent = value || '-'; };
        set('previewVenue', data.venue); set('previewField', data.field); set('previewSport', data.sport);
        set('previewSchedule', (data.date || '-') + ' • ' + (data.time || '-')); set('previewTotal', formatRupiah(bookingTotal)); set('previewAddress', data.address);
        updateSuggestion();
    }
    function updateSuggestion() {
        if (!costField) return;
        const players = Math.max(1, Number(playersInput?.value || 1));
        const suggestion = bookingTotal > 0 ? Math.ceil(bookingTotal / players) : 0;
        const type = document.querySelector('input[name="registration_type"]:checked')?.value || 'Individu';
        const unit = type === 'Kelompok' ? 'kelompok' : 'pemain';
        if (suggestion > 0) {
            costField.placeholder = String(suggestion);
            if (!costField.value) costField.value = String(suggestion);
            if (costHint) costHint.textContent = 'Saran otomatis: ' + formatRupiah(suggestion) + ' / ' + unit + ' (' + formatRupiah(bookingTotal) + ' ÷ ' + players + ' slot). Bisa diubah.';
        } else if (costHint) {
            costHint.textContent = 'Masukkan nominal patungan per pemain.';
        }
    }
    function updateMode() {
        const mode = document.querySelector('input[name="biaya_mode"]:checked')?.value || 'Gratis';
        if (!costInput) return;
        costInput.hidden = mode !== 'Patungan';
        if (mode === 'Patungan') updateSuggestion(); else if (costField) costField.value = '';
    }
    function updateRegistrationType() {
        const type = document.querySelector('input[name="registration_type"]:checked')?.value || 'Individu';
        const isGroup = type === 'Kelompok';
        if (groupHostFields) groupHostFields.hidden = !isGroup;
        if (hostTeamName) hostTeamName.required = isGroup;
        if (hostMemberCount) hostMemberCount.required = isGroup;
        if (capacityLabel) capacityLabel.textContent = isGroup ? 'Kapasitas slot kelompok' : 'Kapasitas slot pemain';
        if (capacityHint) capacityHint.textContent = isGroup ? 'Termasuk kelompok host. 1 kelompok = 1 slot.' : 'Termasuk kamu sebagai host. 1 orang = 1 slot.';
        if (registrationTypeHint) registrationTypeHint.textContent = isGroup ? 'Kelompok: 1 kelompok = 1 slot. Peserta lawan akan mengisi nama kelompok dan jumlah anggota saat bergabung.' : 'Individu: 1 orang = 1 slot. Peserta lawan bergabung sebagai pemain individu.';
        updateSuggestion();
    }
    if (bookingSelect) bookingSelect.addEventListener('change', updatePreview);
    if (playersInput) playersInput.addEventListener('input', function () { updateSuggestion(); });
    modeRadios.forEach(radio => radio.addEventListener('change', updateMode));
    registrationTypeRadios.forEach(radio => radio.addEventListener('change', updateRegistrationType));
    updatePreview(); updateMode(); updateRegistrationType();
});
</script>
@endsection
