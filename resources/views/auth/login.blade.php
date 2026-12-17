
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0d5137">

    <title>{{ __('Masuk') }} - ARENASPORTS</title>

    <link rel="stylesheet" href="{{ asset('user-ui.css') }}">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">

    {{-- Cloudflare Turnstile CAPTCHA --}}
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

    <style>
        /* ===== ARENASPORTS AUTH DESIGN SYSTEM (Reference: Login) ===== */
        :root {
            --as-green: #178653;
            --as-green-dark: #0f6a45;
            --as-deep: #0d5137;
            --as-mint: #e9f8ef;
            --as-paper: #f5f8f5;
            --as-ink: #172b23;
            --as-muted: #718078;
            --as-line: #e6eee8;
            --as-white: #ffffff;
        }

        * { box-sizing: border-box; }

        body.as-auth-page {
            margin: 0;
            min-height: 100vh;
            background: var(--as-paper);
            color: var(--as-ink);
            font-family: 'DM Sans', sans-serif;
        }

        .as-auth-wrap {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        }

        /* --- Left: Hero/Branding --- */
        .as-auth-hero {
            position: relative;
            overflow: hidden;
            background:
                linear-gradient(140deg, rgba(13, 81, 55, 0.88) 0%, rgba(13, 81, 55, 0.62) 55%, rgba(13, 81, 55, 0.48) 100%),
                url("/uploads/courts/20260425184205-jowxfeeo.jpg")
                center 40% / cover no-repeat;
            padding: clamp(32px, 5vw, 72px);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #fff;
            min-height: 100vh;
        }

        .as-auth-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 80% 18%, rgba(23, 134, 83, 0.22), transparent 35%);
            pointer-events: none;
            z-index: 0;
        }

        .as-auth-hero > * { position: relative; z-index: 1; }

        .as-auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-family: 'Manrope', sans-serif;
            color: #fff;
            text-decoration: none;
            width: fit-content;
        }

        .as-auth-brand .u-logo {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            background: var(--as-green);
            color: #fff;
            border-radius: 12px;
            font-size: 20px;
            box-shadow: 0 8px 20px rgba(23, 134, 83, 0.35);
            flex: 0 0 44px;
        }

        .as-auth-brand .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }

        .as-auth-brand .brand-name {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #fff;
        }

        .as-auth-brand .brand-sports { color: #c8f36b; }

        .as-auth-brand .brand-tagline {
            color: #c7e7d3;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.8px;
            margin-top: 4px;
            text-transform: uppercase;
        }

        .as-auth-copy { padding: 28px 0; max-width: 520px; }

        .as-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.16);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            color: #e8f6ee;
            margin-bottom: 20px;
            backdrop-filter: blur(6px);
        }

        .as-auth-copy h1 {
            font: 800 clamp(32px, 4.2vw, 52px)/1.08 'Manrope', sans-serif;
            letter-spacing: -1.8px;
            margin: 0 0 18px;
            color: #fff;
        }

        .as-auth-copy h1 em {
            font-style: italic;
            color: #c8f36b;
        }

        .as-auth-copy p {
            font-size: 15px;
            line-height: 1.85;
            color: #d8eee2;
            max-width: 430px;
            margin: 0;
        }

        /* Glassmorphism feature cards */
        .as-auth-features {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-top: 28px;
        }

        .as-feature-card {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 14px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(8px);
            color: #eef8f2;
        }

        .as-feature-icon {
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: rgba(200, 243, 107, 0.18);
            color: #c8f36b;
            font-size: 15px;
            flex: 0 0 36px;
        }

        .as-feature-card span {
            font-size: 13px;
            font-weight: 700;
            line-height: 1.45;
            color: #f1f8f4;
        }

        /* --- Right: Form --- */
        .as-auth-form {
            background: #ffffff;
            padding: 32px 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .as-auth-card {
            width: 100%;
            max-width: 430px;
            padding: clamp(24px, 4vw, 40px);
            background: #ffffff;
            border: 1px solid #e6eee8;
            border-radius: 22px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.08), 0 4px 10px rgba(23, 134, 83, 0.05);
        }

        .as-auth-mobile-brand {
            display: none;
            font: 800 18px 'Manrope', sans-serif;
            color: var(--as-deep);
            margin-bottom: 24px;
            letter-spacing: -0.5px;
        }

        .as-auth-mobile-brand span { color: var(--as-green); }

        .as-form-kicker {
            display: inline-block;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--as-green);
            margin-bottom: 12px;
        }

        .as-auth-card h2 {
            font: 800 30px/1.2 'Manrope', sans-serif;
            letter-spacing: -0.8px;
            margin: 0 0 10px;
            color: #111827;
        }

        .as-auth-card > p {
            color: var(--as-muted);
            line-height: 1.7;
            margin: 0 0 26px;
            font-size: 14px;
        }

        .as-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.55;
        }

        .as-alert.error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .as-alert.success { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .as-alert i { margin-top: 2px; flex: 0 0 20px; font-size: 16px; }

        .as-field { margin: 18px 0; }

        .as-field label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 700;
            color: #294235;
        }

        .as-input-icon {
            position: relative;
            display: flex;
            align-items: center;
        }

        .as-input-icon > i {
            position: absolute;
            left: 14px;
            color: #7b8f85;
            font-size: 15px;
            z-index: 2;
            pointer-events: none;
        }

        .as-input-icon input,
        .as-field input:not([type="checkbox"]) {
            width: 100%;
            min-height: 48px;
            padding: 12px 14px;
            border: 1px solid #d7e3dc;
            border-radius: 10px; /* rounded-lg */
            background: #fff;
            color: var(--as-ink);
            font: 500 14px 'DM Sans', sans-serif;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .as-input-icon input { padding-left: 44px; padding-right: 44px; }
        .as-input-icon input.no-toggle { padding-right: 14px; }

        .as-input-icon input:focus,
        .as-field input:not([type="checkbox"]):focus {
            border-color: var(--as-green);
            box-shadow: 0 0 0 4px rgba(23, 134, 83, 0.10);
        }

        .as-password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #718078;
            font-size: 15px;
            cursor: pointer;
            padding: 4px;
            z-index: 3;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .as-password-toggle:hover { color: var(--as-green); }

        .as-remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 14px 0 6px;
            flex-wrap: wrap;
        }

        .as-remember-forgot label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #294235;
            font-weight: 600;
            cursor: pointer;
            margin: 0;
        }

        .as-remember-forgot input[type="checkbox"] {
            width: 16px;
            height: 16px;
            margin: 0;
            accent-color: var(--as-green);
            cursor: pointer;
        }

        .as-link {
            font-size: 14px;
            color: var(--as-green);
            font-weight: 700;
            text-decoration: none;
        }
        .as-link:hover { text-decoration: underline; }

        .as-turnstile-wrap {
            display: flex;
            justify-content: center;
            margin: 22px 0;
        }

        .as-btn-primary {
            width: 100%;
            min-height: 48px;
            border-radius: 10px;
            background: var(--as-green);
            color: #fff;
            font-weight: 800;
            font-size: 15px;
            border: none;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(23, 134, 83, 0.18);
            transition: all 0.18s ease;
            font-family: 'DM Sans', sans-serif;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 6px;
        }

        .as-btn-primary:hover {
            background: #15754a;
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(23, 134, 83, 0.25);
        }

        .as-divider {
            margin: 24px 0;
            display: flex;
            align-items: center;
            gap: 14px;
            color: #7b8f85;
            font-size: 12px;
            font-weight: 700;
        }

        .as-divider::before, .as-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e3ece6;
        }

        .as-btn-google {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 48px;
            border: 1px solid #d7e3dc;
            border-radius: 10px;
            background: #fff;
            color: #35483d;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: all 0.18s ease;
        }

        .as-btn-google:hover {
            background: #f7faf8;
            border-color: #b9d7c8;
            color: var(--as-deep);
        }

        .as-btn-google svg { width: 18px; height: 18px; display: block; flex: 0 0 18px; }

        .as-auth-footer-note {
            margin: 22px 0 0;
            font-size: 14px;
            color: #5e6f65;
            text-align: center;
        }

        .as-auth-footer-note a { color: var(--as-green); font-weight: 700; text-decoration: none; }
        .as-auth-footer-note a:hover { text-decoration: underline; }

        .as-security-note {
            margin: 20px 0 0;
            padding: 12px 14px;
            border-radius: 10px;
            background: #f0faf3;
            color: #2c6b44;
            font-size: 12.5px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            line-height: 1.55;
        }
        .as-security-note i { margin-top: 2px; flex: 0 0 18px; }

        /* ---------- Responsive ---------- */
        @media (max-width: 980px) {
            .as-auth-features { grid-template-columns: 1fr; max-width: 420px; }
        }

        @media (max-width: 860px) {
            .as-auth-wrap { grid-template-columns: 1fr; }
            .as-auth-hero {
                min-height: auto;
                padding: 32px 24px 28px;
                justify-content: flex-start;
                gap: 24px;
            }
            .as-auth-copy { padding: 10px 0 6px; }
            .as-auth-form { padding: 28px 20px 40px; }
            .as-auth-mobile-brand { display: block; }
        }

        @media (max-width: 560px) {
            .as-auth-hero { padding: 26px 20px; }
            .as-auth-copy h1 { font-size: 34px; }
            .as-auth-card { padding: 20px 18px; border-radius: 18px; }
            .as-feature-card { padding: 12px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('arena-reference.css') }}">
