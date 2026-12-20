@php
    $layout = $layout ?? (request()->routeIs('admin.*') || session('admin_role') === 'venue_admin' ? 'layouts.admin' : 'layouts.user');
@endphp
@extends($layout, ['title' => 'Daftarkan Venue', 'heading' => 'Daftarkan Venue'])

@section('content')
@php
    $revisionStatuses = ['revision', 'Perlu Revisi'];
    $rejectedStatuses = ['rejected', 'Ditolak'];
    $approvedStatuses = ['approved', 'Disetujui'];
    $draftStatuses = ['draft', 'Draft'];
    $pendingStatuses = ['pending', 'Menunggu'];

    $isVenueAdmin = ($user->role === 'venue_admin') || (session('admin_role') === 'venue_admin');
    $isAdminFlow = $isAdminFlow ?? ($isVenueAdmin || request()->routeIs('admin.*'));

    $isDraft = $activeApplication && in_array($activeApplication->status, $draftStatuses, true);
    $hasPendingApplication = $activeApplication && in_array($activeApplication->status, $pendingStatuses, true);
    $isRevision = $activeApplication && in_array($activeApplication->status, $revisionStatuses, true);

    if ($isVenueAdmin) {
        $canSubmit = !$hasPendingApplication;
        $isNewVenueBranch = !$isRevision && !$isDraft;
    } else {
        $canSubmit = !$application || in_array($application->status, array_merge($revisionStatuses, $rejectedStatuses, $draftStatuses), true);
        $isNewVenueBranch = false;
    }

    $showFormDefault = $isRevision || $isDraft || old('_show_form') || $errors->any();
    $existingDocuments = (($isRevision || $isDraft) && $activeApplication) ? $activeApplication->documents : collect();
    $hasIdentityDocument = $existingDocuments->contains('document_type', 'Identitas Pemohon');
    $hasOwnershipDocument = $existingDocuments->contains('document_type', 'Bukti Kepemilikan');
    $hasLeaseDocument = $existingDocuments->contains('document_type', 'Perjanjian Sewa');
    $hasAuthorizationDocument = $existingDocuments->contains('document_type', 'Surat Kuasa/Penunjukan');
    $hasExteriorPhoto = $existingDocuments->contains('document_type', 'Foto Tampak Depan');
    $hasInteriorPhoto = $existingDocuments->contains('document_type', 'Foto Bagian Dalam');

    $sourceApp = ($isRevision || $isDraft) ? $activeApplication : ($isNewVenueBranch ? null : $application);
    $companySource = ($isRevision || $isDraft) ? $activeApplication : ($latestApplication ?? $application);

    $selectedOwnership = old('ownership_type', $sourceApp->ownership_type ?? '');
    $selectedEntityType = old('entity_type', $sourceApp->entity_type ?? $companySource->entity_type ?? '');
    $selectedBusinessType = old('business_type', $sourceApp->business_type ?? $companySource->business_type ?? '');
    $selectedOperatingDays = old('operating_days', $sourceApp->operating_days ?? ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu']);
    if (!is_array($selectedOperatingDays)) $selectedOperatingDays = [];
    $openingTime = old('opening_time', $sourceApp?->opening_time ? substr((string)$sourceApp->opening_time,0,5) : '08:00');
    $closingTime = old('closing_time', $sourceApp?->closing_time ? substr((string)$sourceApp->closing_time,0,5) : '22:00');
    $is24Hours = (bool) old('is_24_hours', ($sourceApp?->operating_hours === '24 Jam') || ($openingTime === '00:00' && $closingTime === '00:00'));
    $facilityValues = old('facilities', $sourceApp->facilities ?? ['Parkir motor','Parkir mobil','Toilet','Musholla','Ruang ganti','Ruang tunggu','Lampu malam','WiFi','Kantin']);
    $sportsValues = old('sports', $sourceApp->sports ?? []);
    if (!is_array($facilityValues)) $facilityValues = [];
    if (!is_array($sportsValues)) $sportsValues = [];
    $selectedProvince = old('province', $sourceApp->province ?? $companySource->province ?? '');
    $selectedCity = old('city', $sourceApp->city ?? $companySource->city ?? '');
@endphp

<style>
@import url('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
.va-wrap{max-width:1060px;margin:0 auto;padding-bottom:48px}
.va-hero{background:linear-gradient(135deg,#0f5132 0%,#168653 55%,#1ea065 100%);border-radius:24px;padding:34px 34px 28px;color:#fff;position:relative;overflow:hidden;margin-bottom:22px}
.va-hero:after{content:'';position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.08)}
.va-hero h1{margin:0 0 10px;font-size:clamp(26px,4vw,38px);font-weight:800;letter-spacing:-.8px}
.va-hero p{margin:0;color:rgba(255,255,255,.92);max-width:720px;line-height:1.7}
.va-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.22);padding:8px 14px;border-radius:999px;font-size:12px;font-weight:700;margin-bottom:14px}
.va-benefits{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:22px 0}
.va-benefit{background:#fff;border:1px solid #e3ece6;border-radius:16px;padding:18px}
.va-benefit .ic{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:#eaf8f1;color:#168653;font-size:18px;margin-bottom:12px}
.va-benefit h4{margin:0 0 6px;font-size:14px;color:#16352e}
.va-benefit p{margin:0;font-size:12px;color:#64748b;line-height:1.6}
.va-cta-card{background:#fff;border:1px solid #dcece1;border-radius:20px;padding:24px;display:flex;align-items:center;justify-content:space-between;gap:16px;box-shadow:0 10px 28px rgba(13,81,55,.05)}
.va-cta-card h3{margin:0 0 6px;font-size:20px;color:#16352e}.va-cta-card p{margin:0;color:#64748b;font-size:13px}
.va-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 20px;border-radius:12px;border:0;font:inherit;font-weight:800;cursor:pointer;text-decoration:none}
.va-btn-primary{background:#168653;color:#fff}.va-btn-primary:hover{background:#116d43}
.va-btn-ghost{background:#eef4ef;color:#2f5740}.va-btn-ghost:hover{background:#e3ece6}
.va-btn-danger{background:#fee2e2;color:#b91c1c}

/* wizard */
.va-wizard{display:none}.va-wizard.show{display:block}
.va-steps{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:18px}
.va-step{background:#fff;border:1px solid #dce5df;border-radius:14px;padding:12px;text-align:left;cursor:pointer;transition:.2s}
.va-step .num{width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:#eef4ef;color:#4b6658;font-size:12px;font-weight:800;margin-bottom:8px}
.va-step .lbl{font-size:12px;font-weight:700;color:#4b6658;line-height:1.3}
.va-step.active{border-color:#168653;background:#f2fbf6}.va-step.active .num{background:#168653;color:#fff}.va-step.active .lbl{color:#14533b}
.va-step.done .num{background:#dcfce7;color:#166534}
.va-panel{display:none}.va-panel.active{display:block}
.va-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:22px;margin-bottom:18px}
.va-section-title{font-size:18px;font-weight:800;margin:0 0 6px;color:#16352e}
.va-section-sub{margin:0 0 18px;color:#64748b;font-size:13px}
.va-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
.va-field{display:flex;flex-direction:column;gap:7px}
.va-field.full{grid-column:1/-1}
.va-field label{font-size:13px;font-weight:700;color:#334155}
.va-field input,.va-field textarea,.va-field select{width:100%;border:1px solid #d5dee7;border-radius:10px;padding:11px 12px;background:#fff;color:#1e293b;font:inherit}
.va-field input:focus,.va-field textarea:focus,.va-field select:focus{outline:none;border-color:#168653;box-shadow:0 0 0 3px rgba(22,134,83,.12)}
.va-field input[type=file]{padding:9px;background:#f8fafc}
.va-field small{font-size:11px;color:#64748b;line-height:1.5}
.va-sports{display:flex;gap:13px;flex-wrap:wrap}
.va-sports label{font-weight:500;display:flex;align-items:center;gap:6px;font-size:13px;color:#334155}
.va-choices{display:flex;flex-wrap:wrap;gap:8px}
.va-choice{position:relative;display:inline-flex;align-items:center;cursor:pointer;margin:0}
.va-choice input{position:absolute;opacity:0;width:1px;height:1px;pointer-events:none}
.va-choice span{display:inline-flex;align-items:center;gap:6px;padding:8px 13px;border:1px solid #d5e4db;border-radius:999px;background:#f8fbf9;color:#3d5c4b;font-size:12px;font-weight:700;line-height:1.2;transition:background .18s ease,border-color .18s ease,color .18s ease,box-shadow .18s ease}
.va-choice span:hover{border-color:#9dc9b1;color:#146b43}
.va-choice input:checked + span{background:#168653;border-color:#168653;color:#fff;box-shadow:0 4px 12px rgba(22,134,83,.18)}
.va-choice input:focus-visible + span{outline:2px solid #168653;outline-offset:2px}
.va-add-row{display:flex;align-items:stretch;gap:10px;margin-top:12px;flex-wrap:wrap}
.va-add-field{position:relative;flex:1 1 240px;display:flex;align-items:center;min-width:0}
.va-add-field > i{position:absolute;left:14px;color:#168653;font-size:13px;pointer-events:none;z-index:1}
.va-add-field input{width:100%;height:46px;border:1px solid #d5dee7;border-radius:11px;padding:0 14px 0 38px;background:#fff;color:#1e293b;font:inherit;font-size:14px;outline:none;transition:border-color .18s ease,box-shadow .18s ease}
.va-add-field input::placeholder{color:#9aa8a0}
.va-add-field input:focus{border-color:#168653;box-shadow:0 0 0 3px rgba(22,134,83,.12)}
.va-add-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:46px;padding:0 18px;border:0;border-radius:11px;background:#168653;color:#fff;font:inherit;font-size:13px;font-weight:800;white-space:nowrap;cursor:pointer;flex:0 0 auto;transition:background .18s ease,box-shadow .18s ease}
.va-add-btn:hover{background:#116d43;box-shadow:0 6px 16px rgba(17,109,67,.2)}
.va-map-search{display:flex;align-items:stretch;gap:10px;flex-wrap:wrap}
.va-map-search .va-add-field{flex:1 1 280px}
.va-map-tools{display:flex;align-items:stretch;gap:9px;flex-wrap:wrap;margin-top:10px}
.va-btn-soft{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:42px;padding:0 14px;border:1px solid #d6ebdd;border-radius:11px;background:#eef8f1;color:#17623c;font:inherit;font-size:12px;font-weight:800;cursor:pointer;white-space:nowrap;transition:background .18s ease,border-color .18s ease}
.va-btn-soft:hover{background:#e3f4e9;border-color:#b9dcc6}
.va-btn-accent{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:42px;padding:0 14px;border:1px solid #168653;border-radius:11px;background:#fff;color:#0f7a4a;font:inherit;font-size:12px;font-weight:800;cursor:pointer;white-space:nowrap;transition:background .18s ease,border-color .18s ease,color .18s ease}
.va-btn-accent:hover{background:#168653;border-color:#168653;color:#fff}
.va-btn-accent:disabled{opacity:.7;cursor:wait}
.va-btn-reset{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:42px;padding:0 14px;border:1px solid #dbe5de;border-radius:11px;background:#fff;color:#4b6658;font:inherit;font-size:12px;font-weight:800;cursor:pointer;white-space:nowrap;transition:background .18s ease,border-color .18s ease}
.va-btn-reset:hover{background:#f4f8f5;border-color:#b9cfc1}
@media(max-width:560px){.va-add-row,.va-map-search{flex-direction:column}.va-add-btn,.va-map-search .va-add-btn{width:100%}.va-map-tools{display:grid;grid-template-columns:1fr}.va-map-tools button{width:100%}}
.va-alert{padding:15px;border-radius:12px;background:#f0fdf4;border:1px solid #bbf7d0;margin-bottom:18px}
.va-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:13px;border-radius:10px;margin-bottom:16px}
.va-status{display:inline-block;padding:6px 10px;border-radius:999px;background:#fff7df;color:#8a5b00;font-size:12px;font-weight:800}
.va-facility-list{display:flex;flex-direction:column;gap:10px;margin-top:12px}
.va-facility-row{display:flex;align-items:center;gap:10px}
.va-facility-row input{flex:1;min-width:0}
.va-remove-facility{border:none;background:#fee2e2;color:#dc2626;padding:11px 14px;border-radius:10px;cursor:pointer}
.va-add-facility{margin-top:12px;padding:10px 15px;border:1px dashed #16352e;border-radius:10px;background:#f0fdf4;color:#16352e;font-weight:700;cursor:pointer}
.va-nav{display:flex;gap:10px;justify-content:space-between;align-items:center;margin-top:20px;flex-wrap:wrap}
.va-nav-right{display:flex;gap:10px;flex-wrap:wrap}
.va-scan-preview{display:flex;flex-wrap:wrap;gap:12px;margin-top:10px}
.va-scan-item{width:130px;padding:9px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;overflow:hidden;font-size:12px}
.va-scan-item img{width:100%;height:90px;object-fit:cover;border-radius:7px;margin-bottom:7px}
.va-scan-item .va-file-icon{height:90px;display:flex;align-items:center;justify-content:center;font-size:35px;color:#dc2626}
.va-scan-name{overflow-wrap:anywhere;font-weight:600}
.va-check-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.va-check{display:flex;gap:8px;align-items:flex-start;padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;color:#334155}
@media(max-width:900px){.va-benefits{grid-template-columns:repeat(2,minmax(0,1fr))}.va-steps{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:640px){.va-benefits,.va-grid,.va-check-grid{grid-template-columns:1fr}.va-steps{grid-template-columns:repeat(2,minmax(0,1fr))}.va-cta-card{flex-direction:column;align-items:stretch}.va-nav,.va-nav-right{flex-direction:column}.va-btn{width:100%}}
</style>

<div class="va-wrap">
    <div class="va-hero">
        <div class="va-badge"><i class="fa-solid fa-store"></i> Program Sukses Mitra Venue ArenaSports</div>
        @if($isAdminFlow)
            <h2>Mulai Buka Venue Anda Sekarang</h2>
        @else
            <h1>Mulai Buka Venue Anda Sekarang</h1>
        @endif
        <p>Daftarkan venue olahraga Anda di ArenaSports. Nikmati keuntungan program mitra baru: gratis pendaftaran, jangkauan pelanggan lebih luas, manajemen booking otomatis, dan pembayaran yang aman.</p>
    </div>

    @if(session('success')) <div class="va-alert">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="va-error">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="va-error" style="margin-bottom:18px">
            <strong>Periksa kembali input Anda:</strong>
            <ul style="margin:8px 0 0;padding-left:18px">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- STATUS CARDS --}}
    @if($hasPendingApplication)
        <div class="va-card" style="border-color:#fde68a;background:#fffbeb">
            <h3 class="va-section-title"><i class="fa-solid fa-clock" style="color:#d97706"></i> Pengajuan Sedang Diverifikasi</h3>
            <p class="va-section-sub" style="margin-bottom:0">Pengajuan venue Anda sedang menunggu pemeriksaan Superadmin. Anda akan mendapat notifikasi setelah ada keputusan.</p>
        </div>
    @elseif($isDraft)
        <div class="va-card" style="border-color:#bfdbfe;background:#eff6ff">
            <h3 class="va-section-title"><i class="fa-solid fa-file-pen" style="color:#2563eb"></i> Draft Tersimpan</h3>
            <p class="va-section-sub" style="margin-bottom:0">Anda memiliki draft pengajuan yang belum dikirim. Lanjutkan pengisian formulir di bawah ini.</p>
        </div>
    @elseif($application && in_array($application->status, $approvedStatuses, true) && !$isVenueAdmin)
        <div class="va-card" style="border-color:#bbf7d0;background:#f0fdf4">
            <h3 class="va-section-title"><i class="fa-solid fa-circle-check" style="color:#16a34a"></i> Pengajuan Disetujui</h3>
            <p class="va-section-sub" style="margin-bottom:0">Selamat! Pengajuan venue Anda telah disetujui. Anda sekarang dapat mengelola venue dari dashboard admin.</p>
        </div>
    @elseif($application && in_array($application->status, $rejectedStatuses, true))
        <div class="va-card" style="border-color:#fecaca;background:#fef2f2">
            <h3 class="va-section-title"><i class="fa-solid fa-circle-xmark" style="color:#dc2626"></i> Pengajuan Ditolak</h3>
            <p class="va-section-sub">Catatan: {{ $application->admin_note ?? 'Tidak ada catatan.' }}</p>
        </div>
    @endif

    {{-- LANDING / CTA --}}
    <div id="vaLanding" style="{{ $showFormDefault || $hasPendingApplication ? 'display:none' : '' }}">
        <div class="va-benefits">
            <div class="va-benefit"><div class="ic"><i class="fa-solid fa-rocket"></i></div><h4>Gratis Buka Venue</h4><p>Pendaftaran mitra venue gratis tanpa biaya awal. Mulai terima booking lebih cepat.</p></div>
            <div class="va-benefit"><div class="ic"><i class="fa-solid fa-users"></i></div><h4>Jangkauan Pelanggan</h4><p>Venue Anda ditemukan oleh pengguna ArenaSports yang aktif mencari lapangan.</p></div>
            <div class="va-benefit"><div class="ic"><i class="fa-solid fa-calendar-check"></i></div><h4>Manajemen Booking</h4><p>Kelola jadwal, booking, open match, dan laporan dari satu dashboard.</p></div>
            <div class="va-benefit"><div class="ic"><i class="fa-solid fa-shield-halved"></i></div><h4>Pembayaran Aman</h4><p>Dukungan pembayaran Midtrans dan tunai dengan pencatatan transaksi yang rapi.</p></div>
        </div>
        <div class="va-cta-card">
            <div>
                <h3>Siap jadi Mitra ArenaSports?</h3>
                <p>Lengkapi data usaha, venue, dan dokumen pendukung. Proses verifikasi dilakukan oleh Superadmin.</p>
            </div>
            @if($canSubmit)
                <button type="button" class="va-btn va-btn-primary" id="vaStartBtn"><i class="fa-solid fa-store"></i> Daftar sebagai Admin Venue</button>
            @else
                <span class="va-status">Menunggu verifikasi</span>
            @endif
        </div>
    </div>

    {{-- WIZARD FORM --}}
    @if($canSubmit)
    <div class="va-wizard {{ $showFormDefault ? 'show' : '' }}" id="vaWizard">
        <div class="va-steps" id="vaSteps">
            <div class="va-step active" data-step="1"><div class="num">1</div><div class="lbl">Identitas Pemohon</div></div>
            <div class="va-step" data-step="2"><div class="num">2</div><div class="lbl">Data Usaha</div></div>
            <div class="va-step" data-step="3"><div class="num">3</div><div class="lbl">Info Venue</div></div>
            <div class="va-step" data-step="4"><div class="num">4</div><div class="lbl">Dokumen</div></div>
            <div class="va-step" data-step="5"><div class="num">5</div><div class="lbl">Konfirmasi</div></div>
        </div>

        <form method="POST" action="{{ $isAdminFlow ? route('admin.venue-register.store') : route('user.venue-application.store') }}" enctype="multipart/form-data" id="vaForm">
            @csrf
            <input type="hidden" name="save_draft" id="saveDraftInput" value="0">
            <input type="hidden" name="_show_form" value="1">
            <div style="margin-bottom:14px;font-size:12px;color:#64748b"><span style="color:#dc2626">*</span> Wajib diisi</div>

            {{-- STEP 1 --}}
            <div class="va-panel active" data-panel="1">
                <div class="va-card">
                    <h3 class="va-section-title">Identitas Pemohon</h3>
                    <p class="va-section-sub">Isi data diri pemohon yang bertanggung jawab atas pengajuan venue.</p>
                    <div class="va-grid">
                        <div class="va-field"><label>Nama Lengkap</label><input type="text" value="{{ $user->name }}" disabled><small>Nama diambil dari akun Anda.</small></div>
                        <div class="va-field"><label>Email</label><input type="email" value="{{ $user->email }}" disabled></div>
                        <div class="va-field"><label>No. Telepon Pemohon <span style="color:#dc2626">*</span></label><input type="text" name="applicant_phone" value="{{ old('applicant_phone', $sourceApp->applicant_phone ?? $user->phone ?? '') }}" placeholder="08xxxxxxxxxx" required></div>
                        <div class="va-field"><label>No. Identitas (KTP/NIK) <small style="font-weight:400;color:#94a3b8">(Opsional)</small></label><input type="text" name="identity_number" value="{{ old('identity_number', $sourceApp->identity_number ?? '') }}" placeholder="Nomor KTP/NIK"></div>
                        <div class="va-field"><label>Hubungan dengan Usaha <span style="color:#dc2626">*</span></label>
                            <select name="applicant_relationship" id="applicant-relationship" required>
                                <option value="">Pilih hubungan</option>
                                <option value="owner" @selected(old('applicant_relationship', $sourceApp->applicant_relationship ?? '') === 'owner')>Pemilik Usaha</option>
                                <option value="manager" @selected(old('applicant_relationship', $sourceApp->applicant_relationship ?? '') === 'manager')>Pengelola</option>
                                <option value="representative" @selected(old('applicant_relationship', $sourceApp->applicant_relationship ?? '') === 'representative')>Perwakilan Resmi</option>
                            </select>
                        </div>
                        <div class="va-field"><label>Alamat Pemilik/Pemohon <span style="color:#dc2626">*</span></label><input type="text" name="owner_address" value="{{ old('owner_address', $sourceApp->owner_address ?? '') }}" placeholder="Alamat lengkap pemohon" required></div>
                    </div>
                </div>
            </div>

            {{-- STEP 2 --}}
            <div class="va-panel" data-panel="2">
                <div class="va-card">
                    <h3 class="va-section-title">Data Usaha</h3>
                    <p class="va-section-sub">Informasi badan usaha atau usaha perorangan yang mengelola venue.</p>
                    <div class="va-grid">
                        <div class="va-field"><label>Jenis Usaha <span style="color:#dc2626">*</span></label>
                            <select name="entity_type" id="entity-type" required>
                                <option value="">Pilih jenis usaha</option>
                                <option value="Perorangan" @selected($selectedEntityType === 'Perorangan')>Perorangan</option>
                                <option value="Badan Usaha" @selected($selectedEntityType === 'Badan Usaha')>Badan Usaha</option>
                            </select>
                        </div>
                        <div class="va-field js-company-field"><label>Jenis Badan Usaha <span style="color:#dc2626">*</span></label>
                            <select name="business_type">
                                <option value="">Pilih jenis badan usaha</option>
                                @foreach(['PT','CV','UD','Firma','Koperasi','Yayasan','Lainnya'] as $bt)
                                    <option value="{{ $bt }}" @selected($selectedBusinessType === $bt)>{{ $bt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="va-field js-company-field"><label>Nama Perusahaan / Usaha <span style="color:#dc2626">*</span></label><input type="text" name="company_name" value="{{ old('company_name', $sourceApp->company_name ?? $companySource->company_name ?? '') }}" placeholder="Nama perusahaan"></div>
                        <div class="va-field js-company-field"><label>NIB / Izin Usaha <small style="font-weight:400;color:#94a3b8">(Opsional)</small></label><input type="text" name="nib" value="{{ old('nib', $sourceApp->nib ?? '') }}" placeholder="Nomor NIB"></div>
                        <div class="va-field js-company-field"><label>Telepon Perusahaan <span style="color:#dc2626">*</span></label><input type="text" name="company_phone" value="{{ old('company_phone', $sourceApp->company_phone ?? '') }}" placeholder="Telepon perusahaan"></div>
                        <div class="va-field js-company-field full"><label>Alamat Perusahaan <span style="color:#dc2626">*</span></label><textarea name="company_address" rows="2" placeholder="Alamat perusahaan">{{ old('company_address', $sourceApp->company_address ?? '') }}</textarea></div>
                        <div class="va-field js-company-field full"><label>Deskripsi Usaha <small style="font-weight:400;color:#94a3b8">(Opsional)</small></label><textarea name="company_description" rows="2" placeholder="Deskripsi singkat usaha">{{ old('company_description', $sourceApp->company_description ?? '') }}</textarea></div>
                    </div>
                </div>
            </div>

            {{-- STEP 3 --}}
            <div class="va-panel" data-panel="3">
                <div class="va-card">
                    <h3 class="va-section-title">Informasi Venue</h3>
                    <p class="va-section-sub">Detail venue yang akan didaftarkan di ArenaSports.</p>
                    <div class="va-grid">
                        <div class="va-field full"><label>Nama Venue <span style="color:#dc2626">*</span></label><input type="text" name="venue_name" value="{{ old('venue_name', $sourceApp->venue_name ?? '') }}" placeholder="Contoh: Arena Futsal Jaya" required></div>
                        <div class="va-field"><label>Provinsi <span style="color:#dc2626">*</span></label>
                            <select name="province" id="provinceSelect" data-selected="{{ $selectedProvince }}" required><option value="">Pilih provinsi</option></select>
                        </div>
                        <div class="va-field"><label>Kota / Kabupaten <span style="color:#dc2626">*</span></label>
                            <select name="city" id="citySelect" data-selected="{{ $selectedCity }}" required><option value="">Pilih provinsi dulu</option></select>
                        </div>
                        <div class="va-field full"><label>Alamat Lengkap Venue <span style="color:#dc2626">*</span></label><textarea name="address" rows="2" placeholder="Alamat lengkap venue" required>{{ old('address', $sourceApp->address ?? '') }}</textarea></div>
                        <div class="va-field"><label>No. Telepon Venue <span style="color:#dc2626">*</span></label><input type="text" name="contact_phone" value="{{ old('contact_phone', $sourceApp->contact_phone ?? '') }}" placeholder="08xxxxxxxxxx" required></div>
                        <div class="va-field"><label>Link Google Maps <small style="font-weight:400;color:#94a3b8">(Opsional jika isi koordinat)</small></label><input type="url" name="google_maps_url" value="{{ old('google_maps_url', $sourceApp->google_maps_url ?? '') }}" placeholder="https://maps.google.com/..."></div>
                        <div class="va-field full"><label>Peta Lokasi Venue <span style="color:#dc2626">*</span></label>
                            <div class="va-field" style="margin-bottom:8px;position:relative">
                                <div class="va-map-search">
                                    <div class="va-add-field">
                                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                        <input type="text" id="venueAddressSearch" placeholder="Cari nama venue, jalan, desa, kecamatan, atau alamat lengkap...">
                                    </div>
                                    <button type="button" id="btnSearchVenueMap" class="va-add-btn"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Cari Lokasi</button>
                                </div>
                                <div id="venueSearchResults" style="position:absolute;z-index:1000;background:#fff;border:1px solid #d5dee7;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.12);max-height:260px;overflow-y:auto;display:none;width:calc(100% - 2px);margin-top:6px"></div>
                                <small style="color:#64748b;display:block;margin-top:8px"><i class="fa-solid fa-circle-info" style="color:#0f7a4a"></i> Pencarian memakai lebih dari satu layanan peta. Provinsi dan kota membantu mempersempit hasil, tetapi tidak wajib untuk mencari. Jika tidak ditemukan, klik peta atau geser marker.</small>
                                <div id="venueMapStatus" style="margin-top:6px;font-size:12px;color:#64748b;min-height:18px"></div>
                            </div>
                            <div id="venueMap" style="height:300px;border:1px solid #d5dee7;border-radius:10px;margin-bottom:8px"></div>
                            <div class="va-map-tools">
                                <button type="button" id="btnUseMyLocation" class="va-btn-accent"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Lokasi Saya</button>
                                <button type="button" id="btnCenterCity" class="va-btn-soft"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Pusatkan ke Kota/Provinsi</button>
                                <button type="button" id="btnResetVenueMap" class="va-btn-reset"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Reset</button>
                                <small style="color:#64748b;flex:1;text-align:right;align-self:center">Klik pada peta atau seret penanda untuk menentukan titik lokasi</small>
                            </div>
                        </div>
                        <div class="va-field"><label>Latitude <small style="font-weight:400;color:#94a3b8">(Otomatis dari peta)</small></label><input type="text" name="latitude" id="inputLatitude" value="{{ old('latitude', $sourceApp->latitude ?? '') }}" placeholder="-6.200000"></div>
                        <div class="va-field"><label>Longitude <small style="font-weight:400;color:#94a3b8">(Otomatis dari peta)</small></label><input type="text" name="longitude" id="inputLongitude" value="{{ old('longitude', $sourceApp->longitude ?? '') }}" placeholder="106.816666"></div>
                        <div class="va-field full">
                            <label class="va-check" style="width:max-content;background:#f0fdf4;border-color:#bbf7d0;color:#166534">
                                <input type="checkbox" name="is_24_hours" id="vaIs24Hours" value="1" @checked($is24Hours)>
                                <span><i class="fa-regular fa-clock"></i> Venue Buka 24 Jam</span>
                            </label>
                        </div>
                        <div class="va-field" id="vaOpeningTimeWrap"><label>Jam Buka <span style="color:#dc2626">*</span></label><input type="time" name="opening_time" id="vaOpeningTime" value="{{ $openingTime }}" @if(!$is24Hours) required @endif @disabled($is24Hours)></div>
                        <div class="va-field" id="vaClosingTimeWrap"><label>Jam Tutup <span style="color:#dc2626">*</span></label><input type="time" name="closing_time" id="vaClosingTime" value="{{ $closingTime }}" @if(!$is24Hours) required @endif @disabled($is24Hours)></div>
                        <div class="va-field full"><label>Hari Operasional <span style="color:#dc2626">*</span></label>
                            <div class="va-check-grid">
                                @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)
                                    <label class="va-check"><input type="checkbox" name="operating_days[]" value="{{ $day }}" @checked(in_array($day, $selectedOperatingDays, true))> {{ $day }}</label>
                                @endforeach
                            </div>
                        </div>
                        <div class="va-field full"><label>Cabang Olahraga <span style="color:#dc2626">*</span></label>
                            @php
                                $defaultSports = ['Futsal','Badminton'];
                                $customSports = collect($sportsValues)->filter(fn($s) => !in_array($s, $defaultSports, true))->values();
                            @endphp
                            <div class="va-choices" id="sports-list">
                                @foreach($defaultSports as $sport)
                                    <label class="va-choice"><input type="checkbox" name="sports[]" value="{{ $sport }}" @checked(in_array($sport, $sportsValues, true))><span>{{ $sport }}</span></label>
                                @endforeach
                                @foreach($customSports as $sport)
                                    <label class="va-choice custom-sport-item"><input type="checkbox" name="sports[]" value="{{ $sport }}" checked><span>{{ $sport }}</span></label>
                                @endforeach
                            </div>
                            <div class="va-add-row">
                                <div class="va-add-field">
                                    <i class="fa-solid fa-medal" aria-hidden="true"></i>
                                    <input type="text" id="customSportInput" placeholder="Tambah cabang olahraga lain..." maxlength="50">
                                </div>
                                <button type="button" id="addSportBtn" class="va-add-btn"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Cabang</button>
                            </div>
                            <small style="color:#6b7c75;display:block;margin-top:8px"><i class="fa-solid fa-circle-info" style="color:#0f7a4a"></i> Default: Futsal & Badminton. Anda bisa menambah cabang lain jika tersedia.</small>
                        </div>
                        <div class="va-field full"><label>Deskripsi Venue <span style="color:#dc2626">*</span></label><textarea name="description" rows="3" placeholder="Ceritakan keunggulan venue Anda" required>{{ old('description', $sourceApp->description ?? '') }}</textarea></div>
                        <div class="va-field"><label>Status Kepemilikan Tempat <span style="color:#dc2626">*</span></label>
                            <select name="ownership_type" id="ownership-type" required>
                                <option value="">Pilih status</option>
                                <option value="Milik Sendiri" @selected($selectedOwnership === 'Milik Sendiri')>Milik Sendiri</option>
                                <option value="Sewa" @selected($selectedOwnership === 'Sewa')>Sewa</option>
                            </select>
                        </div>
                        <div class="va-field full"><label>Fasilitas <span style="color:#dc2626">*</span></label>
                            @php
                                $defaultFacilities = ['Parkir motor','Parkir mobil','Toilet','Musholla','Ruang ganti','Ruang tunggu','Tribun','Lampu malam','WiFi','Kantin','Penyewaan perlengkapan'];
                                $customFacilities = collect($facilityValues)->filter(fn($f) => !in_array($f, $defaultFacilities, true))->values();
                            @endphp
                            <div class="va-choices" id="facility-list">
                                @foreach($defaultFacilities as $fac)
                                    <label class="va-choice"><input type="checkbox" name="facilities[]" value="{{ $fac }}" @checked(in_array($fac, $facilityValues, true))><span>{{ $fac }}</span></label>
                                @endforeach
                                @foreach($customFacilities as $fac)
                                    <label class="va-choice custom-facility-item"><input type="checkbox" name="facilities[]" value="{{ $fac }}" checked><span>{{ $fac }}</span></label>
                                @endforeach
                            </div>
                            <div class="va-add-row">
                                <div class="va-add-field">
                                    <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                    <input type="text" id="customFacilityInput" placeholder="Tambah fasilitas lain..." maxlength="80">
                                </div>
                                <button type="button" id="add-facility" class="va-add-btn"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Fasilitas</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 4 --}}
            <div class="va-panel" data-panel="4">
                <div class="va-card">
                    <h3 class="va-section-title">Dokumen & Foto</h3>
                    <p class="va-section-sub">Unggah dokumen pendukung. File PDF/JPG/PNG, maksimal 5MB per file. Foto venue bisa beberapa file.</p>
                    <div class="va-grid">
                        <div class="va-field"><label>Dokumen Identitas Pemohon @if(!$hasIdentityDocument)<span style="color:#dc2626">*</span>@endif</label>
                            <input type="file" name="identity_document" class="js-scan-input" accept=".pdf,.jpg,.jpeg,.png" {{ $hasIdentityDocument ? '' : '' }}>
                            <small>{{ $hasIdentityDocument ? 'Dokumen identitas sudah tersimpan. Unggah baru hanya jika ingin mengganti.' : 'KTP/Paspor/SIM pemilik atau penanggung jawab.' }}</small>
                        </div>
                        <div class="va-field" id="ownership-field"><label>Bukti Kepemilikan <span id="ownership-required" style="color:#dc2626">*</span></label>
                            <input type="file" name="ownership_document" id="ownership-document" class="js-scan-input" accept=".pdf,.jpg,.jpeg,.png" data-has-existing="{{ $hasOwnershipDocument ? '1' : '0' }}">
                            <small id="ownership-help">Wajib jika venue milik sendiri.</small>
                        </div>
                        <div class="va-field" id="lease-field"><label>Perjanjian Sewa <span id="lease-required" style="color:#dc2626">*</span></label>
                            <input type="file" name="lease_document" id="lease-document" class="js-scan-input" accept=".pdf,.jpg,.jpeg,.png" data-has-existing="{{ $hasLeaseDocument ? '1' : '0' }}">
                            <small id="lease-help">Wajib jika venue sewa.</small>
                        </div>
                        <div class="va-field" id="authorization-field"><label>Surat Kuasa / Penunjukan <span id="authorization-required" style="color:#dc2626">*</span></label>
                            <input type="file" name="authorization_document" id="authorization-document" class="js-scan-input" accept=".pdf,.jpg,.jpeg,.png" data-has-existing="{{ $hasAuthorizationDocument ? '1' : '0' }}">
                            <small id="authorization-help">Wajib jika pemohon pengelola/perwakilan.</small>
                        </div>
                        <div class="va-field"><label>NIB / Izin Usaha <small style="font-weight:400;color:#94a3b8">(Opsional)</small></label>
                            <input type="file" name="business_license" class="js-scan-input" accept=".pdf,.jpg,.jpeg,.png">
                            <small>Unggah jika memiliki NIB atau izin usaha.</small>
                        </div>
                        <div class="va-field"><label>Foto Tampak Depan Venue @if(!$hasExteriorPhoto)<span style="color:#dc2626">*</span>@endif</label>
                            <input type="file" name="venue_exterior_photo[]" class="js-scan-input" accept=".jpg,.jpeg,.png" multiple data-has-existing="{{ $hasExteriorPhoto ? '1' : '0' }}">
                            <small>{{ $hasExteriorPhoto ? 'Foto sudah tersimpan. Unggah baru untuk menambah/mengganti.' : 'Minimal 1 foto tampak depan venue.' }}</small>
                        </div>
                        <div class="va-field"><label>Foto Bagian Dalam Venue @if(!$hasInteriorPhoto)<span style="color:#dc2626">*</span>@endif</label>
                            <input type="file" name="venue_interior_photo[]" class="js-scan-input" accept=".jpg,.jpeg,.png" multiple data-has-existing="{{ $hasInteriorPhoto ? '1' : '0' }}">
                            <small>{{ $hasInteriorPhoto ? 'Foto sudah tersimpan. Unggah baru untuk menambah/mengganti.' : 'Minimal 1 foto bagian dalam/fasilitas venue.' }}</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 5 --}}
            <div class="va-panel" data-panel="5">
                <div class="va-card">
                    <h3 class="va-section-title">Konfirmasi & Kirim</h3>
                    <p class="va-section-sub">Periksa kembali data Anda sebelum mengirim pengajuan ke Superadmin.</p>
                    <div class="va-alert" style="background:#f8fafc;border-color:#e2e8f0;color:#334155">
                        <strong>Ringkasan:</strong>
                        <div id="vaSummary" style="margin-top:10px;font-size:13px;line-height:1.8;color:#475569"></div>
                    </div>
                    <label class="va-check" style="margin-top:14px;background:#fff">
                        <input type="checkbox" name="accepted_terms" value="1" {{ old('accepted_terms') ? 'checked' : '' }} required>
                        <span>Saya menyatakan bahwa data yang diisi benar dan saya bertanggung jawab atas pengajuan venue ini.</span>
                    </label>
                </div>
            </div>

            <div class="va-nav">
                <button type="button" class="va-btn va-btn-ghost" id="vaPrev" style="visibility:hidden"><i class="fa-solid fa-arrow-left"></i> Sebelumnya</button>
                <div class="va-nav-right">
                    <button type="submit" class="va-btn va-btn-ghost" id="vaDraftBtn"><i class="fa-solid fa-floppy-disk"></i> Simpan Draft</button>
                    <button type="button" class="va-btn va-btn-primary" id="vaNext">Selanjutnya <i class="fa-solid fa-arrow-right"></i></button>
                    <button type="submit" class="va-btn va-btn-primary" id="vaSubmitBtn" style="display:none"><i class="fa-solid fa-paper-plane"></i> Kirim Pengajuan</button>
                </div>
            </div>
        </form>
    </div>
    @endif
</div>

<script src="{{ asset('js/id-regions.js') }}"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
function vaInit() {
    const landing = document.getElementById('vaLanding');
    const wizard = document.getElementById('vaWizard');
    const startBtn = document.getElementById('vaStartBtn');
    const form = document.getElementById('vaForm');
    if (startBtn) startBtn.addEventListener('click', () => { landing.style.display='none'; wizard.classList.add('show'); window.scrollTo({top:wizard.offsetTop-100,behavior:'smooth'}); });

    // Wizard
    const panels = Array.from(document.querySelectorAll('.va-panel'));
    const steps = Array.from(document.querySelectorAll('.va-step'));
    const prev = document.getElementById('vaPrev');
    const next = document.getElementById('vaNext');
    const submitBtn = document.getElementById('vaSubmitBtn');
    const draftBtn = document.getElementById('vaDraftBtn');
    const draftInput = document.getElementById('saveDraftInput');
    let current = 1;
    let venueMapInstance = null;
    function showStep(n) {
        current = n;
        panels.forEach(p => p.classList.toggle('active', Number(p.dataset.panel) === n));
        steps.forEach(s => { const sn = Number(s.dataset.step); s.classList.toggle('active', sn===n); s.classList.toggle('done', sn<n); });
        prev.style.visibility = n === 1 ? 'hidden' : 'visible';
        next.style.display = n === 5 ? 'none' : '';
        submitBtn.style.display = n === 5 ? '' : 'none';
        if (n === 5) buildSummary();
        if (n === 3 && venueMapInstance) {
            setTimeout(() => venueMapInstance.invalidateSize(), 50);
        }
        window.scrollTo({top: wizard.offsetTop - 100, behavior:'smooth'});
    }
    function validateStep(n) {
        const panel = panels.find(p => Number(p.dataset.panel) === n);
        if (!panel) return true;
        const fields = panel.querySelectorAll('input,select,textarea');
        for (const f of fields) {
            if (f.disabled) continue;
            if (!f.checkValidity()) { f.reportValidity(); return false; }
        }
        return true;
    }
    if (prev) prev.addEventListener('click', () => { if (current > 1) showStep(current-1); });
    if (next) next.addEventListener('click', () => { if (validateStep(current)) showStep(current+1); });
    steps.forEach(s => s.addEventListener('click', () => { const target = Number(s.dataset.step); if (target < current) showStep(target); else if (target === current+1 && validateStep(current)) showStep(target); }));
    if (draftBtn) draftBtn.addEventListener('click', function() { draftInput.value = '1'; form.noValidate = true; form.querySelectorAll('[required]').forEach(f=>{ f.dataset.wasRequired='1'; f.required=false; }); });
    if (form) form.addEventListener('submit', function(e){
        if (draftInput.value !== '1' && !validateStep(current)) {
            e.preventDefault();
            return;
        }

        // Stay below both the PHP and Nginx request limits so PHP does not
        // discard the POST body (including the CSRF token).
        const maxTotalUpload = 200 * 1024 * 1024;
        const maxFileCount = 30;
        const fileInputs = form.querySelectorAll('input[type="file"]');
        let totalUpload = 0;
        let totalFiles = 0;
        fileInputs.forEach(input => {
            Array.from(input.files || []).forEach(file => {
                totalUpload += file.size;
                totalFiles++;
            });
        });

        if (totalFiles > maxFileCount) {
            e.preventDefault();
            alert(`Jumlah file yang dipilih ${totalFiles}. Maksimal ${maxFileCount} file per pengiriman.`);
            return;
        }

        if (totalUpload > maxTotalUpload) {
            e.preventDefault();
            const totalMb = (totalUpload / 1024 / 1024).toFixed(2);
            alert(`Total ukuran seluruh file adalah ${totalMb} MB. Maksimal 200 MB per pengiriman. Kurangi jumlah file atau kompres foto/dokumen, lalu coba kirim kembali.`);
        }
    });
    // reset draft flag on normal submit
    if (submitBtn) submitBtn.addEventListener('click', function(){ draftInput.value = '0'; form.noValidate = false; });

    // Province/city
    const provSel = document.getElementById('provinceSelect');
    const citySel = document.getElementById('citySelect');
    const regions = window.ID_REGIONS || {};
    function fillProvinces() {
        if (!provSel) return;
        const selected = provSel.dataset.selected || '';
        provSel.innerHTML = '<option value="">Pilih provinsi</option>';
        Object.keys(regions).forEach(p => {
            const opt = document.createElement('option'); opt.value = p; opt.textContent = p; if (p === selected) opt.selected = true; provSel.appendChild(opt);
        });
        fillCities(selected, citySel?.dataset.selected || '');
    }
    function fillCities(province, selectedCity) {
        if (!citySel) return;
        citySel.innerHTML = '<option value="">Pilih kota/kabupaten</option>';
        (regions[province] || []).forEach(c => {
            const opt = document.createElement('option'); opt.value = c; opt.textContent = c; if (c === selectedCity) opt.selected = true; citySel.appendChild(opt);
        });
    }
    if (provSel) { provSel.addEventListener('change', () => fillCities(provSel.value, '')); fillProvinces(); }

    // Entity type
    const entityType = document.getElementById('entity-type');
    function updateEntityFields() {
        const isCompany = entityType?.value === 'Badan Usaha';
        document.querySelectorAll('.js-company-field').forEach(field => {
            field.style.display = isCompany ? '' : 'none';
            field.querySelectorAll('input,textarea,select').forEach(i => { i.disabled = !isCompany; if(!isCompany && i.tagName !== 'SELECT') i.value = i.value; });
        });
    }
    if (entityType) { entityType.addEventListener('change', updateEntityFields); updateEntityFields(); }

    // Ownership
    const ownership = document.getElementById('ownership-type');
    function updateOwnershipFields() {
        const v = ownership?.value;
        const own = document.getElementById('ownership-document');
        const lease = document.getElementById('lease-document');
        const ownReq = document.getElementById('ownership-required');
        const leaseReq = document.getElementById('lease-required');
        const ownHelp = document.getElementById('ownership-help');
        const leaseHelp = document.getElementById('lease-help');
        if (own) { const need = v === 'Milik Sendiri'; own.disabled = !need; own.required = need && own.dataset.hasExisting !== '1'; if(ownReq) ownReq.style.display = need ? 'inline':'none'; if(ownHelp) ownHelp.textContent = need ? (own.dataset.hasExisting==='1'?'Dokumen sudah tersimpan. Unggah baru untuk mengganti.':'Wajib jika venue milik sendiri.') : 'Tidak diperlukan untuk venue sewa.'; }
        if (lease) { const need = v === 'Sewa'; lease.disabled = !need; lease.required = need && lease.dataset.hasExisting !== '1'; if(leaseReq) leaseReq.style.display = need ? 'inline':'none'; if(leaseHelp) leaseHelp.textContent = need ? (lease.dataset.hasExisting==='1'?'Dokumen sudah tersimpan. Unggah baru untuk mengganti.':'Wajib jika venue sewa.') : 'Tidak diperlukan untuk venue milik sendiri.'; }
    }
    if (ownership) { ownership.addEventListener('change', updateOwnershipFields); updateOwnershipFields(); }

    // Authorization
    const relationship = document.getElementById('applicant-relationship');
    function updateAuthorizationField() {
        const auth = document.getElementById('authorization-document');
        const req = document.getElementById('authorization-required');
        const help = document.getElementById('authorization-help');
        const needs = ['manager','representative'].includes(relationship?.value);
        if (auth) { auth.disabled = !needs; auth.required = needs && auth.dataset.hasExisting !== '1'; }
        if (req) req.style.display = needs ? 'inline' : 'none';
        if (help) help.textContent = needs ? (auth?.dataset.hasExisting==='1'?'Dokumen sudah tersimpan. Unggah baru untuk mengganti.':'Wajib untuk pengelola atau perwakilan usaha.') : 'Tidak diperlukan jika pemohon adalah pemilik usaha.';
    }
    if (relationship) { relationship.addEventListener('change', updateAuthorizationField); updateAuthorizationField(); }

    // Facilities
    const facilityList = document.getElementById('facility-list');
    window.removeFacility = function(btn) {
        if (!facilityList) return;
        const rows = facilityList.querySelectorAll('.va-facility-row');
        if (rows.length <= 1) return;
        btn.closest('.va-facility-row').remove();
    };
    // Tambah cabang olahraga custom
    document.getElementById('addSportBtn')?.addEventListener('click', function() {
        const input = document.getElementById('customSportInput');
        const list = document.getElementById('sports-list');
        if (!input || !list) return;
        const val = input.value.trim();
        if (!val) return;
        const exists = Array.from(list.querySelectorAll('input[name="sports[]"]')).some(i => i.value.toLowerCase() === val.toLowerCase());
        if (exists) { input.value=''; return; }
        const label = document.createElement('label');
        label.className = 'va-choice custom-sport-item';
        label.innerHTML = '<input type="checkbox" name="sports[]" value="'+val.replace(/"/g,'&quot;')+'" checked><span>'+val.replace(/</g,'&lt;').replace(/>/g,'&gt;')+'</span>';
        list.appendChild(label);
        input.value='';
    });
    document.getElementById('customSportInput')?.addEventListener('keydown', function(e){
        if(e.key==='Enter'){ e.preventDefault(); document.getElementById('addSportBtn')?.click(); }
    });

    const customFacilityInput = document.getElementById('customFacilityInput');
    function addFacilityChip() {
        if (!facilityList || !customFacilityInput) return;
        const val = customFacilityInput.value.trim();
        if (!val) return;
        const exists = Array.from(facilityList.querySelectorAll('input[name="facilities[]"]')).some(i => i.value.toLowerCase() === val.toLowerCase());
        if (exists) { customFacilityInput.value = ''; return; }
        const label = document.createElement('label');
        label.className = 'va-choice custom-facility-item';
        label.innerHTML = '<input type="checkbox" name="facilities[]" value="'+val.replace(/"/g,'&quot;')+'" checked><span>'+val.replace(/</g,'&lt;').replace(/>/g,'&gt;')+'</span>';
        facilityList.appendChild(label);
        customFacilityInput.value = '';
    }
    document.getElementById('add-facility')?.addEventListener('click', addFacilityChip);
    customFacilityInput?.addEventListener('keydown', function(e){
        if(e.key==='Enter'){ e.preventDefault(); addFacilityChip(); }
    });

    // File preview
    document.querySelectorAll('.js-scan-input').forEach(input => {
        const preview = document.createElement('div'); preview.className='va-scan-preview'; input.insertAdjacentElement('afterend', preview);
        input.addEventListener('change', function() {
            preview.innerHTML = '';
            Array.from(input.files || []).forEach(file => {
                const item = document.createElement('div'); item.className='va-scan-item';
                if (file.type.startsWith('image/')) { const img=document.createElement('img'); const url=URL.createObjectURL(file); img.src=url; img.onload=()=>URL.revokeObjectURL(url); item.appendChild(img); }
                else { const ic=document.createElement('div'); ic.className='va-file-icon'; ic.innerHTML='<i class="fa-solid fa-file-pdf"></i>'; item.appendChild(ic); }
                const name=document.createElement('div'); name.className='va-scan-name'; name.textContent=file.name;
                const size=document.createElement('small'); size.textContent=(file.size/1024/1024).toFixed(2)+' MB';
                item.append(name,size); preview.appendChild(item);
            });
        });
    });

    function val(name) { const el = form?.querySelector(`[name="${name}"]`); return el ? el.value : ''; }
    function checked(name) { return Array.from(form?.querySelectorAll(`[name="${name}"]:checked`)||[]).map(e=>e.value).join(', '); }
    function buildSummary() {
        const s = document.getElementById('vaSummary'); if(!s) return;
        s.innerHTML = `
            <div><strong>Pemohon:</strong> ${val('applicant_phone') || '-'} / ${val('applicant_relationship') || '-'}</div>
            <div><strong>Usaha:</strong> ${val('entity_type') || '-'} ${val('company_name') ? '- '+val('company_name'):''}</div>
            <div><strong>Venue:</strong> ${val('venue_name') || '-'}</div>
            <div><strong>Lokasi:</strong> ${val('address') || '-'}, ${val('city') || '-'}, ${val('province') || '-'}</div>
            <div><strong>Kontak Venue:</strong> ${val('contact_phone') || '-'}</div>
            <div><strong>Jam Operasional:</strong> ${document.getElementById('vaIs24Hours')?.checked ? '24 Jam' : ((val('opening_time') || '-') + ' - ' + (val('closing_time') || '-'))} (${checked('operating_days[]') || '-'})</div>
            <div><strong>Olahraga:</strong> ${checked('sports[]') || '-'}</div>
            <div><strong>Kepemilikan:</strong> ${val('ownership_type') || '-'}</div>`;
    }

    document.getElementById('vaIs24Hours')?.addEventListener('change', function () {
        const on = this.checked;
        const openEl = document.getElementById('vaOpeningTime');
        const closeEl = document.getElementById('vaClosingTime');
        if (openEl) {
            openEl.disabled = on;
            openEl.required = !on;
            openEl.style.opacity = on ? '0.55' : '1';
        }
        if (closeEl) {
            closeEl.disabled = on;
            closeEl.required = !on;
            closeEl.style.opacity = on ? '0.55' : '1';
        }
        renderSummary();
    });

    // Venue map (Leaflet + OpenStreetMap, gratis tanpa API key)
    (function() {
        const mapEl = document.getElementById('venueMap');
        const latInput = document.getElementById('inputLatitude');
        const lngInput = document.getElementById('inputLongitude');
        const useMyLocationBtn = document.getElementById('btnUseMyLocation');
        if (!mapEl || !latInput || !lngInput) return;

        const hasInitialCoords = latInput.value.trim() !== '' && lngInput.value.trim() !== '' && Number.isFinite(Number(latInput.value)) && Number.isFinite(Number(lngInput.value));
        const initLat = hasInitialCoords ? Number(latInput.value) : -2.5;
        const initLng = hasInitialCoords ? Number(lngInput.value) : 118.0;

        const map = L.map('venueMap').setView([initLat, initLng], hasInitialCoords ? 17 : 4);
        venueMapInstance = map;

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        let marker = hasInitialCoords ? L.marker([initLat, initLng], {draggable: true}).addTo(map) : null;

        function updateCoords(latlng) {
            latInput.value = latlng.lat.toFixed(7);
            lngInput.value = latlng.lng.toFixed(7);
            if (!marker) { marker = L.marker(latlng, {draggable:true}).addTo(map); marker.on('dragend', function(e) { const pos=e.target.getLatLng(); updateCoords(pos); map.panTo(pos); }); }
            else marker.setLatLng(latlng);
        }

        map.on('click', function(e) {
            updateCoords(e.latlng);
            map.panTo(e.latlng);
            setMapStatus('Latitude dan Longitude otomatis diperbarui dari titik peta. Periksa marker sebelum mengirim pengajuan.', false);
        });

        if (marker) marker.on('dragend', function(e) {
            const pos = e.target.getLatLng(); map.panTo(pos); updateCoords(pos);
            setMapStatus('Koordinat otomatis diperbarui dari marker.', false);
        });

        latInput.addEventListener('change', function() {
            const la = parseFloat(this.value);
            const lo = parseFloat(lngInput.value);
            if (!isNaN(la) && !isNaN(lo)) {
                updateCoords(L.latLng(la, lo));
                map.panTo([la, lo]);
            }
        });
        lngInput.addEventListener('change', function() {
            const la = parseFloat(latInput.value);
            const lo = parseFloat(this.value);
            if (!isNaN(la) && !isNaN(lo)) {
                updateCoords(L.latLng(la, lo));
                map.panTo([la, lo]);
            }
        });

        if (useMyLocationBtn) {
            useMyLocationBtn.addEventListener('click', function() {
                if (!navigator.geolocation) {
                    alert('Geolocation tidak didukung oleh browser ini.');
                    return;
                }
                const origText = useMyLocationBtn.innerHTML;
                useMyLocationBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Mencari...';
                useMyLocationBtn.disabled = true;
                navigator.geolocation.getCurrentPosition(
                    function(pos) {
                        const la = pos.coords.latitude;
                        const lo = pos.coords.longitude;
                        latInput.value = la.toFixed(6);
                        lngInput.value = lo.toFixed(6);
                        updateCoords(L.latLng(la, lo));
                        map.panTo([la, lo]);
                        map.setZoom(16);
                        useMyLocationBtn.innerHTML = origText;
                        useMyLocationBtn.disabled = false;
                    },
                    function(err) {
                        setMapStatus('Tidak dapat mengambil lokasi: ' + err.message + '. Pastikan izin lokasi aktif.', true);
                        useMyLocationBtn.innerHTML = origText;
                        useMyLocationBtn.disabled = false;
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            });
        }

        // Address search via Nominatim (OpenStreetMap), dibatasi ke kota/provinsi yang dipilih
        const searchInput = document.getElementById('venueAddressSearch');
        const resultsBox = document.getElementById('venueSearchResults');
        const addressTextarea = document.querySelector('textarea[name="address"]');
        const provinceSelect = document.getElementById('provinceSelect');
        const citySelect = document.getElementById('citySelect');
        const centerCityBtn = document.getElementById('btnCenterCity');
        const mapStatus = document.getElementById('venueMapStatus');

        function setMapStatus(msg, isError) {
            if (!mapStatus) return;
            mapStatus.textContent = msg || '';
            mapStatus.style.color = isError ? '#b42318' : '#64748b';
        }

        function normAreaName(s) {
            return (s || '')
                .toLowerCase()
                .replace(/\b(kabupaten|kab\.?|kota administrasi|kota adm\.?|kota|provinsi|prov\.?|daerah khusus ibukota|dki)\b/g, ' ')
                .replace(/[^a-z0-9\s]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function getArea() {
            return {
                city: (citySelect?.value || '').trim(),
                province: (provinceSelect?.value || '').trim(),
            };
        }

        function areaTokens(name) {
            const n = normAreaName(name);
            if (!n) return [];
            return n.split(' ').filter(t => t.length >= 3);
        }

        function matchesArea(result, area) {
            const hay = ((result.display_name || '') + ' ' + JSON.stringify(result.address || {})).toLowerCase();
            const hayNorm = normAreaName(hay);
            const cityTokens = areaTokens(area.city);
            const provTokens = areaTokens(area.province);
            const cityOk = !cityTokens.length || cityTokens.some(t => hayNorm.includes(t));
            const provOk = !provTokens.length || provTokens.some(t => hayNorm.includes(t));
            return cityOk && provOk;
        }

        function renderResults(results, area) {
            resultsBox.innerHTML = '';
            if (!results || results.length === 0) {
                resultsBox.style.display = 'none';
                setMapStatus('Alamat belum ditemukan. Coba kata kunci lebih umum atau tentukan titik langsung pada peta.', true);
                return;
            }
            setMapStatus(`Ditemukan ${results.length} pilihan lokasi. Pilih hasil yang paling sesuai.`, false);
            resultsBox.style.display = 'block';
            results.forEach(r => {
                const item = document.createElement('button');
                item.type = 'button';
                item.style.cssText = 'display:block;width:100%;text-align:left;padding:10px 12px;border:0;border-bottom:1px solid #f0f0f0;background:#fff;cursor:pointer;font-size:13px';
                const title = document.createElement('div');
                title.style.cssText = 'font-weight:700;color:#14532d;margin-bottom:2px';
                title.textContent = r.name || (r.display_name ? r.display_name.split(',')[0] : 'Lokasi');
                const addressLine = document.createElement('div');
                addressLine.style.cssText = 'font-size:12px;color:#334155;line-height:1.4';
                addressLine.textContent = r.display_name || r.label || 'Lokasi';
                const coords = document.createElement('div');
                coords.style.cssText = 'font-size:11px;color:#64748b;margin-top:3px';
                coords.textContent = `Lat ${Number(r.lat).toFixed(6)}, Long ${Number(r.lon).toFixed(6)} • ${r.source || 'OpenStreetMap'}`;
                item.append(title, addressLine, coords);
                item.addEventListener('click', () => {
                    const la = parseFloat(r.lat);
                    const lo = parseFloat(r.lon);
                    if (!isNaN(la) && !isNaN(lo)) {
                        latInput.value = la.toFixed(6);
                        lngInput.value = lo.toFixed(6);
                        updateCoords(L.latLng(la, lo));
                        map.panTo([la, lo]);
                        map.setZoom(16);
                        setMapStatus('Lokasi dipilih. Pastikan titik marker sudah tepat.', false);
                    }
                    if (addressTextarea && r.display_name) addressTextarea.value = r.display_name;
                    searchInput.value = r.display_name || '';
                    resultsBox.style.display = 'none';
                });
                resultsBox.appendChild(item);
            });
        }

        function hideResults() { resultsBox.style.display = 'none'; }

        const venueGeocodeEndpoint = @json(route('venue-geocoding.search'));
        const searchBtn = document.getElementById('btnSearchVenueMap');
        let activeSearchController = null;
        async function fetchNominatimDirect(raw, area, signal) {
            const q = [raw, area?.city, area?.province, 'Indonesia'].filter(Boolean).join(', ');
            const url = 'https://nominatim.openstreetmap.org/search?' + new URLSearchParams({
                format: 'jsonv2', addressdetails: '1', limit: '8',
                'accept-language': 'id', countrycodes: 'id', q
            }).toString();
            const res = await fetch(url, { headers: { 'Accept': 'application/json' }, signal });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const rows = await res.json();
            if (!Array.isArray(rows)) throw new Error('Format hasil pencarian tidak valid.');
            return rows.map(r => ({
                name: r.name || r.display_name || 'Lokasi',
                display_name: r.display_name || r.name || 'Lokasi',
                lat: parseFloat(r.lat), lon: parseFloat(r.lon),
                source: 'OpenStreetMap', address: r.address || {}
            })).filter(r => Number.isFinite(r.lat) && Number.isFinite(r.lon));
        }
        async function geocodeSearch(query, area, signal) {
            const raw = (query || '').trim();
            const expanded = raw
                .replace(/\bJl\.?\s*/gi, 'Jalan ')
                .replace(/\bJln\.?\s*/gi, 'Jalan ')
                .replace(/\bKec\.?\s*/gi, 'Kecamatan ')
                .replace(/\bKab\.?\s*/gi, 'Kabupaten ')
                .replace(/\s+/g, ' ').trim();
            const context = [area?.city, area?.province].filter(Boolean).join(', ');
            const params = new URLSearchParams({ q: expanded || raw, context });
            let response;
            try {
                response = await fetch(`${venueGeocodeEndpoint}?${params.toString()}`, {
                    method: 'GET',
                    credentials: 'same-origin',
                    signal,
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
            } catch (networkError) {
                if (networkError && networkError.name === 'AbortError') throw networkError;
                const direct = await fetchNominatimDirect(expanded || raw, area, signal);
                if (direct.length) return direct;
                throw networkError;
            }
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(payload.message || `HTTP ${response.status}`);
            }
            const list = Array.isArray(payload.results) ? payload.results : (Array.isArray(payload.data?.results) ? payload.data.results : null);
            if (!Array.isArray(list)) throw new Error('Format hasil pencarian tidak valid.');
            return list;
        }
        async function searchScoped() {
            const q = (searchInput?.value || '').trim();
            const area = getArea();
            if (q.length < 3) { resultsBox.style.display = 'none'; setMapStatus('Masukkan minimal 3 karakter untuk mencari lokasi.', true); return; }
            if (activeSearchController) activeSearchController.abort();
            activeSearchController = new AbortController();
            const currentController = activeSearchController;
            if (searchBtn) { searchBtn.disabled = true; searchBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Mencari...'; }
            setMapStatus(`Mencari "${q}"${area.city || area.province ? ` di ${[area.city, area.province].filter(Boolean).join(', ')}` : ''}...`, false);
            try {
                const results = await geocodeSearch(q, area, currentController.signal);
                if (currentController.signal.aborted) return;
                renderResults(results.slice(0, 8), area);
            } catch (e) {
                if (e && e.name === 'AbortError') return;
                resultsBox.style.display = 'none';
                setMapStatus(e?.message || 'Layanan pencarian sedang tidak tersedia. Coba lagi atau pilih titik langsung pada peta.', true);
            } finally {
                if (searchBtn) { searchBtn.disabled = false; searchBtn.innerHTML = '<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Cari Lokasi'; }
            }
        }

        async function centerToArea() {
            const area = getArea();
            if (!area.city || !area.province) {
                setMapStatus('Pilih provinsi dan kota/kabupaten dulu.', true);
                return;
            }
            setMapStatus(`Memusatkan peta ke ${area.city}, ${area.province}...`, false);
            try {
                const data = await geocodeSearch(`${area.city}, ${area.province}, Indonesia`, area);
                const match = Array.isArray(data) ? data.find(r => matchesArea(r, area)) || data[0] : null;
                if (match) {
                    const la = parseFloat(match.lat); const lo = parseFloat(match.lon);
                    if (!isNaN(la) && !isNaN(lo)) {
                        map.setView([la, lo], 13);
                        setMapStatus(`Peta dipusatkan ke ${area.city}, ${area.province}. Klik peta untuk menentukan titik venue.`, false);
                        return;
                    }
                }
                setMapStatus(`Area ${area.city}, ${area.province} tidak ditemukan. Silakan klik peta manual.`, true);
            } catch (e) {
                setMapStatus('Gagal memusatkan peta. Coba lagi.', true);
            }
        }

        if (searchInput && resultsBox) {
            let searchTimer = null;
            searchInput.addEventListener('input', function() {
                resultsBox.style.display = 'none';
                clearTimeout(searchTimer);
                const value = searchInput.value.trim();
                if (value.length >= 3) {
                    searchTimer = setTimeout(function(){ searchScoped(); }, 450);
                }
            });

            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') { e.preventDefault(); searchScoped(); }
            });

            searchInput.addEventListener('focus', function() {
                if (searchInput.value.trim().length >= 3 && resultsBox.children.length > 0) resultsBox.style.display = 'block';
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) hideResults();
            });
        }
        const btnSearchVenueMap = document.getElementById('btnSearchVenueMap');
        if (btnSearchVenueMap) btnSearchVenueMap.addEventListener('click', function(){ searchScoped(); });

        if (centerCityBtn) centerCityBtn.addEventListener('click', centerToArea);

        // When province/city changes, recenter map to area (without deleting manual marker coords)
        if (provinceSelect) provinceSelect.addEventListener('change', function(){ setTimeout(centerToArea, 200); });
        if (citySelect) citySelect.addEventListener('change', function(){ if (citySelect.value) setTimeout(centerToArea, 100); });

        // Reset marker & koordinat ke kondisi awal
        const resetMapBtn = document.getElementById('btnResetVenueMap');
        if (resetMapBtn) resetMapBtn.addEventListener('click', function() {
            if (marker) { map.removeLayer(marker); marker = null; }
            if (hasInitialCoords) {
                latInput.value = initLat.toFixed(6);
                lngInput.value = initLng.toFixed(6);
                updateCoords(L.latLng(initLat, initLng));
                map.setView([initLat, initLng], 17);
                setMapStatus('Lokasi dikembalikan ke koordinat awal.', false);
            } else {
                latInput.value = '';
                lngInput.value = '';
                map.setView([-2.5, 118.0], 4);
                setMapStatus('Koordinat dikosongkan. Klik peta untuk memilih lokasi.', false);
            }
            if (searchInput) searchInput.value = '';
            if (resultsBox) resultsBox.style.display = 'none';
        });

        // Jika pengajuan belum memiliki koordinat, pusatkan peta ke kota/provinsi terpilih agar tidak mulai dari Jakarta.
        const hasExistingCoords = Number.isFinite(parseFloat(latInput.value)) && Number.isFinite(parseFloat(lngInput.value));
        if (!hasExistingCoords && (getArea().city || getArea().province)) setTimeout(centerToArea, 450);
        setTimeout(() => map.invalidateSize(), 100);
    })();
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', vaInit); else vaInit();
</script>
@endsection
