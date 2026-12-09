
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

                    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@gmail.com" required autocomplete="email" inputmode="email" pattern="^[^@\s]+@gmail\.com$" title="Gunakan alamat Gmail, contoh: nama@gmail.com">
                    <div style="margin-top:7px;font-size:12px;color:#64748b;display:flex;align-items:flex-start;gap:7px;">
                    </div>
                    @error('email')
                        <div style="margin-top:7px;font-size:12px;color:#dc2626;display:flex;align-items:flex-start;gap:7px;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px;"></i>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                {{-- Nomor HP --}}
                <div class="u-field">
                    <label for="phone">{{ __('Nomor HP (opsional)') }}</label>

                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="Contoh: 081234567890" autocomplete="tel">
                    <div style="margin-top:8px;font-size:12px;color:#64748b;display:flex;align-items:center;gap:7px;">
                    </div>
                </div>

                {{-- Password --}}
                <div class="u-field">
                    <label for="password">{{ __('Password') }}</label>
                    <input id="password" type="password" name="password" placeholder="{{ __('Buat password') }}" required minlength="8" autocomplete="new-password">
                    <div id="regPasswordHint" style="margin-top:8px;font-size:12px;color:#94a3b8;display:flex;align-items:center;gap:7px;">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Password minimal 8 karakter.</span>
                    </div>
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
                <a href="{{ route('auth.google.redirect') }}" style="gap:10px;">
                    <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" style="display:block;flex:0 0 18px;">
                        <path fill="#EA4335" d="M24 9.5c3.54 0 6.72 1.22 9.22 3.6l6.9-6.9C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l8.04 6.24C12.5 13.02 17.77 9.5 24 9.5z"/>
                        <path fill="#4285F4" d="M46.5 24.5c0-1.64-.15-3.22-.43-4.74H24v9h12.64c-.55 2.96-2.2 5.48-4.7 7.18l7.2 5.59C43.36 37.64 46.5 31.6 46.5 24.5z"/>
                        <path fill="#FBBC05" d="M10.6 28.54A14.5 14.5 0 0 1 9.5 24c0-1.58.27-3.1.76-4.54l-8.04-6.24A23.93 23.93 0 0 0 0 24c0 3.87.93 7.53 2.56 10.78l8.04-6.24z"/>
                        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.78l-7.2-5.59c-2 1.34-4.56 2.12-8.7 2.12-6.23 0-11.5-3.52-13.4-8.46l-8.04 6.24C6.51 42.62 14.62 48 24 48z"/>
                    </svg>
                    {{ __('Daftar dengan Google') }}
                </a>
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
  const pwdHint = document.getElementById('regPasswordHint');
  const confirmErr = document.getElementById('regConfirmError');
  function validate() {
    const v = pwd?.value || '';
    const c = confirm?.value || '';
    const short = v.length > 0 && v.length < 8;
    if (pwdHint) {
      pwdHint.style.display = 'flex';
      if (v.length === 0) {
        pwdHint.style.color = '#94a3b8';
        pwdHint.innerHTML = '<i class="fa-solid fa-circle-info"></i><span>Password minimal 8 karakter.</span>';
      } else if (short) {
        pwdHint.style.color = '#dc2626';
        pwdHint.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i><span>Password minimal 8 karakter.</span>';
      } else {
        pwdHint.style.color = '#16a34a';
        pwdHint.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>Password sudah memenuhi syarat.</span>';
      }
    }
    if (pwd) pwd.style.borderColor = short ? '#dc2626' : '';
    const mismatch = c.length > 0 && v !== c;
    if (confirmErr) confirmErr.style.display = mismatch ? 'block' : 'none';
    if (confirm) confirm.style.borderColor = mismatch ? '#dc2626' : '';
    return !(v.length < 8) && !mismatch;
  }
  pwd?.addEventListener('input', validate);
  confirm?.addEventListener('input', validate);
  validate();
  form?.addEventListener('submit', function(e){
    validate();
    if ((pwd?.value||'').length < 8 || (confirm?.value||'') !== (pwd?.value||'')) {
      e.preventDefault();
      if ((pwd?.value||'').length < 8) pwd?.focus(); else confirm?.focus();
    }
  });
});
</script>

</body>
</html>
