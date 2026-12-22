
<style>
    .venue-profile-wrapper {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        padding-bottom: 30px;
        color: #193b2b;
    }

    .venue-profile-header {
        margin-bottom: 25px;
    }

    .venue-profile-header h2 {
        font-size: 27px;
        font-weight: 800;
        color: #126b38;
        margin: 0 0 8px;
    }

    .venue-profile-header p {
        color: #718078;
        font-size: 14px;
        margin: 0;
    }

    .venue-profile-card {
        background: #ffffff;
        border: 1px solid #e8f0eb;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 8px 30px rgba(20, 75, 43, 0.06);
    }

    .venue-section-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 25px;
        padding-bottom: 18px;
        border-bottom: 1px solid #edf2ee;
    }

    .venue-section-icon {
        width: 43px;
        height: 43px;
        border-radius: 12px;
        background: #e8f8ed;
        color: #07883e;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .venue-section-heading h3 {
        font-size: 18px;
        font-weight: 750;
        color: #174d2d;
        margin: 0 0 4px;
    }

    .venue-section-heading p {
        font-size: 13px;
        color: #849189;
        margin: 0;
    }

    .venue-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
    }

    .venue-form-group {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .venue-form-group.full-width {
        grid-column: 1 / -1;
    }

    .venue-form-group label {
        font-size: 13px;
        font-weight: 700;
        color: #334c3c;
        margin-bottom: 9px;
    }

    .venue-form-group label .required {
        color: #e04b4b;
    }

    .venue-form-group input,
    .venue-form-group textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #dce7df;
        background: #fbfdfb;
        color: #253b2e;
        border-radius: 11px;
        padding: 13px 15px;
        font-size: 14px;
        font-family: inherit;
        outline: none;
        transition: all .2s ease;
    }

    .venue-form-group input {
        height: 47px;
    }

    .venue-form-group textarea {
        min-height: 125px;
        resize: vertical;
        line-height: 1.6;
    }

    .venue-form-group input::placeholder,
    .venue-form-group textarea::placeholder {
        color: #a4b0a8;
    }

    .venue-form-group input:focus,
    .venue-form-group textarea:focus {
        border-color: #0b9949;
        background: #ffffff;
        box-shadow: 0 0 0 4px rgba(11, 153, 73, 0.09);
    }

    .venue-form-help {
        font-size: 12px;
        color: #89978e;
        margin-top: 7px;
    }

    .venue-sports-section {
        grid-column: 1 / -1;
        margin-top: 2px;
    }

    .venue-sports-title {
        font-size: 14px;
        font-weight: 750;
        color: #334c3c;
        margin-bottom: 6px;
    }

    .venue-sports-description {
        font-size: 12px;
        color: #89978e;
        margin-bottom: 15px;
    }

    .venue-sports-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
    }

    .venue-sport-option {
        position: relative;
    }

    .venue-sport-option input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .venue-sport-option label {
        min-height: 55px;
        padding: 12px 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        border: 1px solid #dce7df;
        border-radius: 11px;
        background: #fbfdfb;
        color: #53675a;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
        transition: all .2s ease;
    }

    .venue-sport-option label:hover {
        border-color: #0b9949;
        color: #07883e;
    }

    .venue-sport-option input:checked + label {
        background: #e9f8ee;
        color: #087d39;
        border: 1px solid #0b9949;
        box-shadow: 0 0 0 2px rgba(11, 153, 73, .08);
    }

    .venue-sport-option input:focus-visible + label {
        outline: 3px solid rgba(11, 153, 73, .25);
        outline-offset: 2px;
    }

    /* Tombol & input aksi (tambah cabang, fasilitas, kontrol peta) */
    .vp-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 46px;
        padding: 0 18px;
        border: 1px solid transparent;
        border-radius: 11px;
        font: inherit;
        font-size: 13px;
        font-weight: 750;
        line-height: 1;
        cursor: pointer;
        white-space: nowrap;
        text-decoration: none;
        transition: background .18s ease, border-color .18s ease, box-shadow .18s ease, color .18s ease;
    }

    .vp-btn:disabled {
        opacity: .65;
        cursor: wait;
    }

    .vp-btn-primary {
        background: #0b8f45;
        color: #fff;
        box-shadow: 0 6px 16px rgba(11, 143, 69, .18);
    }

    .vp-btn-primary:hover {
        background: #087a3a;
        box-shadow: 0 8px 20px rgba(11, 143, 69, .24);
    }

    .vp-btn-outline {
        background: #fff;
        border-color: #d8e6dd;
        color: #2f5740;
    }

    .vp-btn-outline:hover {
        border-color: #0b9949;
        color: #087d39;
        background: #f6fbf8;
    }

    .vp-btn-soft {
        background: #eef8f1;
        border-color: #d6ebdd;
        color: #17623c;
    }

    .vp-btn-soft:hover {
        background: #e3f4e9;
        border-color: #b9dcc6;
    }

    .vp-btn-primary-soft {
        background: #fff;
        border-color: #0b9949;
        color: #087d39;
    }

    .vp-btn-primary-soft:hover {
        background: #0b8f45;
        border-color: #0b8f45;
        color: #fff;
    }

    .venue-add-row {
        display: flex;
        align-items: stretch;
        gap: 10px;
        margin-top: 12px;
        flex-wrap: wrap;
    }

    .venue-add-field {
        position: relative;
        flex: 1 1 240px;
        display: flex;
        align-items: center;
        min-width: 0;
    }

    .venue-add-field > i {
        position: absolute;
        left: 14px;
        color: #0b9949;
        font-size: 13px;
        pointer-events: none;
        z-index: 1;
    }

    .venue-add-field input {
        width: 100%;
        height: 46px;
        padding: 0 14px 0 38px;
        border: 1px solid #dce7df;
        border-radius: 11px;
        background: #fff;
        color: #253b2e;
        font: inherit;
        font-size: 14px;
        outline: none;
        transition: border-color .18s ease, box-shadow .18s ease;
    }

    .venue-add-field input::placeholder {
        color: #a4b0a8;
    }

    .venue-add-field input:focus {
        border-color: #0b9949;
        box-shadow: 0 0 0 4px rgba(11, 153, 73, .09);
    }

    .venue-add-row .vp-btn {
        flex: 0 0 auto;
        height: 46px;
    }

    .venue-map-controls {
        display: grid;
        gap: 10px;
    }

    .venue-map-search {
        display: flex;
        align-items: stretch;
        gap: 10px;
        flex-wrap: wrap;
    }

    .venue-map-search .venue-add-field {
        flex: 1 1 280px;
    }

    .venue-map-tools {
        display: flex;
        align-items: stretch;
        gap: 9px;
        flex-wrap: wrap;
    }

    .venue-map-tools .vp-btn {
        height: 42px;
        padding: 0 14px;
        font-size: 12px;
    }

    @media (max-width: 560px) {
        .venue-add-row,
        .venue-map-search {
            flex-direction: column;
        }

        .venue-add-row .vp-btn,
        .venue-map-search .vp-btn {
            width: 100%;
        }

        .venue-map-tools {
            display: grid;
            grid-template-columns: 1fr;
        }

        .venue-map-tools .vp-btn {
            width: 100%;
        }
    }

    .venue-form-footer {
        grid-column: 1 / -1;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        border-top: 1px solid #edf2ee;
        padding-top: 23px;
        margin-top: 5px;
    }

    .venue-footer-note {
        font-size: 12px;
        color: #89978e;
    }

    .venue-save-button {
        border: none;
        border-radius: 11px;
        background: linear-gradient(135deg, #0baa50, #07833c);
        color: #ffffff;
        padding: 14px 23px;
        font-size: 14px;
        font-weight: 750;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        box-shadow: 0 5px 13px rgba(8, 145, 63, .18);
        transition: all .2s ease;
    }

    .venue-save-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(8, 145, 63, .25);
    }

    .venue-save-button:active {
        transform: translateY(0);
    }

    .venue-alert {
        padding: 14px 17px;
        border-radius: 11px;
        margin-bottom: 20px;
        font-size: 13px;
        font-weight: 600;
    }

    .venue-alert-success {
        background: #e9f8ee;
        color: #087d39;
        border: 1px solid #c6ebd2;
    }

    .venue-alert-error {
        background: #fff0f0;
        color: #bd3030;
        border: 1px solid #f4cccc;
    }

    .venue-field-error {
        color: #d13e3e;
        font-size: 12px;
        margin-top: 6px;
    }

    .venue-photo-upload {
        grid-column: 1 / -1;
        padding: 18px;
        border: 1px dashed #9ac9a8;
        border-radius: 14px;
        background: #f5fbf6;
    }

    .venue-photo-preview {
        width: 100%;
        max-width: 420px;
        height: 210px;
        object-fit: cover;
        display: block;
        margin: 12px 0;
        border-radius: 12px;
        border: 1px solid #dcebe0;
        background: #e8f7ec;
    }

    .venue-photo-upload input[type="file"] {
        display: block;
        width: 100%;
        margin-top: 10px;
        padding: 10px;
        border: 1px solid #dce7df;
        border-radius: 9px;
        background: #fff;
    }

    .venue-photo-upload .venue-form-help {
        line-height: 1.6;
    }

    @media (max-width: 900px) {
        .venue-sports-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .venue-profile-card {
            padding: 20px 16px;
            border-radius: 15px;
        }

        .venue-profile-header h2 {
            font-size: 23px;
        }

        .venue-form-grid {
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .venue-form-group.full-width,
        .venue-sports-section,
        .venue-form-footer {
            grid-column: 1;
        }

        .venue-sports-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .venue-form-footer {
            flex-direction: column;
            align-items: stretch;
        }

        .venue-save-button {
            width: 100%;
        }
    }

    /* Toggle Venue Buka 24 Jam */
    .vp-24h-toggle {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 10px 14px;
        border-radius: 12px;
        border: 1px solid #bbf7d0;
        background: #f0fdf4;
        color: #166534;
        cursor: pointer;
        font-weight: 700;
        font-size: 13px;
        line-height: 1.3;
        user-select: none;
        transition: background .18s ease, border-color .18s ease, box-shadow .18s ease;
    }
    .vp-24h-toggle:hover {
        border-color: #86efac;
        box-shadow: 0 4px 12px rgba(22, 101, 52, .08);
    }
    .vp-24h-toggle input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
        pointer-events: none;
    }
    .vp-24h-switch {
        width: 38px;
        height: 22px;
        border-radius: 999px;
        background: #cbd5e1;
        position: relative;
        flex: 0 0 auto;
        transition: background .18s ease, box-shadow .18s ease;
    }
    .vp-24h-knob {
        position: absolute;
        top: 3px;
        left: 3px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .25);
        transition: transform .18s ease;
    }
    .vp-24h-toggle input:checked ~ .vp-24h-switch {
        background: #059669;
    }
    .vp-24h-toggle input:checked ~ .vp-24h-switch .vp-24h-knob {
        transform: translateX(16px);
    }
    .vp-24h-toggle input:focus-visible ~ .vp-24h-switch {
        box-shadow: 0 0 0 3px rgba(5, 150, 105, .25);
    }
    .vp-24h-toggle.is-active {
        background: #dcfce7;
        border-color: #34d399;
        box-shadow: inset 0 0 0 1px rgba(5, 150, 105, .14);
    }
    .vp-24h-badge {
        display: none;
        padding: 3px 8px;
        border-radius: 999px;
        background: #059669;
        color: #fff;
        font-size: 10.5px;
        font-weight: 800;
        letter-spacing: .03em;
    }
    .vp-24h-toggle.is-active .vp-24h-badge {
        display: inline-flex;
    }
    .vp-24h-hint {
        display: block;
        margin-top: 6px;
        font-size: 12px;
        color: #64748b;
    }
