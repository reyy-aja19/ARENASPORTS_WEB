@extends('layouts.user')
@section('content')
@php
    $banner = $promo->banner_url;
    $venue = $promo->venue;
@endphp
<style>
    .pdp-wrap{max-width:1120px;margin:0 auto;padding:20px 22px 60px;color:#173b2b}
    .pdp-wrap *{box-sizing:border-box}
    .pdp-crumb{display:flex;gap:8px;align-items:center;font-size:12px;color:#7f8d85;margin-bottom:16px;flex-wrap:wrap}
    .pdp-crumb a{color:#15803D;font-weight:700;text-decoration:none}
    .pdp-hero{border-radius:22px;overflow:hidden;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff;box-shadow:0 14px 34px rgba(16,74,45,.18)}
    .pdp-hero-media{position:relative;width:100%;aspect-ratio:16/6;max-height:400px;background:#0a6b45;overflow:hidden}
    .pdp-hero-media img{width:100%;height:100%;object-fit:cover;object-position:center;display:block}
    .pdp-hero-media .ph{height:100%;min-height:220px;display:grid;place-items:center;font-size:58px;color:#6fd3a4}
    .pdp-hero-copy{padding:24px 28px 28px;display:flex;flex-direction:column;gap:10px}
    .pdp-eyebrow{display:inline-flex;width:fit-content;align-items:center;gap:7px;padding:7px 12px;border-radius:999px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.22);font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
    .pdp-hero h1{margin:4px 0;font-size:clamp(26px,3.4vw,40px);line-height:1.1;letter-spacing:-.02em}
    .pdp-hero p{margin:0;color:#d1fae5;font-size:14px;line-height:1.7;max-width:720px}
    .pdp-grid{display:grid;grid-template-columns:1.6fr .9fr;gap:18px;margin-top:18px}
    .pdp-panel{background:#fff;border:1px solid #e5ece7;border-radius:17px;padding:20px}
    .pdp-panel h2{margin:0 0 12px;font-size:16px;color:#173e2d;display:flex;gap:8px;align-items:center}
    .pdp-panel p{margin:0;color:#4a6558;font-size:13px;line-height:1.75}
    .pdp-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .pdp-info div{background:#f8fbf9;border:1px solid #e8f1eb;border-radius:11px;padding:11px 13px}
    .pdp-info span{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.05em;color:#829087;font-weight:800}
    .pdp-info strong{display:block;margin-top:4px;font-size:13px;color:#173e2d}
    .pdp-terms{white-space:pre-line;color:#4a6558;font-size:13px;line-height:1.8}
    .pdp-courts{display:grid;gap:9px}
    .pdp-court{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 13px;border:1px solid #e8f1eb;border-radius:11px;background:#fbfdfc;text-decoration:none;color:#173e2d}
    .pdp-court:hover{border-color:#bfe3cd;background:#f2fbf6}
    .pdp-court strong{font-size:13px;display:block}
    .pdp-court small{color:#829087;font-size:11px}
    .pdp-court .go{color:#07834f;font-size:12px;font-weight:800;white-space:nowrap}
    .pdp-cta{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px 16px;border-radius:11px;background:#07834f;color:#fff;font-size:13px;font-weight:800;text-decoration:none;margin-top:14px}
    .pdp-cta:hover{background:#066a40}
    .pdp-quota{margin-top:10px;font-size:12px;color:#829087;text-align:center}
    @media(max-width:900px){.pdp-grid{grid-template-columns:1fr}.pdp-hero-media{aspect-ratio:16/8;max-height:320px}}
    @media(max-width:560px){.pdp-wrap{padding:14px 14px 44px}.pdp-hero-copy{padding:20px}.pdp-hero-media{aspect-ratio:16/10;max-height:none}.pdp-info{grid-template-columns:1fr}}
</style>
<div class="pdp-wrap">
    <div class="pdp-crumb">
        <a href="{{ route('welcome') }}">Beranda</a> <i class="fa-solid fa-chevron-right" style="font-size:8px"></i>
        @if($venue)
            <a href="{{ route('user.venues.show', $venue) }}">{{ $venue->name }}</a> <i class="fa-solid fa-chevron-right" style="font-size:8px"></i>
        @endif
        <span>{{ $promo->name }}</span>
    </div>

    <section class="pdp-hero">
        <div class="pdp-hero-media">
            @if($banner)
                <img src="{{ $banner }}" alt="{{ $promo->name }}">
            @else
                <div class="ph"><i class="fa-solid fa-bolt"></i></div>
            @endif
        </div>
        <div class="pdp-hero-copy">
            <span class="pdp-eyebrow"><i class="fa-solid fa-tags"></i> {{ $promo->type_label }}</span>
            <h1>{{ $promo->name }}</h1>
            <p>{{ $promo->description ?: 'Nikmati penawaran spesial dari ' . $promo->venue_label . '.' }}</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;">
                <span class="pdp-eyebrow" style="background:rgba(255,255,255,.12);"><i class="fa-solid fa-bolt"></i> {{ $promo->value_label }}</span>
                @if($promo->is_global)
                    <span class="pdp-eyebrow" style="background:rgba(255,255,255,.12);"><i class="fa-solid fa-globe"></i> Promo Global</span>
                @endif
            </div>
        </div>
    </section>

    <div class="pdp-grid">
        <div style="display:grid;gap:18px;">
            <div class="pdp-panel">
                <h2><i class="fa-solid fa-circle-info" style="color:#07834f"></i> Detail Promo</h2>
                <div class="pdp-info">
                    <div><span>Venue</span><strong>{{ $promo->venue_label }}</strong></div>
                    <div><span>Berlaku</span><strong>{{ $promo->period_label }}</strong></div>
                    <div><span>Hari</span><strong>{{ $promo->days_label }}</strong></div>
                    <div><span>Jam</span><strong>{{ $promo->time_label }}</strong></div>
                    <div><span>Minimal Durasi</span><strong>{{ $promo->min_hours ? $promo->min_hours.' jam' : 'Tanpa minimal' }}</strong></div>
                    <div><span>Minimal Transaksi</span><strong>{{ $promo->min_transaction ? 'Rp '.number_format($promo->min_transaction, 0, ',', '.') : 'Tanpa minimal' }}</strong></div>
                </div>
            </div>

            <div class="pdp-panel">
                <h2><i class="fa-solid fa-file-lines" style="color:#07834f"></i> Syarat & Ketentuan</h2>
                <div class="pdp-terms">{{ $promo->terms ?: 'Promo tidak dapat digabung dengan voucher lain. Promo dihitung otomatis oleh sistem saat booking dan berlaku selama kuota tersedia.' }}</div>
            </div>
        </div>

        <div style="display:grid;gap:18px;align-content:start;">
            <div class="pdp-panel">
                <h2><i class="fa-solid fa-table-tennis-paddle-ball" style="color:#07834f"></i> Lapangan Tersedia</h2>
                @if($courts->isEmpty())
                    <p>Belum ada lapangan yang dapat dibooking untuk promo ini.</p>
                @else
                    <div class="pdp-courts">
                        @foreach($courts->take(6) as $court)
                            <a class="pdp-court" href="{{ route('courts.detail', $court) }}">
                                <span>
                                    <strong>{{ $court->nama }}</strong>
                                    <small>{{ $court->jenis }} - {{ $court->venue?->name }}</small>
                                </span>
                                <span class="go">Booking <i class="fa-solid fa-arrow-right"></i></span>
                            </a>
                        @endforeach
                    </div>
                @endif
                @if($courts->isNotEmpty())
                    <a class="pdp-cta" href="{{ route('courts.detail', $courts->first()) }}">
                        <i class="fa-solid fa-calendar-check"></i> Booking Sekarang
                    </a>
                @endif
                @if($promo->quota !== null)
                    <div class="pdp-quota">{{ max(0, $promo->quota - $promo->used_count) }} dari {{ $promo->quota }} slot promo tersisa</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
