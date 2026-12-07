@extends('layouts.user')

@section('content')
@php
    $venueTitle = $venue->name ?: 'Venue ArenaSports';
    $availableCount = $courts->filter(fn ($court) => $court->is_bookable)->count();
    $gallery = $venue->photo_gallery_urls;
    $isOperating = $venue->is_operating;
    $venueSports = collect($venue->sports ?? [])->filter()->values();
    $venueSportsText = $venueSports->isNotEmpty() ? $venueSports->implode(', ') : 'Belum ditentukan';
    $venueBadge = $venueSports->isNotEmpty() ? $venueSports->implode(' • ') : 'Venue Olahraga';
    $venueFacilities = collect($venue->facilities ?? [])->filter()->values();
    $ratedCourts = $courts->filter(fn ($court) => !is_null($court->reviews_avg_rating));
    $venueRating = $ratedCourts->isNotEmpty() ? round((float) $ratedCourts->avg('reviews_avg_rating'), 1) : null;
    $mapsUrl = $venue->usable_google_maps_url;
    if (!$mapsUrl && $venue->latitude && $venue->longitude) {
        $mapsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . $venue->latitude . ',' . $venue->longitude;
    } elseif (!$mapsUrl && $venue->address) {
        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($venue->address);
    }
    $locationText = collect([$venue->city, $venue->province])->filter()->implode(', ');
@endphp

