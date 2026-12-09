<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Lupa Password') }} - ARENASPORTS</title>
    <link rel="stylesheet" href="{{ asset('user-ui.css') }}">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        body{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px;background:linear-gradient(160deg,#f3faf5,#eef5f1);font-family:'DM Sans',sans-serif;color:#173326}
        .auth-card{width:100%;max-width:460px;background:#fff;border:1px solid #e3ece6;border-radius:24px;padding:34px;box-shadow:0 16px 40px rgba(15,45,34,.08)}
        .auth-icon{width:64px;height:64px;border-radius:18px;background:#e8f7ee;color:#168653;display:grid;place-items:center;font-size:28px;margin-bottom:18px}
        .auth-card h1{margin:0 0 8px;font:800 28px/1.2 'Manrope',sans-serif}
        .auth-card p{margin:0 0 22px;color:#64748b;line-height:1.7;font-size:14px}
        .field label{display:block;font-size:13px;font-weight:700;margin-bottom:8px;color:#294235}
        .input-wrap{position:relative}
        .input-wrap i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#7b8f85}
        .input-wrap input{width:100%;padding:13px 14px 13px 42px;border:1px solid #d7e3dc;border-radius:12px;font:500 14px 'DM Sans',sans-serif;outline:none;transition:.2s}
        .input-wrap input:focus{border-color:#168653;box-shadow:0 0 0 4px rgba(22,134,83,.12)}
        .btn{width:100%;margin-top:18px;padding:13px 16px;border:0;border-radius:12px;background:#168653;color:#fff;font:700 14px 'DM Sans',sans-serif;cursor:pointer}
        .btn:hover{filter:brightness(.96)}
        .back{display:inline-flex;align-items:center;gap:8px;margin-top:20px;color:#168653;text-decoration:none;font-weight:700;font-size:14px}
        .alert{padding:12px 14px;border-radius:12px;margin-bottom:18px;font-size:13px;line-height:1.6}
        .alert-success{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
        .alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
        @media(max-width:480px){
            body{padding:16px}
            .auth-card{padding:24px 18px;border-radius:18px}
            .auth-card h1{font-size:24px}
            .auth-icon{width:54px;height:54px;font-size:24px}
        }
    </style>
</head>
<body>
    <main class="auth-card">
        <div class="auth-icon"><i class="fa-solid fa-key"></i></div>
        <h1>Lupa Password?</h1>
        <p>Masukkan email akun ArenaSports kamu. Kami akan mengirim tautan untuk mengatur ulang password.</p>

        @if (session('status'))
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field">
                <label for="email">Alamat Email</label>
                <div class="input-wrap">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="email">
                </div>
            </div>
            <button class="btn" type="submit">Kirim Tautan Reset</button>
        </form>

        <a href="{{ route('login') }}" class="back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Login</a>
    </main>
</body>
</html>