</style>

@if($venue)
<div class="venue-profile-wrapper">

    <p style="margin:0 0 20px;color:#718078;font-size:14px;">Kelola informasi dan identitas venue olahraga Anda.</p>

    @if(($context ?? 'venue_admin') !== 'superadmin_manage' && isset($venues) && $venues->count() > 1)
        <form method="GET" action="{{ route('admin.venue-profile') }}" style="margin:0 0 16px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <label for="venue_id">Pilih venue:</label>
            <select id="venue_id" name="venue_id" onchange="this.form.submit()" style="padding:10px;border:1px solid #d5dee7;border-radius:8px">
                @foreach($venues as $item)<option value="{{ $item->id }}" @selected($venue->id === $item->id)>{{ $item->name }}</option>@endforeach
            </select>
        </form>
    @endif

@php
    $galleryPaths = collect(is_array($venue->gallery) ? $venue->gallery : [])
        ->filter(fn ($item) => is_string($item) && trim($item) !== '')
        ->values();

    if ($venue->photo && !$galleryPaths->contains($venue->photo)) {
        $galleryPaths->prepend($venue->photo);
    }

    $galleryPaths = $galleryPaths->unique()->values();

    $pathToUrl = function (?string $path) {
        $path = trim((string) $path);
        if ($path === '') return null;
        if (preg_match('/^https?:\/\//i', $path)) return $path;
        $path = ltrim(str_replace('\\', '/', $path), '/');
        while (str_starts_with($path, 'storage/')) $path = substr($path, 8);

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return '/storage/' . implode('/', array_map('rawurlencode', explode('/', $path)));
        }
        $legacy = [$path];
        if (str_starts_with($path, 'venues/')) $legacy[] = 'uploads/venues/' . substr($path, 7);
        if (str_starts_with($path, 'uploads/')) $legacy[] = substr($path, 8);
        foreach (array_unique($legacy) as $candidate) {
            if (is_file(public_path($candidate))) return '/' . implode('/', array_map('rawurlencode', explode('/', $candidate)));
        }
        return null;
    };

    $selectedOperatingDays = old('operating_days', $venue->operating_days_list ?? []);
    if (!is_array($selectedOperatingDays)) {
        $selectedOperatingDays = [];
    }

    $openingTime = old('opening_time', $venue->opening_time ? substr((string) $venue->opening_time, 0, 5) : '');
    $closingTime = old('closing_time', $venue->closing_time ? substr((string) $venue->closing_time, 0, 5) : '');
    $is24Hours = (bool) old('is_24_hours', (strcasecmp(trim((string) $venue->operating_hours), '24 Jam') === 0) || ($openingTime === '00:00' && $closingTime === '00:00'));
    $selectedEntity = old('entity_type', $venue->entity_type ?: ($venue->company_name ? 'Badan Usaha' : 'Perorangan'));
    $selectedStatus = old('operational_status', $venue->operational_status ?: 'Beroperasi');
@endphp

{{-- Ringkasan profil venue --}}
<div class="venue-profile-card" style="margin-bottom:20px;padding:0;overflow:hidden;">
    <div style="display:grid;grid-template-columns:minmax(0,340px) minmax(0,1fr);gap:0;align-items:stretch;">
        <div style="position:relative;min-height:210px;background:linear-gradient(135deg,#d9f2e1,#b9e6c8);">
            @if($resolvedCover = ($pathToUrl($venue->photo) ?: $venue->photo_url))
                <img src="{{ $resolvedCover }}" alt="Foto utama {{ $venue->name }}" style="width:100%;height:100%;object-fit:cover;display:block;min-height:210px;" onerror="this.style.display='none';this.nextElementSibling.style.display='grid'">
                <div style="display:none;height:100%;min-height:210px;place-items:center;color:#168b50;font-size:44px;background:#f4fbf6"><i class="fa-solid fa-image"></i></div>
            @else
                <div style="height:100%;min-height:210px;display:grid;place-items:center;color:#168b50;font-size:44px;">
                    <i class="fa-solid fa-building"></i>
                </div>
            @endif
            <span style="position:absolute;top:14px;left:14px;padding:7px 12px;border-radius:30px;background:#ffffffed;color:#0b7040;font-size:12px;font-weight:800;">
                Foto Utama
            </span>
        </div>

        <div style="padding:24px 26px;display:flex;flex-direction:column;justify-content:center;gap:10px;">
            <span style="display:inline-flex;width:max-content;align-items:center;gap:7px;padding:6px 11px;border-radius:30px;background:#e8f8ed;color:#07883e;font-size:12px;font-weight:800;">
                <i class="fa-solid fa-location-dot"></i> Profil Venue
            </span>
            <h2 style="margin:0;font-size:26px;color:#126b38;font-weight:850;">{{ $venue->name }}</h2>

            @if($venue->managed_by)
                <p style="margin:0;color:#5f7268;font-size:13px;">
                    <i class="fa-solid fa-user-tie"></i> Dikelola oleh <strong>{{ $venue->managed_by }}</strong>
                </p>
            @endif

            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:4px;">
                <span style="padding:7px 11px;border-radius:9px;background:#f2f8f4;color:#29523a;font-size:12px;">
                    <i class="fa-solid fa-futbol"></i> {{ implode(', ', $venue->sports ?? []) ?: 'Olahraga belum diisi' }}
                </span>
                <span style="padding:7px 11px;border-radius:9px;background:#f2f8f4;color:#29523a;font-size:12px;">
                    <i class="fa-regular fa-clock"></i> {{ $venue->operating_hours_text }}
                </span>
                <span style="padding:7px 11px;border-radius:9px;background:{{ $venue->is_operating ? '#e3f7e9' : '#fdecec' }};color:{{ $venue->is_operating ? '#087747' : '#b23b3b' }};font-size:12px;font-weight:700;">
                    <i class="fa-solid fa-store"></i> {{ $venue->operational_status ?: 'Beroperasi' }}
                </span>
                <span style="padding:7px 11px;border-radius:9px;background:#f2f8f4;color:#29523a;font-size:12px;">
                    <i class="fa-regular fa-calendar-days"></i> {{ $venue->operating_days_text }}
                </span>
            </div>

            <p style="margin:4px 0 0;color:#6b7d72;font-size:13px;line-height:1.6;">
                {{ $venue->address ?: 'Alamat venue belum diisi.' }}
            </p>

            @if($venue->company_information_available)
                <p style="margin:0;color:#6b7d72;font-size:12px;">
                    <i class="fa-solid fa-briefcase"></i> {{ $venue->company_name ?: $venue->business_type }}
                </p>
            @endif
        </div>
    </div>
