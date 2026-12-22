@extends('layouts.user')

@section('content')
@php
    $courtPhotos = collect($lapangan->gallery_urls)->filter()->values();
    $reviews = $lapangan->reviews ?? collect();
    $avgRating = $reviews->count() > 0
        ? round((float) $reviews->avg('rating'), 1)
        : round((float) ($lapangan->reviews_avg_rating ?? $lapangan->rating ?? 0), 1);
    $reviewCount = $reviews->count();
    $priceRules = $lapangan->priceRules->sortByDesc('priority')->values();
    $facilityItems = collect($lapangan->court_facilities_list ?? []);
    if ($facilityItems->isEmpty() && is_array($lapangan->fasilitas ?? null)) {
        $facilityItems = collect($lapangan->fasilitas)->filter();
    }
    $facilityItems = $facilityItems->filter(fn ($item) => trim((string) $item) !== '')->unique()->values();
    $mapsUrl = null;
    $courtVenue = $lapangan->venue;
    if ($courtVenue && $courtVenue->usable_google_maps_url) {
        $mapsUrl = $courtVenue->usable_google_maps_url;
    } elseif ($courtVenue && $courtVenue->latitude && $courtVenue->longitude) {
        $mapsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . $courtVenue->latitude . ',' . $courtVenue->longitude;
    } elseif ($courtVenue && $courtVenue->address) {
        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($courtVenue->address);
    }
    $statusLabel = $lapangan->operational_status ?: 'Beroperasi';
    $isBookable = (bool) $lapangan->is_bookable;
    $isMaintenance = (bool) $lapangan->is_under_maintenance;
    $venueClosedNow = $courtVenue && !$courtVenue->is_open_now;
    $displayStatusLabel = (!$isBookable) ? $statusLabel : ($venueClosedNow ? 'Tutup (Di Luar Jam Operasional)' : $statusLabel);
    $statusBadgeOk = $isBookable && !$venueClosedNow;
    $facilityIcon = function (string $name): string {
        $n = strtolower($name);
        return match (true) {
            str_contains($n, 'parkir') => 'fa-square-parking',
            str_contains($n, 'toilet') || str_contains($n, 'wc') || str_contains($n, 'kamar mandi') => 'fa-restroom',
            str_contains($n, 'ganti') || str_contains($n, 'locker') || str_contains($n, 'loker') => 'fa-person-booth',
            str_contains($n, 'lampu') || str_contains($n, 'penerangan') || str_contains($n, 'lighting') => 'fa-lightbulb',
            str_contains($n, 'wifi') => 'fa-wifi',
            str_contains($n, 'mushola') || str_contains($n, 'musala') || str_contains($n, 'ibadah') => 'fa-mosque',
            str_contains($n, 'kantin') || str_contains($n, 'cafe') || str_contains($n, 'kafe') || str_contains($n, 'minum') => 'fa-mug-hot',
            str_contains($n, 'tribun') || str_contains($n, 'penonton') => 'fa-people-group',
            str_contains($n, 'ac') || str_contains($n, 'pendingin') => 'fa-wind',
            str_contains($n, 'shower') => 'fa-shower',
            str_contains($n, 'bola') => 'fa-futbol',
            default => 'fa-circle-check',
        };
    };
@endphp

