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
    .omx-status.open{color:#166534}.omx-status.hampir{color:#a16207}.omx-status.penuh{color:#b91c1c}.omx-status.live{color:#b45309}.omx-status.done{color:#475569}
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
    .omx-booking-pick:hover{border-color:#86cfa8 !important;background:#f7fcfa !important;transform:translateY(-1px)}
.omx-booking-pick:focus{outline:2px solid rgba(22,163,74,.18);outline-offset:2px}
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
                    <p style="margin:6px 0 0;font-size:13px;line-height:1.7">Buat booking lapangan terlebih dahulu dan pastikan status booking sudah Lunas.</p>
                </div>
            @else
                <form method="POST" action="{{ route('user.openmatches.store') }}" id="openMatchForm" enctype="multipart/form-data">
                    @csrf

                    <div style="display:grid;gap:18px">
                        <div style="padding:16px;border:1px solid #e6efea;border-radius:14px;background:#fbfefd">
                            <div style="font-size:13px;font-weight:800;color:#173b2b;margin-bottom:12px;display:flex;align-items:center;gap:8px"><i class="fa-solid fa-calendar-check" style="color:#168653"></i> Booking</div>
                            <label for="booking_id">Pilih Booking Aktif <span style="color:#dc2626">*</span></label>

                            {{-- Hidden select kept for form/JS compatibility --}}
                            <select name="booking_id" id="booking_id" style="position:absolute;opacity:0;pointer-events:none;height:0;width:0" aria-hidden="true" tabindex="-1">
                                <option value="">-- Pilih booking lapangan --</option>
                                @foreach ($eligibleBookings as $booking)
                                    <option value="{{ $booking->id }}" data-title="{{ $booking->lapangan?->nama }}" data-venue="{{ $booking->lapangan?->venue?->name ?? 'Venue' }}" data-field="{{ $booking->lapangan?->nama ?? 'Lapangan' }}" data-address="{{ $booking->lapangan?->venue?->address ?: $booking->lapangan?->lokasi }}" data-sport="{{ $booking->lapangan?->jenis ?? 'Olahraga' }}" data-date="{{ $booking->booking_date?->translatedFormat('d M Y') }}" data-time="{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }}" data-total="{{ (int) $booking->total_price }}" data-photo="{{ $booking->lapangan?->foto_url ?? '' }}" {{ old('booking_id') == $booking->id ? 'selected' : '' }}>
                                        {{ $booking->lapangan?->nama }} - {{ $booking->booking_date?->format('d M Y') }} {{ substr((string) $booking->start_time, 0, 5) }}-{{ substr((string) $booking->end_time, 0, 5) }}
                                    </option>
                                @endforeach
                            </select>

                            <div id="bookingPickerList" style="display:grid;gap:10px;margin-top:8px;max-height:320px;overflow:auto;padding-right:4px">
                                @foreach ($eligibleBookings as $booking)
                                    @php
                                        $bPhoto = $booking->lapangan?->foto_url ?? '';
                                        $bVenue = $booking->lapangan?->venue?->name ?? 'Venue';
                                        $bField = $booking->lapangan?->nama ?? 'Lapangan';
                                        $bSport = $booking->lapangan?->jenis ?? 'Olahraga';
                                        $bDate = $booking->booking_date?->translatedFormat('d M Y');
                                        $bTime = substr((string) $booking->start_time, 0, 5) . ' - ' . substr((string) $booking->end_time, 0, 5);
                                        $bTotal = (int) $booking->total_price;
                                        $isSelectedBooking = (string) old('booking_id') === (string) $booking->id;
                                    @endphp
                                    <button type="button" class="omx-booking-pick {{ $isSelectedBooking ? 'is-selected' : '' }}" data-booking-id="{{ $booking->id }}" style="text-align:left;border:1px solid {{ $isSelectedBooking ? '#16a34a' : '#dbe7e1' }};background:{{ $isSelectedBooking ? '#f1fbf6' : '#fff' }};border-radius:14px;padding:12px;display:flex;gap:12px;align-items:center;cursor:pointer;transition:.18s;box-shadow:{{ $isSelectedBooking ? '0 0 0 2px rgba(22,163,74,.12)' : 'none' }}">
                                        <div style="width:72px;height:72px;border-radius:12px;overflow:hidden;background:#eef5f1;flex-shrink:0;border:1px solid #e3ece7">
                                            @if($bPhoto)
                                                <img src="{{ $bPhoto }}" alt="{{ $bField }}" style="width:100%;height:100%;object-fit:cover;display:block">
                                            @else
                                                <div style="width:100%;height:100%;display:grid;place-items:center;color:#7a9a8a"><i class="fa-solid fa-futbol"></i></div>
                                            @endif
                                        </div>
                                        <div style="min-width:0;flex:1">
                                            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px">
                                                <div style="min-width:0">
                                                    <div style="font-weight:800;color:#163f2c;font-size:14px;line-height:1.3">{{ $bField }}</div>
                                                    <div style="font-size:12px;color:#64748b;margin-top:3px">{{ $bVenue }} ? {{ $bSport }}</div>
                                                </div>
                                                <span class="omx-pick-check" style="width:22px;height:22px;border-radius:999px;border:2px solid {{ $isSelectedBooking ? '#16a34a' : '#cfdad4' }};background:{{ $isSelectedBooking ? '#16a34a' : '#fff' }};display:grid;place-items:center;flex-shrink:0;color:#fff;font-size:11px"><i class="fa-solid fa-check" style="opacity:{{ $isSelectedBooking ? '1' : '0' }}"></i></span>
                                            </div>
                                            <div style="display:flex;flex-wrap:wrap;gap:8px 12px;margin-top:8px;font-size:12px;color:#5f7268">
                                                <span><i class="fa-regular fa-calendar" style="color:#168653"></i> {{ $bDate }}</span>
                                                <span><i class="fa-regular fa-clock" style="color:#168653"></i> {{ $bTime }}</span>
                                                <span style="font-weight:700;color:#1f6a45">Rp {{ number_format($bTotal, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                            <small style="display:block;margin-top:10px">Pilih salah satu booking aktif. Hanya booking milik Anda yang sudah Lunas dan belum lewat yang bisa dipakai.</small>

                            <div class="omx-preview" id="bookingPreview" hidden style="margin-top:12px">
                                <div class="full"><small style="color:#7b8c83">VENUE</small><strong id="previewVenue">-</strong></div>
                                <div><small style="color:#7b8c83">LAPANGAN</small><strong id="previewField">-</strong></div>
                                <div><small style="color:#7b8c83">CABANG</small><strong id="previewSport">-</strong></div>
                                <div><small style="color:#7b8c83">JADWAL</small><strong id="previewSchedule">-</strong></div>
                                <div><small style="color:#7b8c83">TOTAL BOOKING</small><strong id="previewTotal">-</strong></div>
                                <div class="full"><small style="color:#7b8c83">LOKASI</small><strong id="previewAddress">-</strong></div>
                            </div>
                        </div>

                        <div style="padding:16px;border:1px solid #e6efea;border-radius:14px;background:#fbfefd">
                            <div style="font-size:13px;font-weight:800;color:#173b2b;margin-bottom:12px;display:flex;align-items:center;gap:8px"><i class="fa-solid fa-image" style="color:#168653"></i> Foto Card Open Match</div>
                            <div style="display:grid;gap:10px">
                                <label style="display:flex;align-items:flex-start;gap:10px;font-size:13px;font-weight:600;color:#334155;margin:0">
                                    <input type="radio" name="cover_image_source" value="default" {{ old('cover_image_source', 'default') === 'default' ? 'checked' : '' }} style="width:auto;margin-top:3px">
                                    <span>Gunakan foto default lapangan/venue <small style="display:block;font-weight:500;color:#6b7c75">Foto mengikuti lapangan dari booking yang dipilih.</small></span>
                                </label>
                                <label style="display:flex;align-items:flex-start;gap:10px;font-size:13px;font-weight:600;color:#334155;margin:0">
                                    <input type="radio" name="cover_image_source" value="upload" {{ old('cover_image_source') === 'upload' ? 'checked' : '' }} style="width:auto;margin-top:3px">
                                    <span>Upload foto sendiri <small style="display:block;font-weight:500;color:#6b7c75">JPG/JPEG/PNG/WEBP, maksimal 3MB.</small></span>
                                </label>
                                <div id="coverDefaultWrap" style="padding:12px;border:1px solid #e3ece6;border-radius:12px;background:#f8fcfa">
                                    <img id="coverDefaultPreview" src="" alt="Preview foto default" style="width:100%;max-width:320px;aspect-ratio:16/9;object-fit:cover;border-radius:10px;border:1px solid #dbe5df;display:none;background:#eef5f0">
                                    <div id="coverDefaultEmpty" style="font-size:12px;color:#7b8a83">Pilih booking untuk melihat foto default lapangan.</div>
                                    <input type="hidden" name="cover_image_default" id="cover_image_default" value="{{ old('cover_image_default') }}">
                                </div>
                                <div id="coverUploadWrap" style="display:none">
                                    <input type="file" id="cover_image" name="cover_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                    <small>Format: JPG/JPEG/PNG/WEBP. Maksimal 3MB. Preview akan muncul sebelum submit.</small>
                                    <img id="coverUploadPreview" src="" alt="Preview upload" style="width:100%;max-width:320px;aspect-ratio:16/9;object-fit:cover;border-radius:10px;border:1px solid #dbe5df;margin-top:10px;display:none;background:#eef5f0">
                                </div>
                            </div>
                        </div>

                        <div style="padding:16px;border:1px solid #e6efea;border-radius:14px;background:#fbfefd">
                            <div style="font-size:13px;font-weight:800;color:#173b2b;margin-bottom:12px;display:flex;align-items:center;gap:8px"><i class="fa-solid fa-users" style="color:#168653"></i> Jenis Pendaftaran</div>
                            <div class="omx-mode">
                                <label><input type="radio" name="registration_type" value="Individu" {{ old('registration_type', 'Individu') === 'Individu' ? 'checked' : '' }}> Individu / Cari Pemain</label>
                                <label><input type="radio" name="registration_type" value="Kelompok" {{ old('registration_type') === 'Kelompok' ? 'checked' : '' }}> Kelompok / Cari Lawan</label>
                            </div>
                            <small id="registrationTypeHint" style="display:block;margin-top:8px">Individu: 1 orang = 1 slot.</small>
                            <div id="groupHostFields" hidden style="margin-top:14px">
                                <div class="omx-form-grid" style="gap:12px">
                                    <div><label for="host_team_name">Nama Tim/Kelompok Host <span style="color:#dc2626">*</span></label><input type="text" id="host_team_name" name="host_team_name" maxlength="150" value="{{ old('host_team_name') }}" placeholder="Contoh: Garuda FC"></div>
                                    <div><label for="host_member_count">Jumlah Anggota Tim Host <span style="color:#dc2626">*</span></label><input type="number" id="host_member_count" name="host_member_count" min="1" max="1000" value="{{ old('host_member_count', 1) }}"></div>
                                </div>
                            </div>
                        </div>

                        <div style="padding:16px;border:1px solid #e6efea;border-radius:14px;background:#fbfefd">
                            <div style="font-size:13px;font-weight:800;color:#173b2b;margin-bottom:12px;display:flex;align-items:center;gap:8px"><i class="fa-solid fa-futbol" style="color:#168653"></i> Informasi Pertandingan</div>
                            <div class="omx-form-grid">
                                <div class="full"><label for="title">Judul Match <span style="color:#dc2626">*</span></label><input type="text" id="title" name="title" maxlength="255" value="{{ old('title') }}" required placeholder="Contoh: Cari pemain futsal malam ini"></div>
                                <div><label for="jumlah_pemain" id="capacityLabel">Target Total Pemain (termasuk host) <span style="color:#dc2626">*</span></label><input type="number" id="jumlah_pemain" name="jumlah_pemain" min="2" max="99" value="{{ old('jumlah_pemain', 10) }}" required><small id="capacityHint">Termasuk kamu sebagai host. 1 orang = 1 slot.</small></div>
                                <div><label for="level">Level Permainan</label><select id="level" name="level">@foreach(['Santai','Pemula','Menengah','Mahir','Kompetitif'] as $level)<option value="{{ $level }}" {{ old('level') === $level ? 'selected' : '' }}>{{ $level }}</option>@endforeach</select></div>
                            </div>
                        </div>

                        <div style="padding:16px;border:1px solid #e6efea;border-radius:14px;background:#fbfefd">
                            <div style="font-size:13px;font-weight:800;color:#173b2b;margin-bottom:12px;display:flex;align-items:center;gap:8px"><i class="fa-solid fa-money-bill-wave" style="color:#168653"></i> Biaya Bermain</div>
                            <div class="omx-cost-box">
                                <div class="omx-mode">
                                    <label><input type="radio" name="biaya_mode" value="Gratis" {{ old('biaya_mode', 'Gratis') === 'Gratis' ? 'checked' : '' }}> Gratis</label>
                                    <label><input type="radio" name="biaya_mode" value="Patungan" {{ old('biaya_mode') === 'Patungan' ? 'checked' : '' }}> Patungan</label>
                                </div>
                                <div class="omx-cost-input" id="costInput" hidden>
                                    <label for="biaya_per_pemain">Biaya per Pemain <span style="color:#dc2626">*</span></label>
                                    <input type="number" id="biaya_per_pemain" name="biaya_per_pemain" min="1" max="10000000" value="{{ old('biaya_per_pemain') }}" placeholder="Contoh: 50000">
                                    <small id="costHint">Saran otomatis dihitung dari total booking dibagi target pemain.</small>
                                </div>
                            </div>
                        </div>

                        <div style="padding:16px;border:1px solid #e6efea;border-radius:14px;background:#fbfefd">
                            <div style="font-size:13px;font-weight:800;color:#173b2b;margin-bottom:12px;display:flex;align-items:center;gap:8px"><i class="fa-solid fa-circle-info" style="color:#168653"></i> Informasi Tambahan</div>
                            <div class="omx-form-grid">
                                <div class="full"><label for="contact_phone">WhatsApp Host (opsional)</label><input type="text" id="contact_phone" name="contact_phone" maxlength="30" value="{{ old('contact_phone') }}" placeholder="Contoh: 628123456789"><small>Kosongkan jika tidak ingin menampilkan tombol WhatsApp di detail Open Match. Nomor hanya ditampilkan jika Anda isi.</small></div>
                                <div class="full"><label for="deskripsi">Deskripsi / Aturan (opsional)</label><textarea id="deskripsi" name="deskripsi" rows="4" maxlength="1500" placeholder="Level, aturan, biaya bayar di venue, datang 15 menit lebih awal...">{{ old('deskripsi') }}</textarea></div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="omx-btn green" id="openMatchSubmitBtn" style="margin-top:18px;width:100%;padding:13px 18px"><i class="fa-solid fa-bullhorn"></i> Publikasikan Open Match</button>
                </form>
            @endif
        </div>
    </div>

    <section class="omx-section" id="daftar-open-match">
        <div class="omx-head">
            <div>
                <h2 class="omx-title">Match yang Sedang Mencari Pemain</h2>
                <p class="omx-sub">Pilih match yang cocok, lihat detailnya, lalu gabung.</p>
            </div>
        </div>

        @php
            $activeFilterCount = collect([$filters['sport'] ?? '', $filters['date'] ?? '', $filters['status'] ?? ''])->filter(fn($v)=>filled($v))->count();
        @endphp
        <div class="omx-panel" style="margin-top:0;margin-bottom:20px">
            <form method="GET" action="{{ route('user.openmatches') }}" id="omFilterForm">
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                    <div class="omx-search-input">
                        <i class="fa-solid fa-magnifying-glass" style="color:#168653"></i>
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari pertandingan / lokasi..." style="border:0;outline:0;width:100%;font:inherit;background:transparent;color:#1b3d2d">
                    </div>
                    <button type="button" id="omFilterOpen" class="omx-btn soft" style="position:relative;min-width:48px;justify-content:center" aria-label="Buka filter">
                        <i class="fa-solid fa-sliders"></i>
                        @if($activeFilterCount > 0)
                            <span style="position:absolute;top:-6px;right:-6px;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:#ef4444;color:#fff;font-size:10px;font-weight:800;display:grid;place-items:center">{{ $activeFilterCount }}</span>
                        @endif
                    </button>
                    <button type="submit" class="omx-btn green"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                </div>

                @if($activeFilterCount > 0 || filled($filters['q'] ?? ''))
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px">
                        @if(filled($filters['sport'] ?? ''))<span class="omx-pill" style="background:#e9f9f1;color:#166534">{{ $filters['sport'] }}</span>@endif
                        @if(filled($filters['date'] ?? ''))<span class="omx-pill" style="background:#e9f9f1;color:#166534"><i class="fa-regular fa-calendar"></i> {{ $filters['date'] }}</span>@endif
                        @if(filled($filters['status'] ?? ''))<span class="omx-pill" style="background:#e9f9f1;color:#166534">Status: {{ str_replace('_',' ', $filters['status']) }}</span>@endif
                        @if($activeFilterCount > 0 || filled($filters['q'] ?? ''))<a href="{{ route('user.openmatches') }}" style="font-size:12px;color:#b23b3b;font-weight:700;text-decoration:none;align-self:center">Reset</a>@endif
                    </div>
                @endif

                <div id="omFilterModal" style="display:none;position:fixed;inset:0;z-index:12000">
                    <div id="omFilterBackdrop" style="position:absolute;inset:0;background:rgba(15,23,42,.45);backdrop-filter:blur(2px)"></div>
                    <div role="dialog" aria-modal="true" aria-label="Filter open match" style="position:relative;width:min(560px,calc(100vw - 24px));margin:40px auto;background:#fff;border-radius:20px;box-shadow:0 24px 60px rgba(0,0,0,.18);overflow:hidden;max-height:calc(100vh - 80px);display:flex;flex-direction:column">
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 20px;border-bottom:1px solid #e8f0eb">
                            <h3 style="margin:0;font-size:18px;color:#143e26"><i class="fa-solid fa-sliders" style="color:#168653"></i> Filter Open Match</h3>
                            <button type="button" id="omFilterClose" style="width:36px;height:36px;border-radius:10px;border:1px solid #dce5df;background:#fff;cursor:pointer;color:#4b5f54" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                        <div style="padding:20px;overflow:auto;display:grid;gap:14px">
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
                                    <option value="berlangsung" @selected(($filters['status'] ?? '') === 'berlangsung')>Berlangsung</option>
                                </select>
                            </div>
                        </div>
                        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 20px;border-top:1px solid #e8f0eb;background:#fbfdfc">
                            <a href="{{ route('user.openmatches') }}" class="omx-btn soft">Reset</a>
                            <button type="submit" class="omx-btn green"><i class="fa-solid fa-check"></i> Terapkan</button>
                        </div>
                    </div>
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
                    $canJoin = $match->status === 'Open' && ! $match->has_started && ! $match->has_ended && ! $isFull;
                    $percent = $match->jumlah_pemain > 0 ? min(100, round(($match->jumlah_bergabung / $match->jumlah_pemain) * 100)) : 0;
                    $remaining = (int) $match->remaining_slots;
                    $statusLabel = $match->display_status;
                    $statusClass = 'open';
                    if ($statusLabel === 'Berlangsung') { $statusClass = 'live'; }
                    elseif ($statusLabel === 'Penuh' || $isFull) { $statusLabel = 'Penuh'; $statusClass = 'penuh'; }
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
                            @if($currentUid > 0 && $hostUid === $currentUid)
                                <span class="omx-tag" style="background:#ecfdf3;color:#166534;border-color:#bbf7d0"><i class="fa-solid fa-crown"></i> Anda pembuat match</span>
                            @endif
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
                        @if($currentUid > 0 && $hostUid === $currentUid)
                            <form method="POST" action="{{ route('user.openmatches.cancel', $match) }}" onsubmit="return confirm('Batalkan Open Match ini? Status akan menjadi Dibatalkan dan peserta tidak bisa bergabung lagi.')" style="margin-top:2px">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="omx-btn" style="width:100%;background:#fff1f2;border-color:#fecdd3;color:#be123c"><i class="fa-solid fa-ban"></i> Batalkan Open Match</button>
                            </form>
                        @elseif($isMatchMember)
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
                    $statusClass = match($statusLabel){ 'Segera Dibuka' => 'draft', 'Penuh' => 'full', 'Berlangsung', 'Selesai' => 'done', 'Dibatalkan' => 'cancel', default => 'open' };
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
                            <span><i class="fa-regular fa-calendar"></i><span>{{ $event->tanggal?->translatedFormat('d M Y') ?? '-' }}{{ $event->start_time ? ' - '.substr($event->start_time,0,5).' WIB' : '' }}</span></span>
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
        set('previewSchedule', (data.date || '-') + ' - ' + (data.time || '-')); set('previewTotal', formatRupiah(bookingTotal)); set('previewAddress', data.address);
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
        if (capacityLabel) capacityLabel.innerHTML = isGroup ? 'Target Total Kelompok/Slot (termasuk host) <span style="color:#dc2626">*</span>' : 'Target Total Pemain (termasuk host) <span style="color:#dc2626">*</span>';
        if (capacityHint) capacityHint.textContent = isGroup ? 'Termasuk kelompok host. 1 kelompok = 1 slot.' : 'Termasuk kamu sebagai host. 1 orang = 1 slot.';
        if (registrationTypeHint) registrationTypeHint.textContent = isGroup ? 'Kelompok: 1 kelompok = 1 slot. Peserta lawan akan mengisi nama kelompok dan jumlah anggota saat bergabung.' : 'Individu: 1 orang = 1 slot. Peserta lawan bergabung sebagai pemain individu.';
        const titleInput = document.getElementById('title');
        if (titleInput) titleInput.placeholder = isGroup ? 'Contoh: Cari lawan futsal malam ini' : 'Contoh: Cari pemain futsal malam ini';
        updateSuggestion();
    }
    // Card picker for booking selection (syncs to hidden select)
    const bookingPickCards = Array.from(document.querySelectorAll('.omx-booking-pick'));
    function syncBookingCards() {
        const selected = bookingSelect ? String(bookingSelect.value || '') : '';
        bookingPickCards.forEach(function(card){
            const active = String(card.dataset.bookingId || '') === selected && selected !== '';
            card.style.borderColor = active ? '#16a34a' : '#dbe7e1';
            card.style.background = active ? '#f1fbf6' : '#fff';
            card.style.boxShadow = active ? '0 0 0 2px rgba(22,163,74,.12)' : 'none';
            const check = card.querySelector('.omx-pick-check');
            if (check) {
                check.style.borderColor = active ? '#16a34a' : '#cfdad4';
                check.style.background = active ? '#16a34a' : '#fff';
                const icon = check.querySelector('i');
                if (icon) icon.style.opacity = active ? '1' : '0';
            }
        });
    }
    bookingPickCards.forEach(function(card){
        card.addEventListener('click', function(){
            if (!bookingSelect) return;
            bookingSelect.value = String(card.dataset.bookingId || '');
            bookingSelect.dispatchEvent(new Event('change', { bubbles: true }));
            syncBookingCards();
        });
    });

    if (bookingSelect) bookingSelect.addEventListener('change', function(){ updatePreview(); syncBookingCards(); });
    if (playersInput) playersInput.addEventListener('input', function () { updateSuggestion(); });
    modeRadios.forEach(radio => radio.addEventListener('change', updateMode));
    registrationTypeRadios.forEach(radio => radio.addEventListener('change', updateRegistrationType));
    const coverSourceRadios = Array.from(document.querySelectorAll('input[name="cover_image_source"]'));
    const coverDefaultWrap = document.getElementById('coverDefaultWrap');
    const coverUploadWrap = document.getElementById('coverUploadWrap');
    const coverDefaultPreview = document.getElementById('coverDefaultPreview');
    const coverDefaultEmpty = document.getElementById('coverDefaultEmpty');
    const coverDefaultInput = document.getElementById('cover_image_default');
    function updateCoverSource() {
        const checked = coverSourceRadios.find(r => r.checked);
        const val = checked ? checked.value : 'default';
        if (coverDefaultWrap) coverDefaultWrap.style.display = val === 'default' ? '' : 'none';
        if (coverUploadWrap) coverUploadWrap.style.display = val === 'upload' ? '' : 'none';
    }
    coverSourceRadios.forEach(function (r) { r.addEventListener('change', updateCoverSource); });
    updateCoverSource();

    // Preview default image from selected booking (uses option data-photo if available)
    function updateCoverDefaultFromBooking() {
        if (!bookingSelect) return;
        const opt = bookingSelect.options[bookingSelect.selectedIndex];
        const photo = opt ? (opt.getAttribute('data-photo') || '') : '';
        if (coverDefaultInput) coverDefaultInput.value = photo;
        if (photo) {
            if (coverDefaultPreview) { coverDefaultPreview.src = photo; coverDefaultPreview.style.display = 'block'; }
            if (coverDefaultEmpty) coverDefaultEmpty.style.display = 'none';
        } else {
            if (coverDefaultPreview) { coverDefaultPreview.src = ''; coverDefaultPreview.style.display = 'none'; }
            if (coverDefaultEmpty) coverDefaultEmpty.style.display = 'block';
        }
    }
    if (bookingSelect) bookingSelect.addEventListener('change', updateCoverDefaultFromBooking);
    updateCoverDefaultFromBooking();

    // Preview uploaded image
    const coverImageInput = document.getElementById('cover_image');
    const coverUploadPreview = document.getElementById('coverUploadPreview');
    if (coverImageInput) {
        coverImageInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) { if (coverUploadPreview) { coverUploadPreview.style.display='none'; coverUploadPreview.src=''; } return; }
            const okTypes = ['image/jpeg','image/jpg','image/png','image/webp'];
            const extOk = /\.(jpe?g|png|webp)$/i.test(file.name || '');
            if ((file.type && !okTypes.includes(file.type)) && !extOk) {
                alert('Format foto harus JPG, JPEG, PNG, atau WEBP.');
                this.value = '';
                if (coverUploadPreview) { coverUploadPreview.style.display='none'; coverUploadPreview.src=''; }
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('Ukuran foto maksimal 5MB.');
                this.value = '';
                if (coverUploadPreview) { coverUploadPreview.style.display='none'; coverUploadPreview.src=''; }
                return;
            }
            const reader = new FileReader();
            reader.onload = function (e) {
                if (coverUploadPreview) { coverUploadPreview.src = e.target.result; coverUploadPreview.style.display = 'block'; }
            };
            reader.readAsDataURL(file);
        });
    }

    // Submit guard + basic frontend validation
    const openMatchForm = document.getElementById('openMatchForm');
    const submitBtn = document.getElementById('openMatchSubmitBtn');
    if (openMatchForm) {
        openMatchForm.addEventListener('submit', function (e) {
            if (!bookingSelect || !bookingSelect.value) {
                e.preventDefault();
                alert('Pilih booking aktif terlebih dahulu.');
                document.getElementById('bookingPickerList')?.scrollIntoView({behavior:'smooth', block:'center'});
                return;
            }
            const mode = document.querySelector('input[name="biaya_mode"]:checked')?.value || 'Gratis';
            const cost = document.getElementById('biaya_per_pemain');
            if (mode === 'Patungan') {
                const val = Number(cost?.value || 0);
                if (!val || val <= 0) { e.preventDefault(); alert('Biaya per pemain wajib diisi dan harus lebih dari 0 untuk mode Patungan.'); cost?.focus(); return; }
            }
            const coverSource = document.querySelector('input[name="cover_image_source"]:checked')?.value || 'default';
            if (coverSource === 'upload') {
                const f = coverImageInput?.files?.[0];
                if (f) {
                    const okTypes = ['image/jpeg','image/jpg','image/png','image/webp'];
                    const extOk = /\.(jpe?g|png|webp)$/i.test(f.name || '');
                    if (((f.type && !okTypes.includes(f.type)) && !extOk) || f.size > 5 * 1024 * 1024) { e.preventDefault(); alert('Foto upload harus JPG/JPEG/PNG/WEBP dan maksimal 5MB.'); return; }
                }
            }
            if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...'; }
        });
    }

    syncBookingCards(); updatePreview(); updateMode(); updateRegistrationType();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const openBtn = document.getElementById('omFilterOpen');
    const closeBtn = document.getElementById('omFilterClose');
    const modal = document.getElementById('omFilterModal');
    const backdrop = document.getElementById('omFilterBackdrop');
    function openModal(){ if(modal){ modal.style.display='block'; document.body.style.overflow='hidden'; } }
    function closeModal(){ if(modal){ modal.style.display='none'; document.body.style.overflow=''; } }
    openBtn && openBtn.addEventListener('click', openModal);
    closeBtn && closeBtn.addEventListener('click', closeModal);
    backdrop && backdrop.addEventListener('click', closeModal);
    document.addEventListener('keydown', function(e){ if(e.key === 'Escape') closeModal(); });
});
</script>
@endsection