</head>

<body class="as-auth-page">
<main class="as-auth-wrap">

    <!-- LEFT: Hero / Branding -->
    <section class="as-auth-hero">
        <a class="as-auth-brand" href="{{ route('welcome') }}">
            <span class="u-logo"><i class="fa-solid fa-futbol"></i></span>
            <span class="brand-text">
                <span class="brand-name">ARENA<span class="brand-sports">SPORTS</span></span>
                <span class="brand-tagline">Find Your Game</span>
            </span>
        </a>

        <div class="as-auth-copy">
            <span class="as-hero-badge">
                <i class="fa-solid fa-bolt"></i>
                {{ __('SELAMAT DATANG KEMBALI') }}
            </span>

            <h1>
                {{ __('Selamat Datang') }}<br>
                <em>{{ __('Kembali!') }}</em>
            </h1>

            <p>
                {{ __('Masuk untuk melanjutkan aktivitas olahraga Anda.') }}
            </p>
        </div>

        <div class="as-auth-features">
            <div class="as-feature-card">
                <div class="as-feature-icon"><i class="fa-solid fa-location-dot"></i></div>
                <span>{{ __('Venue pilihan') }}</span>
            </div>
            <div class="as-feature-card">
                <div class="as-feature-icon"><i class="fa-solid fa-calendar-check"></i></div>
                <span>{{ __('Booking mudah') }}</span>
            </div>
            <div class="as-feature-card">
                <div class="as-feature-icon"><i class="fa-solid fa-trophy"></i></div>
                <span>{{ __('Poin & reward') }}</span>
            </div>
        </div>
    </section>

    <!-- RIGHT: Form -->
    <section class="as-auth-form">
        <div class="as-auth-card">

            <div class="as-auth-mobile-brand">ARENA<span>SPORTS</span></div>

            <span class="as-form-kicker">{{ __('Selamat datang kembali') }}</span>
            <h2>{{ __('Masuk ke Akun Anda') }}</h2>
            <p>            {{ __('Nikmati kemudahan booking lapangan olahraga.') }}</p>

            @if(session('error'))
                <div class="as-alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('success'))
                <div class="as-alert success">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->has('captcha'))
                <div class="as-alert error">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>{{ $errors->first('captcha') }}</span>
                </div>
            @endif

            @if($errors->any() && !$errors->has('captcha'))
                <div class="as-alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf

                <div class="as-field">
                    <label for="email">{{ __('Alamat email') }}</label>
                    <div class="as-input-icon">
                        <i class="fa-regular fa-envelope"></i>
                        <input id="email" class="no-toggle" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="email" autofocus>
                    </div>
                </div>

                <div class="as-field">
                    <label for="password">{{ __('Password') }}</label>
                    <div class="as-input-icon has-trailing-icon">
                        <i class="fa-solid fa-lock"></i>
                        <input id="password" type="password" name="password" placeholder="{{ __('Masukkan password') }}" required minlength="8" autocomplete="current-password">
                        <button class="as-password-toggle" type="button" id="togglePassword" aria-label="Tampilkan password">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                    <div id="passwordHint" style="margin-top:8px;font-size:12px;color:#94a3b8;display:flex;align-items:center;gap:7px;">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Password minimal 8 karakter.</span>
                    </div>

                    <div class="as-remember-forgot">
                        <label for="remember">
                            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                            {{ __('Ingat saya') }}
                        </label>
                        <a href="{{ route('password.request') }}" class="as-link">{{ __('Lupa Password?') }}</a>
                    </div>
                </div>

                <div class="as-turnstile-wrap">
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>
                </div>

                <button class="as-btn-primary" type="submit">
                    {{ __('Masuk ke ArenaSports') }}
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <div class="as-divider"><span>{{ __('atau lanjutkan dengan') }}</span></div>

            <a class="as-btn-google" href="{{ route('auth.google.redirect') }}">
                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.72 1.22 9.22 3.6l6.9-6.9C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l8.04 6.24C12.5 13.02 17.77 9.5 24 9.5z"/>
                    <path fill="#4285F4" d="M46.5 24.5c0-1.64-.15-3.22-.43-4.74H24v9h12.64c-.55 2.96-2.2 5.48-4.7 7.18l7.2 5.59C43.36 37.64 46.5 31.6 46.5 24.5z"/>
                    <path fill="#FBBC05" d="M10.6 28.54A14.5 14.5 0 0 1 9.5 24c0-1.58.27-3.1.76-4.54l-8.04-6.24A23.93 23.93 0 0 0 0 24c0 3.87.93 7.53 2.56 10.78l8.04-6.24z"/>
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.78l-7.2-5.59c-2 1.34-4.56 2.12-8.7 2.12-6.23 0-11.5-3.52-13.4-8.46l-8.04 6.24C6.51 42.62 14.62 48 24 48z"/>
                </svg>
                {{ __('Masuk dengan Google') }}
            </a>

            <p class="as-auth-footer-note">
                {{ __('Belum punya akun?') }}
                <a href="{{ route('register') }}">{{ __('Daftar gratis') }}</a>
            </p>

            <div class="as-security-note">
                <i class="fa-solid fa-shield-halved"></i>
                <span>
                    Dengan masuk, kamu menyetujui
                    <a href="{{ route('terms') }}" style="color:#1f6a4a;font-weight:700;text-decoration:underline">Syarat &amp; Ketentuan</a>
                    serta
                    <a href="{{ route('privacy') }}" style="color:#1f6a4a;font-weight:700;text-decoration:underline">Kebijakan Privasi</a>
                    ArenaSports.
                </span>
            </div>

        </div>
    </section>

</main>

<script>
    const passwordInput = document.getElementById('password');
    const passwordHint = document.getElementById('passwordHint');

    function syncPasswordHint() {
        if (!passwordInput || !passwordHint) return;
        const len = passwordInput.value.length;
        if (len === 0) {
            passwordHint.style.color = '#94a3b8';
            passwordHint.innerHTML = '<i class="fa-solid fa-circle-info"></i><span>Password minimal 8 karakter.</span>';
            return;
        }
        if (len < 8) {
            passwordHint.style.color = '#dc2626';
            passwordHint.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i><span>Password minimal 8 karakter.</span>';
            return;
        }
        passwordHint.style.color = '#16a34a';
        passwordHint.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>Password sudah memenuhi syarat.</span>';
    }

    passwordInput?.addEventListener('input', syncPasswordHint);
    passwordInput?.addEventListener('focus', syncPasswordHint);
    syncPasswordHint();

    document.getElementById('togglePassword')?.addEventListener('click', function () {
        const input = document.getElementById('password');
        const icon = this.querySelector('i');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        this.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
</script>
</body>
</html>