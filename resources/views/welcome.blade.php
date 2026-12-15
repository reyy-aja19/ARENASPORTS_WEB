<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#064e3b">

    <meta name="description" content="ArenaSports adalah platform untuk menemukan lapangan olahraga, melakukan booking, dan bergabung dengan komunitas olahraga.">

    <title>ArenaSports | Temukan Permainanmu</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('arena-reference.css') }}">

    <style>
        :root {
            --bg: #f8fafc;
            --panel: #ffffff;
            --panel-light: #f1f7f3;
            --lime: #10b981;
            --green: #059669;
            --white: #17352a;
            --muted: #64748b;
            --line: #e5ece7;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 90px;
        }

        body {
            background: var(--bg);
            color: var(--white);
            font-family: 'DM Sans', sans-serif;
            overflow-x: hidden;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button, a {
            -webkit-tap-highlight-color: transparent;
        }

        .wrap {
            width: min(1180px, calc(100% - 48px));
            margin: auto;
        }

        /* NAVBAR */

        .nav {
            min-height: 82px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            font-family: Manrope, sans-serif;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -.8px;
            white-space: nowrap;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 13px;
            background: var(--lime);
            color: #09211b;
            display: grid;
            place-items: center;
            font-size: 21px;
        }

        .brand-sports {
            color: var(--lime);
        }

        .navlinks {
            display: flex;
            align-items: center;
            gap: 25px;
            color: #d1ddd6;
            font-size: 12px;
            font-weight: 600;
        }

        .navlinks a:hover {
            color: var(--lime);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px 19px;
            border-radius: 11px;
            font-size: 12px;
            font-weight: 800;
            border: 1px solid transparent;
            transition: .2s ease;
            cursor: pointer;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--lime);
            color: #0a211b;
        }

        .btn-primary:hover {
            background: #dcff94;
        }

        .btn-ghost {
            border-color: var(--line);
            background: rgba(255,255,255,.04);
            color: white;
        }

        /* HERO */

        .hero {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            min-height: 570px;
            border: 1px solid var(--line);
            border-radius: 27px;
            display: flex;
            align-items: center;
            background: var(--panel);
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -2;
            background:
                linear-gradient(
                    90deg,
                    rgba(5,23,20,.97) 0%,
                    rgba(5,23,20,.86) 43%,
                    rgba(5,23,20,.20) 100%
                ),
                url("/uploads/courts/20260425184506-MlwtaxLe.jpg")
                center 45% / cover;
        }

        .hero::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background: radial-gradient(
                circle at 75% 15%,
                rgba(200,241,105,.13),
                transparent 28%
            );
            pointer-events: none;
        }

        .hero-content {
            max-width: 690px;
            padding: 75px 7%;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: var(--lime);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--lime);
            box-shadow: 0 0 0 5px rgba(200,241,105,.12);
        }

        .hero h1 {
            font: 800 clamp(42px, 6vw, 72px)/1.08 Manrope, sans-serif;
            letter-spacing: -3px;
            margin: 24px 0 20px;
        }

        .hero h1 span {
            color: var(--lime);
        }

        .hero-description {
            max-width: 510px;
            color: #d0dcd5;
            font-size: 15px;
            line-height: 1.9;
            margin-bottom: 28px;
        }

        .hero-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .hero-buttons .btn {
            padding: 15px 20px;
        }

        .hero-note {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 32px;
            color: #c4d4cb;
            font-size: 11px;
        }

        .hero-note i {
            color: var(--lime);
        }

        .floating-card {
            position: absolute;
            right: 5%;
            bottom: 9%;
            width: 220px;
            padding: 19px;
            border: 1px solid rgba(255,255,255,.22);
            border-radius: 17px;
            background: rgba(7,27,25,.82);
            backdrop-filter: blur(14px);
            box-shadow: 0 20px 50px #00100d66;
        }

        .floating-card small {
            color: var(--lime);
            font-weight: 800;
            letter-spacing: 1px;
        }

        .floating-card h3 {
            font: 800 19px Manrope;
            margin: 13px 0 7px;
        }

        .floating-card p {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.7;
        }

        /* STATS */

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1px;
            background: var(--line);
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: hidden;
            margin: 24px 0 90px;
        }

        .stat {
            min-height: 125px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 16px;
            background: #0b211d;
        }

        .stat-icon {
            width: 49px;
            height: 49px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: rgba(200,241,105,.11);
            color: var(--lime);
            border-radius: 14px;
            font-size: 20px;
        }

        .stat strong {
            display: block;
            font: 800 16px Manrope;
        }

        .stat span {
            display: block;
            color: #91a69b;
            font-size: 11px;
            margin-top: 6px;
        }

        /* SECTION */

        .section {
            margin-bottom: 90px;
        }

        .section-heading {
            margin-bottom: 30px;
        }

        .section-heading h2 {
            font: 800 clamp(28px, 4vw, 39px)/1.2 Manrope;
            letter-spacing: -1.5px;
            margin-top: 13px;
        }

        .section-heading p {
            max-width: 650px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.9;
            margin-top: 12px;
        }

        /* ABOUT */

        .about-grid {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 25px;
            align-items: stretch;
        }

        .about-main {
            padding: 34px;
            border: 1px solid var(--line);
            border-radius: 20px;
            background: linear-gradient(145deg, #12352c, #0d251f);
        }

        .about-main h3 {
            font: 800 23px Manrope;
            margin-bottom: 15px;
        }

        .about-main p {
            color: var(--muted);
            font-size: 13px;
            line-height: 2;
            margin-bottom: 13px;
        }

        .about-side {
            display: grid;
            gap: 13px;
        }

        .about-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 20px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: rgba(255,255,255,.035);
        }

        .about-item i {
            width: 39px;
            height: 39px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: rgba(200,241,105,.12);
            color: var(--lime);
        }

        .about-item h4 {
            font: 700 14px Manrope;
            margin-bottom: 6px;
        }

        .about-item p {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.7;
        }

        /* FEATURES */

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .feature {
            min-height: 210px;
            padding: 26px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: linear-gradient(
                145deg,
                rgba(255,255,255,.055),
                rgba(255,255,255,.015)
            );
            transition: .2s ease;
        }

        .feature:hover {
            transform: translateY(-4px);
            border-color: rgba(200,241,105,.4);
        }

        .feature-icon {
            width: 47px;
            height: 47px;
            display: grid;
            place-items: center;
            background: var(--lime);
            color: #0b241c;
            border-radius: 14px;
            font-size: 20px;
        }

        .feature h3 {
            font: 800 16px Manrope;
            margin: 20px 0 9px;
        }

        .feature p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.9;
        }

        /* HOW IT WORKS */

        .steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .step {
            position: relative;
            padding: 24px 19px;
            border: 1px solid var(--line);
            border-radius: 17px;
            background: var(--panel);
        }

        .step-number {
            width: 35px;
            height: 35px;
            display: grid;
            place-items: center;
            border-radius: 11px;
            background: var(--lime);
            color: #0b241c;
            font: 800 14px Manrope;
        }

        .step h3 {
            font: 800 14px Manrope;
            margin: 19px 0 9px;
        }

        .step p {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.8;
        }

        /* CTA */

        .cta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            padding: 38px;
            border-radius: 22px;
            background: var(--lime);
            color: #0b241c;
            margin-bottom: 85px;
        }

        .cta h2 {
            font: 800 clamp(23px, 3vw, 33px) Manrope;
            letter-spacing: -1px;
            margin-bottom: 9px;
        }

        .cta p {
            color: #34503a;
            font-size: 13px;
            line-height: 1.7;
        }

        .cta .btn {
            flex-shrink: 0;
            background: #0b241c;
            color: white;
        }

        /* FOOTER */

        .footer {
            border-top: 1px solid var(--line);
            background: #061512;
            padding: 60px 0 20px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr 1fr 1.2fr;
            gap: 35px;
            padding-bottom: 40px;
        }

        .footer-brand {
            font: 800 20px Manrope;
            margin-bottom: 15px;
        }

        .footer-brand span {
            color: var(--lime);
        }

        .footer-description {
            max-width: 280px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.9;
        }

        .footer-column h4 {
            font: 800 13px Manrope;
            margin-bottom: 18px;
            color: white;
        }

        .footer-links {
            display: grid;
            gap: 13px;
        }

        .footer-links a {
            color: var(--muted);
            font-size: 12px;
            transition: .2s;
        }

        .footer-links a:hover {
            color: var(--lime);
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 14px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .contact-item i {
            width: 17px;
            color: var(--lime);
            margin-top: 2px;
        }

        .socials {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 18px;
        }

        .socials span {
            width: 37px;
            height: 37px;
            display: grid;
            place-items: center;
            border: 1px solid var(--line);
            border-radius: 11px;
            color: var(--lime);
            background: rgba(255,255,255,.035);
        }

        .footer-bottom {
            border-top: 1px solid var(--line);
            padding-top: 19px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            color: #82978c;
            font-size: 11px;
        }

        .footer-bottom strong {
            color: #dce9df;
        }

        /* RESPONSIVE */

        @media(max-width: 950px) {
            .navlinks {
                gap: 13px;
                font-size: 11px;
            }

            .footer-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .steps {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 700px) {
            .wrap {
                width: calc(100% - 30px);
            }

            .nav {
                min-height: 72px;
            }

            .navlinks {
                display: none;
            }

            .brand {
                font-size: 18px;
            }

            .brand-mark {
                width: 36px;
                height: 36px;
            }

            .nav-actions {
                gap: 6px;
            }

            .nav-actions .btn {
                padding: 10px 11px;
                font-size: 10px;
            }

            .hero {
                min-height: 630px;
                border-radius: 20px;
            }

            .hero::before {
                background:
                    linear-gradient(
                        90deg,
                        rgba(5,23,20,.94),
                        rgba(5,23,20,.55)
                    ),
                    url("/uploads/courts/20260425184506-MlwtaxLe.jpg")
                    center / cover;
            }

            .hero-content {
                padding: 45px 23px 190px;
            }

            .hero h1 {
                font-size: 43px;
                letter-spacing: -2px;
            }

            .hero-description {
                font-size: 13px;
            }

            .floating-card {
                left: 23px;
                right: 23px;
                bottom: 20px;
                width: auto;
            }

            .stats {
                grid-template-columns: 1fr;
                margin: 20px 0 65px;
            }

            .stat {
                min-height: 95px;
                padding: 17px 20px;
            }

            .section {
                margin-bottom: 65px;
            }

            .about-grid {
                grid-template-columns: 1fr;
            }

            .about-main {
                padding: 25px;
            }

            .features {
                grid-template-columns: 1fr;
            }

            .feature {
                min-height: unset;
            }

            .steps {
                grid-template-columns: 1fr 1fr;
            }

            .cta {
                padding: 27px 23px;
                align-items: flex-start;
                flex-direction: column;
                margin-bottom: 60px;
            }

            .footer-grid {
                grid-template-columns: 1fr 1fr;
                gap: 30px 18px;
            }

            .footer-bottom {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media(max-width: 400px) {
            .steps {
                grid-template-columns: 1fr;
            }

            .brand {
                font-size: 16px;
            }

            .nav-actions .btn {
                padding: 9px;
                font-size: 9px;
            }

            .hero h1 {
                font-size: 37px;
            }

            .footer-grid {
                grid-template-columns: 1fr;
            }
        }

        @media(prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            *, *::before, *::after {
                transition: none !important;
            }
        }
    </style>
</head>

<body class="landing-page">

    <!-- NAVBAR -->
    <header class="wrap nav">

        <a href="{{ route('welcome') }}" class="brand">
            <span class="brand-mark">
                <i class="fa-solid fa-futbol"></i>
            </span>

            <span>
                ARENA<span class="brand-sports">SPORTS</span>
            </span>
        </a>

        <nav class="navlinks">
            <a class="active" href="{{ route('welcome') }}">Beranda</a>
            <a href="{{ route('user.venues') }}">Cari Venue</a>
            <a href="{{ route('user.courts') }}">Cari Lapangan</a>
            <a href="{{ route('user.openmatches') }}">Open Match &amp; Event</a>
            <a href="#tentang">Tentang</a>
        </nav>

        <div class="nav-actions">
            @if(!empty($dashboardUrl))
                <a class="btn btn-primary" href="{{ $dashboardUrl }}">
                    Dashboard <i class="fa-solid fa-gauge-high"></i>
                </a>
            @else
                <a class="btn btn-ghost" href="{{ route('login') }}">
                    Masuk
                </a>

                <a class="btn btn-primary" href="{{ route('register') }}">
                    Daftar <i class="fa-solid fa-arrow-right"></i>
                </a>
            @endif
        </div>

    </header>


    <main class="wrap">

        <!-- HERO -->
        <section class="hero">

            <div class="hero-content">

                <div class="eyebrow">
                    <span class="dot"></span>
                    ARENASPORTS · BOOKING OLAHRAGA
                </div>

                <h1>
                    Booking Lapangan<br>
                    Olahraga Jadi <span>Lebih Mudah.</span>
                </h1>

                <p class="hero-description">
                    Temukan dan pesan lapangan favoritmu dengan cepat,
                    aman, dan praktis. Semua kebutuhan olahragamu dalam
                    satu platform.
                </p>

                <div class="hero-buttons">

                    <a href="{{ route('user.venues') }}" class="btn btn-primary">
                        Jelajahi Venue
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>


                </div>

                

            </div>

            <form class="hero-search" id="cari-lapangan" method="GET" action="{{ route('user.courts') }}">
                <label class="hero-search-field">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <span>
                        <strong>Lokasi</strong>
                        <select name="lokasi" id="landingLokasi">
                            <option value="">Semua lokasi</option>
                            @foreach(($cities ?? collect()) as $city)
                                <option value="{{ $city }}" @selected(request('lokasi') === $city)>{{ $city }}</option>
                            @endforeach
                        </select>
                    </span>
                    <button type="button" id="landingGpsBtn" title="Gunakan lokasi saya" aria-label="Gunakan lokasi saya"
                            style="margin-left:auto;border:0;background:#e9f7ee;color:#15803d;width:34px;height:34px;border-radius:9px;cursor:pointer;flex:0 0 34px">
                        <i class="fa-solid fa-crosshairs"></i>
                    </button>
                </label>

                <label class="hero-search-field">
                    <i class="fa-solid fa-futbol" aria-hidden="true"></i>
                    <span>
                        <strong>Olahraga</strong>
                        <select name="jenis">
                            <option value="">Pilih olahraga</option>
                            @forelse(($sports ?? collect()) as $sport)
                                <option value="{{ $sport }}" @selected(request('jenis') === $sport)>{{ $sport }}</option>
                            @empty
                                <option value="Futsal">Futsal</option>
                                <option value="Badminton">Badminton</option>
                            @endforelse
                        </select>
                    </span>
                </label>

                <label class="hero-search-field">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <span>
                        <strong>Tanggal</strong>
                        <input type="date" name="date" min="{{ now()->toDateString() }}">
                    </span>
                </label>

                <button class="hero-search-submit" type="submit">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    Cari
                </button>
            </form>

        </section>

        @php
            $featuredVenues = collect();
            foreach (($promos ?? collect()) as $promo) {
                foreach (($promo->venues ?? collect()) as $venue) {
                    $featuredVenues->push($venue);
                }
                if ($promo->venue) {
                    $featuredVenues->push($promo->venue);
                }
            }
            $featuredVenues = $featuredVenues->unique('id')->take(3)->values();
            $featuredPromoSummaries = app(\App\Services\PromoService::class)
                ->promoSummariesForVenues($featuredVenues->pluck('id')->all());
            $highlightPromo = ($promos ?? collect())->first();
        @endphp

        <section class="landing-section" id="venue-pilihan">
            <div class="landing-section-heading">
                <div>
                    <span class="section-kicker">PILIHAN TERBAIK</span>
                    <h2>Venue Pilihan</h2>
                    <p>Lapangan terbaik untuk aktivitas olahraga Anda.</p>
                </div>
                <a class="section-link" href="{{ route('user.venues') }}">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
            </div>

            @if($featuredVenues->isNotEmpty())
                <div class="landing-venue-grid">
                    @foreach($featuredVenues as $venue)
                        @include('user.partials.venue-card', ['venue' => $venue, 'variant' => 'detailed', 'promoSummary' => ($featuredPromoSummaries ?? collect())->get($venue->id)])
                    @endforeach
                </div>
            @else
                <a class="landing-venue-empty" href="{{ route('user.venues') }}">
                    <span><i class="fa-solid fa-building-circle-check"></i></span>
                    <strong>Temukan venue di dekat Anda</strong>
                    <small>Lihat pilihan lokasi, fasilitas, dan harga lapangan.</small>
                    <span class="empty-link">Jelajahi venue <i class="fa-solid fa-arrow-right"></i></span>
                </a>
            @endif
        </section>

        <a class="landing-promo-banner" href="{{ route('promos.index') }}">
            <span class="promo-icon"><i class="fa-solid fa-ticket"></i></span>
            <span class="promo-copy">
                <strong>{{ $highlightPromo?->name ?? 'Promo Spesial!' }}</strong>
                <small>{{ $highlightPromo?->description ?: 'Temukan penawaran menarik untuk booking lapangan favoritmu.' }}</small>
            </span>
            <span class="promo-action">Lihat Promo <i class="fa-solid fa-arrow-right"></i></span>
        </a>

        <section class="landing-community-grid" id="fitur">
            <article class="landing-community-card">
                <div class="landing-section-heading compact">
                    <div>
                        <h2><i class="fa-solid fa-people-group"></i> Open Match</h2>
                        <p>Cari lawan bermain dan temukan teman baru.</p>
                    </div>
                    <a class="section-link" href="{{ route('user.openmatches') }}">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="community-preview">
                    <span class="community-icon"><i class="fa-solid fa-futbol"></i></span>
                    <span class="community-copy">
                        <strong>Siap bermain bersama?</strong>
                        <small>Jelajahi pertandingan terbuka yang tersedia.</small>
                    </span>
                    <span class="community-avatars" aria-label="Komunitas ArenaSports">
                        <i class="fa-solid fa-user"></i>
                        <i class="fa-solid fa-user"></i>
                        <i class="fa-solid fa-user"></i>
                    </span>
                    <a href="{{ route('user.openmatches') }}">Gabung <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </article>

            <article class="landing-community-card rewards-card">
                <div class="landing-section-heading compact">
                    <div>
                        <h2><i class="fa-solid fa-gift"></i> Arena Rewards</h2>
                        <p>Kumpulkan poin dan tukarkan dengan reward menarik.</p>
                    </div>
                    <a class="section-link" href="{{ route('user.rewards') }}">Lihat Reward <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <a class="reward-preview" href="{{ route('user.rewards') }}">
                    <span class="reward-coin"><i class="fa-solid fa-coins"></i></span>
                    <span><strong>Dapatkan Poin Setiap Booking!</strong><small>Jelajahi reward yang tersedia.</small></span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </article>
        </section>

    </main>


    <!-- FOOTER -->
        @include('layouts.partials.site-footer')

    <script src="{{ asset('nav-scroll.js') }}"></script>

    <script>
    (function () {
        const button = document.getElementById('landingGpsBtn');
        if (!button) return;
        const venuesUrl = @json(route('user.venues'));
        button.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung layanan lokasi GPS.');
                return;
            }
            const original = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    window.location.href = venuesUrl + '?lat=' + encodeURIComponent(pos.coords.latitude) + '&lng=' + encodeURIComponent(pos.coords.longitude);
                },
                function () {
                    alert('Lokasi tidak dapat diambil. Silakan pilih kota pada dropdown atau izinkan akses lokasi.');
                    button.disabled = false;
                    button.innerHTML = original;
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 }
            );
        });
    })();
    </script>

</body>
</html>
