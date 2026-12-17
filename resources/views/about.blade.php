@extends('layouts.user')

@section('content')
@php $title = 'Tentang Kami'; @endphp
<style>
    .ab-wrap{max-width:1100px;margin:0 auto;padding:24px 20px 60px;color:#173b2b}
    .ab-wrap *{box-sizing:border-box}
    .ab-hero{position:relative;overflow:hidden;border-radius:24px;padding:38px 34px;background:linear-gradient(120deg,#064e3b 0%,#0b7a4d 55%,#16a34a 100%);color:#fff;box-shadow:0 18px 42px rgba(6,78,59,.2)}
    .ab-hero::after{content:"";position:absolute;right:-70px;top:-70px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.08)}
    .ab-hero::before{content:"";position:absolute;right:90px;bottom:-90px;width:190px;height:190px;border-radius:50%;background:rgba(216,255,122,.12)}
    .ab-hero-inner{position:relative;z-index:1;max-width:680px}
    .ab-kicker{display:inline-flex;align-items:center;gap:7px;padding:7px 13px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.24);font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
    .ab-hero h1{margin:14px 0 10px;font-size:clamp(28px,4vw,42px);line-height:1.12;letter-spacing:-.02em;font-weight:800}
    .ab-hero p{margin:0;color:#d1fae5;font-size:14px;line-height:1.8;max-width:600px}
    .ab-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:24px;max-width:520px}
    .ab-stat{padding:13px 15px;border-radius:14px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16)}
    .ab-stat strong{display:block;font-size:17px;font-weight:800}
    .ab-stat span{display:block;margin-top:3px;font-size:11px;color:#c7f0dc}
    .ab-section{margin-top:26px}
    .ab-section-head{margin-bottom:14px}
    .ab-section-head h2{margin:0;font-size:clamp(20px,2.6vw,26px);font-weight:800;color:#123d2c}
    .ab-section-head p{margin:6px 0 0;font-size:13px;color:#64766c;line-height:1.7}
    .ab-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
    .ab-card{padding:20px;border-radius:18px;background:#fff;border:1px solid #e3efe8;box-shadow:0 8px 22px rgba(15,74,45,.05);transition:transform .18s ease,box-shadow .18s ease}
    .ab-card:hover{transform:translateY(-2px);box-shadow:0 14px 30px rgba(15,74,45,.1)}
    .ab-icon{width:44px;height:44px;display:grid;place-items:center;border-radius:13px;background:linear-gradient(135deg,#dcfce7,#bbf7d0);color:#15803d;font-size:18px;margin-bottom:12px}
    .ab-card h3{margin:0 0 6px;font-size:15px;font-weight:800;color:#143b2a}
    .ab-card p{margin:0;font-size:12.5px;line-height:1.75;color:#5b6e63}
    .ab-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;counter-reset:abstep}
    .ab-step{position:relative;padding:18px 16px 16px;border-radius:16px;background:#f7fcf9;border:1px solid #dcece3}
    .ab-step-num{width:28px;height:28px;display:grid;place-items:center;border-radius:50%;background:#15803d;color:#fff;font-size:12px;font-weight:800;margin-bottom:10px}
    .ab-step h3{margin:0 0 5px;font-size:13.5px;font-weight:800;color:#143b2a}
    .ab-step p{margin:0;font-size:12px;line-height:1.7;color:#5b6e63}
    .ab-cta{margin-top:26px;padding:24px;border-radius:20px;background:linear-gradient(135deg,#f0fdf4,#ecfdf5);border:1px solid #cdebd9;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}
    .ab-cta h3{margin:0 0 4px;font-size:18px;font-weight:800;color:#123d2c}
    .ab-cta p{margin:0;font-size:13px;color:#5b6e63}
    .ab-actions{display:flex;gap:10px;flex-wrap:wrap}
    .ab-btn{display:inline-flex;align-items:center;gap:8px;padding:12px 18px;border-radius:12px;font-size:13px;font-weight:800;text-decoration:none;transition:all .18s ease}
    .ab-btn.primary{background:#15803d;color:#fff;box-shadow:0 8px 18px rgba(21,128,61,.22)}
    .ab-btn.primary:hover{background:#116832}
    .ab-btn.ghost{background:#fff;color:#166534;border:1px solid #cdebd9}
    .ab-btn.ghost:hover{background:#f0fdf4}
    @media(max-width:900px){.ab-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ab-steps{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:560px){.ab-wrap{padding:16px 14px 44px}.ab-hero{padding:26px 20px;border-radius:20px}.ab-stats{grid-template-columns:1fr}.ab-grid,.ab-steps{grid-template-columns:1fr}.ab-cta{padding:20px}}
</style>

<div class="ab-wrap">
    <section class="ab-hero">
        <div class="ab-hero-inner">
            <span class="ab-kicker"><i class="fa-solid fa-futbol"></i> Tentang ArenaSports</span>
            <h1>Play. Book. Connect.</h1>
            <p>ArenaSports adalah platform digital untuk menemukan venue olahraga, memesan lapangan secara online, mengikuti Open Match, dan tetap terhubung dengan komunitas olahraga di sekitarmu.</p>
            <div class="ab-stats">
                <div class="ab-stat"><strong>Cari &amp; Booking</strong><span>Lapangan olahraga favorit</span></div>
                <div class="ab-stat"><strong>Open Match</strong><span>Main bareng komunitas</span></div>
                <div class="ab-stat"><strong>Promo &amp; Poin</strong><span>Lebih hemat tiap main</span></div>
            </div>
        </div>
    </section>

    <section class="ab-section">
        <div class="ab-section-head">
            <h2>Fitur Utama</h2>
            <p>Semua kebutuhan olahragamu dalam satu tempat.</p>
        </div>
        <div class="ab-grid">
            <div class="ab-card">
                <div class="ab-icon"><i class="fa-solid fa-location-dot"></i></div>
                <h3>Cari Venue &amp; Lapangan</h3>
                <p>Temukan venue dan lapangan sesuai jenis olahraga, lokasi, harga, dan ketersediaan jadwal.</p>
            </div>
            <div class="ab-card">
                <div class="ab-icon"><i class="fa-regular fa-calendar-check"></i></div>
                <h3>Booking Online</h3>
                <p>Pilih tanggal dan slot jam, lalu bayar melalui Midtrans atau tunai di venue. Tiket QR siap digunakan untuk check-in.</p>
            </div>
            <div class="ab-card">
                <div class="ab-icon"><i class="fa-solid fa-users"></i></div>
                <h3>Open Match</h3>
                <p>Buka slot permainan dan ajak pemain lain bergabung, lengkap dengan chat peserta dan pengaturan biaya per pemain.</p>
            </div>
            <div class="ab-card">
                <div class="ab-icon"><i class="fa-solid fa-calendar-star"></i></div>
                <h3>Event Olahraga</h3>
                <p>Ikuti event dan turnamen yang diselenggarakan venue maupun komunitas di ArenaSports.</p>
            </div>
            <div class="ab-card">
                <div class="ab-icon"><i class="fa-solid fa-tags"></i></div>
                <h3>Promo &amp; Voucher</h3>
                <p>Nikmati promo venue dan promo global yang otomatis dihitung saat booking.</p>
            </div>
            <div class="ab-card">
                <div class="ab-icon"><i class="fa-solid fa-award"></i></div>
                <h3>Poin &amp; Reward</h3>
                <p>Kumpulkan poin dari setiap transaksi dan tukarkan dengan reward menarik.</p>
            </div>
        </div>
    </section>

    <section class="ab-section">
        <div class="ab-section-head">
            <h2>Cara Kerja</h2>
            <p>Booking lapangan hanya dalam beberapa langkah.</p>
        </div>
        <div class="ab-steps">
            <div class="ab-step">
                <div class="ab-step-num">1</div>
                <h3>Cari Lapangan</h3>
                <p>Filter venue atau lapangan sesuai lokasi dan olahraga yang kamu inginkan.</p>
            </div>
            <div class="ab-step">
                <div class="ab-step-num">2</div>
                <h3>Pilih Jadwal</h3>
                <p>Pilih tanggal dan slot jam yang tersedia, lalu terapkan promo jika ada.</p>
            </div>
            <div class="ab-step">
                <div class="ab-step-num">3</div>
                <h3>Bayar</h3>
                <p>Selesaikan pembayaran online via Midtrans atau pilih bayar tunai di venue.</p>
            </div>
            <div class="ab-step">
                <div class="ab-step-num">4</div>
                <h3>Main!</h3>
                <p>Tunjukkan tiket QR saat check-in dan nikmati waktu bermainmu.</p>
            </div>
        </div>
    </section>

</div>
@endsection
