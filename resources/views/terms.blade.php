@extends('layouts.user')

@section('content')
@php $title = 'Syarat & Ketentuan'; @endphp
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
        <span class="legal-kicker"><i class="fa-solid fa-file-contract"></i> Ketentuan Layanan</span>
        <h1>Syarat &amp; Ketentuan</h1>
        <p>Ketentuan ini mengatur penggunaan layanan ArenaSports, termasuk pembuatan akun, pemesanan lapangan, pembayaran, promo, poin, open match, dan layanan terkait lainnya.</p>
    </section>

    <section class="legal-card">
        <div class="legal-meta"><i class="fa-regular fa-calendar"></i> Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</div>

        <h2>1. Akun Pengguna</h2>
        <p>Pengguna wajib memberikan informasi yang benar dan bertanggung jawab atas keamanan akun, termasuk email dan kata sandi. Aktivitas yang dilakukan melalui akun dianggap dilakukan oleh pemilik akun.</p>

        <h2>2. Pemesanan Lapangan</h2>
        <ul>
            <li>Pemesanan dianggap valid setelah data booking berhasil dibuat sesuai jadwal, lapangan, dan harga yang ditampilkan.</li>
            <li>Pengguna wajib memastikan jadwal, durasi, dan lokasi venue sudah benar sebelum melakukan pembayaran.</li>
            <li>Slot yang sudah dibooking/dibayar oleh pengguna lain tidak dapat dipesan kembali.</li>
        </ul>

        <h2>3. Pembayaran</h2>
        <ul>
            <li>Metode pembayaran yang tersedia dapat berupa Midtrans (otomatis) atau Tunai sesuai pengaturan venue.</li>
            <li>Untuk pembayaran Tunai, status booking/pembayaran menunggu konfirmasi dari admin venue.</li>
            <li>Untuk pembayaran Midtrans, status mengikuti konfirmasi dari sistem pembayaran.</li>
            <li>Booking yang belum dibayar dapat kedaluwarsa otomatis sesuai batas waktu yang berlaku.</li>
        </ul>

        <h2>4. Pembatalan, Reschedule, dan Perpanjangan</h2>
        <ul>
            <li>Pengguna dapat membatalkan booking yang <strong>belum lunas</strong> melalui aplikasi.</li>
            <li>Booking yang <strong>sudah lunas</strong> tidak dapat dibatalkan oleh pengguna melalui aplikasi.</li>
            <li>Reschedule dapat diajukan untuk booking lunas, tanpa biaya tambahan, dengan durasi yang sama, dan memerlukan persetujuan admin venue.</li>
            <li>Pengajuan reschedule dapat ditolak jika jadwal baru bentrok, di luar jam operasional, atau tidak memenuhi ketentuan venue.</li>
            <li>Perpanjangan jam dapat diajukan sebelum waktu main dimulai dan mengikuti ketersediaan slot serta ketentuan pembayaran.</li>
        </ul>

        <h2>5. Promo, Voucher, dan Poin</h2>
        <ul>
            <li>Promo venue dan voucher poin memiliki syarat, masa berlaku, dan kuota masing-masing.</li>
            <li>Poin diperoleh dari transaksi yang berhasil/lunas sesuai ketentuan ArenaSports.</li>
            <li>Poin yang sudah ditukar menjadi voucher/reward mengikuti aturan penggunaan reward tersebut.</li>
            <li>ArenaSports atau venue berhak menolak promo/voucher yang tidak valid, kedaluwarsa, atau tidak memenuhi syarat.</li>
        </ul>

        <h2>6. Open Match dan Event</h2>
        <p>Pengguna yang membuat atau mengikuti open match/event wajib memberikan informasi yang benar dan menjaga komunikasi yang sopan. ArenaSports dapat menindak konten atau aktivitas yang melanggar aturan.</p>

        <h2>7. Ulasan dan Konten Pengguna</h2>
        <p>Ulasan harus sesuai pengalaman nyata dan tidak mengandung ujaran kebencian, penipuan, spam, atau informasi yang melanggar hukum. ArenaSports/venue dapat menyembunyikan atau menindak ulasan yang melanggar.</p>

        <h2>8. Batas Tanggung Jawab</h2>
        <p>ArenaSports menyediakan platform penghubung antara pengguna dan pengelola venue. Ketersediaan fasilitas fisik, kondisi lapangan, dan operasional di lokasi menjadi tanggung jawab masing-masing venue, kecuali hal yang secara langsung dikelola oleh ArenaSports.</p>

        <h2>9. Perubahan Ketentuan</h2>
        <p>Ketentuan ini dapat diperbarui sewaktu-waktu. Versi terbaru akan ditampilkan di halaman ini.</p>

        <div class="legal-note">
            Jika ada pertanyaan terkait syarat dan ketentuan, silakan hubungi tim ArenaSports melalui halaman <a href="{{ route('contact.page') }}" style="color:#0f7a42;font-weight:700">Kontak</a>.
        </div>

        <div class="legal-links">
            <a class="primary" href="{{ route('privacy') }}"><i class="fa-solid fa-shield-halved"></i> Lihat Kebijakan Privasi</a>
            <a class="secondary" href="{{ route('welcome') }}"><i class="fa-solid fa-house"></i> Kembali ke Beranda</a>
        </div>
    </section>
</main>
@endsection