</div>

<div class="venue-profile-card">

    <div class="venue-section-heading">
        <div class="venue-section-icon">▣</div>
        <div>
            <h3>Informasi Venue</h3>
            <p>Lengkapi informasi venue agar mudah ditemukan oleh pelanggan.</p>
        </div>
    </div>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="{{ $updateAction ?? route('admin.venue-profile.update') }}"
        class="venue-form-grid"
    >
        @csrf
        @method('PUT')
        <input type="hidden" name="venue_id" value="{{ $venue->id }}">

        {{-- ================= IDENTITAS VENUE ================= --}}
        <div class="venue-form-group full-width">
            <div style="display:flex;align-items:center;gap:10px;padding:14px 0 6px;border-top:1px dashed #e3ede6;margin-top:4px;">
                <span style="width:32px;height:32px;border-radius:9px;background:#e8f8ed;color:#07883e;display:grid;place-items:center;">
                    <i class="fa-solid fa-building"></i>
                </span>
                <div>
                    <strong style="display:block;color:#164b31;font-size:15px;">Identitas Venue</strong>
                    <small style="color:#7b8b81;">Nama venue selalu menjadi judul utama, bukan nama perusahaan.</small>
                </div>
            </div>
        </div>

        <div class="venue-form-group">
            <label for="name">
                Nama Venue <span class="required">*</span>
            </label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $venue->name) }}"
                maxlength="150"
                placeholder="Contoh: Venue Rajasinga"
                required
            >
            @error('name')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="venue-form-group">
            <label for="contact_phone">Nomor Kontak Venue</label>
            <input
                type="text"
                id="contact_phone"
                name="contact_phone"
                value="{{ old('contact_phone', $venue->contact_phone) }}"
                maxlength="30"
                placeholder="Contoh: 081234567890"
            >
            @error('contact_phone')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="venue-form-group full-width">
            <label for="address">
                Alamat Lengkap Venue <span class="required">*</span>
            </label>
            <input
                type="text"
                id="address"
                name="address"
                value="{{ old('address', $venue->address) }}"
                maxlength="1000"
                placeholder="Masukkan alamat lengkap venue"
                required
            >
            <span class="venue-form-help">Alamat venue berbeda dengan alamat perusahaan.</span>
            @error('address')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="venue-form-group">
            <label for="city">Kota</label>
            <input type="text" id="city" name="city" value="{{ old('city', $venue->city) }}" maxlength="100">
        </div>

        <div class="venue-form-group">
            <label for="province">Provinsi</label>
            <input type="text" id="province" name="province" value="{{ old('province', $venue->province) }}" maxlength="100">
        </div>

        <div class="venue-form-group full-width">
            <label for="description">Deskripsi Venue</label>
            <textarea
                id="description"
                name="description"
                rows="5"
                placeholder="Ceritakan fasilitas, keunggulan, dan informasi venue Anda..."
            >{{ old('description', $venue->description) }}</textarea>
            @error('description')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="venue-sports-section">
            <div class="venue-sports-title">Jenis Olahraga</div>
            <div class="venue-sports-description">Pilih jenis olahraga yang tersedia di venue. Anda bisa menambah cabang lain.</div>
            @php
                $selectedSports = old('sports', $venue->sports ?? []);
                if (!is_array($selectedSports)) { $selectedSports = []; }
                $defaultSports = ['Badminton', 'Futsal'];
                $customSports = collect($selectedSports)->filter(fn($s) => !in_array($s, $defaultSports, true))->values();
            @endphp
            <div class="venue-sports-grid" id="venueSportsGrid">
                @foreach($defaultSports as $sport)
                    <div class="venue-sport-option">
                        <input type="checkbox" id="sport_{{ Str::slug($sport) }}" name="sports[]" value="{{ $sport }}" @checked(in_array($sport, $selectedSports))>
                        <label for="sport_{{ Str::slug($sport) }}">{{ $sport }}</label>
                    </div>
                @endforeach
                @foreach($customSports as $sport)
                    <div class="venue-sport-option custom-sport-option">
                        <input type="checkbox" id="sport_{{ Str::slug($sport) }}_custom" name="sports[]" value="{{ $sport }}" checked>
                        <label for="sport_{{ Str::slug($sport) }}_custom">{{ $sport }}</label>
                    </div>
                @endforeach
            </div>
            <div class="venue-add-row">
                <div class="venue-add-field">
                    <i class="fa-solid fa-medal" aria-hidden="true"></i>
                    <input type="text" id="customVenueSportInput" placeholder="Tambah cabang olahraga lain..." maxlength="50">
                </div>
                <button type="button" class="vp-btn vp-btn-primary" id="addVenueSportBtn"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Cabang</button>
            </div>
            @error('sports')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="venue-sports-section">
            <div class="venue-sports-title">Fasilitas Venue</div>
            <div class="venue-sports-description">Pilih fasilitas umum yang tersedia. Anda juga bisa menambah fasilitas sendiri.</div>
            @php
                $selectedFacilities = old('facilities', $venue->facilities ?? []);
                if (!is_array($selectedFacilities)) { $selectedFacilities = []; }
                $defaultFacilities = ['Parkir motor','Parkir mobil','Toilet','Musholla','Ruang ganti','Ruang tunggu','Tribun','Lampu malam','WiFi','Kantin','Penyewaan perlengkapan'];
                $customFacilities = collect($selectedFacilities)->filter(fn($s) => !in_array($s, $defaultFacilities, true))->values();
            @endphp
            <div class="venue-sports-grid" id="venueFacilitiesGrid">
                @foreach($defaultFacilities as $facility)
                    <div class="venue-sport-option">
                        <input type="checkbox" id="facility_{{ Str::slug($facility) }}" name="facilities[]" value="{{ $facility }}" @checked(in_array($facility, $selectedFacilities, true))>
                        <label for="facility_{{ Str::slug($facility) }}">{{ $facility }}</label>
                    </div>
                @endforeach
                @foreach($customFacilities as $facility)
                    <div class="venue-sport-option custom-facility-option">
                        <input type="checkbox" id="facility_{{ Str::slug($facility) }}_custom" name="facilities[]" value="{{ $facility }}" checked>
                        <label for="facility_{{ Str::slug($facility) }}_custom">{{ $facility }}</label>
                    </div>
                @endforeach
            </div>
            <div class="venue-add-row">
                <div class="venue-add-field">
                    <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                    <input type="text" id="customVenueFacilityInput" placeholder="Tambah fasilitas lain..." maxlength="80">
                </div>
                <button type="button" class="vp-btn vp-btn-primary" id="addVenueFacilityBtn"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Fasilitas</button>
            </div>
        </div>

        {{-- ================= OPERASIONAL ================= --}}
        <div class="venue-form-group full-width">
            <div style="display:flex;align-items:center;gap:10px;padding:18px 0 6px;border-top:1px dashed #e3ede6;margin-top:12px;">
                <span style="width:32px;height:32px;border-radius:9px;background:#e8f8ed;color:#07883e;display:grid;place-items:center;">
                    <i class="fa-regular fa-clock"></i>
                </span>
                <div>
                    <strong style="display:block;color:#164b31;font-size:15px;">Status &amp; Jam Operasional</strong>
                    <small style="color:#7b8b81;">Status operasional berbeda dari ketersediaan jadwal lapangan.</small>
                </div>
            </div>
        </div>

        <div class="venue-form-group">
            <label for="operational_status">Status Operasional <span class="required">*</span></label>
            <select id="operational_status" name="operational_status" required>
                <option value="Beroperasi" @selected($selectedStatus === 'Beroperasi')>Beroperasi</option>
                <option value="Tutup Sementara" @selected($selectedStatus === 'Tutup Sementara')>Tutup Sementara</option>
                <option value="Tutup Permanen" @selected($selectedStatus === 'Tutup Permanen')>Tutup Permanen</option>
            </select>
            @error('operational_status')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="venue-form-group full-width">
            <label class="vp-24h-toggle {{ $is24Hours ? 'is-active' : '' }}" for="vpIs24Hours">
                <input type="checkbox" name="is_24_hours" id="vpIs24Hours" value="1" @checked($is24Hours)>
                <span class="vp-24h-switch" aria-hidden="true"><span class="vp-24h-knob"></span></span>
                <span><i class="fa-regular fa-clock"></i> Venue Buka 24 Jam</span>
                <span class="vp-24h-badge">24 JAM</span>
            </label>
            <span class="vp-24h-hint" id="vp24hHint">{{ $is24Hours ? 'Venue beroperasi 24 jam — jam buka & tutup dinonaktifkan.' : 'Aktifkan jika venue beroperasi penuh selama 24 jam.' }}</span>
        </div>

        <div class="venue-form-group" id="vpOpeningTimeWrap">
            <label for="opening_time">Jam Buka</label>
            <input type="time" id="opening_time" name="opening_time" value="{{ $openingTime }}" @disabled($is24Hours)>
        </div>

        <div class="venue-form-group" id="vpClosingTimeWrap">
            <label for="closing_time">Jam Tutup</label>
            <input type="time" id="closing_time" name="closing_time" value="{{ $closingTime }}" @disabled($is24Hours)>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cb = document.getElementById('vpIs24Hours');
            const openEl = document.getElementById('opening_time');
            const closeEl = document.getElementById('closing_time');
            if (!cb || !openEl || !closeEl) return;
            const toggle = cb.closest('.vp-24h-toggle');
            const hint = document.getElementById('vp24hHint');
            const openWrap = document.getElementById('vpOpeningTimeWrap');
            const closeWrap = document.getElementById('vpClosingTimeWrap');
            let prevOpen = openEl.value && openEl.value !== '00:00' ? openEl.value : '';
            let prevClose = closeEl.value && closeEl.value !== '00:00' ? closeEl.value : '';
            const sync = () => {
                const on = cb.checked;
                if (on) {
                    if (openEl.value && openEl.value !== '00:00') prevOpen = openEl.value;
                    if (closeEl.value && closeEl.value !== '00:00') prevClose = closeEl.value;
                    openEl.value = '00:00';
                    closeEl.value = '00:00';
                } else {
                    if (openEl.value === '00:00') openEl.value = prevOpen || '';
                    if (closeEl.value === '00:00') closeEl.value = prevClose || '';
                }
                openEl.disabled = on;
                closeEl.disabled = on;
                openEl.required = !on;
                closeEl.required = !on;
                openEl.style.opacity = on ? '0.55' : '1';
                closeEl.style.opacity = on ? '0.55' : '1';
                if (openWrap) openWrap.style.opacity = on ? '0.6' : '1';
                if (closeWrap) closeWrap.style.opacity = on ? '0.6' : '1';
                if (toggle) toggle.classList.toggle('is-active', on);
                if (hint) {
                    hint.textContent = on
                        ? 'Venue beroperasi 24 jam — jam buka & tutup dinonaktifkan.'
                        : 'Aktifkan jika venue beroperasi penuh selama 24 jam.';
                }
            };
            cb.addEventListener('change', sync);
            sync();
        });
        </script>

        <div class="venue-form-group full-width">
            <label>Hari Operasional</label>
            <div class="venue-sports-grid">
                @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)
                    <div class="venue-sport-option">
                        <input type="checkbox" id="day_{{ Str::slug($day) }}" name="operating_days[]" value="{{ $day }}" @checked(in_array($day, $selectedOperatingDays, true))>
                        <label for="day_{{ Str::slug($day) }}">{{ $day }}</label>
                    </div>
                @endforeach
            </div>
            <span class="venue-form-help">Kosongkan untuk dianggap beroperasi setiap hari.</span>
        </div>

        {{-- ================= LOKASI PETA ================= --}}
        <div class="venue-form-group full-width">
            <div style="display:flex;align-items:center;gap:10px;padding:18px 0 6px;border-top:1px dashed #e3ede6;margin-top:12px;">
                <span style="width:32px;height:32px;border-radius:9px;background:#e8f8ed;color:#07883e;display:grid;place-items:center;">
                    <i class="fa-solid fa-map-location-dot"></i>
                </span>
                <div>
                    <strong style="display:block;color:#164b31;font-size:15px;">Lokasi Peta</strong>
                    <small style="color:#7b8b81;">Klik pada peta atau geser marker untuk mengubah lokasi venue.</small>
                </div>
            </div>
        </div>

        <div class="venue-form-group full-width">
            <label for="venueLocationSearch">Cari lokasi</label>
            <div class="venue-map-controls">
                <div class="venue-map-search">
                    <div class="venue-add-field">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="text" id="venueLocationSearch" placeholder="Cari nama venue, jalan, desa, kecamatan, atau alamat lengkap...">
                    </div>
                    <button type="button" class="vp-btn vp-btn-primary" id="venueLocationSearchBtn"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Cari Lokasi</button>
                </div>
                <div class="venue-map-tools">
                    <button type="button" class="vp-btn vp-btn-soft" id="venueCenterCity"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Pusatkan ke Kota/Provinsi</button>
                    <button type="button" class="vp-btn vp-btn-primary-soft" id="venueUseCurrentLocation"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Lokasi Saya</button>
                    <button type="button" class="vp-btn vp-btn-outline" id="venueResetLocation"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Reset</button>
                </div>
            </div>
            <span class="venue-form-help">Pencarian mencoba alamat lengkap terlebih dahulu, lalu pencarian lebih luas di Indonesia. Jika tidak ditemukan, klik peta atau geser marker untuk menentukan titik secara manual.</span>
            <div id="venueMapStatus" role="status" aria-live="polite" style="margin-top:8px;font-size:12px;color:#5f7268;min-height:18px"></div>
            <div id="venueLocationResults" style="display:none;max-height:220px;overflow:auto;border:1px solid #d5e3da;border-radius:10px;margin-top:8px;background:#fff"></div>
        </div>

        <div class="venue-form-group full-width">
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
            <div id="venueEditMap" style="height:340px;border:1px solid #d5dee7;border-radius:14px;overflow:hidden;background:#f7faf8"></div>
        </div>

        <div class="venue-form-group full-width">
            <label for="google_maps_url">Link Google Maps</label>
            <input
                type="url"
                id="google_maps_url"
                name="google_maps_url"
                value="{{ old('google_maps_url', $venue->google_maps_url) }}"
                maxlength="500"
                placeholder="https://maps.google.com/..."
            >
            @error('google_maps_url')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="venue-form-group">
            <label for="latitude">Latitude</label>
            <input type="number" step="any" id="latitude" name="latitude" value="{{ old('latitude', $venue->latitude) }}" placeholder="Contoh: -6.331234">
            @error('latitude')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="venue-form-group">
            <label for="longitude">Longitude</label>
            <input type="number" step="any" id="longitude" name="longitude" value="{{ old('longitude', $venue->longitude) }}" placeholder="Contoh: 108.324567">
            @error('longitude')
                <span class="venue-field-error">{{ $message }}</span>
            @enderror
        </div>

        {{-- ================= INFORMASI PERUSAHAAN ================= --}}
        <div class="venue-form-group full-width">
            <div style="display:flex;align-items:center;gap:10px;padding:18px 0 6px;border-top:1px dashed #e3ede6;margin-top:12px;">
                <span style="width:32px;height:32px;border-radius:9px;background:#eef4ff;color:#3566b8;display:grid;place-items:center;">
                    <i class="fa-solid fa-briefcase"></i>
                </span>
                <div>
                    <strong style="display:block;color:#164b31;font-size:15px;">Informasi Perusahaan <span style="font-weight:600;color:#7b8b81;">(opsional)</span></strong>
                    <small style="color:#7b8b81;">Terpisah dari identitas venue. Kosongkan jika dikelola perorangan.</small>
                </div>
            </div>
        </div>

        <div class="venue-form-group">
            <label for="entity_type">Jenis Usaha</label>
            <select id="entity_type" name="entity_type">
                <option value="Perorangan" @selected($selectedEntity === 'Perorangan')>Perorangan</option>
                <option value="Badan Usaha" @selected($selectedEntity === 'Badan Usaha')>Badan Usaha</option>
            </select>
        </div>

        <div class="venue-form-group js-company-field">
            <label for="business_type">Jenis Badan Usaha</label>
            <input type="text" id="business_type" name="business_type" value="{{ old('business_type', $venue->business_type) }}" maxlength="80">
        </div>

        <div class="venue-form-group full-width js-company-field">
            <label for="company_name">Nama Perusahaan / Usaha</label>
            <input type="text" id="company_name" name="company_name" value="{{ old('company_name', $venue->company_name) }}" maxlength="180">
        </div>

        <div class="venue-form-group js-company-field">
            <label for="nib">Nomor NIB</label>
            <input type="text" id="nib" name="nib" value="{{ old('nib', $venue->nib) }}" maxlength="100">
        </div>

        <div class="venue-form-group js-company-field">
            <label for="company_phone">Telepon Perusahaan</label>
            <input type="text" id="company_phone" name="company_phone" value="{{ old('company_phone', $venue->company_phone) }}" maxlength="30">
        </div>

        <div class="venue-form-group full-width js-company-field">
            <label for="company_address">Alamat Perusahaan</label>
            <textarea id="company_address" name="company_address" rows="2">{{ old('company_address', $venue->company_address) }}</textarea>
            <span class="venue-form-help">Alamat perusahaan berbeda dengan alamat venue.</span>
        </div>

        <div class="venue-form-group full-width js-company-field">
            <label for="company_description">Deskripsi Perusahaan</label>
            <textarea id="company_description" name="company_description" rows="3">{{ old('company_description', $venue->company_description) }}</textarea>
        </div>

        {{-- ================= GALERI FOTO ================= --}}
        <div class="venue-form-group full-width">
            <div style="display:flex;align-items:center;gap:10px;padding:18px 0 6px;border-top:1px dashed #e3ede6;margin-top:12px;">
                <span style="width:32px;height:32px;border-radius:9px;background:#e8f8ed;color:#07883e;display:grid;place-items:center;">
                    <i class="fa-solid fa-images"></i>
                </span>
                <div>
                    <strong style="display:block;color:#164b31;font-size:15px;">Galeri Foto Venue</strong>
                    <small style="color:#7b8b81;">Foto utama menjadi cover. Pilih salah satu foto sebagai cover, atau unggah foto baru.</small>
                </div>
            </div>
        </div>

        @if($galleryPaths->count())
            <div class="venue-form-group full-width" id="venueGalleryManager">
                <label style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                    <span>Foto Tersimpan ({{ $galleryPaths->count() }} Foto)</span>
                    <small style="font-weight:600;color:#6b7f75;">Pilih cover & tandai foto yang ingin dihapus</small>
                </label>
                <div class="venue-gallery-grid" style="margin-top:10px;display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,270px));gap:16px;align-items:start;">
                    @foreach($galleryPaths as $path)
                        @php $isCover = $venue->photo === $path; @endphp
                        <div class="venue-gallery-card group {{ $isCover ? 'is-cover' : '' }}" data-gallery-card style="border-radius:16px;overflow:hidden;background:#fff;border:2px solid {{ $isCover ? '#10b981' : '#e5ebe7' }};box-shadow:0 4px 14px rgba(15,23,42,0.05);transition:all .2s ease;{{ $isCover ? 'box-shadow:0 0 0 3px rgba(16,185,129,0.12),0 8px 18px rgba(15,23,42,0.06);' : '' }}">
                            <div style="position:relative;height:150px;width:100%;overflow:hidden;background:#eef4f1;">
                                @if($resolvedPhoto = $pathToUrl($path))
                                    <img src="{{ $resolvedPhoto }}" alt="Foto venue" style="width:100%;height:100%;object-fit:cover;display:block;" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                    <div style="display:none;width:100%;height:100%;align-items:center;justify-content:center;background:#eef4f1;color:#6b7f75;font-size:13px;gap:8px;"><i class="fa-solid fa-image"></i> Foto tidak tersedia</div>
                                @else
                                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#eef4f1;color:#6b7f75;font-size:13px;gap:8px;"><i class="fa-solid fa-image"></i> Foto tidak tersedia</div>
                                @endif

                                <div data-cover-badge style="position:absolute;top:10px;left:10px;{{ $isCover ? '' : 'display:none;' }}">
                                    <span style="display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:rgba(255,255,255,0.96);color:#059669;font-size:11px;font-weight:800;box-shadow:0 4px 10px rgba(15,23,42,0.10);">
                                        <i class="fa-solid fa-circle-check"></i> Cover Utama
                                    </span>
                                </div>

                                <div data-delete-overlay style="display:none;position:absolute;inset:0;background:rgba(255,255,255,0.62);backdrop-filter:blur(1px);align-items:center;justify-content:center;">
                                    <span style="display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border-radius:999px;background:#fff1f2;color:#e11d48;font-size:12px;font-weight:800;border:1px solid #fecdd3;box-shadow:0 6px 14px rgba(15,23,42,0.08);">
                                        <i class="fa-solid fa-trash"></i> Akan Dihapus
                                    </span>
                                </div>
                            </div>

                            <div style="padding:10px 12px;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#fff;">
                                <input type="radio" name="cover_photo" value="{{ $path }}" @checked($isCover) class="sr-only" style="position:absolute;opacity:0;pointer-events:none;width:1px;height:1px;">
                                <input type="checkbox" name="remove_gallery[]" value="{{ $path }}" class="sr-only" style="position:absolute;opacity:0;pointer-events:none;width:1px;height:1px;" data-remove-photo>

                                <button type="button" data-set-cover class="venue-cover-btn" style="flex:1;min-width:0;display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:5px 10px;border-radius:999px;font-size:12px;font-weight:800;cursor:pointer;transition:all .18s ease;{{ $isCover ? 'background:#059669;color:#fff;border:1px solid #059669;' : 'background:#fff;color:#475569;border:1px solid #cbd5e1;' }}">
                                    <span data-cover-btn-icon>{{ $isCover ? '✓' : '☆' }}</span>
                                    <span data-cover-btn-text>{{ $isCover ? 'Cover Aktif' : 'Jadikan Cover' }}</span>
                                </button>

                                <button type="button" data-toggle-delete style="display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:5px 10px;border-radius:10px;font-size:12px;font-weight:800;cursor:pointer;background:#fff1f2;color:#e11d48;border:1px solid #fecdd3;white-space:nowrap;transition:all .18s ease;">
                                    <i class="fa-solid fa-trash-can" data-delete-icon></i>
                                    <span data-delete-text>Hapus</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="venue-form-group full-width">
                <div style="padding:22px;border:1px dashed #b9d9c2;border-radius:14px;background:#f3fbf5;text-align:center;color:#748279;">
                    <i class="fa-solid fa-image" style="font-size:28px;color:#168b50;"></i>
                    <p style="margin:8px 0 0;">Belum ada foto galeri. Unggah foto utama dan beberapa sudut venue.</p>
                </div>
            </div>
        @endif

        <div class="venue-form-group full-width">
            <div class="venue-upload-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;align-items:stretch;margin-top:20px;">
                <div style="display:flex;flex-direction:column;min-width:0;">
                    <label for="photo" style="margin-bottom:8px;">Unggah Foto Utama Baru</label>
                    <label for="photo" id="photoDropzone" style="flex:1;min-height:195px;padding:20px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;border:2px dashed #34d399;background:#ecfdf5;border-radius:12px;text-align:center;cursor:pointer;transition:all .2s ease;">
                        <div style="width:52px;height:52px;border-radius:14px;background:#d1fae5;color:#059669;display:grid;place-items:center;font-size:20px;">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </div>
                        <div>
                            <div style="font-weight:800;color:#065f46;font-size:14px;">Seret & lepas foto utama di sini, atau klik untuk memilih</div>
                            <div style="margin-top:4px;font-size:12px;color:#6b7280;">JPG, PNG, WEBP (Maksimal 5 MB)</div>
                        </div>
                        <span style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:8px;background-color:#059669;color:#ffffff;border:none;font-size:13px;font-weight:600;">
                            <i class="fa-solid fa-file-image"></i> Pilih File
                        </span>
                        <div id="photoFileName" style="font-size:12px;color:#047857;font-weight:700;word-break:break-word;">Belum ada file dipilih</div>
                        <img id="photoPreview" alt="Preview foto utama" style="display:none;max-height:120px;width:auto;max-width:100%;border-radius:10px;border:1px solid #d1fae5;object-fit:cover;">
                    </label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" style="position:absolute;opacity:0;width:1px;height:1px;pointer-events:none;">
                    <span class="venue-form-help">Foto baru akan langsung menjadi cover utama. Format: JPG, PNG, WEBP (Maksimal 5 MB).</span>
                    @error('photo')
                        <span class="venue-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div style="display:flex;flex-direction:column;min-width:0;">
                    <label for="gallery_files" style="margin-bottom:8px;">Unggah Foto Galeri Tambahan</label>
                    <label for="gallery_files" id="galleryDropzone" style="flex:1;min-height:195px;padding:20px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;border:2px dashed #34d399;background:#ecfdf5;border-radius:12px;text-align:center;cursor:pointer;transition:all .2s ease;">
                        <div style="width:52px;height:52px;border-radius:14px;background:#d1fae5;color:#059669;display:grid;place-items:center;font-size:20px;">
                            <i class="fa-solid fa-images"></i>
                        </div>
                        <div>
                            <div style="font-weight:800;color:#065f46;font-size:14px;">Seret & lepas foto galeri di sini, atau klik untuk memilih</div>
                            <div style="margin-top:4px;font-size:12px;color:#6b7280;">Pilih beberapa foto sekaligus (sudut venue, fasilitas, area parkir)</div>
                        </div>
                        <span style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:8px;background-color:#059669;color:#ffffff;border:none;font-size:13px;font-weight:600;">
                            <i class="fa-solid fa-file-image"></i> Pilih File
                        </span>
                        <div id="galleryFileName" style="font-size:12px;color:#047857;font-weight:700;word-break:break-word;">Belum ada file dipilih</div>
                        <div id="galleryPreviewList" style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;"></div>
                    </label>
                    <input type="file" id="gallery_files" name="gallery_files[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" style="position:absolute;opacity:0;width:1px;height:1px;pointer-events:none;">
                    <span class="venue-form-help">Bisa pilih beberapa foto sekaligus (sudut venue, fasilitas, area parkir). Maksimal 20 foto.</span>
                    @error('gallery_files')
                        <span class="venue-field-error">{{ $message }}</span>
                    @enderror
                    @error('gallery_files.*')
                        <span class="venue-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </div>

        <div class="venue-form-footer">
            <div class="venue-footer-note">
                <span style="color:#e04b4b;">*</span>
                Wajib diisi. Pastikan informasi venue sudah benar.
            </div>

            <button type="submit" class="venue-save-button">
                <span>✓</span>
                Simpan Profil Venue
            </button>
        </div>

    </form>