<style>
    .cdp{--g:#15803D;--gd:#166534;--ink:#173b2b;--muted:#6b7c72;--line:#e5ece7;--bg:#F8FAFC;max-width:1460px;margin:0 auto;padding:18px 24px 56px;color:var(--ink)}
    .cdp *{box-sizing:border-box}
    .cdp a{text-decoration:none}
    .cdp-crumb{display:flex;align-items:center;gap:9px;color:#7f8d85;font-size:12px;margin:0 0 16px;flex-wrap:wrap}
    .cdp-crumb a{color:var(--g);font-weight:700}
    .cdp-crumb span{color:#5f6f67}
    .cdp-hero{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:24px;align-items:start}
    .cdp-gallery-card,.cdp-info-card,.cdp-panel,.cdp-summary,.cdp-review-card{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 6px 18px rgba(22,53,36,.05)}
    .cdp-gallery-card{overflow:hidden}
    .cdp-main-photo{position:relative;aspect-ratio:4/3;background:linear-gradient(135deg,#dceee2,#bfd9c8);overflow:hidden}
    .cdp-main-photo img{width:100%;height:100%;object-fit:cover;display:block;cursor:zoom-in}
    .cdp-main-photo.empty{display:grid;place-items:center;color:var(--g);font-size:64px;cursor:default}
    .cdp-main-badge{position:absolute;top:14px;left:14px;display:inline-flex;align-items:center;gap:7px;padding:8px 12px;border-radius:999px;background:rgba(255,255,255,.94);color:var(--gd);font-size:11px;font-weight:800;box-shadow:0 4px 12px rgba(0,0,0,.08)}
    .cdp-main-badge.warn{color:#a16207}
    .cdp-photo-nav{position:absolute;top:50%;transform:translateY(-50%);width:42px;height:42px;border:1px solid rgba(255,255,255,.8);border-radius:50%;background:rgba(255,255,255,.94);color:var(--gd);display:grid;place-items:center;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.12)}
    .cdp-photo-nav.prev{left:14px}.cdp-photo-nav.next{right:14px}
    .cdp-photo-count{position:absolute;right:14px;bottom:14px;padding:7px 10px;border-radius:999px;background:rgba(23,59,43,.72);color:#fff;font-size:11px;font-weight:700}
    .cdp-thumbs{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;padding:14px;border-top:1px solid var(--line);background:#fbfdfc}
    .cdp-thumb{padding:0;border:2px solid transparent;border-radius:10px;overflow:hidden;aspect-ratio:1;background:#e7f1ea;cursor:pointer;opacity:.72;transition:.2s}
    .cdp-thumb img{width:100%;height:100%;object-fit:cover;display:block}
    .cdp-thumb.active{border-color:var(--g);opacity:1}
    .cdp-thumb:hover{opacity:1}

    .cdp-info-card{padding:24px}
    .cdp-tags{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
    .cdp-tag{display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border-radius:999px;background:#eef7f1;color:#2f6548;font-size:11px;font-weight:800}
    .cdp-tag.status-ok{background:#ecfdf3;color:#166534}
    .cdp-tag.status-warn{background:#fff8e8;color:#a16207}
    .cdp-title{margin:0;color:#173b2b;font-size:clamp(28px,3.2vw,40px);line-height:1.1;font-weight:850;letter-spacing:-.03em}
    .cdp-venue-link{display:inline-flex;align-items:center;gap:8px;margin-top:12px;color:var(--g);font-size:13px;font-weight:700}
    .cdp-meta{display:flex;flex-wrap:wrap;gap:14px 18px;margin-top:14px;color:#6f7f76;font-size:12px}
    .cdp-meta span{display:inline-flex;align-items:flex-start;gap:7px}
    .cdp-meta i{color:var(--g);margin-top:2px}
    .cdp-desc{margin:16px 0 0;color:#55685d;font-size:14px;line-height:1.75}
    .cdp-divider{height:1px;background:#edf2ee;margin:18px 0}
    .cdp-block-title{display:flex;align-items:center;gap:9px;margin:0 0 12px;color:#173b2b;font-size:14px;font-weight:800}
    .cdp-block-title i{color:var(--g)}
    .cdp-facilities{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .cdp-facility{display:flex;align-items:center;gap:10px;padding:11px 12px;border:1px solid #e8eeea;border-radius:12px;background:#fbfdfc;color:#355f46;font-size:12px;font-weight:700}
    .cdp-facility i{width:28px;height:28px;display:grid;place-items:center;border-radius:8px;background:#eef7f1;color:var(--g);font-size:12px;flex:0 0 28px}
    .cdp-price-box{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 18px;border:1px solid #dceade;border-radius:14px;background:linear-gradient(180deg,#f7fbf8,#f2f8f4)}
    .cdp-price-label{display:block;color:#6f7f76;font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-bottom:4px}
    .cdp-price{color:var(--g);font-size:30px;font-weight:900;letter-spacing:-.03em;line-height:1}
    .cdp-price small{font-size:13px;font-weight:700;color:#6f7f76;letter-spacing:0}
    .cdp-price-note{color:#6f7f76;font-size:12px;line-height:1.6;max-width:280px}
    .cdp-rules{margin-top:14px;display:grid;gap:8px}
    .cdp-rule{display:flex;justify-content:space-between;gap:14px;align-items:flex-start;padding:12px 0;border-bottom:1px dashed #e6ece8}
    .cdp-rule:last-child{border-bottom:0;padding-bottom:0}
    .cdp-rule-name{color:#244434;font-size:13px;font-weight:700}
    .cdp-rule-meta{margin-top:3px;color:#72827a;font-size:11px;line-height:1.6}
    .cdp-rule-price{color:var(--gd);font-size:13px;font-weight:800;white-space:nowrap}
    .cdp-warn{margin-top:16px;padding:12px 14px;border-radius:12px;background:#fff8e8;border:1px solid #f2e3b8;color:#8a5a12;font-size:12px;line-height:1.7}

    .cdp-booking-wrap{margin-top:28px}
    .cdp-section-head{margin-bottom:16px}
    .cdp-kicker{display:block;margin-bottom:5px;color:var(--g);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .cdp-section-title{margin:0;color:#173b2b;font-size:24px;font-weight:850;letter-spacing:-.02em}
    .cdp-section-sub{margin:6px 0 0;color:#74837a;font-size:13px;line-height:1.7}
    .cdp-form{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:22px;align-items:start}
    .cdp-panel{padding:22px}
    .cdp-field{margin-bottom:18px}
    .cdp-field:last-child{margin-bottom:0}
    .cdp-label{display:block;margin-bottom:8px;color:#1f3f30;font-size:13px;font-weight:800}
    .cdp-input,.cdp-select{width:100%;min-height:48px;padding:11px 14px;border:1px solid #d7e4dc;border-radius:12px;background:#fff;color:#183b2b;font:inherit;font-size:14px}
    .cdp-input:focus,.cdp-select:focus{outline:none;border-color:#86c8a0;box-shadow:0 0 0 4px rgba(21,128,61,.08)}
    .cdp-help{display:block;margin-top:8px;color:#74837a;font-size:12px;line-height:1.6}
    .cdp-slots{display:grid;grid-template-columns:repeat(auto-fill,minmax(118px,1fr));gap:10px}
    .cdp-slot{padding:11px 10px;border:1px solid #bfe3c9;border-radius:12px;background:#ecfdf3;text-align:left;cursor:pointer;font:inherit;transition:.15s;min-height:74px}
    .cdp-slot:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 6px 14px rgba(22,53,36,.08)}
    .cdp-slot:disabled{cursor:not-allowed}
    .cdp-slot-time{display:block;font-weight:850;font-size:14px;color:#166534}
    .cdp-slot-price{display:block;margin-top:4px;font-size:11px;color:#3f6a53}
    .cdp-slot-state{display:block;margin-top:6px;font-size:10px;font-weight:800;color:#166534}
    .cdp-slot.is-selected{background:#166534;border-color:#166534}
    .cdp-slot.is-selected .cdp-slot-time,.cdp-slot.is-selected .cdp-slot-price,.cdp-slot.is-selected .cdp-slot-state{color:#fff}
    .cdp-slot.is-booked{background:#fef2f2;border-color:#f3caca}
    .cdp-slot.is-booked .cdp-slot-time,.cdp-slot.is-booked .cdp-slot-state{color:#b91c1c}
    .cdp-slot.is-booked .cdp-slot-price{color:#c05a5a}
    .cdp-slot.is-blocked{background:#fffbeb;border-color:#fde68a}
    .cdp-slot.is-blocked .cdp-slot-time,.cdp-slot.is-blocked .cdp-slot-state{color:#b45309}
    .cdp-slot.is-blocked .cdp-slot-price{color:#b7791f}
    .cdp-slot.is-past{background:#f3f4f6;border-color:#d7dbe0}
    .cdp-slot.is-past .cdp-slot-time,.cdp-slot.is-past .cdp-slot-price,.cdp-slot.is-past .cdp-slot-state{color:#8a939c}
    .cdp-legend{display:flex;gap:14px 18px;flex-wrap:wrap;margin-top:14px}
    .cdp-legend span{display:inline-flex;align-items:center;gap:8px;color:#627269;font-size:12px}
    .cdp-dot{width:10px;height:10px;border-radius:999px;display:inline-block}
    .cdp-dot.av{background:#86d9a4}.cdp-dot.sel{background:#166534}.cdp-dot.booked{background:#ef9a9a}.cdp-dot.blocked{background:#f2c14e}.cdp-dot.past{background:#c4ccd4}
    .cdp-loading,.cdp-empty-slots{padding:16px;border:1px dashed #cfe0d6;border-radius:12px;background:#f8fbf9;color:#6f7f76;font-size:13px}

    .cdp-summary{padding:22px;position:sticky;top:20px}
    .cdp-summary-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}
    .cdp-summary-head h3{margin:0;color:#173b2b;font-size:20px;font-weight:850}
    .cdp-summary-pill{padding:7px 10px;border-radius:999px;background:#edf7f0;color:var(--gd);font-size:11px;font-weight:800}
    .cdp-summary-list{display:grid;gap:0}
    .cdp-sum-row{display:flex;justify-content:space-between;gap:16px;padding:11px 0;border-bottom:1px solid #edf2ee;font-size:13px}
    .cdp-sum-row:last-child{border-bottom:0}
    .cdp-sum-row span{color:#6f7f76}
    .cdp-sum-row strong{color:#1f4332;text-align:right}
    .cdp-total{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-top:16px;padding-top:16px;border-top:1px solid #dfeae4}
    .cdp-total span{color:#6f7f76;font-size:13px;font-weight:700}
    .cdp-total strong{color:var(--g);font-size:28px;font-weight:900;letter-spacing:-.02em;line-height:1}
    .cdp-pay{margin-top:18px}
    .cdp-submit{width:100%;min-height:50px;margin-top:16px;border:0;border-radius:12px;background:var(--g);color:#fff;font:inherit;font-size:14px;font-weight:850;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:10px;box-shadow:0 8px 18px rgba(21,128,61,.18)}
    .cdp-submit:hover:not(:disabled){background:var(--gd)}
    .cdp-submit:disabled{background:#b8c8bf;box-shadow:none;cursor:not-allowed}
    .cdp-secure{margin-top:12px;color:#74837a;font-size:11px;line-height:1.7;text-align:center}

    .cdp-reviews{margin-top:30px}
    .cdp-review-card{padding:24px}
    .cdp-review-top{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;flex-wrap:wrap;padding-bottom:18px;margin-bottom:6px;border-bottom:1px solid #edf2ee}
    .cdp-rating-box{display:flex;align-items:center;gap:14px;padding:14px 18px;border:1px solid #dceade;border-radius:14px;background:#f6fbf8}
    .cdp-rating-score{font-size:30px;font-weight:900;color:#173b2b;line-height:1}
    .cdp-rating-stars{color:#f0a927;font-size:13px}
    .cdp-rating-meta{color:#6f7f76;font-size:12px;margin-top:4px}
    .cdp-review-item{display:flex;gap:14px;padding:18px 0;border-bottom:1px solid #f0f4f2}
    .cdp-review-item:last-child{border-bottom:0;padding-bottom:0}
    .cdp-avatar{width:44px;height:44px;border-radius:50%;background:#e8f5ec;color:var(--gd);display:grid;place-items:center;font-weight:850;font-size:15px;flex:0 0 44px;overflow:hidden}
    .cdp-avatar img{width:100%;height:100%;object-fit:cover;display:block}
    .cdp-review-body{min-width:0;flex:1}
    .cdp-review-head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:5px}
    .cdp-review-name{color:#173b2b;font-size:14px;font-weight:800}
    .cdp-review-date{color:#85938b;font-size:11px}
    .cdp-review-stars{color:#f0a927;font-size:12px;margin-bottom:8px}
    .cdp-review-text{margin:0;color:#4f6359;font-size:13px;line-height:1.75;white-space:pre-line}
    .cdp-reply{margin-top:12px;padding:12px 14px;border-left:3px solid #86c8a0;background:#f6fbf8;border-radius:0 10px 10px 0}
    .cdp-reply strong{display:block;color:#1d5a3a;font-size:12px;margin-bottom:4px}
    .cdp-reply p{margin:0;color:#5d7167;font-size:12px;line-height:1.7}
    .cdp-empty-review{padding:34px 20px;text-align:center;color:#74837a}
    .cdp-empty-review i{display:block;font-size:38px;color:#9bb5a6;margin-bottom:12px}
    .cdp-empty-review strong{display:block;color:#294739;font-size:16px;margin-bottom:6px}

    .cdp-lightbox{display:none;position:fixed;inset:0;z-index:99999;align-items:center;justify-content:center;padding:22px;background:rgba(4,18,11,.92);backdrop-filter:blur(6px)}
    .cdp-lightbox img{display:block;max-width:min(1120px,94vw);max-height:86vh;object-fit:contain;border-radius:12px;box-shadow:0 20px 70px rgba(0,0,0,.45)}
    .cdp-lightbox-close{position:absolute;top:18px;right:20px;width:44px;height:44px;border:1px solid rgba(255,255,255,.35);border-radius:50%;background:rgba(255,255,255,.12);color:#fff;font-size:24px;line-height:1;cursor:pointer}

    @media(max-width:1100px){.cdp-form{grid-template-columns:minmax(0,1fr) 320px}.cdp-hero{grid-template-columns:1fr}}
    @media(max-width:860px){.cdp{padding:12px 16px 42px}.cdp-form{grid-template-columns:1fr}.cdp-summary{position:static}.cdp-thumbs{grid-template-columns:repeat(5,minmax(0,1fr))}}
    @media(max-width:560px){.cdp{padding:8px 12px 36px}.cdp-main-photo{aspect-ratio:4/3.4}.cdp-info-card,.cdp-panel,.cdp-summary,.cdp-review-card{padding:18px}.cdp-facilities{grid-template-columns:1fr}.cdp-slots{grid-template-columns:repeat(2,minmax(0,1fr))}.cdp-sum-row{font-size:12px}.cdp-total strong{font-size:24px}.cdp-thumbs{grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;padding:10px}.cdp-photo-nav{width:36px;height:36px}}
    @media(prefers-reduced-motion:reduce){.cdp *{scroll-behavior:auto!important;transition:none!important}}
</style>

<div class="cdp">
    <nav class="cdp-crumb" aria-label="Breadcrumb">
        <a href="{{ route('user.courts') }}">Cari Lapangan</a>
        <i class="fa-solid fa-chevron-right" style="font-size:9px" aria-hidden="true"></i>
        @if($lapangan->venue)
            <a href="{{ route('user.venues.show', $lapangan->venue) }}">{{ $lapangan->venue->name }}</a>
            <i class="fa-solid fa-chevron-right" style="font-size:9px" aria-hidden="true"></i>
        @endif
        <span>{{ $lapangan->nama }}</span>
    </nav>

    <section class="cdp-hero" aria-label="Detail lapangan">
        <div class="cdp-gallery-card">
            <div class="cdp-main-photo {{ $courtPhotos->isEmpty() ? 'empty' : '' }}" id="cdp-main-photo">
                @if($courtPhotos->isNotEmpty())
                    <img id="cdp-main-image" src="{{ $courtPhotos[0] }}" alt="{{ $lapangan->nama }}" loading="eager">
                    <span class="cdp-main-badge {{ $statusBadgeOk ? '' : 'warn' }}">
                        <i class="fa-solid {{ $statusBadgeOk ? 'fa-circle-check' : 'fa-circle-exclamation' }}" aria-hidden="true"></i>
                        {{ $displayStatusLabel }}
                    </span>
                    @if($courtPhotos->count() > 1)
                        <button type="button" class="cdp-photo-nav prev" id="cdp-photo-prev" aria-label="Foto sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
                        <button type="button" class="cdp-photo-nav next" id="cdp-photo-next" aria-label="Foto berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
                        <span class="cdp-photo-count"><span id="cdp-photo-current">1</span> / {{ $courtPhotos->count() }}</span>
                    @endif
                @else
                    <div>
                        <i class="fa-solid fa-futbol" aria-hidden="true"></i>
                        <div style="font-size:14px;font-weight:700;margin-top:10px;color:#567465">Foto lapangan belum tersedia</div>
                    </div>
                @endif
            </div>
            @if($courtPhotos->count() > 1)
                <div class="cdp-thumbs" id="cdp-thumbs">
                    @foreach($courtPhotos as $index => $photo)
                        <button type="button" class="cdp-thumb {{ $loop->first ? 'active' : '' }}" data-photo-index="{{ $index }}" aria-label="Lihat foto {{ $loop->iteration }}">
                            <img src="{{ $photo }}" alt="Thumbnail {{ $loop->iteration }}" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="cdp-info-card">
            <div class="cdp-tags">
                <span class="cdp-tag"><i class="fa-solid fa-volleyball" aria-hidden="true"></i> {{ $lapangan->jenis }}</span>
                @if($lapangan->area_type)
                    <span class="cdp-tag">{{ $lapangan->area_type }}</span>
                @endif
                <span class="cdp-tag {{ $statusBadgeOk ? 'status-ok' : 'status-warn' }}">
                    <i class="fa-solid {{ $statusBadgeOk ? 'fa-circle-check' : 'fa-clock' }}" aria-hidden="true"></i> {{ $displayStatusLabel }}
                </span>
            </div>

            <h1 class="cdp-title">{{ $lapangan->nama }}</h1>

            @if($lapangan->venue)
                <a class="cdp-venue-link" href="{{ route('user.venues.show', $lapangan->venue) }}">
                    <i class="fa-solid fa-building" aria-hidden="true"></i>
                    <span>{{ $lapangan->venue->name }}</span>
                    <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:11px" aria-hidden="true"></i>
                </a>
            @endif

            <div class="cdp-meta">
                <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $lapangan->display_location }}</span>
                <span><i class="fa-solid fa-star" style="color:#f0a927" aria-hidden="true"></i> {{ $avgRating > 0 ? number_format($avgRating, 1) . ' (' . $reviewCount . ' ulasan)' : 'Belum ada ulasan' }}</span>
            </div>

            <p class="cdp-desc">{{ $lapangan->deskripsi ?: 'Belum ada deskripsi untuk lapangan ini.' }}</p>

            <div class="cdp-divider"></div>

            <div class="cdp-price-box">
                <div>
                    <span class="cdp-price-label">Harga sewa</span>
                    <div class="cdp-price">Rp {{ number_format($lapangan->min_price, 0, ',', '.') }} <small>/ jam</small></div>
                </div>
                <div class="cdp-price-note">Harga final mengikuti slot dan aturan harga yang berlaku saat booking.</div>
            </div>

            @if($facilityItems->isNotEmpty() || $lapangan->floor_type)
                <div class="cdp-divider"></div>
                <h2 class="cdp-block-title"><i class="fa-solid fa-list-check" aria-hidden="true"></i> Fasilitas Lapangan</h2>
                <div class="cdp-facilities">
                    @if($lapangan->floor_type)
                        <div class="cdp-facility"><i class="fa-solid fa-layer-group" aria-hidden="true"></i><span>Jenis lantai: {{ $lapangan->floor_type }}</span></div>
                    @endif
                    @foreach($facilityItems as $facility)
                        <div class="cdp-facility"><i class="fa-solid {{ $facilityIcon((string) $facility) }}" aria-hidden="true"></i><span>{{ $facility }}</span></div>
                    @endforeach
                </div>
            @endif

            @if($priceRules->count())
                <div class="cdp-divider"></div>
                <h2 class="cdp-block-title"><i class="fa-solid fa-tags" aria-hidden="true"></i> Aturan Harga</h2>
                <div class="cdp-rules">
                    @foreach($priceRules as $rule)
                        @php
                            $dayLabel = match($rule->day_type) {
                                'weekend' => 'Weekend',
                                'custom' => 'Hari tertentu',
                                default => 'Weekday',
                            };
                            $timeLabel = substr((string) $rule->start_time, 0, 5) . '–' . substr((string) $rule->end_time, 0, 5);
                            $dayDetail = ($rule->day_type === 'custom' && is_array($rule->days) && count($rule->days)) ? implode(', ', $rule->days) : $dayLabel;
                        @endphp
                        <div class="cdp-rule">
                            <div>
                                <div class="cdp-rule-name">{{ $rule->label ?: $dayLabel }}</div>
                                <div class="cdp-rule-meta">{{ $dayDetail }} - {{ $timeLabel }}</div>
                            </div>
                            <div class="cdp-rule-price">Rp {{ number_format((int) $rule->price, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(!$isBookable)
                <div class="cdp-warn">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    Lapangan ini sedang {{ strtolower($statusLabel) }} dan belum dapat dipesan saat ini.
                    @if($isMaintenance && $lapangan->maintenance_note)
                        <div style="margin-top:6px">{{ $lapangan->maintenance_note }}</div>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <section class="cdp-booking-wrap" id="booking-area">
        <div class="cdp-section-head">
            <span class="cdp-kicker">Booking</span>
            <h2 class="cdp-section-title">Pilih Jadwal &amp; Booking</h2>
            <p class="cdp-section-sub">Pilih tanggal dan slot jam yang tersedia. Ringkasan booking akan diperbarui otomatis sebelum kamu melanjutkan pembayaran.</p>
        </div>

        @if($lapangan->is_bookable)
        <form method="POST" action="{{ route('user.booking.store', $lapangan) }}" class="cdp-form" id="court-booking-form">
            @csrf

            <div class="cdp-panel">
                <div class="cdp-field">
                    <label class="cdp-label" for="booking-date">Tanggal booking</label>
                    <input
                        id="booking-date"
                        class="cdp-input"
                        type="date"
                        name="booking_date"
                        min="{{ now('Asia/Jakarta')->toDateString() }}"
                        value="{{ old('booking_date', $bookingDraft['booking_date'] ?? now('Asia/Jakarta')->toDateString()) }}"
                        required
                    >
                    <small class="cdp-help">Pilih tanggal bermain (WIB). Slot dan harga akan menyesuaikan jadwal venue.</small>
                </div>

                <div class="cdp-field">
                    <label class="cdp-label">Pilih slot jam</label>
                    <div id="availability-grid" class="cdp-slots" aria-live="polite"></div>
                    <div class="cdp-legend" aria-label="Legenda slot">
                        <span><i class="cdp-dot av"></i> Tersedia</span>
                        <span><i class="cdp-dot sel"></i> Dipilih</span>
                        <span><i class="cdp-dot booked"></i> Sudah dipesan</span>
                        <span><i class="cdp-dot blocked"></i> Diblokir</span>
                        <span><i class="cdp-dot past"></i> Tidak tersedia / lewat</span>
                    </div>
                </div>

                <div id="selected-slots-inputs"></div>
            </div>

            <aside class="cdp-summary" aria-label="Ringkasan booking">
                <div class="cdp-summary-head">
                    <h3>Ringkasan Booking</h3>
                    <span class="cdp-summary-pill" id="booking-slot-count">0 jam dipilih</span>
                </div>

                <div class="cdp-summary-list">
                    <div class="cdp-sum-row">
                        <span>Nama lapangan</span>
                        <strong>{{ $lapangan->nama }}</strong>
                    </div>
                    <div class="cdp-sum-row">
                        <span>Tanggal booking</span>
                        <strong id="summary-date">-</strong>
                    </div>
                    <div class="cdp-sum-row">
                        <span>Jam mulai</span>
                        <strong id="summary-start">-</strong>
                    </div>
                    <div class="cdp-sum-row">
                        <span>Jam selesai</span>
                        <strong id="summary-end">-</strong>
                    </div>
                    <div class="cdp-sum-row">
                        <span>Durasi</span>
                        <strong id="summary-duration">0 jam</strong>
                    </div>
                    <div class="cdp-sum-row">
                        <span>Harga per jam</span>
                        <strong id="summary-price-hour">-</strong>
                    </div>
                </div>

                <div class="cdp-sum-row" id="summary-discount-row" style="display:none;margin-top:10px;padding-top:10px;border-top:1px dashed #dbe8e1">
                    <span>Diskon voucher</span>
                    <strong id="summary-discount" style="color:#b45309">-Rp 0</strong>
                </div>
                <div class="cdp-total">
                    <span>Total biaya</span>
                    <strong id="booking-total-price">Rp 0</strong>
                </div>
                <div class="cdp-sum-row" id="summary-promo-row" style="display:none;margin-top:10px;padding-top:10px;border-top:1px dashed #dbe8e1">
                    <span id="summary-promo-label">Promo</span>
                    <strong id="summary-promo-discount" style="color:#15803d">-Rp 0</strong>
                </div>

                @php
                    $hasPromo = ($promos ?? collect())->isNotEmpty();
                    $hasVoucher = ($discountVouchers ?? collect())->count() > 0;
                @endphp

                @if($hasPromo || $hasVoucher)
                <div class="cdp-field cdp-pay" style="margin-top:0">
                    <label class="cdp-label">Promo &amp; Voucher</label>
                    <button type="button" id="openVoucherModal" class="cdp-select" style="display:flex;justify-content:space-between;align-items:center;gap:10px;cursor:pointer;text-align:left;width:100%">
                        <span id="voucherTriggerText">Pilih promo atau voucher (opsional)</span>
                        <i class="fa-solid fa-ticket" style="color:#15803d"></i>
                    </button>
                    <small class="cdp-help">Pilih salah satu. Promo dan voucher reward tidak dapat digabung.</small>

                    <select name="promo_id" id="promo_id" class="cdp-select" style="display:none" aria-hidden="true" tabindex="-1">
                        <option value="">Tanpa promo</option>
                        @if($hasPromo)
                            <option value="auto" @selected(old('promo_id') === 'auto')>Gunakan promo terbaik otomatis</option>
                        @endif
                        @foreach($promos as $promo)
                            <option value="{{ $promo->id }}" @selected((string) old('promo_id') === (string) $promo->id)>
                                {{ $promo->name }} - {{ $promo->value_label }}
                            </option>
                        @endforeach
                    </select>

                    <select name="discount_voucher_id" id="discount_voucher_id" class="cdp-select" style="display:none" aria-hidden="true" tabindex="-1">
                        <option value="">Tanpa voucher</option>
                        @foreach($discountVouchers as $voucher)
                            @php $pct = (int) ($voucher->reward?->discount_percent ?? 0); @endphp
                            <option value="{{ $voucher->id }}" data-percent="{{ $pct }}" @selected((string) old('discount_voucher_id') === (string) $voucher->id)>
                                {{ $voucher->reward?->title ?? 'Voucher' }} - Diskon {{ $pct }}% ({{ $voucher->qr_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="cdp-field cdp-pay">
                    <label class="cdp-label" for="payment_method">Metode pembayaran</label>
                    <select name="payment_method" id="payment_method" class="cdp-select" required>
                        <option value="Midtrans" @selected(old('payment_method', $bookingDraft['payment_method'] ?? 'Midtrans') === 'Midtrans')>
                            Pembayaran Online melalui Midtrans
                        </option>
                        <option value="Cash" @selected(old('payment_method') === 'Cash')>
                            Cash / Bayar di Tempat
                        </option>
                    </select>
                </div>

                <div id="booking-selected-times" style="display:none"></div>
                <small id="booking-end-display" class="cdp-help" style="margin-top:12px">Pilih satu atau lebih jam yang tersedia.</small>

                <button type="submit" class="cdp-submit" id="booking-submit-btn" @disabled(!$lapangan->is_bookable)>
                    <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Booking &amp; Bayar
                </button>
            </aside>
        </form>
        @else
            <div class="cdp-panel" style="border:1px solid #fecaca;background:#fff7f7">
                <div class="cdp-warn" style="margin:0;border:none;background:transparent;padding:0;color:#991b1b">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <div>
                        <strong>Booking tidak tersedia.</strong>
                        <div style="margin-top:4px;font-weight:500;color:#7f1d1d">
                            @if($isMaintenance)
                                Lapangan ini sedang dalam {{ strtolower((string) ($statusLabel ?: 'perbaikan')) }}{{ $lapangan->maintenance_note ? ': '.$lapangan->maintenance_note : '' }}.
                            @else
                                Lapangan ini sedang tidak dapat dipesan saat ini.
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </section>

    <section class="cdp-reviews" aria-label="Ulasan lapangan">
        <div class="cdp-review-card">
            <div class="cdp-review-top">
                <div>
                    <span class="cdp-kicker">Ulasan &amp; Penilaian</span>
                    <h2 class="cdp-section-title" style="font-size:22px">Ulasan Pengguna</h2>
                    <p class="cdp-section-sub">Pengalaman pemain yang sudah booking lapangan ini.</p>
                </div>
                <div class="cdp-rating-box">
                    <div class="cdp-rating-score">{{ $reviewCount > 0 ? number_format($avgRating, 1) : '0.0' }}</div>
                    <div>
                        <div class="cdp-rating-stars" aria-label="Rating {{ number_format($avgRating, 1) }} dari 5">
                            @for($s = 1; $s <= 5; $s++)
                                <i class="fa-{{ $s <= round($avgRating) ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
                            @endfor
                        </div>
                        <div class="cdp-rating-meta">{{ $reviewCount }} ulasan</div>
                    </div>
                </div>
            </div>

            @forelse($reviews as $rev)
                @php
                    $reviewer = $rev->user;
                    $reviewerName = $reviewer?->name ?? 'Pemain ArenaSports';
                    $reviewerPhoto = $reviewer?->profile_photo_url ?? null;
                @endphp
                <article class="cdp-review-item">
                    <div class="cdp-avatar">
                        @if($reviewerPhoto)
                            <img src="{{ $reviewerPhoto }}" alt="Foto {{ $reviewerName }}" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='grid';">
                            <span style="display:none;width:100%;height:100%;place-items:center">{{ strtoupper(substr($reviewerName, 0, 1)) }}</span>
                        @else
                            <span>{{ strtoupper(substr($reviewerName, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div class="cdp-review-body">
                        <div class="cdp-review-head">
                            <div class="cdp-review-name">{{ $reviewerName }}</div>
                            <div class="cdp-review-date">{{ $rev->created_at ? $rev->created_at->translatedFormat('d M Y') : '-' }}</div>
                        </div>
                        <div class="cdp-review-stars" aria-label="Rating {{ (int) $rev->rating }} dari 5">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-{{ $i <= (int) $rev->rating ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
                            @endfor
                        </div>
                        @if(filled($rev->message))
                            <p class="cdp-review-text">{{ $rev->message }}</p>
                        @endif
                        @if(filled($rev->reply_message))
                            <div class="cdp-reply">
                                <strong><i class="fa-solid fa-reply" aria-hidden="true"></i> Tanggapan Pengelola</strong>
                                <p>{{ $rev->reply_message }}</p>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="cdp-empty-review">
                    <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
                    <strong>Belum ada ulasan untuk lapangan ini</strong>
                    <p style="margin:0;font-size:13px;line-height:1.7">Jadilah pemain pertama yang memberikan ulasan setelah bermain di lapangan ini.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>

@if(($promos ?? collect())->isNotEmpty() || ($discountVouchers ?? collect())->count() > 0)
<div id="cdp-voucher-modal" class="cdp-vm" aria-hidden="true">
    <div class="cdp-vm-backdrop" data-vm-close></div>
    <div class="cdp-vm-dialog" role="dialog" aria-modal="true" aria-label="Pilih promo atau voucher">
        <div class="cdp-vm-head">
            <div>
                <h3>Promo &amp; Voucher</h3>
                <p>Pilih satu yang ingin dipakai. Harga akhir dihitung ulang oleh sistem.</p>
            </div>
            <button type="button" class="cdp-vm-close" data-vm-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="cdp-vm-tabs" role="tablist">
            <button type="button" class="cdp-vm-tab active" data-vm-tab="promo" role="tab">Promo Venue</button>
            <button type="button" class="cdp-vm-tab" data-vm-tab="voucher" role="tab">Voucher Reward</button>
        </div>
        <div class="cdp-vm-body">
            <div class="cdp-vm-panel active" data-vm-panel="promo">
                <button type="button" class="cdp-vm-card cdp-vm-none" data-vm-kind="none" data-vm-value="" data-vm-label="Tanpa promo atau voucher">
                    <span class="cdp-vm-icon"><i class="fa-solid fa-ban"></i></span>
                    <span class="cdp-vm-info"><strong>Tanpa Promo</strong><small>Gunakan harga normal tanpa potongan.</small></span>
                    <span class="cdp-vm-check"><i class="fa-solid fa-check"></i></span>
                </button>
                @if(($promos ?? collect())->isNotEmpty())
                    <button type="button" class="cdp-vm-card" data-vm-kind="promo" data-vm-value="auto" data-vm-label="Promo terbaik otomatis">
                        <span class="cdp-vm-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                        <span class="cdp-vm-info"><strong>Gunakan Promo Terbaik</strong><small>Pilih otomatis promo dengan potongan terbesar sesuai jadwal.</small></span>
                        <span class="cdp-vm-check"><i class="fa-solid fa-check"></i></span>
                    </button>
                    @foreach($promos as $promo)
                        <button type="button" class="cdp-vm-card" data-vm-kind="promo" data-vm-value="{{ $promo->id }}" data-vm-label="Promo: {{ $promo->name }}">
                            <span class="cdp-vm-icon"><i class="fa-solid fa-tags"></i></span>
                            <span class="cdp-vm-info">
                                <strong>{{ $promo->name }}</strong>
                                <small>{{ $promo->value_label }} - {{ $promo->venue_label }}</small>
                                <small>Periode: {{ $promo->period_label }}</small>
                                @if($promo->min_transaction)
                                    <small>Min. transaksi Rp {{ number_format((int) $promo->min_transaction, 0, ',', '.') }}</small>
                                @endif
                                @if($promo->max_discount)
                                    <small>Maks. potongan Rp {{ number_format((int) $promo->max_discount, 0, ',', '.') }}</small>
                                @endif
                            </span>
                            <span class="cdp-vm-check"><i class="fa-solid fa-check"></i></span>
                        </button>
                    @endforeach
                @else
                    <div class="cdp-vm-empty">Belum ada promo aktif untuk lapangan ini.</div>
                @endif
            </div>
            <div class="cdp-vm-panel" data-vm-panel="voucher">
                <button type="button" class="cdp-vm-card cdp-vm-none" data-vm-kind="none" data-vm-value="" data-vm-label="Tanpa promo atau voucher">
                    <span class="cdp-vm-icon"><i class="fa-solid fa-ban"></i></span>
                    <span class="cdp-vm-info"><strong>Tanpa Voucher</strong><small>Gunakan harga normal tanpa potongan voucher.</small></span>
                    <span class="cdp-vm-check"><i class="fa-solid fa-check"></i></span>
                </button>
                @forelse($discountVouchers as $voucher)
                    @php $pct = (int) ($voucher->reward?->discount_percent ?? 0); @endphp
                    <button type="button" class="cdp-vm-card" data-vm-kind="voucher" data-vm-value="{{ $voucher->id }}" data-vm-label="Voucher: {{ $voucher->reward?->title ?? 'Voucher' }}">
                        <span class="cdp-vm-icon"><i class="fa-solid fa-ticket"></i></span>
                        <span class="cdp-vm-info">
                            <strong>{{ $voucher->reward?->title ?? 'Voucher Diskon' }}</strong>
                            <small>Diskon {{ $pct }}% - Kode {{ $voucher->qr_code }}</small>
                            @if($voucher->expires_at)
                                <small>Berlaku sampai {{ $voucher->expires_at->format('d M Y') }}</small>
                            @endif
                            <small>Hanya untuk venue ini dan sekali pakai.</small>
                        </span>
                        <span class="cdp-vm-check"><i class="fa-solid fa-check"></i></span>
                    </button>
                @empty
                    <div class="cdp-vm-empty">Belum ada voucher reward yang bisa dipakai di venue ini.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
<style>
.cdp-vm{position:fixed;inset:0;z-index:13000;display:none}
.cdp-vm.open{display:block}
.cdp-vm-backdrop{position:absolute;inset:0;background:rgba(9,32,21,.5);backdrop-filter:blur(3px)}
.cdp-vm-dialog{position:relative;width:min(560px,calc(100vw - 24px));max-height:calc(100vh - 60px);margin:30px auto;background:#fff;border-radius:20px;box-shadow:0 26px 60px rgba(0,0,0,.22);display:flex;flex-direction:column;overflow:hidden}
.cdp-vm-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:18px 20px;border-bottom:1px solid #e8f0eb}
.cdp-vm-head h3{margin:0;color:#123b2b;font-size:18px;font-weight:850}
.cdp-vm-head p{margin:4px 0 0;color:#7b8a83;font-size:12px}
.cdp-vm-close{width:36px;height:36px;border-radius:10px;border:1px solid #dce5df;background:#fff;color:#4b5f54;cursor:pointer}
.cdp-vm-tabs{display:flex;gap:8px;padding:12px 20px 0;border-bottom:1px solid #eef4f0}
.cdp-vm-tab{border:0;background:transparent;padding:10px 4px;font-size:13px;font-weight:800;color:#7b8a83;cursor:pointer;border-bottom:3px solid transparent}
.cdp-vm-tab.active{color:#15803d;border-bottom-color:#15803d}
.cdp-vm-body{overflow:auto;padding:16px 20px 20px}
.cdp-vm-panel{display:none;gap:10px}
.cdp-vm-panel.active{display:grid}
.cdp-vm-card{display:flex;align-items:flex-start;gap:12px;width:100%;text-align:left;padding:13px 14px;border:1px solid #dce8e0;border-radius:13px;background:#fff;cursor:pointer;transition:.15s}
.cdp-vm-card:hover{border-color:#9ed3b4;background:#f7fdf9}
.cdp-vm-card.selected{border-color:#15803d;background:#eefaf1;box-shadow:0 0 0 2px rgba(21,128,61,.12)}
.cdp-vm-icon{flex:0 0 38px;width:38px;height:38px;display:grid;place-items:center;border-radius:11px;background:#e9f7ee;color:#15803d}
.cdp-vm-info{display:flex;flex-direction:column;gap:3px;flex:1;min-width:0}
.cdp-vm-info strong{color:#153b2c;font-size:13.5px;font-weight:800}
.cdp-vm-info small{color:#718078;font-size:11.5px;line-height:1.45}
.cdp-vm-check{flex:0 0 auto;color:#15803d;opacity:0;font-size:16px;margin-top:8px}
.cdp-vm-card.selected .cdp-vm-check{opacity:1}
.cdp-vm-empty{padding:26px 16px;text-align:center;color:#829087;font-size:13px;border:1px dashed #d8e5dc;border-radius:12px}
@media(max-width:560px){.cdp-vm-dialog{margin:12px auto;max-height:calc(100vh - 24px)}}
</style>
@endif

<div id="cdp-lightbox" class="cdp-lightbox" role="dialog" aria-modal="true" aria-label="Foto lapangan" aria-hidden="true">    <button type="button" class="cdp-lightbox-close" id="cdp-lightbox-close" aria-label="Tutup foto">&times;</button>
    <img id="cdp-lightbox-img" src="" alt="Foto lapangan">
</div>

@push('scripts')
<script>
(() => {
    // Gallery
    const photos = @json($courtPhotos->values());
    const mainImage = document.getElementById('cdp-main-image');
    const thumbs = [...document.querySelectorAll('[data-photo-index]')];
    const currentEl = document.getElementById('cdp-photo-current');
    const lightbox = document.getElementById('cdp-lightbox');
    const lightboxImg = document.getElementById('cdp-lightbox-img');
    let photoIndex = 0;

    function showPhoto(index) {
        if (!mainImage || photos.length === 0) return;
        photoIndex = (index + photos.length) % photos.length;
        mainImage.src = photos[photoIndex];
        mainImage.alt = @json($lapangan->nama) + ' - foto ' + (photoIndex + 1);
        thumbs.forEach((btn, i) => btn.classList.toggle('active', i === photoIndex));
        if (currentEl) currentEl.textContent = String(photoIndex + 1);
    }

    document.getElementById('cdp-photo-prev')?.addEventListener('click', () => showPhoto(photoIndex - 1));
    document.getElementById('cdp-photo-next')?.addEventListener('click', () => showPhoto(photoIndex + 1));
    thumbs.forEach(btn => btn.addEventListener('click', () => showPhoto(Number(btn.dataset.photoIndex))));

    function openLightbox(index) {
        if (!lightbox || !lightboxImg || !photos[index]) return;
        lightboxImg.src = photos[index];
        lightboxImg.alt = @json($lapangan->nama) + ' - foto ' + (index + 1);
        lightbox.style.display = 'flex';
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }
    function closeLightbox() {
        if (!lightbox) return;
        lightbox.style.display = 'none';
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }
    mainImage?.addEventListener('click', () => openLightbox(photoIndex));
    document.getElementById('cdp-lightbox-close')?.addEventListener('click', closeLightbox);
    lightbox?.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeLightbox(); });

    // Booking availability (logic preserved)
    const dateInput = document.getElementById('booking-date');
    const grid = document.getElementById('availability-grid');
    const endDisplay = document.getElementById('booking-end-display');
    const selectedTimesEl = document.getElementById('booking-selected-times');
    const totalPriceEl = document.getElementById('booking-total-price');
    const slotCountEl = document.getElementById('booking-slot-count');
    const hiddenInputs = document.getElementById('selected-slots-inputs');
    const submitButton = document.getElementById('booking-submit-btn');
    const summaryDate = document.getElementById('summary-date');
    const summaryStart = document.getElementById('summary-start');
    const summaryEnd = document.getElementById('summary-end');
    const summaryDuration = document.getElementById('summary-duration');
    const summaryPriceHour = document.getElementById('summary-price-hour');
    const promoSelect = document.getElementById('promo_id');
    const voucherSelect = document.getElementById('discount_voucher_id');
    const promoRow = document.getElementById('summary-promo-row');
    const promoLabel = document.getElementById('summary-promo-label');
    const promoDiscountEl = document.getElementById('summary-promo-discount');
    const promoQuoteUrl = @json(route('courts.promo-quote', $lapangan));
    const url = @json(route('user.courts.availability', $lapangan));
    const today = @json(now('Asia/Jakarta')->toDateString());

    if (!dateInput || !grid) return;

    let slots = [];
    let selected = new Set();
    let loading = false;
    let promoQuote = null;
    let quoteToken = 0;

    function toMinutes(time) {
        if (!time) return 0;
        const [h, m] = String(time).substring(0, 5).split(':').map(Number);
        return (h * 60) + (m || 0);
    }

    function formatRupiah(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(value || 0)));
    }

    function formatDateLabel(value) {
        if (!value) return '-';
        const date = new Date(value + 'T00:00:00');
        if (Number.isNaN(date.getTime())) return value;
        return date.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }

    function jakartaNowParts() {
        const parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23'
        }).formatToParts(new Date());
        const get = (type) => parts.find((p) => p.type === type)?.value || '';
        const hour = Number(get('hour') === '24' ? '0' : get('hour'));
        const minute = Number(get('minute'));
        return {
            date: `${get('year')}-${get('month')}-${get('day')}`,
            minutes: (hour * 60) + minute,
        };
    }

    function isPastSlot(startTime) {
        const nowJakarta = jakartaNowParts();
        if (dateInput.value !== nowJakarta.date) return false;
        return toMinutes(startTime) <= nowJakarta.minutes;
    }

    function updateSummary() {
        const selectedSlots = slots.filter(s => selected.has(s.start_time)).sort((a,b) => a.start_time.localeCompare(b.start_time));
        hiddenInputs.innerHTML = '';
        selectedSlots.forEach(s => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_slots[]';
            input.value = s.start_time;
            hiddenInputs.appendChild(input);
        });

        const total = selectedSlots.reduce((sum, s) => sum + Number(s.price || 0), 0);
        const count = selectedSlots.length;
        const prices = [...new Set(selectedSlots.map(s => Number(s.price || 0)))];
        const start = count ? selectedSlots[0].start_time : '-';
        const end = count ? selectedSlots[selectedSlots.length - 1].end_time : '-';
        const discountRow = document.getElementById('summary-discount-row');
        const discountEl = document.getElementById('summary-discount');
        const voucherActive = !!(voucherSelect && voucherSelect.value);
        const pct = voucherSelect ? Number(voucherSelect.options[voucherSelect.selectedIndex]?.dataset.percent || 0) : 0;
        const discount = voucherActive && pct > 0 ? Math.floor(total * pct / 100) : 0;
        const finalTotal = Math.max(0, total - discount);
        if (discountRow && discountEl) {
            discountRow.style.display = discount > 0 ? 'flex' : 'none';
            discountEl.textContent = '- ' + formatRupiah(discount) + (pct ? ' (' + pct + '%)' : '');
        }
        if (promoSelect) {
            promoSelect.disabled = voucherActive;
        }
        if (voucherActive || !promoSelect || promoSelect.value === '') {
            if (promoRow) promoRow.style.display = 'none';
            promoQuote = null;
        }
        totalPriceEl.textContent = formatRupiah(finalTotal);
        slotCountEl.textContent = count + ' jam dipilih';
        summaryDate.textContent = formatDateLabel(dateInput.value);
        summaryStart.textContent = start;
        summaryEnd.textContent = end;
        summaryDuration.textContent = count + ' jam';
        if (count === 0) {
            summaryPriceHour.textContent = '-';
        } else if (prices.length === 1) {
            summaryPriceHour.textContent = formatRupiah(prices[0]);
        } else {
            summaryPriceHour.textContent = 'Bervariasi';
        }

        if (count === 0) {
            selectedTimesEl.textContent = 'Belum ada jam dipilih.';
            endDisplay.textContent = 'Pilih satu atau lebih jam yang tersedia.';
            endDisplay.style.color = '#74837a';
        } else {
            selectedTimesEl.textContent = selectedSlots.map(s => `${s.start_time}–${s.end_time} (${formatRupiah(s.price)})`).join(', ');
            endDisplay.textContent = 'Slot dipilih: ' + selectedSlots.map(s => s.start_time).join(', ') + '. Total ' + count + ' jam.';
            endDisplay.style.color = '#166534';
        }

        if (submitButton) submitButton.disabled = loading || count === 0 || @json(!$lapangan->is_bookable);

        if (count > 0 && promoSelect && !voucherActive && promoSelect.value !== '') {
            refreshPromoQuote(selectedSlots, total);
        }
    }

    async function refreshPromoQuote(selectedSlots, baseTotal) {
        const token = ++quoteToken;
        const params = new URLSearchParams();
        params.set('date', dateInput.value);
        selectedSlots.forEach(s => params.append('selected_slots[]', s.start_time));
        if (promoSelect.value) params.set('promo_id', promoSelect.value);

        try {
            const res = await fetch(promoQuoteUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const payload = await res.json();
            if (token !== quoteToken) return;
            const q = payload.data;
            promoQuote = q;
            if (q && q.promo_id) {
                if (promoRow) promoRow.style.display = 'flex';
                if (promoLabel) promoLabel.textContent = 'Promo: ' + (q.label || 'Promo');
                if (promoDiscountEl) promoDiscountEl.textContent = '- ' + formatRupiah(q.discount);
                totalPriceEl.textContent = formatRupiah(q.total);
                if (selectedTimesEl && q.bonus_hours > 0) {
                    endDisplay.textContent = 'Slot dipilih: ' + selectedSlots.map(s => s.start_time).join(', ') + '. Bonus ' + q.bonus_hours + ' jam gratis.';
                }
            } else {
                if (promoRow) promoRow.style.display = 'none';
                totalPriceEl.textContent = formatRupiah(baseTotal);
            }
        } catch (error) {
            if (promoRow) promoRow.style.display = 'none';
        }
    }

    function render() {
        grid.innerHTML = '';
        if (!Array.isArray(slots) || slots.length === 0) {
            grid.innerHTML = '<div class="cdp-empty-slots">Tidak ada slot tersedia untuk tanggal ini.</div>';
            updateSummary();
            return;
        }

        const nowJakarta = jakartaNowParts();
        const isToday = dateInput.value === nowJakarta.date;
        const hasSelectable = slots.some((slot) => !slot.booked && !slot.blocked && !isPastSlot(slot.start_time));

        if (!hasSelectable) {
            const notice = document.createElement('div');
            notice.className = 'cdp-empty-slots';
            if (isToday) {
                notice.style.cssText = 'color:#92400e;border-color:#fde68a;background:#fffbeb;grid-column:1/-1;';
                notice.innerHTML = '<strong>Jadwal hari ini sudah habis atau sudah lewat.</strong><br><span style="font-size:12px">Silakan pilih tanggal berikutnya untuk melihat slot yang tersedia.</span>';
            } else {
                notice.style.cssText = 'color:#b91c1c;border-color:#f1caca;background:#fff7f7;grid-column:1/-1;';
                notice.innerHTML = '<strong>Jadwal pada tanggal ini sudah penuh.</strong><br><span style="font-size:12px">Silakan pilih tanggal lain.</span>';
            }
            grid.appendChild(notice);
        }

        slots.forEach(slot => {
            const blocked = !!slot.blocked;
            const booked = !!slot.booked && !blocked;
            const past = isPastSlot(slot.start_time);
            const isSelected = selected.has(slot.start_time);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cdp-slot';
            btn.disabled = booked || blocked || past || loading;

            let label = 'Tersedia';
            if (blocked) { btn.classList.add('is-blocked'); label = 'Diblokir'; }
            else if (booked) { btn.classList.add('is-booked'); label = 'Sudah dipesan'; }
            else if (past) { btn.classList.add('is-past'); label = 'Lewat'; }
            else if (isSelected) { btn.classList.add('is-selected'); label = 'Dipilih'; }

            btn.innerHTML = `<span class="cdp-slot-time">${slot.start_time}</span><span class="cdp-slot-price">${formatRupiah(slot.price)}</span><span class="cdp-slot-state">${label}</span>`;

            if (!btn.disabled) {
                btn.addEventListener('click', () => {
                    if (selected.has(slot.start_time)) selected.delete(slot.start_time);
                    else selected.add(slot.start_time);
                    render();
                });
            }

            grid.appendChild(btn);
        });

        updateSummary();
    }

    async function load() {
        loading = true;
        selected.clear();
        if (submitButton) submitButton.disabled = true;
        grid.innerHTML = '<div class="cdp-loading">Memuat jadwal...</div>';
        endDisplay.textContent = 'Memuat ketersediaan dan harga...';
        endDisplay.style.color = '#74837a';
        summaryDate.textContent = formatDateLabel(dateInput.value);
        summaryStart.textContent = '-';
        summaryEnd.textContent = '-';
        summaryDuration.textContent = '0 jam';
        summaryPriceHour.textContent = '-';

        try {
            const response = await fetch(url + '?date=' + encodeURIComponent(dateInput.value), {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Gagal mengambil jadwal.');
            const data = await response.json();

            slots = Array.isArray(data.slots) ? data.slots : [];
            loading = false;

            if (data.is_operating_day === false) {
                grid.innerHTML = '<div class="cdp-empty-slots" style="color:#b91c1c;border-color:#f1caca;background:#fff7f7">Venue tidak beroperasi pada tanggal ini. Silakan pilih tanggal lain.</div>';
                endDisplay.textContent = 'Pilih tanggal lain.';
                endDisplay.style.color = '#b91c1c';
                updateSummary();
                return;
            }

            render();
        } catch (error) {
            loading = false;
            slots = [];
            grid.innerHTML = '<div class="cdp-empty-slots" style="color:#b91c1c;border-color:#f1caca;background:#fff7f7">Jadwal gagal dimuat. Silakan ubah tanggal atau muat ulang halaman.</div>';
            endDisplay.textContent = 'Booking tidak dapat dilakukan karena jadwal gagal dimuat.';
            endDisplay.style.color = '#b91c1c';
            if (submitButton) submitButton.disabled = true;
            updateSummary();
        }
    }

    // Modal promo & voucher
    (function initVoucherModal() {
        const modal = document.getElementById('cdp-voucher-modal');
        if (!modal) return;
        const trigger = document.getElementById('openVoucherModal');
        const triggerText = document.getElementById('voucherTriggerText');
        const cards = [...modal.querySelectorAll('[data-vm-kind]')];
        const tabs = [...modal.querySelectorAll('[data-vm-tab]')];
        const panels = [...modal.querySelectorAll('[data-vm-panel]')];

        const anySelected = () => (promoSelect && promoSelect.value) || (voucherSelect && voucherSelect.value);

        const markSelected = () => {
            cards.forEach((card) => {
                const kind = card.dataset.vmKind;
                const value = card.dataset.vmValue || '';
                let selected = false;
                if (kind === 'none') selected = !anySelected();
                else if (kind === 'promo') selected = !!promoSelect && promoSelect.value === value;
                else if (kind === 'voucher') selected = !!voucherSelect && voucherSelect.value === value;
                card.classList.toggle('selected', selected);
            });
        };

        const labelFor = () => {
            if (voucherSelect && voucherSelect.value) {
                const opt = voucherSelect.options[voucherSelect.selectedIndex];
                return 'Voucher: ' + (opt ? opt.textContent.trim().split(' - ')[0] : 'dipilih');
            }
            if (promoSelect && promoSelect.value) {
                if (promoSelect.value === 'auto') return 'Promo terbaik otomatis';
                const opt = promoSelect.options[promoSelect.selectedIndex];
                return 'Promo: ' + (opt ? opt.textContent.trim().split(' - ')[0] : 'dipilih');
            }
            return 'Pilih promo atau voucher (opsional)';
        };

        const open = () => {
            markSelected();
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        };
        const close = () => {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        };

        trigger?.addEventListener('click', open);
        modal.querySelectorAll('[data-vm-close]').forEach((el) => el.addEventListener('click', close));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

        tabs.forEach((tab) => tab.addEventListener('click', () => {
            const key = tab.dataset.vmTab;
            tabs.forEach((t) => t.classList.toggle('active', t === tab));
            panels.forEach((p) => p.classList.toggle('active', p.dataset.vmPanel === key));
        }));

        cards.forEach((card) => card.addEventListener('click', () => {
            if (promoSelect) promoSelect.value = '';
            if (voucherSelect) voucherSelect.value = '';
            const kind = card.dataset.vmKind;
            const value = card.dataset.vmValue || '';
            if (kind === 'promo' && promoSelect) promoSelect.value = value;
            if (kind === 'voucher' && voucherSelect) voucherSelect.value = value;
            promoSelect?.dispatchEvent(new Event('change', { bubbles: true }));
            voucherSelect?.dispatchEvent(new Event('change', { bubbles: true }));
            if (triggerText) triggerText.textContent = labelFor();
            markSelected();
            close();
        }));

        if (triggerText) triggerText.textContent = labelFor();
        markSelected();
    })();

    dateInput.addEventListener('change', load);
    document.getElementById('discount_voucher_id')?.addEventListener('change', updateSummary);
    promoSelect?.addEventListener('change', updateSummary);
    load();
})();
</script>
@endpush
@endsection
