@extends('layouts.user')

@section('content')

<style>
    /* =========================================
       ARENASPORTS USER HOME
    ========================================= */

    .uh-page {
        position: relative;
        isolation: isolate;
        color: #183d2c;
        padding: 8px 0 45px;
        background: #f8fafc;
    }

    .uh-page *,
    .uh-page *::before,
    .uh-page *::after {
        box-sizing: border-box;
    }

    /* ORNAMEN HIJAU */
    .uh-page::before {
        content: "";
        position: absolute;
        top: 250px;
        left: -90px;
        width: 230px;
        height: 230px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(35,166,95,.10), transparent 70%);
        z-index: -1;
        pointer-events: none;
    }

    .uh-page::after {
        content: "";
        position: absolute;
        top: 650px;
        right: -90px;
        width: 260px;
        height: 260px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(35,166,95,.09), transparent 70%);
        z-index: -1;
        pointer-events: none;
    }

    /* HERO */
    .uh-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 25px;
        min-height: 340px;
        padding: 38px 40px;
        border-radius: 23px;
        background: linear-gradient(112deg, #064e3b 0%, #047857 62%, #059669 100%);
        color: #fff;
        box-shadow: 0 14px 32px rgba(6,78,59,.18);
    }

    .uh-hero::before {
        content: "";
        position: absolute;
        inset: 0;
        background:
            linear-gradient(90deg, rgba(6,78,59,.16), rgba(6,78,59,.38)),
            url('{{ asset("uploads/courts/20260425184506-MlwtaxLe.jpg") }}') center 48% / cover no-repeat;
        opacity: .24;
        pointer-events: none;
    }

    .uh-hero::after {
        content: "";
        position: absolute;
        width: 390px;
        height: 390px;
        top: -210px;
        right: 21%;
        border: 1px solid rgba(255,255,255,.12);
        border-radius: 50%;
        box-shadow: 0 0 0 35px rgba(255,255,255,.035), 0 0 0 70px rgba(255,255,255,.025);
        pointer-events: none;
    }

    .uh-hero-content {
        position: relative;
        z-index: 1;
        flex: 1 1 auto;
        max-width: 700px;
    }

    .uh-kicker {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        border-radius: 30px;
        background: rgba(255,255,255,.13);
        color: #e2ffeb;
        font-size: 12px;
        font-weight: 800;
    }

    .uh-hero h1 {
        margin: 12px 0 8px;
        color: #fff;
        font-size: clamp(28px,4vw,42px);
        font-weight: 900;
        line-height: 1.15;
    }

    .uh-hero p {
        max-width: 620px;
        margin: 0 0 20px;
        color: #e0f6e7;
        font-size: 14px;
        line-height: 1.7;
    }

    .uh-hero-cta {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 12px 18px;
        border-radius: 11px;
        background: #fff;
        color: #087344 !important;
        text-decoration: none !important;
        font-size: 13px;
        font-weight: 850;
        transition: .2s;
    }

    .uh-hero-cta:hover {
        background: #e4f8e9;
        transform: translateY(-2px);
    }

    .uh-hero-visual {
        position: relative;
        z-index: 1;
        width: min(310px, 30%);
        flex: 0 0 min(310px, 30%);
        padding: 22px;
        border: 1px solid rgba(255,255,255,.27);
        border-radius: 20px;
        background: rgba(255,255,255,.13);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.2), 0 14px 34px rgba(2,34,22,.12);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
    }

    .uh-hero-summary-kicker {
        display: flex;
        align-items: center;
        gap: 8px;
        color: rgba(255,255,255,.8);
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 1.2px;
        text-transform: uppercase;
    }

    .uh-hero-summary-kicker i {
        color: #a7f3d0;
    }

    .uh-hero-visual > strong {
        display: block;
        margin-top: 12px;
        color: #fff;
        font-size: 17px;
        line-height: 1.35;
    }

    .uh-hero-summary-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0,1fr));
        gap: 10px;
        margin-top: 18px;
    }

    .uh-hero-summary-item {
        padding: 11px 12px;
        border: 1px solid rgba(255,255,255,.16);
        border-radius: 12px;
        background: rgba(4,58,39,.2);
    }

    .uh-hero-summary-item small {
        display: block;
        color: rgba(255,255,255,.72);
        font-size: 10px;
    }

    .uh-hero-summary-item strong {
        display: block;
        margin-top: 4px;
        color: #fff;
        font-size: 19px;
        font-weight: 800;
    }

    /* STATISTIK */
    .uh-stats {
        display: grid;
        grid-template-columns: repeat(3,minmax(0,1fr));
        gap: 16px;
        margin: 22px 0 32px;
    }

    .uh-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px 20px;
        border: 1px solid rgba(148,163,184,.32);
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 5px 18px rgba(15,23,42,.045);
    }

    .uh-stat-icon {
        display: grid;
        place-items: center;
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        border-radius: 13px;
        background: #ecfdf5;
        color: #059669;
        font-size: 17px;
    }

    .uh-stat small {
        display: block;
        color: #78867d;
        font-size: 12px;
    }

    .uh-stat strong {
        display: block;
        margin-top: 3px;
        color: #064e3b;
        font-size: 24px;
        font-weight: 800;
    }

    .uh-stat strong small {
        font-size: 11px;
        font-weight: 700;
    }

    /* SECTION */
    .uh-section {
        margin: 30px 0;
    }

    .uh-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 17px;
    }

    .uh-section-head h2 {
        margin: 0;
        color: #164b31;
        font-size: 22px;
        font-weight: 850;
    }

    .uh-section-head p {
        margin: 5px 0 0;
        color: #78867d;
        font-size: 13px;
        line-height: 1.5;
    }

    .uh-link {
        color: #087747 !important;
        text-decoration: none !important;
        font-size: 13px;
        font-weight: 800;
        white-space: nowrap;
        transition: color .18s ease, transform .18s ease;
    }

    .uh-link:hover {
        color: #064f32 !important;
        transform: translateX(2px);
    }

    .uh-link i {
        transition: transform .18s ease;
    }

    .uh-link:hover i {
        transform: translateX(3px);
    }

    .uh-venue-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .uh-venue-title i {
        display: inline-grid;
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        place-items: center;
        border-radius: 10px;
        background: #ecfdf5;
        color: #059669 !important;
        font-size: 15px;
    }

    /* =========================================
       VENUE CARD - FIX FOTO DAN INFORMASI
    ========================================= */

    .uh-page .uh-cards {
        display: grid !important;
        grid-template-columns: repeat(2,minmax(0,1fr)) !important;
        align-items: stretch !important;
        gap: 22px !important;
    }

    /* Venue pilihan di dashboard: lebih ringkas, mirip halaman cari venue */
    .uh-page .uh-venue-cards-home {
        grid-template-columns: repeat(3,minmax(0,1fr)) !important;
        gap: 20px !important;
    }
    .uh-page .uh-venue-cards-home .vc-media {
        aspect-ratio: 16 / 9 !important;
    }
    .uh-page .uh-venue-cards-home .vc-body {
        padding: 16px !important;
        gap: 10px !important;
    }
    .uh-page .uh-venue-cards-home .vc-name {
        font-size: 16px !important;
        min-height: 0 !important;
    }
    .uh-page .uh-venue-cards-home .vc-foot {
        padding: 0 16px 16px !important;
    }
    @media (max-width: 1100px) {
        .uh-page .uh-venue-cards-home { grid-template-columns: repeat(2,minmax(0,1fr)) !important; }
    }
    @media (max-width: 640px) {
        .uh-page .uh-venue-cards-home { grid-template-columns: 1fr !important; gap: 14px !important; }
    }

    .uh-quick-actions {
        position: relative;
        z-index: 10;
        display: grid;
        grid-template-columns: repeat(4, minmax(0,1fr));
        gap: 14px;
        margin: -32px 18px 28px;
    }

    .uh-quick-action {
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 17px;
        border: 1px solid #f1f5f9;
        border-radius: 15px;
        background: #fff;
        box-shadow: 0 5px 16px rgba(15,23,42,.07);
        color: inherit;
        text-decoration: none;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }

    .uh-quick-action:hover {
        transform: translateY(-4px);
        border-color: #d1fae5;
        box-shadow: 0 12px 24px rgba(15,23,42,.1);
    }

    .uh-quick-icon {
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        display: grid;
        place-items: center;
        border-radius: 12px;
        background: #ecfdf5;
        color: #059669;
        font-size: 17px;
    }

    .uh-quick-copy {
        min-width: 0;
    }

    .uh-quick-copy strong {
        display: block;
        color: #123b28;
        font-size: 13px;
        line-height: 1.35;
    }

    .uh-quick-copy small {
        display: block;
        margin-top: 4px;
        color: #71847a;
        font-size: 11px;
        line-height: 1.35;
    }

    .uh-page .uh-card {
        display: flex !important;
        flex-direction: column !important;
        position: relative !important;
        min-width: 0 !important;
        height: auto !important;
        overflow: hidden !important;
        border: 1px solid #dceee2 !important;
        border-radius: 21px !important;
        background: #fff !important;
        box-shadow: 0 7px 22px rgba(19,80,49,.07) !important;
        transition: transform .25s ease, box-shadow .25s ease;
        isolation: isolate;
    }

    .uh-page .uh-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(19,80,49,.13) !important;
    }

    /* FOTO VENUE */
    .uh-page .uh-card-img {
        display: block !important;
        position: relative !important;
        flex: 0 0 245px !important;
        width: 100% !important;
        height: 245px !important;
        min-height: 245px !important;
        max-height: 245px !important;
        overflow: hidden !important;
        margin: 0 !important;
        padding: 0 !important;
        background: linear-gradient(135deg,#d9f3e1,#a8dfbd) !important;
        color: #168b50;
    }

    .uh-page .uh-card-img img {
        display: block !important;
        position: relative !important;
        inset: auto !important;
        width: 100% !important;
        height: 100% !important;
        max-width: none !important;
        max-height: none !important;
        object-fit: cover !important;
        object-position: center center !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        transform: none;
        transition: transform .4s ease;
    }

    .uh-page .uh-card:hover .uh-card-img img {
        transform: scale(1.04);
    }

    .uh-photo-label {
        position: absolute !important;
        top: 15px !important;
        left: 15px !important;
        z-index: 3 !important;
        display: inline-flex !important;
        align-items: center;
        gap: 6px;
        padding: 9px 13px;
        border-radius: 30px;
        background: #e7fff0;
        color: #087747;
        font-size: 11px;
        font-weight: 850;
        box-shadow: 0 3px 12px rgba(0,0,0,.12);
    }

    .uh-photo-placeholder {
        display: flex !important;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        color: #168b50;
        font-size: 55px;
    }

    /* INFORMASI DI BAWAH FOTO */
    .uh-page .uh-card-body {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        position: relative !important;
        inset: auto !important;
        flex: 1 1 auto !important;
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 22px !important;
        overflow: hidden !important;
        transform: none !important;
        border: 0 !important;
        border-radius: 0 !important;
        background: linear-gradient(145deg,#fff 65%,#effbf2) !important;
        z-index: 2 !important;
    }

    .uh-page .uh-card-body > * {
        position: relative !important;
        inset: auto !important;
        transform: none !important;
        z-index: 1 !important;
    }

    .uh-page .uh-card-body h3 {
        display: block !important;
        margin: 10px 0 12px !important;
        color: #153c2c !important;
        font-size: 20px !important;
        line-height: 1.35 !important;
        font-weight: 850 !important;
    }

    .uh-page .uh-tag {
        display: inline-flex !important;
        align-items: center;
        align-self: flex-start;
        width: fit-content;
        max-width: 100%;
        padding: 7px 12px;
        border-radius: 30px;
        background: #e2f6e8;
        color: #087747;
        font-size: 11px;
        line-height: 1.4;
        font-weight: 800;
    }

    .uh-page .uh-meta {
        display: flex !important;
        align-items: flex-start !important;
        gap: 9px !important;
        margin: 7px 0 !important;
        color: #718078 !important;
        font-size: 13px !important;
        line-height: 1.55 !important;
    }

    .uh-page .uh-meta i {
        flex: 0 0 15px;
        margin-top: 3px;
        color: #168b50 !important;
        text-align: center;
    }

    .uh-court-info {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 13px 0;
        padding: 12px 14px;
        border-radius: 12px;
        background: #eff9f2;
        color: #17633e;
        font-size: 13px;
        font-weight: 800;
    }

    .uh-court-info i {
        color: #148653;
        font-size: 17px;
    }

    .uh-page .uh-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 9px !important;
        width: 100% !important;
        min-height: 49px !important;
        margin-top: auto !important;
        padding: 12px 16px !important;
        border: 0 !important;
        border-radius: 12px !important;
        background: #13864f !important;
        color: #fff !important;
        text-decoration: none !important;
        font-size: 13px !important;
        font-weight: 850 !important;
        transition: background .2s, transform .2s;
    }

    .uh-page .uh-btn:hover {
        background: #075d38 !important;
        transform: translateY(-2px) !important;
    }

    /* PANEL BOOKING DAN OPEN MATCH */
    .uh-columns {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 20px;
        margin-top: 30px;
    }

    .uh-panel {
        min-width: 0;
        padding: 21px;
        border: 1px solid #e1eee5;
        border-radius: 19px;
        background: linear-gradient(145deg,#fff,#f5fbf6);
        box-shadow: 0 5px 17px rgba(24,75,48,.06);
    }

    .uh-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 13px 0;
        border-bottom: 1px solid #eaf1ec;
    }

    .uh-row:last-child {
        border-bottom: 0;
    }

    .uh-row strong {
        color: #214b34;
        font-size: 13px;
    }

    .uh-empty {
        padding: 23px 17px;
        text-align: center;
        border: 1px dashed #b9d9c2;
        border-radius: 13px;
        background: #f3fbf5;
        color: #78867d;
        font-size: 13px;
    }

    .uh-joined {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        flex: 0 0 auto;
        padding: 7px 10px;
        border-radius: 30px;
        background: #e5e7eb;
        color: #667078;
        font-size: 10px;
        font-weight: 800;
    }

    .uh-available {
        display: inline-flex;
        align-items: center;
        flex: 0 0 auto;
        padding: 7px 10px;
        border-radius: 30px;
        background: #e2f6e8;
        color: #087747;
        font-size: 10px;
        font-weight: 800;
    }

    /* RESPONSIVE */
    @media(max-width: 850px) {
        .uh-page .uh-cards:not(.uh-venue-cards-home) {
            grid-template-columns: 1fr !important;
        }

        .uh-page .uh-venue-cards-home {
            grid-template-columns: repeat(2,minmax(0,1fr)) !important;
        }

        .uh-stats {
            grid-template-columns: repeat(2,minmax(0,1fr));
        }

        .uh-columns {
            grid-template-columns: 1fr;
        }

        .uh-quick-actions {
            grid-template-columns: repeat(2,minmax(0,1fr));
        }

        .uh-hero {
            gap: 20px;
            padding: 32px;
        }

        .uh-hero-visual {
            width: 270px;
            flex-basis: 270px;
        }
    }

    @media(max-width: 550px) {
        .uh-page .uh-venue-cards-home {
            grid-template-columns: 1fr !important;
            gap: 14px !important;
        }

        .uh-hero {
            display: block;
            min-height: 0;
            padding: 27px 22px;
            border-radius: 17px;
        }

        .uh-hero-visual {
            width: 100%;
            margin-top: 22px;
            padding: 16px;
        }

        .uh-quick-actions {
            gap: 10px;
            margin: -24px 8px 24px;
        }

        .uh-quick-action {
            gap: 10px;
            padding: 12px;
        }

        .uh-quick-icon {
            width: 38px;
            height: 38px;
            flex-basis: 38px;
            font-size: 15px;
        }

        .uh-quick-copy strong {
            font-size: 12px;
        }

        .uh-quick-copy small {
            font-size: 10px;
        }

        .uh-stats {
            grid-template-columns: 1fr;
        }

        .uh-section-head {
            align-items: flex-start;
            flex-direction: column;
        }

        .uh-page .uh-card-img {
            flex-basis: 205px !important;
            height: 205px !important;
            min-height: 205px !important;
            max-height: 205px !important;
        }

        .uh-page .uh-card-body {
            padding: 18px !important;
        }

        .uh-page .uh-card-body h3 {
            font-size: 18px !important;
        }

        .uh-panel {
            padding: 16px;
        }
    }

    
</style>

<div class="uh-page">

    {{-- HERO --}}
    <section class="uh-hero">
        <div class="uh-hero-content">
            <span class="uh-kicker">
                <i class="fa-solid fa-futbol"></i>
                ARENASPORTS · FIND YOUR GAME
            </span>

            <h1>
                {{ __('Halo,') }} {{ $user->name }}!
                <br>{{ __('Siap bermain hari ini?') }}
            </h1>

            <p>
                {{ __('Temukan venue olahraga, pilih lapangan yang sesuai, booking jadwal favoritmu, dan ajak pemain lain bergabung lewat Open Match.') }}
            </p>

            <a class="uh-hero-cta" href="{{ route('user.venues') }}">
                {{ __('Jelajahi Venue') }}
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <aside class="uh-hero-visual" aria-label="Ringkasan ArenaSports">
            <span class="uh-hero-summary-kicker">
                <i class="fa-solid fa-sparkles"></i>
                ARENASPORTS SNAPSHOT
            </span>
            <strong>Siap untuk permainan berikutnya?</strong>
            <div class="uh-hero-summary-grid">
                <div class="uh-hero-summary-item">
                    <small>Venue aktif</small>
                    <strong>{{ $venueCount }}</strong>
                </div>
                <div class="uh-hero-summary-item">
                    <small>Saldo poin</small>
                    <strong>{{ number_format($user->points) }}</strong>
                </div>
            </div>
        </aside>
    </section>

    {{-- QUICK ACTIONS GRID --}}
    <div class="uh-quick-actions">
        <a class="uh-quick-action" href="{{ route('user.venues') }}">
            <span class="uh-quick-icon">
                <i class="fa-solid fa-location-crosshairs"></i>
            </span>
            <span class="uh-quick-copy">
                <strong>{{ __('Venue Terdekat') }}</strong>
                <small>{{ __('Cari dengan GPS') }}</small>
            </span>
        </a>

        <a class="uh-quick-action" href="{{ route('user.courts') }}">
            <span class="uh-quick-icon">
                <i class="fa-solid fa-futbol"></i>
            </span>
            <span class="uh-quick-copy">
                <strong>{{ __('Sewa Lapangan') }}</strong>
                <small>{{ __('Futsal, & Badminton') }}</small>
            </span>
        </a>

        <a class="uh-quick-action" href="{{ route('user.openmatches') }}">
            <span class="uh-quick-icon">
                <i class="fa-solid fa-users"></i>
            </span>
            <span class="uh-quick-copy">
                <strong>{{ __('Open Match') }}</strong>
                <small>Gabung teman main</small>
            </span>
        </a>

        <a class="uh-quick-action" href="{{ route('user.openmatches') . '#event-resmi' }}">
            <span class="uh-quick-icon">
                <i class="fa-solid fa-trophy"></i>
            </span>
            <span class="uh-quick-copy">
                <strong>Event Resmi</strong>
                <small>Turnamen berhadiah</small>
            </span>
        </a>
    </div>

    {{-- BANNER STATUS PENGAJUAN VENUE JIKA ADA --}}
    @if(isset($pendingVenueApp) && $pendingVenueApp)
        <div style="background:linear-gradient(110deg, #fefce8, #fffbeb); border:1px solid #fde047; border-radius:18px; padding:18px 24px; margin-bottom:24px; display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; box-shadow:0 6px 20px rgba(234,179,8,.08);">
            <div style="display:flex; align-items:center; gap:14px;">
                <div style="width:44px; height:44px; border-radius:12px; background:#facc15; color:#713f12; display:grid; place-items:center; font-size:20px; flex-shrink:0;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div>
                    <strong style="color:#713f12; font-size:15px; display:block;">Pengajuan Venue "{{ $pendingVenueApp->venue_name }}" Sedang Ditinjau</strong>
                    <span style="color:#854d0e; font-size:13px;">Status: <strong>{{ ucfirst($pendingVenueApp->status) }}</strong>. Tim Superadmin sedang memverifikasi data dan dokumen venuemu.</span>
                </div>
            </div>
            <a href="{{ route('user.venue-application') }}" class="u-btn" style="background:#ca8a04; color:#fff; text-decoration:none; padding:10px 18px; font-size:13px; border-radius:10px; font-weight:700;">
                {{ __('Lihat Detail Status') }}
            </a>
        </div>
    @endif

    {{-- STATISTIK --}}
    <section class="uh-stats">

        <div class="uh-stat">
            <span class="uh-stat-icon">
                <i class="fa-solid fa-calendar-check"></i>
            </span>
            <div>
                <small>Total booking kamu</small>
                <strong>{{ $user->bookings()->count() }}</strong>
            </div>
        </div>

        <div class="uh-stat">
            <span class="uh-stat-icon">
                <i class="fa-solid fa-coins"></i>
            </span>
            <div>
                <small>Saldo poin</small>
                <strong>
                    {{ number_format($user->points) }}
                    <small style="display:inline;color:#168b50">poin</small>
                </strong>
            </div>
        </div>

        <div class="uh-stat">
            <span class="uh-stat-icon">
                <i class="fa-solid fa-building"></i>
            </span>
            <div>
                <small>Venue aktif</small>
                <strong>{{ $venueCount }}</strong>
            </div>
        </div>

    </section>

    {{-- VENUE PILIHAN --}}
    <section class="uh-section">

        <div class="uh-section-head">
            <div>
                <h2 class="uh-venue-title">
                    <i class="fa-solid fa-store" style="color:#168b50"></i>
                    Venue pilihan
                </h2>
                <p>
                    Pilih venue untuk melihat
                    lapangan yang tersedia di dalamnya.
                </p>
            </div>

            <a class="uh-link" href="{{ route('user.venues') }}">
                Lihat semua
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="uh-cards uh-venue-cards-home">
            @forelse($venues as $venue)
                @include('user.partials.venue-card', ['venue' => $venue, 'variant' => 'detailed'])
            @empty
                <div class="uh-empty" style="grid-column:1/-1">
                    <i class="fa-solid fa-store" style="font-size:30px;color:#168b50;margin-bottom:10px"></i>
                    <p>Belum ada venue aktif yang tersedia.</p>
                </div>
            @endforelse
        </div>

    </section>

    {{-- HIGHLIGHT EVENT RESMI DARI VENUE ADMIN --}}
    @if(isset($upcomingEvents) && $upcomingEvents->isNotEmpty())
        <section class="uh-section" style="margin-top:20px;">
            <div class="uh-section-head">
                <div>
                    <h2>
                        <i class="fa-solid fa-trophy" style="color:#d97706"></i>
                        Event &amp; Turnamen Resmi
                    </h2>
                    <p>Kompetisi olahraga resmi berhadiah dari mitra venue ArenaSports.</p>
                </div>
                <a class="uh-link" href="{{ route('user.openmatches') }}#event-resmi">
                    Lihat semua event
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:18px;">
                @foreach($upcomingEvents as $ev)
                    <div style="background:#fff; border:1px solid #e0ece4; border-radius:18px; padding:20px; box-shadow:0 8px 24px rgba(0,0,0,.04); display:flex; flex-direction:column; justify-content:space-between; border-top:4px solid #168653;">
                        <div>
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                                <span style="font-size:11px; font-weight:800; background:#e8f7ec; color:#146c43; padding:4px 8px; border-radius:20px;">
                                    <i class="fa-solid fa-shield-halved"></i> Resmi
                                </span>
                                <span style="font-size:11px; font-weight:700; background:#f3f4f6; color:#4b5563; padding:4px 8px; border-radius:20px;">
                                    {{ $ev->jenis }}
                                </span>
                            </div>
                            <h3 style="margin:0 0 8px; font-size:16px; color:#143e26;">{{ $ev->title }}</h3>
                            <p style="margin:0 0 12px; font-size:12px; color:#6b7280; line-height:1.5;">
                                <i class="fa-regular fa-calendar"></i> {{ $ev->tanggal?->format('d M Y') }} &nbsp;·&nbsp;
                                <i class="fa-solid fa-location-dot"></i> {{ $ev->lokasi }}
                            </p>
                            @if($ev->deskripsi)
                                <p style="margin:0 0 12px; font-size:12px; color:#374151; line-height:1.5; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                                    {{ $ev->deskripsi }}
                                </p>
                            @endif
                        </div>
                        <a href="{{ route('user.events.detail', $ev) }}" style="display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:9px 14px; border-radius:10px; background:#168653; color:#fff; font-size:12px; font-weight:700; text-decoration:none; text-align:center;">
                            Detail &amp; Pendaftaran
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- BOOKING DAN OPEN MATCH --}}
    <section class="uh-columns">

        {{-- BOOKING TERBARU --}}
        {{-- BOOKING AKTIF --}}
        <div class="uh-panel">

            <div class="uh-section-head">
                <div>
                    <h2>
                        <i class="fa-solid fa-ticket" style="color:#168b50"></i>
                        Booking aktif
                    </h2>
                    <p>Tiket booking yang masih akan datang / sedang berjalan.</p>
                </div>

                <a class="uh-link" href="{{ route('user.bookings') }}">
                    Semua
                </a>
            </div>

            @forelse($activeBookings as $booking)
                @php
                    $bookingSlots = $booking->slots && $booking->slots->count() ? $booking->slots : collect();
                    $timeLabel = $bookingSlots->isNotEmpty()
                        ? $bookingSlots->pluck('start_time')->map(fn($t) => substr((string) $t, 0, 5))->implode(', ')
                        : substr((string) $booking->start_time, 0, 5) . '–' . substr((string) $booking->end_time, 0, 5);
                @endphp

                <div class="uh-row">
                    <div>
                        <strong>
                            {{ $booking->lapangan?->nama ?? 'Lapangan' }}
                        </strong>

                        <p class="uh-meta">
                            <i class="fa-regular fa-calendar"></i>
                            {{ $booking->booking_date?->format('d M Y') }}
                            &bull;
                            {{ $timeLabel }}
                        </p>
                    </div>

                    <span class="uh-tag">
                        {{ $booking->status }}
                    </span>
                </div>

            @empty

                <div class="uh-empty">
                    Belum ada booking aktif. Tiket akan muncul setelah kamu booking.
                </div>

            @endforelse

        </div>

        {{-- OPEN MATCH --}}
        <div class="uh-panel">

            <div class="uh-section-head">
                <div>
                    <h2>
                        <i class="fa-solid fa-people-group" style="color:#168b50"></i>
                        Open Match
                    </h2>
                    <p>Temukan teman bermain.</p>
                </div>

                <a class="uh-link" href="{{ route('user.openmatches') }}">
                    Jelajahi
                </a>
            </div>

            @forelse($matches as $openMatch)

                @php
                    $joined = in_array(
                        (int)$openMatch->id,
                        array_map('intval', $joinedMatchIds ?? []),
                        true
                    ) || (int)($openMatch->booking?->user_id ?? 0) === (int)$user->id;
                @endphp

                <div class="uh-row">

                    <div style="min-width:0">
                        <strong>{{ $openMatch->title }}</strong>

                        <p class="uh-meta">
                            <i class="fa-solid fa-medal"></i>
                            {{ $openMatch->jenis }}
                        </p>

                        <p class="uh-meta">
                            <i class="fa-regular fa-calendar"></i>
                            {{ $openMatch->tanggal?->format('d M Y') }}
                            ·
                            {{ substr($openMatch->start_time,0,5) }}
                            –
                            {{ substr($openMatch->end_time,0,5) }}
                        </p>

                        <p class="uh-meta">
                            <i class="fa-solid fa-location-dot"></i>
                            {{ $openMatch->booking?->lapangan?->lokasi ?: ($openMatch->booking?->lapangan?->venue?->address ?? 'Lokasi belum tersedia') }}
                        </p>
                    </div>

                    @if($joined)
                        <span class="uh-joined">
                            <i class="fa-solid fa-check"></i>
                            Sudah bergabung
                        </span>
                    @else
                        <span class="uh-available">
                            {{ $openMatch->jumlah_bergabung }}/{{ $openMatch->jumlah_pemain }}
                        </span>
                    @endif

                </div>

            @empty

                <div class="uh-empty">
                    Belum ada Open Match yang tersedia.
                </div>

            @endforelse

        </div>

    </section>

    @include('user.partials.promo-styles')
    @if($promos->isNotEmpty())
        <section class="promo-section-wrap" style="padding-left:0;padding-right:0;">
            <div class="promo-section-head">
                <div>
                    <h2>Promo Menarik di Sekitarmu</h2>
                    <p>Penawaran aktif yang bisa langsung dipakai saat booking.</p>
                </div>
                <a href="{{ route('promos.index') }}">Lihat semua promo <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="promo-cards">
                @foreach($promos as $promo)
                    @include('user.partials.promo-card', ['promo' => $promo])
                @endforeach
            </div>
        </section>
    @endif

</div>

@endsection