</div>

@if(($context ?? 'venue_admin') !== 'superadmin_manage')
@php
    $isSuperadmin = auth()->check() && auth()->user()->role === 'superadmin';
    $venueIsInactive = strtolower((string) ($venue->status ?? '')) === 'nonaktif';
@endphp
<div class="venue-profile-card" style="margin-top:20px;border:1px solid {{ $venueIsInactive && !$isSuperadmin ? '#bbf7d0' : '#fde2c6' }};">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
        <div>
            @if($isSuperadmin)
                <strong style="color:#b45309;"><i class="fa-solid fa-triangle-exclamation"></i> Hapus Venue Permanen</strong>
                <p style="margin:6px 0 0;color:#718078;font-size:13px;">
                    Venue beserta lapangan dan fotonya akan dihapus permanen. Venue yang sudah memiliki riwayat booking atau penarikan saldo tidak dapat dihapus.
                </p>
            @elseif($venueIsInactive)
                <strong style="color:#166534;"><i class="fa-solid fa-circle-check"></i> Aktifkan Venue Kembali</strong>
                <p style="margin:6px 0 0;color:#718078;font-size:13px;">
                    Venue ini sedang nonaktif. Aktifkan kembali agar venue dapat menerima booking lagi.
                </p>
            @else
                <strong style="color:#b45309;"><i class="fa-solid fa-triangle-exclamation"></i> Nonaktifkan Venue</strong>
                <p style="margin:6px 0 0;color:#718078;font-size:13px;">
                    Venue akan dinonaktifkan sehingga tidak menerima booking baru. Data booking/riwayat tetap aman. Untuk penghapusan permanen, hubungi Super Admin.
                </p>
            @endif
        </div>

        @if($isSuperadmin)
            <form method="POST" action="{{ $deleteAction ?? route('admin.venue-profile.destroy') }}" data-confirm="Hapus venue ini secara permanen? Lapangan dan foto venue juga akan terhapus." data-confirm-title="Hapus Venue Permanen" data-confirm-variant="danger" data-confirm-button="Ya, Hapus Permanen">
                @csrf
                @method('DELETE')
                <input type="hidden" name="venue_id" value="{{ $venue->id }}">
                <button type="submit" class="btn-action-soft btn-soft-rose">
                    <i class="fa-solid fa-trash"></i>
                    Hapus Venue Permanen
                </button>
            </form>
        @elseif($venueIsInactive)
            <form method="POST" action="{{ route('admin.venue-profile.activate') }}" data-confirm="Aktifkan kembali venue ini? Venue akan kembali dapat menerima booking." data-confirm-title="Aktifkan Venue Kembali" data-confirm-variant="success" data-confirm-button="Ya, Aktifkan">
                @csrf
                <input type="hidden" name="venue_id" value="{{ $venue->id }}">
                <button type="submit" class="btn-action-soft btn-soft-emerald">
                    <i class="fa-solid fa-rotate-left"></i>
                    Aktifkan Venue Kembali
                </button>
            </form>
        @else
            <form method="POST" action="{{ $deleteAction ?? route('admin.venue-profile.destroy') }}" data-confirm="Nonaktifkan venue ini? Venue tidak akan menerima booking baru." data-confirm-title="Nonaktifkan Venue" data-confirm-variant="danger" data-confirm-button="Ya, Nonaktifkan">
                @csrf
                @method('DELETE')
                <input type="hidden" name="venue_id" value="{{ $venue->id }}">
                <button type="submit" class="btn-action-soft btn-soft-rose">
                    <i class="fa-solid fa-ban"></i>
                    Nonaktifkan Venue
                </button>
            </form>
        @endif
    </div>
