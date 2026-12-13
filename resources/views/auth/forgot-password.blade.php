
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0d5137">
    <title>{{ __('Lupa Password') }} - ARENASPORTS</title>
    <link rel="stylesheet" href="{{ asset('user-ui.css') }}">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --as-green:#178653; --as-deep:#0d5137; --as-paper:#f5f8f5; --as-ink:#172b23; --as-muted:#718078; --as-line:#e6eee8; }
        *{box-sizing:border-box}
        body.as-auth-page{margin:0;min-height:100vh;background:var(--as-paper);color:var(--as-ink);font-family:'DM Sans',sans-serif}
        .as-auth-wrap{min-height:100vh;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr)}
        .as-auth-hero{position:relative;overflow:hidden;background:linear-gradient(140deg,rgba(13,81,55,.88) 0%,rgba(13,81,55,.62) 55%,rgba(13,81,55,.48) 100%),url("/uploads/courts/20260425184205-jowxfeeo.jpg") center 40%/cover no-repeat;padding:clamp(32px,5vw,72px);display:flex;flex-direction:column;justify-content:space-between;color:#fff;min-height:100vh}
        .as-auth-hero::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 80% 18%,rgba(23,134,83,.22),transparent 35%);pointer-events:none;z-index:0}
        .as-auth-hero>*{position:relative;z-index:1}
        .as-auth-brand{display:inline-flex;align-items:center;gap:12px;font-family:'Manrope',sans-serif;color:#fff;text-decoration:none;width:fit-content}
        .as-auth-brand .u-logo{width:44px;height:44px;display:grid;place-items:center;background:var(--as-green);color:#fff;border-radius:12px;font-size:20px;box-shadow:0 8px 20px rgba(23,134,83,.35);flex:0 0 44px}
        .as-auth-brand .brand-text{display:flex;flex-direction:column;line-height:1.1}
        .as-auth-brand .brand-name{font-size:20px;font-weight:800;letter-spacing:-.5px;color:#fff}
        .as-auth-brand .brand-sports{color:#c8f36b}
        .as-auth-brand .brand-tagline{color:#c7e7d3;font-size:10px;font-weight:700;letter-spacing:1.8px;margin-top:4px;text-transform:uppercase}
        .as-auth-copy{padding:28px 0;max-width:520px}
        .as-hero-badge{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.16);font-size:11px;font-weight:800;letter-spacing:1px;color:#e8f6ee;margin-bottom:20px;backdrop-filter:blur(6px)}
        .as-auth-copy h1{font:800 clamp(32px,4.2vw,52px)/1.08 'Manrope',sans-serif;letter-spacing:-1.8px;margin:0 0 18px;color:#fff}
        .as-auth-copy h1 em{font-style:italic;color:#c8f36b}
        .as-auth-copy p{font-size:15px;line-height:1.85;color:#d8eee2;max-width:430px;margin:0}
        .as-auth-features{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:28px}
        .as-feature-card{display:flex;align-items:flex-start;gap:12px;padding:14px;border-radius:14px;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.16);backdrop-filter:blur(8px);color:#eef8f2}
        .as-feature-icon{width:36px;height:36px;display:grid;place-items:center;border-radius:10px;background:rgba(200,243,107,.18);color:#c8f36b;font-size:15px;flex:0 0 36px}
        .as-feature-card span{font-size:13px;font-weight:700;line-height:1.45;color:#f1f8f4}
        .as-auth-form{background:#fff;padding:32px 24px;display:flex;align-items:center;justify-content:center}
        .as-auth-card{width:100%;max-width:430px;padding:clamp(24px,4vw,40px);background:#fff}
        .as-auth-mobile-brand{display:none;font:800 18px 'Manrope',sans-serif;color:var(--as-deep);margin-bottom:24px;letter-spacing:-.5px}
        .as-auth-mobile-brand span{color:var(--as-green)}
        .as-form-kicker{display:inline-block;font-size:12px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:var(--as-green);margin-bottom:12px}
        .as-auth-card h2{font:800 30px/1.2 'Manrope',sans-serif;letter-spacing:-.8px;margin:0 0 10px;color:#111827}
        .as-auth-card>p{color:var(--as-muted);line-height:1.7;margin:0 0 26px;font-size:14px}
        .as-alert{display:flex;align-items:flex-start;gap:10px;padding:12px 16px;border-radius:12px;margin-bottom:20px;font-size:13px;line-height:1.55}
        .as-alert.error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
        .as-alert.success{background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0}
        .as-alert i{margin-top:2px;flex:0 0 20px;font-size:16px}
        .as-field{margin:18px 0}
        .as-field label{display:block;margin-bottom:8px;font-size:13px;font-weight:700;color:#294235}
        .as-input-icon{position:relative;display:flex;align-items:center}
        .as-input-icon>i{position:absolute;left:14px;color:#7b8f85;font-size:15px;z-index:2;pointer-events:none}
        .as-input-icon input{width:100%;min-height:48px;padding:12px 14px 12px 44px;border:1px solid #d7e3dc;border-radius:10px;background:#fff;color:var(--as-ink);font:500 14px 'DM Sans',sans-serif;outline:none;transition:border-color .2s,box-shadow .2s}
        .as-input-icon input:focus{border-color:var(--as-green);box-shadow:0 0 0 4px rgba(23,134,83,.10)}
        .as-btn-primary{width:100%;min-height:48px;border-radius:10px;background:var(--as-green);color:#fff;font-weight:800;font-size:15px;border:none;cursor:pointer;box-shadow:0 8px 20px rgba(23,134,83,.18);transition:all .18s ease;font-family:'DM Sans',sans-serif;display:inline-flex;align-items:center;justify-content:center;gap:10px;margin-top:6px}
        .as-btn-primary:hover{background:#15754a;transform:translateY(-1px);box-shadow:0 10px 24px rgba(23,134,83,.25)}
        .as-auth-footer-note{margin:22px 0 0;font-size:14px;color:#5e6f65;text-align:center}
        .as-auth-footer-note a{color:var(--as-green);font-weight:700;text-decoration:none}
        .as-auth-footer-note a:hover{text-decoration:underline}
        .as-back-link{display:inline-flex;align-items:center;gap:8px;margin-top:20px;color:var(--as-green);text-decoration:none;font-weight:700;font-size:14px}
        .as-back-link:hover{text-decoration:underline}
        @media (max-width:980px){.as-auth-features{grid-template-columns:1fr;max-width:420px}}
        @media (max-width:860px){.as-auth-wrap{grid-template-columns:1fr}.as-auth-hero{min-height:auto;padding:32px 24px 28px;justify-content:flex-start;gap:24px}.as-auth-copy{padding:10px 0 6px}.as-auth-form{padding:28px 20px 40px}.as-auth-mobile-brand{display:block}}
        @media (max-width:560px){.as-auth-hero{padding:26px 20px}.as-auth-copy h1{font-size:34px}.as-auth-card{padding:10px 2px}.as-feature-card{padding:12px}}
        @media (prefers-reduced-motion: reduce){*,*::before,*::after{transition:none!important}}
    </style>
    <link rel="stylesheet" href="{{ asset('arena-reference.css') }}">
</head>
<body class="as-auth-page">
<main class="as-auth-wrap">
    <section class="as-auth-hero">
        <a class="as-auth-brand" href="{{ route('welcome') }}">
            <span class="u-logo"><i class="fa-solid fa-futbol"></i></span>
            <span class="brand-text">
                <span class="brand-name">ARENA<span class="brand-sports">SPORTS</span></span>
                <span class="brand-tagline">Find Your Game</span>
            </span>
        </a>
        <div class="as-auth-copy">
            <span class="as-hero-badge"><i class="fa-solid fa-key"></i> {{ __('RESET PASSWORD') }}</span>
            <h1>{{ __('Lupa password?') }}<br><em>{{ __('Kami bantu.') }}</em></h1>
            <p>{{ __('Masukkan email akun ArenaSports kamu. Kami akan mengirim tautan untuk mengatur ulang password dengan aman.') }}</p>
        </div>
        <div class="as-auth-features">
            <div class="as-feature-card"><div class="as-feature-icon"><i class="fa-solid fa-shield-halved"></i></div><span>{{ __('Aman & terpercaya') }}</span></div>
            <div class="as-feature-card"><div class="as-feature-icon"><i class="fa-solid fa-envelope-open-text"></i></div><span>{{ __('Link via email') }}</span></div>
            <div class="as-feature-card"><div class="as-feature-icon"><i class="fa-solid fa-bolt"></i></div><span>{{ __('Proses cepat') }}</span></div>
        </div>
    </section>

    <section class="as-auth-form">
        <div class="as-auth-card">
            <div class="as-auth-mobile-brand">ARENA<span>SPORTS</span></div>
            <span class="as-form-kicker">{{ __('Pemulihan akun') }}</span>
            <h2>{{ __('Lupa Password?') }}</h2>
            <p>{{ __('Masukkan email akun ArenaSports kamu. Kami akan mengirim tautan untuk mengatur ulang password.') }}</p>

            @if (session('status'))
                <div class="as-alert success"><i class="fa-solid fa-circle-check"></i> <span>{{ session('status') }}</span></div>
            @endif
            @if ($errors->any())
                <div class="as-alert error"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="as-field">
                    <label for="email">{{ __('Alamat Email') }}</label>
                    <div class="as-input-icon">
                        <i class="fa-regular fa-envelope"></i>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="email">
                    </div>
                </div>
                <button class="as-btn-primary" type="submit">
                    {{ __('Kirim Tautan Reset') }}
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <a href="{{ route('login') }}" class="as-back-link"><i class="fa-solid fa-arrow-left"></i> {{ __('Kembali ke Login') }}</a>
        </div>
    </section>
</main>
</body>
</html>