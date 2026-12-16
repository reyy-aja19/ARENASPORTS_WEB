@extends('layouts.user')

@section('content')
<div style="max-width:760px;margin:28px auto 40px;padding:0 18px;">
    <div style="background:#fff;border:1px solid #e5ece8;border-radius:22px;box-shadow:0 18px 45px rgba(15,23,42,.08);padding:28px 24px;">
        <span style="display:inline-block;font-size:12px;font-weight:800;letter-spacing:.08em;color:#158a57;margin-bottom:10px;">HUBUNGI KAMI</span>
        <h1 style="margin:0 0 8px;font-size:clamp(28px,4vw,38px);line-height:1.15;color:#153b2c;font-weight:800;">Kontak ArenaSports</h1>
        <p style="margin:0 0 22px;color:#6b7a73;line-height:1.75;font-size:14px;">Punya pertanyaan, saran, atau kendala? Isi form di bawah ini dan tim ArenaSports akan membantu Anda.</p>

        @if(session('contact_success'))
            <div style="margin:0 0 16px;padding:12px 14px;border-radius:12px;background:#ecfdf3;color:#166534;border:1px solid #bbf7d0;font-size:14px;">{{ session('contact_success') }}</div>
        @endif
        @if(session('contact_error'))
            <div style="margin:0 0 16px;padding:12px 14px;border-radius:12px;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;font-size:14px;">{{ session('contact_error') }}</div>
        @endif
        @if($errors->any())
            <div style="margin:0 0 16px;padding:12px 14px;border-radius:12px;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;font-size:14px;">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('contact.send') }}" method="POST" style="display:grid;gap:14px;">
            @csrf
            <div>
                <label style="display:block;font-size:13px;font-weight:700;color:#294235;margin-bottom:8px;">Nama</label>
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Nama Anda"
                    style="width:100%;min-height:48px;padding:12px 14px;border:1px solid #d7e3dc;border-radius:10px;font:inherit;font-size:14px;outline:none;">
            </div>
            <div>
                <label style="display:block;font-size:13px;font-weight:700;color:#294235;margin-bottom:8px;">Email / No. WhatsApp</label>
                <input type="text" name="contact" value="{{ old('contact') }}" required maxlength="120" placeholder="Email atau nomor WhatsApp"
                    style="width:100%;min-height:48px;padding:12px 14px;border:1px solid #d7e3dc;border-radius:10px;font:inherit;font-size:14px;outline:none;">
            </div>
            <div>
                <label style="display:block;font-size:13px;font-weight:700;color:#294235;margin-bottom:8px;">Pesan</label>
                <textarea name="message" rows="6" required maxlength="2000" placeholder="Tulis keluhan, saran, atau pertanyaan..."
                    style="width:100%;padding:12px 14px;border:1px solid #d7e3dc;border-radius:10px;font:inherit;font-size:14px;resize:vertical;outline:none;">{{ old('message') }}</textarea>
            </div>

            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0;height:0;width:0;" aria-hidden="true">

            <div style="display:flex;justify-content:flex-start;">
                <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
            </div>

            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                <button type="submit" style="border:0;border-radius:10px;padding:13px 20px;background:#158a57;color:#fff;font-weight:800;font-size:14px;cursor:pointer;">Kirim Pesan</button>
                <span style="font-size:12px;color:#7b8a83;">Dilindungi Cloudflare Turnstile.</span>
            </div>
        </form>
    </div>
</div>

<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endsection