</div>
@endif

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const entity = document.getElementById('entity_type');
    const companyFields = document.querySelectorAll('.js-company-field');

    function updateCompanyFields() {
        if (!entity) return;

        const isCompany = entity.value === 'Badan Usaha';

        companyFields.forEach(function (field) {
            field.style.display = isCompany ? '' : 'none';

            field.querySelectorAll('input, textarea, select').forEach(function (input) {
                input.disabled = !isCompany;
            });
        });
    }

    if (entity) {
        entity.addEventListener('change', updateCompanyFields);
        updateCompanyFields();
    }

    // Tambah cabang olahraga custom
    const addSportBtn = document.getElementById('addVenueSportBtn');
    const sportInput = document.getElementById('customVenueSportInput');
    const sportsGrid = document.getElementById('venueSportsGrid');
    function addVenueSport() {
        if (!sportInput || !sportsGrid) return;
        const val = sportInput.value.trim();
        if (!val) return;
        const exists = Array.from(sportsGrid.querySelectorAll('input[name="sports[]"]')).some(i => i.value.toLowerCase() === val.toLowerCase());
        if (exists) { sportInput.value = ''; return; }
        const id = 'sport_custom_' + Date.now();
        const wrap = document.createElement('div');
        wrap.className = 'venue-sport-option custom-sport-option';
        wrap.innerHTML = '<input type="checkbox" id="'+id+'" name="sports[]" value="'+val.replace(/"/g,'&quot;')+'" checked><label for="'+id+'">'+val.replace(/</g,'&lt;').replace(/>/g,'&gt;')+'</label>';
        sportsGrid.appendChild(wrap);
        sportInput.value = '';
    }
    addSportBtn && addSportBtn.addEventListener('click', addVenueSport);
    sportInput && sportInput.addEventListener('keydown', function(e){ if(e.key==='Enter'){ e.preventDefault(); addVenueSport(); } });

    // Tambah fasilitas custom
    const addFacilityBtn = document.getElementById('addVenueFacilityBtn');
    const facilityInput = document.getElementById('customVenueFacilityInput');
    const facilitiesGrid = document.getElementById('venueFacilitiesGrid');
    function addVenueFacility() {
        if (!facilityInput || !facilitiesGrid) return;
        const val = facilityInput.value.trim();
        if (!val) return;
        const exists = Array.from(facilitiesGrid.querySelectorAll('input[name="facilities[]"]')).some(i => i.value.toLowerCase() === val.toLowerCase());
        if (exists) { facilityInput.value = ''; return; }
        const id = 'facility_custom_' + Date.now();
        const wrap = document.createElement('div');
        wrap.className = 'venue-sport-option custom-facility-option';
        wrap.innerHTML = '<input type="checkbox" id="'+id+'" name="facilities[]" value="'+val.replace(/"/g,'&quot;')+'" checked><label for="'+id+'">'+val.replace(/</g,'&lt;').replace(/>/g,'&gt;')+'</label>';
        facilitiesGrid.appendChild(wrap);
        facilityInput.value = '';
    }
    addFacilityBtn && addFacilityBtn.addEventListener('click', addVenueFacility);
    facilityInput && facilityInput.addEventListener('keydown', function(e){ if(e.key==='Enter'){ e.preventDefault(); addVenueFacility(); } });

    const input = document.getElementById('photo');
    if (!input) return;

    input.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;

        if (!file.type.startsWith('image/')) {
            this.value = '';
            alert('Pilih file gambar JPG, PNG, atau WEBP.');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            this.value = '';
            alert('Ukuran foto maksimal 5 MB.');
        }
    });
});
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapEl = document.getElementById('venueEditMap');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const searchInput = document.getElementById('venueLocationSearch');
    const searchBtn = document.getElementById('venueLocationSearchBtn');
    const currentBtn = document.getElementById('venueUseCurrentLocation');
    const resetBtn = document.getElementById('venueResetLocation');
    const statusEl = document.getElementById('venueMapStatus');
    if (!mapEl || !latInput || !lngInput || typeof L === 'undefined') return;

    const initialLat = parseFloat(latInput.value);
    const initialLng = parseFloat(lngInput.value);
    const hasInitial = Number.isFinite(initialLat) && Number.isFinite(initialLng);
    const defaultCenter = [-2.5, 118.0]; // tampilan Indonesia, bukan koordinat venue
    const center = hasInitial ? [initialLat, initialLng] : defaultCenter;
    const zoom = hasInitial ? 17 : 4;

    const map = L.map('venueEditMap').setView(center, zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = hasInitial ? L.marker(center, { draggable: true }).addTo(map) : null;
    if (!hasInitial) {
        // keep marker but don't force coords into inputs
        latInput.value = latInput.value || '';
        lngInput.value = lngInput.value || '';
    }

    function setStatus(msg, isError) {
        if (!statusEl) return;
        statusEl.textContent = msg || '';
        statusEl.style.color = isError ? '#b42318' : '#166534';
    }

    function setCoords(lat, lng, pan, message) {
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        if (lat < -90 || lat > 90 || lng < -180 || lng > 180) {
            setStatus('Koordinat tidak valid.', true);
            return;
        }
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        if (!marker) { marker = L.marker([lat, lng], { draggable: true }).addTo(map); marker.on('dragend', onMarkerDragEnd); }
        else marker.setLatLng([lat, lng]);
        if (pan) map.setView([lat, lng], Math.max(map.getZoom(), 17));
        if (message) setStatus(message, false);
    }

    // If initial coords existed, normalize display
    if (hasInitial) {
        setCoords(initialLat, initialLng, false, 'Lokasi venue saat ini ditampilkan.');
    } else {
        setStatus('Belum ada koordinat. Klik peta atau gunakan pencarian/lokasi saat ini.', false);
    }

    function onMarkerDragEnd() {
        if (!marker) return;
        const pos = marker.getLatLng();
        setCoords(pos.lat, pos.lng, false, 'Koordinat diperbarui dari posisi marker. Periksa titik sebelum menyimpan.');
    }
    if (marker) marker.on('dragend', onMarkerDragEnd);
    map.on('click', function (e) {
        setCoords(e.latlng.lat, e.latlng.lng, false, 'Koordinat Latitude dan Longitude terisi otomatis dari titik peta.');
    });

    latInput.addEventListener('change', function () {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (Number.isFinite(lat) && Number.isFinite(lng)) setCoords(lat, lng, true, 'Lokasi diperbarui dari input koordinat.');
    });
    lngInput.addEventListener('change', function () {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (Number.isFinite(lat) && Number.isFinite(lng)) setCoords(lat, lng, true, 'Lokasi diperbarui dari input koordinat.');
    });

    const cityInput = document.getElementById('city');
    const provinceInput = document.getElementById('province');
    const centerCityBtn = document.getElementById('venueCenterCity');

    function normAreaName(s) {
        return (s || '').toLowerCase()
            .replace(/\b(kabupaten|kab\.?|kota administrasi|kota adm\.?|kota|provinsi|prov\.?|daerah khusus ibukota|dki)\b/g, ' ')
            .replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
    }
    function areaTokens(name) { const n = normAreaName(name); return n ? n.split(' ').filter(t => t.length >= 3) : []; }
    function getArea() { return { city: (cityInput?.value || '').trim(), province: (provinceInput?.value || '').trim() }; }
    function matchesArea(result, area) {
        const hayNorm = normAreaName(((result.display_name || '') + ' ' + JSON.stringify(result.address || {})));
        const cityTokens = areaTokens(area.city);
        const provTokens = areaTokens(area.province);
        const cityOk = !cityTokens.length || cityTokens.some(t => hayNorm.includes(t));
        const provOk = !provTokens.length || provTokens.some(t => hayNorm.includes(t));
        return cityOk && provOk;
    }
    const resultsBox = document.getElementById('venueLocationResults');
    let activeSearchController = null;
    function normalizeText(value) {
        return (value || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
    }
    function resultText(r) { return [r.display_name, JSON.stringify(r.address || {})].join(' '); }
    function resultScore(r, area) {
        const hay = normalizeText(resultText(r)); let score = 0;
        const city = areaTokens(area.city); const province = areaTokens(area.province);
        city.forEach(t => { if (hay.includes(t)) score += 5; });
        province.forEach(t => { if (hay.includes(t)) score += 3; });
        if (normalizeText(resultText(r)).includes('indonesia')) score += 2;
        return score;
    }
    const venueGeocodeEndpoint = @json(route('venue-geocoding.search'));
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
    function renderLocationResults(results, area) {
        if (!resultsBox) return;
        resultsBox.innerHTML = '';
        if (!results.length) { resultsBox.style.display = 'none'; setStatus('Tidak ada hasil yang cocok. Coba nama desa/kecamatan atau pilih titik langsung pada peta.', true); return; }
        results.slice(0, 8).forEach((r) => {
            const item = document.createElement('button'); item.type = 'button';
            item.style.cssText = 'display:block;width:100%;padding:11px 13px;text-align:left;border:0;border-bottom:1px solid #edf2ee;background:#fff;cursor:pointer;color:#244235';
            const title = document.createElement('strong'); title.textContent = r.name || (r.display_name ? r.display_name.split(',')[0] : 'Lokasi ditemukan'); title.style.cssText = 'display:block;color:#14532d;margin-bottom:2px';
            const address = document.createElement('div'); address.textContent = r.display_name || 'Lokasi ditemukan'; address.style.cssText = 'font-size:12px;color:#334155;line-height:1.4';
            const coords = document.createElement('small'); coords.textContent = `Lat ${Number(r.lat).toFixed(6)} - Long ${Number(r.lon).toFixed(6)} - ${r.source || 'OpenStreetMap'}`; coords.style.color = '#718078';
            item.append(title, address, coords);
            item.addEventListener('click', () => {
                const lat = Number(r.lat), lng = Number(r.lon);
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
                setCoords(lat, lng, true, 'Hasil lokasi dipilih. Periksa dan geser marker ke titik venue yang tepat sebelum menyimpan.');
                if (searchInput) searchInput.value = r.display_name || '';
                const addressField = document.getElementById('address');
                if (addressField && r.display_name) addressField.value = r.display_name;
                resultsBox.style.display = 'none';
            });
            resultsBox.appendChild(item);
        });
        resultsBox.style.display = 'block';
        setStatus(`${results.length} hasil ditemukan. Pilih alamat yang benar; koordinat akan terisi otomatis.`, false);
    }
    async function searchLocation() {
        const q = (searchInput?.value || '').trim(); const area = getArea();
        if (q.length < 3) { setStatus('Masukkan minimal 3 karakter untuk mencari lokasi.', true); return; }
        if (activeSearchController) activeSearchController.abort();
        activeSearchController = new AbortController();
        const currentController = activeSearchController;
        setStatus('Mencari lokasi…', false); if (searchBtn) searchBtn.disabled = true;
        try {
            const results = await geocodeSearch(q, area, currentController.signal);
            if (currentController.signal.aborted) return;
            renderLocationResults(results, area);
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            setStatus(e?.message || 'Pencarian melewati batas waktu atau layanan tidak tersedia. Coba kata kunci lebih singkat, atau tentukan titik pada peta.', true);
        } finally { if (searchBtn) searchBtn.disabled = false; }
    }

    async function centerToArea() {
        const area = getArea();
        if (!area.city || !area.province) { setStatus('Isi kota dan provinsi dulu.', true); return; }
        setStatus(`Memusatkan peta ke ${area.city}, ${area.province}...`, false);
        try {
            const data = await geocodeSearch(`${area.city}, ${area.province}, Indonesia`, area);
            const match = Array.isArray(data) ? (data.find(r => matchesArea(r, area)) || data[0]) : null;
            if (!match) { setStatus(`Area ${area.city}, ${area.province} tidak ditemukan. Silakan klik peta manual.`, true); return; }
            const lat = parseFloat(match.lat); const lng = parseFloat(match.lon);
            if (!isNaN(lat) && !isNaN(lng)) {
                map.setView([lat, lng], 13);
                setStatus(`Peta dipusatkan ke ${area.city}, ${area.province}. Klik peta untuk menentukan titik venue.`, false);
            }
        } catch (e) {
            setStatus('Gagal memusatkan peta. Coba lagi.', true);
        }
    }

    searchBtn && searchBtn.addEventListener('click', searchLocation);
    searchInput && searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); searchLocation(); }
    });
    if (searchInput) {
        let searchTimer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const value = searchInput.value.trim();
            if (resultsBox) resultsBox.style.display = 'none';
            if (value.length >= 3) searchTimer = setTimeout(searchLocation, 450);
        });
    }
    centerCityBtn && centerCityBtn.addEventListener('click', centerToArea);
    if (!hasInitial && (getArea().city || getArea().province)) setTimeout(centerToArea, 350);

    currentBtn && currentBtn.addEventListener('click', function () {
        if (!navigator.geolocation) { setStatus('Browser tidak mendukung geolokasi.', true); return; }
        const originalHtml = currentBtn.innerHTML;
        currentBtn.disabled = true;
        currentBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> Mengambil...';
        setStatus('Mengambil lokasi saat ini...', false);
        function restoreCurrentBtn() { currentBtn.disabled = false; currentBtn.innerHTML = originalHtml; }
        navigator.geolocation.getCurrentPosition(function (pos) {
            setCoords(pos.coords.latitude, pos.coords.longitude, true, 'Lokasi saat ini digunakan. Klik Simpan untuk menyimpan perubahan.');
            restoreCurrentBtn();
        }, function () {
            setStatus('Gagal mengambil lokasi saat ini. Pastikan izin lokasi aktif.', true);
            restoreCurrentBtn();
        }, { enableHighAccuracy: true, timeout: 10000 });
    });

    resetBtn && resetBtn.addEventListener('click', function () {
        if (hasInitial) {
            setCoords(initialLat, initialLng, true, 'Lokasi dikembalikan ke koordinat tersimpan.');
        } else {
            latInput.value = '';
            lngInput.value = '';
            if (marker) { map.removeLayer(marker); marker = null; }
            map.setView(defaultCenter, 4);
            setStatus('Koordinat dikosongkan. Klik peta untuk memilih lokasi.', false);
        }
    });

    // Fix map size when rendered in some layouts
    setTimeout(function () { map.invalidateSize(); }, 200);
});
</script>
@else
    <div class="venue-profile-wrapper" style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:60vh;text-align:center;">
        <div class="venue-alert venue-alert-error" style="max-width:400px;margin-bottom:20px;">
            Anda belum memiliki venue. Silakan ajukan venue terlebih dahulu.
        </div>
        <a href="{{ route('admin.venue-register') }}" class="venue-save-button" style="display:inline-block;">Daftarkan Venue Baru</a>
    </div>