<style>
    .vdp{--vd-green:#15803D;--vd-deep:#166534;--vd-ink:#173b2b;--vd-muted:#6b7c72;--vd-line:#e5ece7;--vd-bg:#F8FAFC;max-width:1460px;margin:0 auto;padding:18px 24px 56px;color:var(--vd-ink)}
    .vdp *{box-sizing:border-box}
    .vdp a{text-decoration:none}
    .vdp-crumb{display:flex;align-items:center;gap:9px;color:#7f8d85;font-size:12px;margin:0 0 16px;flex-wrap:wrap}
    .vdp-crumb a{color:var(--vd-green);font-weight:700}
    .vdp-crumb span{color:#5f6f67}
    .vdp-hero{position:relative;min-height:400px;height:clamp(340px,34vw,440px);border-radius:20px;overflow:hidden;background:linear-gradient(135deg,#dceee2,#bfd9c8);box-shadow:0 10px 28px rgba(22,53,36,.10);isolation:isolate}
    .vdp-cover-track{display:flex;height:100%;min-height:340px;transition:transform .45s cubic-bezier(.2,.75,.25,1)}
    .vdp-cover-slide{position:relative;flex:0 0 100%;height:100%;min-width:100%;overflow:hidden}
    .vdp-cover-slide img{width:100%;height:100%;display:block;object-fit:cover}
    .vdp-cover-slide.image-failed{display:grid;place-items:center;background:radial-gradient(circle at 70% 25%,#dcf1e3,#a8d0b6 70%);color:var(--vd-green);font-size:72px}
    .vdp-cover-slide.image-failed img{display:none}
    .vdp-cover-empty{height:100%;min-height:340px;display:grid;place-items:center;color:var(--vd-green);font-size:76px;background:linear-gradient(135deg,#e2f1e7,#c7ddcf)}
    .vdp-hero-shade{position:absolute;inset:0;z-index:1;pointer-events:none;background:linear-gradient(90deg,rgba(6,36,22,.72) 0%,rgba(6,36,22,.38) 52%,rgba(6,36,22,.10) 100%),linear-gradient(0deg,rgba(4,28,17,.52),transparent 52%)}
    .vdp-hero-content{position:absolute;z-index:2;left:clamp(22px,4vw,52px);right:clamp(22px,4vw,52px);bottom:32px;color:#fff;max-width:760px}
    .vdp-eyebrow{display:inline-flex;align-items:center;gap:8px;padding:8px 13px;border:1px solid rgba(255,255,255,.35);border-radius:999px;background:rgba(255,255,255,.14);color:#f2fbf5;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;backdrop-filter:blur(6px)}
    .vdp-title{margin:15px 0 10px;color:#fff;font-size:clamp(30px,4.3vw,50px);font-weight:850;line-height:1.06;letter-spacing:-.035em;text-shadow:0 2px 18px rgba(0,0,0,.28)}
    .vdp-managed{margin:0 0 8px;color:#e4f3e9;font-size:13px}
    .vdp-description{max-width:660px;margin:0;color:#eff8f2;font-size:14px;line-height:1.7}
    .vdp-hero-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}
    .vdp-action{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 16px;border:1px solid rgba(255,255,255,.55);border-radius:10px;background:#fff;color:var(--vd-deep);font-size:12px;font-weight:800;transition:.2s}
    .vdp-action:hover{transform:translateY(-1px);box-shadow:0 8px 18px rgba(0,0,0,.12)}
    .vdp-action.ghost{background:rgba(255,255,255,.12);color:#fff;backdrop-filter:blur(6px)}
    .vdp-action.ghost:hover{background:rgba(255,255,255,.18)}
    .vdp-cover-control{position:absolute;z-index:3;top:50%;transform:translateY(-50%);width:42px;height:42px;border:1px solid rgba(255,255,255,.7);border-radius:50%;background:rgba(255,255,255,.92);color:var(--vd-deep);display:grid;place-items:center;cursor:pointer;box-shadow:0 5px 18px rgba(0,0,0,.15)}
    .vdp-cover-control.prev{left:16px}.vdp-cover-control.next{right:16px}
    .vdp-cover-dots{position:absolute;z-index:3;right:24px;bottom:22px;display:flex;gap:7px}
    .vdp-cover-dots button{width:8px;height:8px;padding:0;border:0;border-radius:20px;background:rgba(255,255,255,.65);cursor:pointer;transition:.2s}
    .vdp-cover-dots button.active{width:24px;background:#fff}

    .vdp-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;margin:16px 12px 0;padding:0 8px;border:1px solid var(--vd-line);border-radius:14px;background:#fff;box-shadow:0 6px 18px rgba(22,53,36,.05)}
    .vdp-stat{display:flex;align-items:center;gap:12px;min-height:76px;padding:14px 16px;border-right:1px solid var(--vd-line)}
    .vdp-stat:last-child{border-right:0}
    .vdp-stat-icon{flex:0 0 38px;width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:#edf7f0;color:var(--vd-green);font-size:15px}
    .vdp-stat strong{display:block;color:#183d2b;font-size:14px;font-weight:800;line-height:1.3}
    .vdp-stat small{display:block;margin-top:4px;color:#819087;font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
    .vdp-status{display:inline-flex;align-items:center;gap:7px}
    .vdp-status:before{content:"";width:7px;height:7px;border-radius:50%;background:#16a34a;flex:0 0 7px}
    .vdp-status.closed:before{background:#d97706}

    .vdp-layout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:24px;align-items:start;margin-top:30px}
    .vdp-maincol{min-width:0}
    .vdp-section{margin-top:32px}
    .vdp-section:first-child{margin-top:0}
    .vdp-section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin-bottom:16px}
    .vdp-kicker{display:block;margin-bottom:5px;color:var(--vd-green);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .vdp-section-title{margin:0;color:#173b2b;font-size:22px;font-weight:850;letter-spacing:-.02em}
    .vdp-section-sub{margin:5px 0 0;color:#7f8d85;font-size:12px;line-height:1.6}
    .vdp-count{color:#7f8d85;font-size:11px;font-weight:700;white-space:nowrap}

    .vdp-card{border:1px solid var(--vd-line);border-radius:16px;background:#fff;box-shadow:0 4px 14px rgba(22,53,36,.04)}
    .vdp-info-card{padding:18px}
    .vdp-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .vdp-info{display:flex;gap:13px;min-width:0;padding:14px;border:1px solid #e8eeea;border-radius:14px;background:#fbfdfc}
    .vdp-info-icon{flex:0 0 38px;width:38px;height:38px;display:grid;place-items:center;border-radius:11px;background:#eef7f1;color:var(--vd-green);font-size:15px}
    .vdp-info-copy{min-width:0}
    .vdp-info-copy small{display:block;margin:1px 0 5px;color:#85938b;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
    .vdp-info-copy span,.vdp-info-copy a{display:block;color:#2a4738;font-size:13px;font-weight:600;line-height:1.6;overflow-wrap:anywhere}
    .vdp-info-copy a{color:var(--vd-green)}
    .vdp-facility-wrap{margin-top:16px;padding-top:16px;border-top:1px solid #edf2ee}
    .vdp-facility-label{display:block;margin-bottom:10px;color:#85938b;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
    .vdp-facility-list{display:flex;flex-wrap:wrap;gap:8px}
    .vdp-facility{display:inline-flex;align-items:center;gap:7px;padding:8px 11px;border:1px solid #dfece3;border-radius:999px;background:#f6faf7;color:#355f46;font-size:11px;font-weight:700}
    .vdp-facility i{color:#169456;font-size:10px}

    .vdp-gallery{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
    .vdp-gallery button{position:relative;display:block;overflow:hidden;aspect-ratio:4/3;border:0;border-radius:14px;padding:0;background:#e4f1e8;cursor:zoom-in}
    .vdp-gallery button::after{content:"\f00e";font-family:"Font Awesome 6 Free";font-weight:900;position:absolute;inset:0;display:grid;place-items:center;background:rgba(7,40,24,0);color:#fff;font-size:18px;opacity:0;transition:.2s}
    .vdp-gallery button:hover::after{background:rgba(7,40,24,.38);opacity:1}
    .vdp-gallery img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .35s}
    .vdp-gallery button:hover img{transform:scale(1.04)}

    .vdp-company{padding:20px;border:1px solid var(--vd-line);border-radius:16px;background:#fbfdfb;box-shadow:0 4px 14px rgba(22,53,36,.04)}
    .vdp-company-title{display:flex;align-items:center;gap:10px;margin:0 0 16px;color:#173b2b;font-size:16px;font-weight:800}
    .vdp-company-title i{width:36px;height:36px;display:grid;place-items:center;border-radius:11px;background:#eaf6ee;color:var(--vd-green)}
    .vdp-company-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 18px}
    .vdp-company-grid small{display:block;margin-bottom:4px;color:#87948c;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
    .vdp-company-grid span{display:block;color:#345242;font-size:12px;line-height:1.65;overflow-wrap:anywhere}
    .vdp-company-desc{margin:16px 0 0;padding-top:14px;border-top:1px solid #e7eeea;color:#64776b;font-size:12px;line-height:1.75}

    .vdp-side{position:sticky;top:20px;display:grid;gap:16px}
    .vdp-side-card{overflow:hidden;border:1px solid var(--vd-line);border-radius:16px;background:#fff;box-shadow:0 6px 18px rgba(22,53,36,.05)}
    .vdp-side-head{padding:18px 18px 16px;background:linear-gradient(135deg,#166534,#15803D);color:#fff}
    .vdp-side-head small{display:block;color:#cfead8;font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
    .vdp-side-head strong{display:block;margin-top:6px;color:#fff;font-size:18px;font-weight:850;line-height:1.2}
    .vdp-side-body{padding:18px}
    .vdp-summary-list{display:grid;gap:0}
    .vdp-summary-item{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:12px 0;border-bottom:1px solid #edf2ee}
    .vdp-summary-item:last-child{border-bottom:0;padding-bottom:0}
    .vdp-summary-item:first-of-type{padding-top:0}
    .vdp-summary-label{display:flex;align-items:flex-start;gap:10px;color:#6a7a71;font-size:12px;font-weight:600;line-height:1.5}
    .vdp-summary-label i{width:14px;margin-top:2px;color:var(--vd-green);text-align:center;flex:0 0 14px}
    .vdp-summary-value{color:#1f4332;font-size:12px;font-weight:800;line-height:1.5;text-align:right}
    .vdp-summary-value.good{color:#15803D}
    .vdp-summary-value.warn{color:#b45309}
    .vdp-side-actions{display:grid;gap:10px;margin-top:16px;padding-top:16px;border-top:1px solid #edf2ee}
    .vdp-side-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:44px;padding:10px 14px;border-radius:12px;border:1px solid transparent;background:var(--vd-green);color:#fff!important;font-size:12px;font-weight:800;transition:.2s}
    .vdp-side-btn:hover{background:var(--vd-deep);transform:translateY(-1px)}
    .vdp-side-btn.secondary{background:#f6faf7;border-color:#dbe9e0;color:var(--vd-deep)!important}
    .vdp-side-btn.secondary:hover{background:#eef6f1}
    .vdp-cta{padding:20px;border:1px solid #dbeade;border-radius:16px;background:linear-gradient(180deg,#f7fbf8,#f2f8f4);box-shadow:0 6px 18px rgba(22,53,36,.04)}
    .vdp-cta-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;background:#e8f5ec;color:var(--vd-green);font-size:16px;margin-bottom:14px}
    .vdp-cta h3{margin:0;color:#173b2b;font-size:17px;font-weight:850;line-height:1.3}
    .vdp-cta p{margin:8px 0 16px;color:#6b7c72;font-size:12px;line-height:1.7}
    .vdp-cta .vdp-side-btn{margin-top:0}

    .vdp-court-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
    .vdp-court{display:flex;min-width:0;overflow:hidden;flex-direction:column;border:1px solid #e3ece6;border-radius:16px;background:#fff;box-shadow:0 5px 18px rgba(22,53,36,.05);transition:transform .2s,box-shadow .2s}
    .vdp-court:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(22,53,36,.09)}
    .vdp-court-photo{position:relative;height:190px;overflow:hidden;background:linear-gradient(135deg,#e4f4e9,#bfdcc9)}
    .vdp-court-photo img{width:100%;height:100%;display:block;object-fit:cover;transition:transform .35s}
    .vdp-court:hover .vdp-court-photo img{transform:scale(1.03)}
    .vdp-court-photo.empty{display:grid;place-items:center;color:#18804b;font-size:44px}
    .vdp-court-status{position:absolute;top:12px;left:12px;padding:7px 10px;border-radius:8px;background:rgba(233,255,240,.96);color:#15803D;font-size:10px;font-weight:800;box-shadow:0 2px 8px rgba(0,0,0,.08)}
    .vdp-court-status.warn{background:rgba(255,244,219,.96);color:#9a5b07}
    .vdp-court-content{display:flex;flex:1;flex-direction:column;gap:10px;padding:16px}
    .vdp-chips{display:flex;flex-wrap:wrap;gap:6px}
    .vdp-chip{padding:6px 9px;border-radius:7px;background:#eff7f2;color:#356d4b;font-size:10px;font-weight:800}
    .vdp-court-title{margin:0;color:#173b2b;font-size:18px;font-weight:850;letter-spacing:-.02em}
    .vdp-court-meta{display:flex;align-items:flex-start;gap:8px;margin:0;color:#7a8881;font-size:11px;line-height:1.6}
    .vdp-court-meta i{width:13px;margin-top:2px;color:#169056;flex:0 0 13px}
    .vdp-court-rating{display:flex;align-items:center;gap:8px;color:#6f7e74;font-size:11px}
    .vdp-court-rating .star{color:#f0a927}
    .vdp-note{padding:10px 11px;border:1px solid #f1e0bc;border-radius:10px;background:#fff9ec;color:#7f5a1a;font-size:11px;line-height:1.6}
    .vdp-price-row{display:flex;align-items:flex-end;justify-content:space-between;gap:10px;margin-top:auto;padding-top:12px;border-top:1px solid #edf2ee}
    .vdp-price{color:var(--vd-green);font-size:19px;font-weight:900;letter-spacing:-.02em}
    .vdp-price small{display:block;margin-top:3px;color:#88958d;font-size:10px;font-weight:650;letter-spacing:0}
    .vdp-book{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:0 14px;border-radius:10px;background:var(--vd-green);color:#fff!important;font-size:11px;font-weight:800;white-space:nowrap}
    .vdp-book:hover{background:var(--vd-deep)}
    .vdp-book.disabled{background:#e9efeb;color:#87948b!important;cursor:not-allowed}
    .vdp-empty{grid-column:1/-1;padding:38px 20px;border:1px dashed #bfd8c7;border-radius:16px;background:#f7fbf8;text-align:center;color:#7f8d85}
    .vdp-empty i{display:block;margin-bottom:12px;color:#5a9a71;font-size:34px}
    .vdp-empty strong{display:block;color:#355642;font-size:15px}
    .vdp-empty p{margin:6px 0 0;font-size:12px}

    #vdp-lightbox{display:none;position:fixed;inset:0;z-index:99999;align-items:center;justify-content:center;padding:22px;background:rgba(4,18,11,.92);backdrop-filter:blur(6px)}
    #vdp-lightbox img{display:block;max-width:min(1120px,94vw);max-height:86vh;object-fit:contain;border-radius:12px;box-shadow:0 20px 70px rgba(0,0,0,.45)}
    .vdp-lightbox-close{position:absolute;top:18px;right:20px;width:44px;height:44px;border:1px solid rgba(255,255,255,.35);border-radius:50%;background:rgba(255,255,255,.12);color:#fff;font-size:24px;line-height:1;cursor:pointer}

    @media(max-width:1050px){
        .vdp-layout{grid-template-columns:minmax(0,1fr) 290px;gap:18px}
        .vdp-court-grid{grid-template-columns:1fr}
    }
    @media(max-width:860px){
        .vdp{padding:12px 16px 42px}
        .vdp-layout{grid-template-columns:1fr}
        .vdp-side{position:static;grid-row:1}
        .vdp-stats{grid-template-columns:repeat(2,minmax(0,1fr));margin:14px 0 0;padding:0}
        .vdp-stat:nth-child(2){border-right:0}
        .vdp-stat:nth-child(-n+2){border-bottom:1px solid var(--vd-line)}
        .vdp-gallery{grid-template-columns:repeat(3,minmax(0,1fr))}
        .vdp-hero-shade{background:linear-gradient(0deg,rgba(6,36,22,.78),rgba(6,36,22,.18) 88%)}
    }
    @media(max-width:560px){
        .vdp{padding:8px 12px 36px}
        .vdp-crumb{margin-bottom:12px}
        .vdp-hero,.vdp-cover-track,.vdp-cover-slide,.vdp-cover-empty{height:350px;min-height:350px}
        .vdp-hero{border-radius:16px}
        .vdp-hero-content{left:18px;right:18px;bottom:22px}
        .vdp-title{font-size:32px}
        .vdp-description{font-size:12px;line-height:1.6}
        .vdp-cover-control{width:36px;height:36px}
        .vdp-cover-control.prev{left:10px}.vdp-cover-control.next{right:10px}
        .vdp-cover-dots{display:none}
        .vdp-stat{gap:10px;padding:12px 10px;min-height:68px}
        .vdp-stat-icon{width:34px;height:34px;flex-basis:34px;font-size:13px}
        .vdp-stat strong{font-size:12px}
        .vdp-stat small{font-size:9px}
        .vdp-layout{margin-top:24px}
        .vdp-section{margin-top:28px}
        .vdp-section-title{font-size:20px}
        .vdp-info-card{padding:14px}
        .vdp-info-grid,.vdp-company-grid{grid-template-columns:1fr}
        .vdp-gallery{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
        .vdp-court-photo{height:200px}
        .vdp-price-row{flex-direction:column;align-items:flex-start}
        .vdp-book{width:100%}
    }
    @media(prefers-reduced-motion:reduce){.vdp *{scroll-behavior:auto!important;transition:none!important}}
</style>

<div class="vdp">
    <nav class="vdp-crumb" aria-label="Breadcrumb">
        <a href="{{ route('user.venues') }}">Cari Venue</a>
        <i class="fa-solid fa-chevron-right" style="font-size:9px" aria-hidden="true"></i>
        <span>{{ $venueTitle }}</span>
    </nav>

    <section class="vdp-hero" aria-label="Profil venue">
        @if(count($gallery) > 0)
            <div class="vdp-cover-track" id="vdp-cover-track">
                @foreach($gallery as $image)
                    <div class="vdp-cover-slide">
                        <img src="{{ $image }}" alt="{{ $venueTitle }} - foto {{ $loop->iteration }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" onerror="this.parentElement.classList.add('image-failed')">
                    </div>
                @endforeach
            </div>
        @else
            <div class="vdp-cover-empty"><i class="fa-solid fa-building" aria-hidden="true"></i></div>
        @endif
        <div class="vdp-hero-shade"></div>
        <div class="vdp-hero-content">
            <span class="vdp-eyebrow"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $venueBadge }}</span>
            <h1 class="vdp-title">{{ $venueTitle }}</h1>
            @if($venue->managed_by)
                <p class="vdp-managed"><i class="fa-solid fa-user-tie" aria-hidden="true"></i> Dikelola oleh <strong>{{ $venue->managed_by }}</strong></p>
            @endif
            <p class="vdp-description">{{ $venue->description ?: 'Temukan lapangan olahraga yang nyaman dan jadwalkan permainanmu di venue ini.' }}</p>
            <div class="vdp-hero-actions">
                <a class="vdp-action" href="#daftar-lapangan"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Pilih Lapangan</a>
                @if($mapsUrl)
                    <a class="vdp-action ghost" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> Petunjuk Lokasi</a>
                @endif
            </div>
        </div>
        @if(count($gallery) > 1)
            <button type="button" class="vdp-cover-control prev" id="vdp-cover-prev" aria-label="Foto sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" class="vdp-cover-control next" id="vdp-cover-next" aria-label="Foto berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
            <div class="vdp-cover-dots" id="vdp-cover-dots">
                @foreach($gallery as $index => $image)
                    <button type="button" data-cover-index="{{ $index }}" class="{{ $loop->first ? 'active' : '' }}" aria-label="Tampilkan foto {{ $loop->iteration }}"></button>
                @endforeach
            </div>
        @endif
    </section>

    <section class="vdp-stats" aria-label="Ringkasan singkat venue">
        <div class="vdp-stat">
            <span class="vdp-stat-icon"><i class="fa-solid fa-futbol" aria-hidden="true"></i></span>
            <div>
                <strong>{{ $venueSportsText }}</strong>
                <small>Jenis olahraga</small>
            </div>
        </div>
        <div class="vdp-stat">
            <span class="vdp-stat-icon"><i class="fa-solid fa-table-tennis-paddle-ball" aria-hidden="true"></i></span>
            <div>
                <strong>{{ $courts->count() }} Lapangan</strong>
                <small>{{ $availableCount }} tersedia untuk dipesan</small>
            </div>
        </div>
        <div class="vdp-stat">
            <span class="vdp-stat-icon"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
            <div>
                <strong>{{ $venue->operating_hours_text }}</strong>
                <small>Jam operasional</small>
            </div>
        </div>
        <div class="vdp-stat">
            <span class="vdp-stat-icon"><i class="fa-solid fa-store" aria-hidden="true"></i></span>
            <div>
                <strong class="vdp-status {{ $isOperating ? '' : 'closed' }}">{{ $venue->operational_status ?: 'Beroperasi' }}</strong>
                <small>Status operasional</small>
            </div>
        </div>
    </section>

    <div class="vdp-layout">
        <div class="vdp-maincol">
            <section class="vdp-section">
                <div class="vdp-section-head">
                    <div>
                        <span class="vdp-kicker">Informasi Venue</span>
                        <h2 class="vdp-section-title">Informasi Venue</h2>
                        <p class="vdp-section-sub">Detail penting untuk membantu kamu merencanakan kunjungan.</p>
                    </div>
                </div>
                <div class="vdp-card vdp-info-card">
                    <div class="vdp-info-grid">
                        <div class="vdp-info">
                            <span class="vdp-info-icon"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i></span>
                            <div class="vdp-info-copy">
                                <small>Alamat lengkap</small>
                                <span>{{ $venue->address ?: 'Belum diisi' }}</span>
                            </div>
                        </div>
                        <div class="vdp-info">
                            <span class="vdp-info-icon"><i class="fa-solid fa-phone" aria-hidden="true"></i></span>
                            <div class="vdp-info-copy">
                                <small>Nomor telepon</small>
                                @if($venue->contact_phone)
                                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $venue->contact_phone) }}">{{ $venue->contact_phone }}</a>
                                @else
                                    <span>Belum diisi</span>
                                @endif
                            </div>
                        </div>
                        <div class="vdp-info">
                            <span class="vdp-info-icon"><i class="fa-regular fa-calendar-days" aria-hidden="true"></i></span>
                            <div class="vdp-info-copy">
                                <small>Hari operasional</small>
                                <span>{{ $venue->operating_days_text }}</span>
                            </div>
                        </div>
                        <div class="vdp-info">
                            <span class="vdp-info-icon"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                            <div class="vdp-info-copy">
                                <small>Jam operasional</small>
                                <span>{{ $venue->operating_hours_text }}</span>
                            </div>
                        </div>
                        <div class="vdp-info">
                            <span class="vdp-info-icon"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i></span>
                            <div class="vdp-info-copy">
                                <small>Kota &amp; provinsi</small>
                                <span>{{ $locationText ?: 'Belum diisi' }}</span>
                            </div>
                        </div>
                        <div class="vdp-info">
                            <span class="vdp-info-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
                            <div class="vdp-info-copy">
                                <small>Status operasional</small>
                                <span>{{ $venue->operational_status ?: 'Beroperasi' }}</span>
                            </div>
                        </div>
                    </div>

                    @if($venueFacilities->isNotEmpty())
                        <div class="vdp-facility-wrap">
                            <span class="vdp-facility-label">Fasilitas venue</span>
                            <div class="vdp-facility-list">
                                @foreach($venueFacilities as $facility)
                                    <span class="vdp-facility"><i class="fa-solid fa-check" aria-hidden="true"></i>{{ $facility }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            @if(count($gallery) > 0)
                <section class="vdp-section">
                    <div class="vdp-section-head">
                        <div>
                            <span class="vdp-kicker">Galeri</span>
                            <h2 class="vdp-section-title">Galeri Venue</h2>
                            <p class="vdp-section-sub">Lihat suasana venue sebelum kamu datang.</p>
                        </div>
                        <span class="vdp-count">{{ count($gallery) }} Foto</span>
                    </div>
                    <div class="vdp-gallery">
                        @foreach($gallery as $index => $image)
                            <button type="button" data-gallery-open="{{ $index }}" aria-label="Perbesar foto {{ $loop->iteration }}">
                                <img src="{{ $image }}" alt="Galeri {{ $venueTitle }} {{ $loop->iteration }}" loading="lazy" onerror="this.closest('button').style.display='none'">
                            </button>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($venue->company_information_available)
                <section class="vdp-section">
                    <div class="vdp-section-head">
                        <div>
                            <span class="vdp-kicker">Pengelola</span>
                            <h2 class="vdp-section-title">Informasi Pengelola</h2>
                            <p class="vdp-section-sub">Informasi pengelola venue yang tersedia.</p>
                        </div>
                    </div>
                    <div class="vdp-company">
                        <h3 class="vdp-company-title"><i class="fa-solid fa-building" aria-hidden="true"></i> Detail Pengelola</h3>
                        <div class="vdp-company-grid">
                            @if($venue->company_name)
                                <div><small>Nama perusahaan / pengelola</small><span>{{ $venue->company_name }}</span></div>
                            @elseif($venue->managed_by)
                                <div><small>Nama pengelola</small><span>{{ $venue->managed_by }}</span></div>
                            @endif
                            @if($venue->business_type)
                                <div><small>Jenis usaha</small><span>{{ $venue->business_type }}</span></div>
                            @endif
                            @if($venue->nib)
                                <div><small>NIB</small><span>{{ $venue->nib }}</span></div>
                            @endif
                            @if($venue->company_phone)
                                <div><small>Telepon perusahaan</small><span>{{ $venue->company_phone }}</span></div>
                            @endif
                            @if($venue->company_address)
                                <div><small>Alamat perusahaan</small><span>{{ $venue->company_address }}</span></div>
                            @endif
                        </div>
                        @if($venue->company_description)
                            <p class="vdp-company-desc">{{ $venue->company_description }}</p>
                        @endif
                    </div>
                </section>
            @endif

            <section class="vdp-section" id="daftar-lapangan">
                <div class="vdp-section-head">
                    <div>
                        <span class="vdp-kicker">Daftar Lapangan</span>
                        <h2 class="vdp-section-title">Pilih Lapangan</h2>
                        <p class="vdp-section-sub">Bandingkan lapangan, fasilitas, dan harga sebelum melakukan booking.</p>
                    </div>
                    <span class="vdp-count">{{ $courts->count() }} Lapangan</span>
                </div>
                <div class="vdp-court-grid">
                    @forelse($courts as $court)
                        @php
                            $courtPhotos = $court->gallery_urls;
                            $isMaintenance = $court->is_under_maintenance;
                            $canBook = $court->is_bookable && $isOperating;
                            $rating = $court->reviews_avg_rating;
                        @endphp
                        <article class="vdp-court">
                            <div class="vdp-court-photo {{ count($courtPhotos) ? '' : 'empty' }}">
                                @if(count($courtPhotos))
                                    <img src="{{ $courtPhotos[0] }}" alt="{{ $court->nama }}" loading="lazy" onerror="this.style.display='none';this.parentElement.classList.add('empty')">
                                @else
                                    <i class="fa-solid fa-futbol" aria-hidden="true"></i>
                                @endif
                                <span class="vdp-court-status {{ $canBook ? '' : 'warn' }}">{{ $court->operational_status ?: 'Beroperasi' }}</span>
                            </div>
                            <div class="vdp-court-content">
                                <div class="vdp-chips">
                                    <span class="vdp-chip">{{ $court->jenis }}</span>
                                    @if($court->area_type)
                                        <span class="vdp-chip">{{ $court->area_type }}</span>
                                    @endif
                                    @if($court->floor_type)
                                        <span class="vdp-chip">{{ $court->floor_type }}</span>
                                    @endif
                                </div>
                                <h3 class="vdp-court-title">{{ $court->nama }}</h3>
                                <p class="vdp-court-meta">
                                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                    <span>{{ $court->display_location }}</span>
                                </p>
                                <div class="vdp-court-rating">
                                    <span><i class="fa-solid fa-star star" aria-hidden="true"></i> {{ $rating ? number_format((float) $rating, 1) : 'Belum ada rating' }}</span>
                                    <span>·</span>
                                    <span>{{ (int) $court->bookings_count }} booking</span>
                                </div>
                                @if($court->court_facilities_list)
                                    <p class="vdp-court-meta">
                                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                        <span>{{ implode(', ', array_slice($court->court_facilities_list, 0, 4)) }}</span>
                                    </p>
                                @endif
                                @if($isMaintenance)
                                    <div class="vdp-note">
                                        <strong><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> {{ $court->operational_status }}</strong><br>
                                        {{ $court->maintenance_note ?: 'Lapangan sedang dalam perawatan/perbaikan.' }}
                                    </div>
                                @elseif(!$canBook)
                                    <div class="vdp-note">Lapangan ini sementara belum dapat dipesan.</div>
                                @endif
                                <div class="vdp-price-row">
                                    <div class="vdp-price">
                                        Rp {{ number_format($court->min_price, 0, ',', '.') }}
                                        <small>Mulai dari / jam</small>
                                    </div>
                                    @if($canBook)
                                        <a class="vdp-book" href="{{ route('courts.detail', $court) }}">Lihat Lapangan <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                                    @else
                                        <span class="vdp-book disabled"><i class="fa-solid fa-ban" aria-hidden="true"></i> Tidak tersedia</span>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="vdp-empty">
                            <i class="fa-solid fa-volleyball" aria-hidden="true"></i>
                            <strong>Belum ada lapangan tersedia</strong>
                            <p>Venue ini belum memiliki data lapangan untuk ditampilkan.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="vdp-side" aria-label="Ringkasan venue">
            <div class="vdp-side-card">
                <div class="vdp-side-head">
                    <small>Ringkasan</small>
                    <strong>Ringkasan Venue</strong>
                </div>
                <div class="vdp-side-body">
                    <div class="vdp-summary-list">
                        <div class="vdp-summary-item">
                            <span class="vdp-summary-label"><i class="fa-solid fa-table-tennis-paddle-ball" aria-hidden="true"></i> Jumlah lapangan tersedia</span>
                            <span class="vdp-summary-value">{{ $availableCount }} dari {{ $courts->count() }}</span>
                        </div>
                        <div class="vdp-summary-item">
                            <span class="vdp-summary-label"><i class="fa-solid fa-futbol" aria-hidden="true"></i> Jenis olahraga</span>
                            <span class="vdp-summary-value">{{ $venueSportsText }}</span>
                        </div>
                        @if(!is_null($venueRating))
                            <div class="vdp-summary-item">
                                <span class="vdp-summary-label"><i class="fa-solid fa-star" aria-hidden="true"></i> Rating venue</span>
                                <span class="vdp-summary-value">{{ number_format($venueRating, 1) }} / 5.0</span>
                            </div>
                        @endif
                        <div class="vdp-summary-item">
                            <span class="vdp-summary-label"><i class="fa-solid fa-store" aria-hidden="true"></i> Status operasional</span>
                            <span class="vdp-summary-value {{ $isOperating ? 'good' : 'warn' }}">{{ $venue->operational_status ?: 'Beroperasi' }}</span>
                        </div>
                    </div>

                    <div class="vdp-side-actions">
                        <a class="vdp-side-btn" href="#daftar-lapangan"><i class="fa-solid fa-list" aria-hidden="true"></i> Lihat Semua Lapangan</a>
                        @if($mapsUrl)
                            <a class="vdp-side-btn secondary" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> Petunjuk Lokasi</a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="vdp-cta">
                <div class="vdp-cta-icon"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i></div>
                <h3>Ingin bermain hari ini?</h3>
                <p>Pilih lapangan dan jadwalkan pertandinganmu sekarang.</p>
                <a class="vdp-side-btn" href="{{ route('user.courts') }}">Cari Lapangan</a>
            </div>
        </aside>
    </div>
</div>

<div id="vdp-lightbox" role="dialog" aria-modal="true" aria-label="Foto venue" aria-hidden="true">
    <button type="button" class="vdp-lightbox-close" id="vdp-lightbox-close" aria-label="Tutup foto">&times;</button>
    <img id="vdp-lightbox-img" src="" alt="Foto venue">
</div>

<script>
(() => {
    const images = @json($gallery);
    const track = document.getElementById('vdp-cover-track');
    const dots = [...document.querySelectorAll('[data-cover-index]')];
    const lightbox = document.getElementById('vdp-lightbox');
    const lightboxImg = document.getElementById('vdp-lightbox-img');
    let active = 0;

    const showCover = (index) => {
        if (!track || images.length < 2) return;
        active = (index + images.length) % images.length;
        track.style.transform = `translateX(-${active * 100}%)`;
        dots.forEach((dot, i) => dot.classList.toggle('active', i === active));
    };
    document.getElementById('vdp-cover-prev')?.addEventListener('click', () => showCover(active - 1));
    document.getElementById('vdp-cover-next')?.addEventListener('click', () => showCover(active + 1));
    dots.forEach(dot => dot.addEventListener('click', () => showCover(Number(dot.dataset.coverIndex))));

    const openLightbox = (index) => {
        if (!lightbox || !lightboxImg || !images[index]) return;
        lightboxImg.src = images[index];
        lightboxImg.alt = 'Foto venue ' + (index + 1);
        lightbox.style.display = 'flex';
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    };
    document.querySelectorAll('[data-gallery-open]').forEach(button => {
        button.addEventListener('click', () => openLightbox(Number(button.dataset.galleryOpen)));
    });
    const closeLightbox = () => {
        if (!lightbox) return;
        lightbox.style.display = 'none';
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };
    document.getElementById('vdp-lightbox-close')?.addEventListener('click', closeLightbox);
    lightbox?.addEventListener('click', event => { if (event.target === lightbox) closeLightbox(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeLightbox(); });
})();
</script>
@endsection
