
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#073e2b">

    <title>{{ __('Masuk') }} · ARENASPORTS</title>

    <link rel="stylesheet" href="{{ asset('user-ui.css') }}">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">

    {{-- Cloudflare Turnstile CAPTCHA --}}
    <script
        src="https://challenges.cloudflare.com/turnstile/v0/api.js"
        async
        defer>
    </script>
</head>

<body class="u-login-page">

<main class="u-auth u-auth-premium">

    <section class="u-auth-hero">

        <a class="u-brand" href="{{ route('welcome') }}">
            <span class="u-logo">
                <i class="fa-solid fa-futbol"></i>
            </span>

            <span>
                ARENA<span style="color:#a5efbf">SPORTS</span>
                <small style="color:#c7e7d3">FIND YOUR GAME</small>
            </span>
        </a>

        <div class="u-auth-copy">

            <span class="u-auth-kicker">
                <i class="fa-solid fa-bolt"></i>
                YOUR GAME STARTS HERE
            </span>

            <h1>
                {{ __('Temukan lapangan.') }}<br>
                <em>{{ __('Bangun momen.') }}</em>
            </h1>

            <p>
                {{ __('Lanjutkan perjalanan olahraga bersama ArenaSports.') }}
            </p>

            <div class="u-auth-benefits">
                <span>
                    <i class="fa-solid fa-location-dot"></i>
                    {{ __('Venue pilihan') }}
                </span>

                <span>
                    <i class="fa-solid fa-calendar-check"></i>
                    {{ __('Booking mudah') }}
                </span>

                <span>
                    <i class="fa-solid fa-trophy"></i>
                    {{ __('Poin & reward') }}
                </span>
            </div>

        </div>

        <div class="u-auth-footnote">
            © {{ date('Y') }} ArenaSports · Play more, worry less.
        </div>

    </section>

    <section class="u-auth-form">

        <div class="u-auth-card">

            <div class="u-auth-mobile-brand">
                ARENA<span>SPORTS</span>
            </div>

            <span class="u-form-kicker">
                {{ __('Selamat datang kembali') }}
            </span>

            <h2>{{ __('Masuk ke akunmu') }}</h2>

            <p class="u-login-subtitle">
                {{ __('Lanjutkan perjalanan olahraga bersama ArenaSports.') }}
            </p>

            {{-- Pesan error dan success --}}
            @if(session('error'))
                <div class="u-alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div class="u-alert success">
                    <i class="fa-solid fa-circle-check"></i>
                    {{ session('success') }}
                </div>
            @endif

            {{-- Pesan error CAPTCHA --}}
            @if($errors->has('captcha'))
                <div class="u-alert error">
                    <i class="fa-solid fa-shield-halved"></i>
                    {{ $errors->first('captcha') }}
                </div>
            @endif

            {{-- Pesan error validasi lainnya --}}
            @if($errors->any() && !$errors->has('captcha'))
                <div class="u-alert error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf

                {{-- Email --}}
                <div class="u-field">
                    <label for="email">{{ __('Alamat email') }}</label>

                    <div class="u-input-icon">
                        <i class="fa-regular fa-envelope"></i>

                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            required
                            autocomplete="email"
                            autofocus>
                    </div>
                </div>

                {{-- Password --}}
                <div class="u-field" id="passwordField">
                    <label for="password">{{ __('Password') }}</label>

                    <div class="u-input-icon">
                        <i class="fa-solid fa-lock"></i>

                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="{{ __('Masukkan password') }}"
                            required
                            minlength="8"
                            autocomplete="current-password">

                        <button
                            class="u-password-toggle"
                            type="button"
                            id="togglePassword"
                            aria-label="Tampilkan password">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                    
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:10px;">
                        <label for="remember" style="display:inline-flex; align-items:center; gap:8px; font-size:14px; color:#073e2b; font-weight:600; cursor:pointer; user-select:none;">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                style="width:16px; height:16px; margin:0; accent-color:#178653; cursor:pointer;">
                            {{ __('Ingat saya') }}
                        </label>

                        <a href="{{ route('password.request') }}"
                           style="font-size:14px; color:#073e2b; font-weight:600; text-decoration:none;">
                            {{ __('Lupa Password?') }}
                        </a>
                    </div>
                </div>

                {{-- Cloudflare Turnstile CAPTCHA --}}
                <div style="display:flex; justify-content:center; margin:18px 0;">
                    <div
                        class="cf-turnstile"
                        data-sitekey="{{ config('services.turnstile.site_key') }}"
                        data-theme="light">
                    </div>
                </div>

                {{-- Tombol Login --}}
                <button class="u-btn u-login-submit" type="submit">
                    {{ __('Masuk ke ArenaSports') }}
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

            </form>

            <div class="u-login-divider">
                <span>{{ __('atau lanjutkan dengan') }}</span>
            </div>

            {{-- Login WhatsApp --}}
            <a class="u-google-login" href="{{ route('phone.login') }}">
                <i class="fa-brands fa-whatsapp"></i>
                {{ __('Masuk dengan nomor WhatsApp') }}
            </a>

            {{-- Login Google --}}
            <a class="u-google-login" href="{{ route('auth.google.redirect') }}">
                <i class="fa-brands fa-google"></i>
                {{ __('Masuk dengan Google') }}
            </a>

            <p class="u-register-prompt">
                {{ __('Belum punya akun?') }}
                <a href="{{ route('register') }}">{{ __('Daftar gratis') }}</a>
            </p>

            <div class="u-login-security">
                <i class="fa-solid fa-shield-halved"></i>
                {{ __('Akun dan informasi kamu dilindungi.') }}
            </div>

        </div>

    </section>

</main>

{{-- Script tampilkan/sembunyikan password --}}
<script>
    const passwordInput = document.getElementById('password');
    const passwordHint = document.getElementById('passwordHint');
    const passwordError = document.getElementById('passwordError');
    const loginForm = passwordInput?.closest('form');

    function validatePassword() {
        if (!passwordInput) return true;
        const value = passwordInput.value || '';
        const tooShort = value.length > 0 && value.length < 8;
        if (passwordError) passwordError.style.display = tooShort ? 'block' : 'none';
        if (passwordHint) passwordHint.style.color = tooShort ? '#dc2626' : '#64748b';
        passwordInput.style.borderColor = tooShort ? '#dc2626' : '';
        return !tooShort;
    }

    passwordInput?.addEventListener('input', validatePassword);
    passwordInput?.addEventListener('blur', validatePassword);
    loginForm?.addEventListener('submit', function (e) {
        if ((passwordInput?.value || '').length < 8) {
            e.preventDefault();
            validatePassword();
            if (passwordError) passwordError.style.display = 'block';
            passwordInput?.focus();
        }
    });

    document.getElementById('togglePassword')?.addEventListener('click', function () {
        const input = document.getElementById('password');
        const icon = this.querySelector('i');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        this.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
</script>

@include('layouts.partials.site-footer')

</body>
</html>
