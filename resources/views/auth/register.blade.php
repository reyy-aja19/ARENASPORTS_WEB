
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#073e2b">

    <title>{{ __('Daftar') }} - ARENASPORTS</title>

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

    <style>
        .u-register-card .u-field {
            margin: 13px 0;
        }

        .u-register-card .u-field input {
            min-height: 44px;
        }

        .u-register-card .u-field label {
            margin-bottom: 6px;
        }

        .u-register-card .u-register-submit {
            margin-top: 8px;
        }

        .u-register-card .u-register-options {
            display: grid;
            gap: 9px;
            margin-top: 12px;
        }

        .u-register-card .u-register-options a {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 45px;
            padding: 11px;
            border: 1px solid #dfe9e2;
            border-radius: 11px;
            color: #35483d;
            text-decoration: none;
            font-size: 12px;
            font-weight: 800;
        }

        .u-register-card .u-register-options a:hover {
            background: #f3faf5;
        }

        .u-register-card .u-register-login {
            text-align: center;
            margin: 17px 0 0;
            font-size: 12px;
        }

        @media(max-width: 650px) {
            .u-register-card {
                padding: 22px 19px;
            }
        }
    </style>
</head>

<body class="u-login-page">

<main class="u-auth u-auth-premium">

    <!-- PANEL KIRI -->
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
                JOIN OUR COMMUNITY
            </span>

            <h1>
                {{ __('Mulai perjalananmu.') }}<br>
                <em>{{ __('Temukan permainan.') }}</em>
            </h1>

            <p>
                {{ __('Buat akun dan mulai pengalaman olahraga yang lebih mudah.') }}
            </p>

            <div class="u-auth-benefits">
                <span><i class="fa-solid fa-location-dot"></i> {{ __('Venue pilihan') }}</span>
                <span><i class="fa-solid fa-calendar-check"></i> {{ __('Booking mudah') }}</span>
                <span><i class="fa-solid fa-trophy"></i> {{ __('Poin & reward') }}</span>
            </div>

        </div>

        <div class="u-auth-footnote">
            &copy; {{ date('Y') }} ArenaSports - Play more, worry less.
        </div>

    </section>

    <!-- PANEL KANAN -->
    <section class="u-auth-form">

        <div class="u-auth-card u-register-card">

            <div class="u-auth-mobile-brand">
                ARENA<span>SPORTS</span>
            </div>

            <span class="u-form-kicker">
                {{ __('Buat akun baru') }}
            </span>

            <h2>{{ __('Daftar ArenaSports') }}</h2>

            <p>
                {{ __('Buat akun dan mulai pengalaman olahraga yang lebih mudah.') }}
            </p>

            {{-- Pesan error --}}
            @if(session('error'))
                <div class="u-alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ session('error') }}
                </div>
            @endif

            {{-- Pesan berhasil --}}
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
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register.submit') }}">
                @csrf

                {{-- Nama lengkap --}}
                <div class="u-field">
                    <label for="name">{{ __('Nama lengkap') }}</label>

                    <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('Contoh: Budi Santoso') }}" required autocomplete="name">
                </div>

                {{-- Email --}}
                <div class="u-field">
                    <label for="email">{{ __('Alamat email') }}</label>

                    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="email">
                </div>

                {{-- Nomor HP --}}
                <div class="u-field">
                    <label for="phone">{{ __('Nomor HP (opsional)') }}</label>

                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="Contoh: 081234567890" autocomplete="tel">
                </div>

                {{-- Password --}}
                <div class="u-field">
                    <label for="password">{{ __('Password') }}</label>
                    <input id="password" type="password" name="password" placeholder="{{ __('Minimal 8 karakter') }}" required minlength="8" autocomplete="new-password">
                    <div id="regPasswordHint" style="margin-top:8px;font-size:12px;color:#64748b"><i class="fa-solid fa-circle-info"></i> Gunakan minimal 8 karakter.</div>
                    <div id="regPasswordError" style="display:none;margin-top:8px;font-size:12px;color:#dc2626"><i class="fa-solid fa-circle-exclamation"></i> Password minimal 8 karakter.</div>
                </div>

                {{-- Konfirmasi password --}}
                <div class="u-field">
                    <label for="password_confirmation">{{ __('Konfirmasi password') }}</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" placeholder="{{ __('Ketik ulang password') }}" required minlength="8" autocomplete="new-password">
                    <div id="regConfirmError" style="display:none;margin-top:8px;font-size:12px;color:#dc2626"><i class="fa-solid fa-circle-exclamation"></i> Konfirmasi password tidak sama.</div>
                </div>

                {{-- Cloudflare Turnstile CAPTCHA --}}
                <div style="display:flex; justify-content:center; margin:18px 0;">
                    <div
                        class="cf-turnstile"
                        data-sitekey="{{ config('services.turnstile.site_key') }}"
                        data-theme="light">
                    </div>
                </div>

                {{-- Tombol daftar --}}
                <button class="u-btn u-register-submit" type="submit">
                    {{ __('Buat akun ArenaSports') }}
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

            </form>

            <div class="u-login-divider">
                <span>{{ __('atau daftar dengan') }}</span>
            </div>

            <div class="u-register-options">
                <a href="{{ route('phone.register') }}"><i class="fa-brands fa-whatsapp"></i> {{ __('Daftar dengan WhatsApp') }}</a>
                <a href="{{ route('auth.google.redirect') }}"><i class="fa-brands fa-google"></i> {{ __('Daftar dengan Google') }}</a>

            </div>

            <p class="u-register-login">
                {{ __('Sudah punya akun?') }}
                <a href="{{ route('login') }}">{{ __('Masuk sekarang') }}</a>
            </p>

            <div class="u-login-security">
                <i class="fa-solid fa-shield-halved"></i>
                {{ __('Informasi akun kamu dilindungi.') }}
            </div>

        </div>

    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.querySelector('form[action="{{ route('register.submit') }}"]');
  const pwd = document.getElementById('password');
  const confirm = document.getElementById('password_confirmation');
  const pwdErr = document.getElementById('regPasswordError');
  const pwdHint = document.getElementById('regPasswordHint');
  const confirmErr = document.getElementById('regConfirmError');
  function validate() {
    const v = pwd?.value || '';
    const c = confirm?.value || '';
    const short = v.length > 0 && v.length < 8;
    if (pwdErr) pwdErr.style.display = short ? 'block' : 'none';
    if (pwdHint) pwdHint.style.color = short ? '#dc2626' : '#64748b';
    if (pwd) pwd.style.borderColor = short ? '#dc2626' : '';
    const mismatch = c.length > 0 && v !== c;
    if (confirmErr) confirmErr.style.display = mismatch ? 'block' : 'none';
    if (confirm) confirm.style.borderColor = mismatch ? '#dc2626' : '';
    return !short && !mismatch;
  }
  pwd?.addEventListener('input', validate);
  confirm?.addEventListener('input', validate);
  form?.addEventListener('submit', function(e){
    validate();
    if ((pwd?.value||'').length < 8 || (confirm?.value||'') !== (pwd?.value||'')) {
      e.preventDefault();
      if ((pwd?.value||'').length < 8) pwd?.focus(); else confirm?.focus();
    }
  });
});
</script>
@include('layouts.partials.site-footer')

</body>
</html>
