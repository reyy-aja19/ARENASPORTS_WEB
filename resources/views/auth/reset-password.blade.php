<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Atur Password Baru') }} - ARENASPORTS</title>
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
        .field{margin-bottom:16px}
        .field label{display:block;font-size:13px;font-weight:700;margin-bottom:8px;color:#294235}
        .input-wrap{position:relative}
        .input-wrap i.icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#7b8f85}
        .input-wrap input{width:100%;padding:13px 42px 13px 42px;border:1px solid #d7e3dc;border-radius:12px;font:500 14px 'DM Sans',sans-serif;outline:none;transition:.2s}
        .input-wrap input:focus{border-color:#168653;box-shadow:0 0 0 4px rgba(22,134,83,.12)}
        .input-wrap input[readonly]{background:#f8fafc;color:#64748b}
        .toggle{position:absolute;right:12px;top:50%;transform:translateY(-50%);border:0;background:none;color:#64748b;cursor:pointer}
        .hint{margin-top:8px;font-size:12px;color:#64748b;line-height:1.5}
        .error{display:none;margin-top:8px;font-size:12px;color:#dc2626;line-height:1.5}
        .btn{width:100%;margin-top:8px;padding:13px 16px;border:0;border-radius:12px;background:#168653;color:#fff;font:700 14px 'DM Sans',sans-serif;cursor:pointer}
        .btn:hover{filter:brightness(.96)}
        .alert{padding:12px 14px;border-radius:12px;margin-bottom:18px;font-size:13px;line-height:1.6;background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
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
        <div class="auth-icon"><i class="fa-solid fa-lock"></i></div>
        <h1>Atur Password Baru</h1>
        <p>Buat password baru untuk akun ArenaSports kamu. Gunakan minimal 8 karakter.</p>

        <div id="appOpenWrap" style="display:none;margin-bottom:18px;padding:14px;border-radius:14px;background:#e8f7ee;border:1px solid #cfead9;">
            <div style="font-size:13px;color:#294235;line-height:1.6;margin-bottom:10px;">
                <i class="fa-solid fa-mobile-screen-button" style="color:#168653;"></i>
                Buka di aplikasi ArenaSports untuk mengatur ulang password langsung dari aplikasi.
            </div>
            <a id="openAppBtn" href="#" style="display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;background:#168653;color:#fff;text-decoration:none;font:700 13px 'DM Sans',sans-serif;">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka di Aplikasi
            </a>
        </div>

        @if ($errors->any())
            <div class="alert"><i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" id="resetForm">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field">
                <label for="email">Alamat Email</label>
                <div class="input-wrap">
                    <i class="fa-regular fa-envelope icon"></i>
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required readonly>
                </div>
            </div>

            <div class="field">
                <label for="password">Password Baru</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock icon"></i>
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" minlength="8" required autocomplete="new-password">
                    <button type="button" class="toggle" data-target="password" aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button>
                </div>
                <div id="pwdHint" class="hint"><i class="fa-solid fa-circle-info"></i> Minimal 8 karakter.</div>
                <div id="pwdError" class="error"><i class="fa-solid fa-circle-exclamation"></i> Password minimal 8 karakter.</div>
            </div>

            <div class="field">
                <label for="password_confirmation">Konfirmasi Password Baru</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock icon"></i>
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ketik ulang password baru" minlength="8" required autocomplete="new-password">
                    <button type="button" class="toggle" data-target="password_confirmation" aria-label="Tampilkan password"><i class="fa-regular fa-eye"></i></button>
                </div>
                <div id="confirmError" class="error"><i class="fa-solid fa-circle-exclamation"></i> Konfirmasi password tidak sama.</div>
            </div>

            <button class="btn" type="submit">Simpan Password Baru</button>
        </form>
    </main>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const token = @json($token);
  const email = @json($email ?? request()->query('email'));
  const appUrl = 'arenasports://reset-password?token=' + encodeURIComponent(token || '') + '&email=' + encodeURIComponent(email || '');
  const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
  const wrap = document.getElementById('appOpenWrap');
  const openBtn = document.getElementById('openAppBtn');
  if (openBtn) openBtn.href = appUrl;
  if (isMobile && token && email) {
    if (wrap) wrap.style.display = 'block';
    // Try opening the app automatically; if not installed, user stays on web form.
    setTimeout(function () { window.location.href = appUrl; }, 350);
  }

  const pwd = document.getElementById('password');
  const confirm = document.getElementById('password_confirmation');
  const pwdErr = document.getElementById('pwdError');
  const pwdHint = document.getElementById('pwdHint');
  const confirmErr = document.getElementById('confirmError');
  function validate() {
    const v = pwd.value || '', c = confirm.value || '';
    const short = v.length > 0 && v.length < 8;
    pwdErr.style.display = short ? 'block' : 'none';
    pwdHint.style.color = short ? '#dc2626' : '#64748b';
    pwd.style.borderColor = short ? '#dc2626' : '#d7e3dc';
    const mismatch = c.length > 0 && v !== c;
    confirmErr.style.display = mismatch ? 'block' : 'none';
    confirm.style.borderColor = mismatch ? '#dc2626' : '#d7e3dc';
    return !short && !mismatch;
  }
  pwd.addEventListener('input', validate);
  confirm.addEventListener('input', validate);
  document.getElementById('resetForm').addEventListener('submit', function(e){
    validate();
    if ((pwd.value||'').length < 8 || confirm.value !== pwd.value) { e.preventDefault(); ((pwd.value||'').length < 8 ? pwd : confirm).focus(); }
  });
  document.querySelectorAll('.toggle').forEach(btn => btn.addEventListener('click', function(){
    const input = document.getElementById(this.dataset.target);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    this.querySelector('i').className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
  }));
});
</script>
</body>
</html>