@endif
<script>
(function () {
    function ready(fn) {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
        else fn();
    }

    ready(function () {
        function cards() {
            return Array.from(document.querySelectorAll('[data-gallery-card]'));
        }

        function syncCoverCards() {
            cards().forEach(function (card) {
                var radio = card.querySelector('input[type="radio"][name="cover_photo"]');
                var badge = card.querySelector('[data-cover-badge]');
                var btn = card.querySelector('[data-set-cover]');
                var icon = card.querySelector('[data-cover-btn-icon]');
                var text = card.querySelector('[data-cover-btn-text]');
                var active = !!(radio && radio.checked);

                card.classList.toggle('is-cover', active);
                card.style.border = active ? '2px solid #059669' : '1px solid #e2e8f0';
                card.style.boxShadow = active ? '0 0 0 3px rgba(16,185,129,0.12),0 8px 18px rgba(15,23,42,0.06)' : '0 4px 14px rgba(15,23,42,0.05)';

                if (badge) badge.style.display = active ? 'inline-flex' : 'none';
                if (btn) {
                    btn.style.backgroundColor = active ? '#059669' : '#ffffff';
                    btn.style.color = active ? '#ffffff' : '#334155';
                    btn.style.borderColor = active ? '#059669' : '#cbd5e1';
                    btn.style.border = active ? '1px solid #059669' : '1px solid #cbd5e1';
                }
                if (icon) icon.textContent = active ? '✓' : '☆';
                if (text) text.textContent = active ? 'Cover Aktif' : 'Jadikan Cover';
            });
        }

        function syncDeleteState(card) {
            var removeCb = card.querySelector('[data-remove-photo]');
            var deleteBtn = card.querySelector('[data-toggle-delete]');
            var deleteText = card.querySelector('[data-delete-text]');
            var deleteIcon = card.querySelector('[data-delete-icon]');
            var overlay = card.querySelector('[data-delete-overlay]');
            var img = card.querySelector('img');
            var radio = card.querySelector('input[type="radio"][name="cover_photo"]');
            var marked = !!(removeCb && removeCb.checked);

            if (overlay) overlay.style.display = marked ? 'flex' : 'none';
            if (img) img.style.filter = marked ? 'grayscale(0.8) brightness(0.92)' : '';
            if (deleteBtn) {
                deleteBtn.style.background = marked ? '#e11d48' : '#fff1f2';
                deleteBtn.style.color = marked ? '#fff' : '#e11d48';
                deleteBtn.style.border = marked ? '1px solid #e11d48' : '1px solid #fecdd3';
            }
            if (deleteText) deleteText.textContent = marked ? 'Batal Hapus' : 'Hapus';
            if (deleteIcon) deleteIcon.className = marked ? 'fa-solid fa-rotate-left' : 'fa-solid fa-trash-can';

            if (marked && radio && radio.checked) {
                radio.checked = false;
                var next = cards().find(function (c) {
                    var r = c.querySelector('input[type="radio"][name="cover_photo"]');
                    var cb = c.querySelector('[data-remove-photo]');
                    return r && !(cb && cb.checked);
                });
                if (next) {
                    var nr = next.querySelector('input[type="radio"][name="cover_photo"]');
                    if (nr) nr.checked = true;
                }
            }
        }

        // Event delegation (robust even if DOM changes)
        document.addEventListener('click', function (e) {
            var coverBtn = e.target.closest('[data-set-cover]');
            if (coverBtn) {
                e.preventDefault();
                var card = coverBtn.closest('[data-gallery-card]');
                if (!card) return;
                var radio = card.querySelector('input[type="radio"][name="cover_photo"]');
                var removeCb = card.querySelector('[data-remove-photo]');
                if (!radio) return;
                if (removeCb && removeCb.checked) {
                    removeCb.checked = false;
                    syncDeleteState(card);
                }
                cards().forEach(function (c) {
                    var r = c.querySelector('input[type="radio"][name="cover_photo"]');
                    if (r) r.checked = (c === card);
                });
                syncCoverCards();
                return;
            }

            var deleteBtn = e.target.closest('[data-toggle-delete]');
            if (deleteBtn) {
                e.preventDefault();
                var card2 = deleteBtn.closest('[data-gallery-card]');
                if (!card2) return;
                var cb = card2.querySelector('[data-remove-photo]');
                if (!cb) return;
                cb.checked = !cb.checked;
                syncDeleteState(card2);
                syncCoverCards();
            }
        });

        // Initial sync
        cards().forEach(function (card) { syncDeleteState(card); });
        syncCoverCards();

        // --- Dropzones ---
        function bindDropzone(zoneId, inputId, nameId, previewId, multiple) {
            var zone = document.getElementById(zoneId);
            var input = document.getElementById(inputId);
            var nameEl = document.getElementById(nameId);
            if (!zone || !input) return;

            function setFiles(files) {
                if (!files || !files.length) return;
                var dt = new DataTransfer();
                Array.from(files).forEach(function (f) { dt.items.add(f); });
                input.files = dt.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }

            function renderPreview() {
                var files = Array.from(input.files || []);
                if (nameEl) {
                    if (!files.length) nameEl.textContent = 'Belum ada file dipilih';
                    else if (files.length === 1) nameEl.textContent = files[0].name;
                    else nameEl.textContent = files.length + ' file dipilih: ' + files.slice(0, 2).map(function(f){return f.name;}).join(', ') + (files.length > 2 ? '...' : '');
                }
                var singlePreview = document.getElementById('photoPreview');
                if (!multiple && singlePreview) {
                    if (files[0]) {
                        singlePreview.src = URL.createObjectURL(files[0]);
                        singlePreview.style.display = 'block';
                    } else {
                        singlePreview.removeAttribute('src');
                        singlePreview.style.display = 'none';
                    }
                }
                var list = document.getElementById('galleryPreviewList');
                if (multiple && list) {
                    list.innerHTML = '';
                    files.slice(0, 6).forEach(function (f) {
                        var img = document.createElement('img');
                        img.src = URL.createObjectURL(f);
                        img.style.width = '56px';
                        img.style.height = '56px';
                        img.style.objectFit = 'cover';
                        img.style.borderRadius = '8px';
                        img.style.border = '1px solid #d1fae5';
                        list.appendChild(img);
                    });
                    if (files.length > 6) {
                        var more = document.createElement('div');
                        more.textContent = '+' + (files.length - 6);
                        more.style.cssText = 'width:56px;height:56px;border-radius:8px;background:#ecfdf5;color:#047857;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;border:1px solid #d1fae5;';
                        list.appendChild(more);
                    }
                }
            }

            input.addEventListener('change', renderPreview);
            ['dragenter', 'dragover'].forEach(function (evt) {
                zone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    zone.style.borderColor = '#10b981';
                    zone.style.background = '#ecfdf5';
                });
            });
            ['dragleave', 'drop'].forEach(function (evt) {
                zone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    zone.style.borderColor = '#34d399';
                    zone.style.background = '#ecfdf5';
                });
            });
            zone.addEventListener('drop', function (e) {
                var files = e.dataTransfer && e.dataTransfer.files;
                if (files && files.length) setFiles(multiple ? files : [files[0]]);
            });
        }

        bindDropzone('photoDropzone', 'photo', 'photoFileName', 'photoPreview', false);
        bindDropzone('galleryDropzone', 'gallery_files', 'galleryFileName', 'galleryPreviewList', true);
    });
})();
</script>