@extends('layouts.user')

@section('content')
@php $title = 'Kebijakan Privasi'; @endphp
<style>
    .legal-wrap{max-width:980px;margin:0 auto;padding:24px 20px 64px;color:#173b2b}
    .legal-wrap *{box-sizing:border-box}
    .legal-hero{padding:32px 30px;border-radius:22px;background:linear-gradient(120deg,#064e3b 0%,#0b7a4d 55%,#16a34a 100%);color:#fff;box-shadow:0 16px 38px rgba(6,78,59,.18)}
    .legal-kicker{display:inline-flex;align-items:center;gap:7px;padding:7px 13px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.24);font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
    .legal-hero h1{margin:14px 0 8px;font-size:clamp(28px,4vw,40px);line-height:1.15;font-weight:800}
    .legal-hero p{margin:0;color:#d7f6e6;font-size:14px;line-height:1.8;max-width:700px}
    .legal-card{margin-top:20px;background:#fff;border:1px solid #e3efe8;border-radius:20px;box-shadow:0 8px 24px rgba(15,74,45,.05);padding:28px}
    .legal-meta{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:10px;background:#f3faf6;border:1px solid #dcece3;color:#4f675b;font-size:12px;font-weight:700;margin-bottom:18px}
    .legal-card h2{margin:22px 0 10px;font-size:18px;font-weight:800;color:#123d2c}
    .legal-card h2:first-of-type{margin-top:0}
    .legal-card p,.legal-card li{font-size:14px;line-height:1.85;color:#4f655a}
    .legal-card p{margin:0 0 12px}
    .legal-card ul{margin:0 0 12px;padding-left:20px}
    .legal-card li+li{margin-top:6px}
    .legal-note{margin-top:22px;padding:14px 16px;border-radius:12px;background:#f7fcf9;border:1px solid #d7eadf;color:#446257;font-size:13px;line-height:1.75}
    .legal-links{margin-top:18px;display:flex;gap:10px;flex-wrap:wrap}
    .legal-links a{display:inline-flex;align-items:center;gap:8px;padding:11px 16px;border-radius:11px;text-decoration:none;font-size:13px;font-weight:800}
    .legal-links .primary{background:#15803d;color:#fff}
    .legal-links .secondary{background:#f0faf5;color:#166a42;border:1px solid #cfe6d8}
    @media(max-width:640px){.legal-hero,.legal-card{padding:22px 18px}}
</style>

<main class="legal-wrap">
    <section class="legal-hero">
        <span class="legal-kicker"><i class="fa-solid fa-shield-halved"></i> Privasi Pengguna</span>
        <h1>Kebijakan Privasi</h1>
        <p>Kebijakan ini menjelaskan bagaimana ArenaSports mengumpulkan, menggunakan, dan melindungi data Anda saat menggunakan layanan kami.</p>
    </section>

    <section class="legal-card">
        <div class="legal-meta"><i class="fa-regular fa-calendar"></i> Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</div>

        <h2>1. Data yang Kami Kumpulkan</h2>
        <ul>
            <li><strong>Data akun:</strong> nama, email, nomor telepon, foto profil, dan informasi profil lain yang Anda berikan.</li>
            <li><strong>Data transaksi:</strong> riwayat booking, pembayaran, perpanjangan, reschedule, promo/voucher, poin, dan ulasan.</li>
            <li><strong>Data penggunaan:</strong> aktivitas di aplikasi seperti pemilihan venue, open match, event, dan preferensi yang diperlukan untuk menjalankan layanan.</li>
            <li><strong>Data lokasi (opsional):</strong> lokasi perangkat saat Anda menggunakan fitur pencarian venue terdekat, jika Anda memberikan izin.</li>
        </ul>

        <h2>2. Cara Kami Menggunakan Data</h2>
        <ul>
            <li>Memproses pendaftaran akun, login, dan pengelolaan profil.</li>
            <li>Memproses booking, pembayaran, pembatalan, reschedule, perpanjangan, dan notifikasi terkait.</li>
            <li>Menampilkan riwayat transaksi, poin, reward, ulasan, open match, dan event.</li>
            <li>Membantu admin venue/superadmin memverifikasi transaksi yang memerlukan konfirmasi.</li>
            <li>Meningkatkan keamanan, mencegah penyalahgunaan, dan memberikan dukungan pengguna.</li>
        </ul>

        <h2>3. Berbagi Data</h2>
        <p>Kami tidak menjual data pribadi Anda. Data dapat dibagikan secara terbatas kepada:</p>
        <ul>
            <li><strong>Pengelola venue</strong> terkait booking Anda (mis. nama/kontak seperlunya untuk operasional booking).</li>
            <li><strong>Penyedia layanan pembayaran</strong> (mis. Midtrans) untuk memproses transaksi yang Anda pilih.</li>
            <li><strong>Pihak berwenang</strong> jika diwajibkan oleh hukum.</li>
        </ul>

        <h2>4. Keamanan Data</h2>
        <p>Kami menerapkan langkah pengamanan yang wajar untuk melindungi data akun dan transaksi. Namun, pengguna juga wajib menjaga kerahasiaan kata sandi dan akses ke perangkatnya.</p>

        <h2>5. Penyimpanan dan Retensi</h2>
        <p>Data disimpan selama diperlukan untuk menyediakan layanan, memenuhi kewajiban operasional/transaksi, menyelesaikan sengketa, atau sesuai kebutuhan hukum yang berlaku.</p>

        <h2>6. Hak Pengguna</h2>
        <ul>
            <li>Melihat dan memperbarui data profil melalui halaman profil.</li>
            <li>Mengubah kata sandi akun.</li>
            <li>Menghubungi kami untuk pertanyaan terkait data pribadi.</li>
        </ul>

        <h2>7. Cookie dan Sesi</h2>
        <p>ArenaSports menggunakan sesi/cookie yang diperlukan agar fitur login, keamanan, dan preferensi dasar dapat berfungsi dengan baik.</p>

        <h2>8. Perubahan Kebijakan</h2>
        <p>Kebijakan privasi ini dapat diperbarui sewaktu-waktu. Versi terbaru akan ditampilkan di halaman ini.</p>

        <div class="legal-note">
            Untuk pertanyaan terkait privasi data, silakan hubungi kami melalui halaman <a href="{{ route('contact.page') }}" style="color:#0f7a42;font-weight:700">Kontak</a>.
        </div>

        <div class="legal-links">
            <a class="primary" href="{{ route('terms') }}"><i class="fa-solid fa-file-contract"></i> Lihat Syarat &amp; Ketentuan</a>
            <a class="secondary" href="{{ route('welcome') }}"><i class="fa-solid fa-house"></i> Kembali ke Beranda</a>
        </div>
    </section>
</main>
@endsection
