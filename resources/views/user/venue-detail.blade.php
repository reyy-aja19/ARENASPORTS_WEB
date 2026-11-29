@extends('layouts.user')

@section('content')
@php
    $venueTitle = $venue->name ?: 'Venue ArenaSports';
    $availableCount = $courts->filter(fn ($court) => $court->is_bookable)->count();
    // Foto utama dan galeri memakai accessor model agar URL tetap konsisten.
    $gallery = $venue->photo_gallery_urls;
    $isOperating = $venue->is_operating;
    $venueSports = implode(', ', $venue->sports ?? []) ?: 'Olahraga belum ditentukan';
    $venueFacilities = $venue->facilities ?? [];
@endphp

<style>
    .vdp{--vd-green:#087a45;--vd-deep:#064b30;--vd-ink:#173b2b;--vd-muted:#718078;--vd-line:#e5eee8;--vd-soft:#f4f8f5;color:var(--vd-ink);padding:8px 0 48px}
    .vdp *{box-sizing:border-box}
    .vdp a{text-decoration:none}
    .vdp-crumb{display:flex;align-items:center;gap:9px;color:#829087;font-size:12px;margin:0 0 16px}
    .vdp-crumb a{color:var(--vd-green);font-weight:700}
    .vdp-hero{position:relative;min-height:420px;border-radius:26px;overflow:hidden;background:linear-gradient(135deg,#d9eee0,#b7d9c2);box-shadow:0 18px 42px #123e291c;isolation:isolate}
    .vdp-cover-track{display:flex;height:100%;min-height:420px;transition:transform .45s cubic-bezier(.2,.75,.25,1)}
    .vdp-cover-slide{position:relative;flex:0 0 100%;height:420px;min-width:100%;overflow:hidden}
    .vdp-cover-slide img{width:100%;height:100%;display:block;object-fit:cover}
    .vdp-cover-slide.image-failed{display:grid;place-items:center;background:radial-gradient(circle at 70% 25%,#d5f1df,#9dc9ad 70%);color:#087a45;font-size:72px}
    .vdp-cover-slide.image-failed img{display:none}
    .vdp-cover-empty{height:420px;display:grid;place-items:center;color:#087a45;font-size:76px}
    .vdp-hero-shade{position:absolute;inset:0;z-index:1;pointer-events:none;background:linear-gradient(90deg,rgba(3,30,18,.82) 0%,rgba(3,30,18,.48) 48%,rgba(3,30,18,.05) 100%),linear-gradient(0deg,rgba(2,28,16,.62),transparent 48%)}
    .vdp-hero-content{position:absolute;z-index:2;left:clamp(22px,5vw,58px);right:clamp(22px,5vw,58px);bottom:34px;color:#fff;max-width:760px}
    .vdp-eyebrow{display:inline-flex;align-items:center;gap:8px;padding:8px 13px;border:1px solid #ffffff55;border-radius:999px;background:#ffffff20;color:#f2fff6;font-size:11px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;backdrop-filter:blur(8px)}
    .vdp-title{margin:15px 0 9px;color:#fff;font-size:clamp(30px,4.5vw,52px);font-weight:900;line-height:1.04;letter-spacing:-.035em;text-shadow:0 2px 18px #0005}
    .vdp-managed{margin:0 0 8px;color:#e4f5e9;font-size:13px}
    .vdp-description{max-width:650px;margin:0;color:#f0f8f2;font-size:14px;line-height:1.7}
    .vdp-hero-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}
    .vdp-action{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 15px;border:1px solid #ffffff70;border-radius:11px;background:#ffffffeb;color:#075b36;font-size:12px;font-weight:800;transition:.2s}
    .vdp-action:hover{background:#fff;transform:translateY(-2px)}
    .vdp-action.ghost{background:#ffffff1b;color:#fff;backdrop-filter:blur(8px)}
    .vdp-cover-control{position:absolute;z-index:3;top:50%;transform:translateY(-50%);width:42px;height:42px;border:1px solid #ffffff70;border-radius:50%;background:#ffffffdc;color:#075b36;display:grid;place-items:center;cursor:pointer;box-shadow:0 5px 18px #0002}
    .vdp-cover-control.prev{left:16px}.vdp-cover-control.next{right:16px}
    .vdp-cover-dots{position:absolute;z-index:3;right:24px;bottom:24px;display:flex;gap:7px}
    .vdp-cover-dots button{width:8px;height:8px;padding:0;border:0;border-radius:20px;background:#ffffff88;cursor:pointer;transition:.2s}
    .vdp-cover-dots button.active{width:24px;background:#fff}
    .vdp-stats{position:relative;z-index:4;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;margin:-1px 22px 0;padding:0 18px;border:1px solid var(--vd-line);border-top:0;border-radius:0 0 18px 18px;background:#fff;box-shadow:0 12px 30px #153e2910}
    .vdp-stat{display:flex;align-items:center;gap:12px;min-height:82px;padding:14px 18px;border-right:1px solid var(--vd-line)}
    .vdp-stat:last-child{border-right:0}
    .vdp-stat-icon{flex:0 0 40px;width:40px;height:40px;display:grid;place-items:center;border-radius:13px;background:#eaf6ee;color:var(--vd-green);font-size:16px}
    .vdp-stat strong{display:block;color:#183d2b;font-size:15px;font-weight:850;line-height:1.25}
    .vdp-stat small{display:block;margin-top:4px;color:#839087;font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
    .vdp-status{display:inline-flex;align-items:center;gap:6px;font-size:13px!important}
    .vdp-status:before{content:"";width:7px;height:7px;border-radius:50%;background:#16a05b}
    .vdp-status.closed:before{background:#d97706}
    .vdp-layout{display:grid;grid-template-columns:minmax(0,1fr) 310px;gap:24px;align-items:start;margin-top:32px}
    .vdp-maincol{min-width:0}
    .vdp-section{margin-top:30px}
    .vdp-section:first-child{margin-top:0}
    .vdp-section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin-bottom:15px}
    .vdp-kicker{display:block;margin-bottom:5px;color:var(--vd-green);font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}
    .vdp-section-title{margin:0;color:#173b2b;font-size:22px;font-weight:900;letter-spacing:-.025em}
    .vdp-section-sub{margin:5px 0 0;color:#829087;font-size:12px;line-height:1.6}
    .vdp-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}
    .vdp-info{display:flex;gap:13px;min-width:0;padding:16px;border:1px solid var(--vd-line);border-radius:15px;background:#fff;transition:border-color .2s,transform .2s,box-shadow .2s}
    .vdp-info:hover{border-color:#b9dec6;transform:translateY(-2px);box-shadow:0 9px 22px #153e290b}
    .vdp-info-icon{flex:0 0 38px;width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:#eff8f2;color:var(--vd-green);font-size:15px}
    .vdp-info-copy{min-width:0}
    .vdp-info-copy small{display:block;margin:1px 0 5px;color:#87938b;font-size:10px;font-weight:850;letter-spacing:.07em;text-transform:uppercase}
    .vdp-info-copy span,.vdp-info-copy a{display:block;color:#294a37;font-size:13px;font-weight:650;line-height:1.55;overflow-wrap:anywhere}
    .vdp-info-copy a{color:var(--vd-green)}
    .vdp-facility-list{display:flex;flex-wrap:wrap;gap:7px;margin-top:13px}
    .vdp-facility{display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border:1px solid #dcece1;border-radius:999px;background:#f7fbf8;color:#386047;font-size:11px;font-weight:700}
    .vdp-facility i{color:#169456;font-size:10px}
    .vdp-gallery{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
    .vdp-gallery button{position:relative;display:block;overflow:hidden;aspect-ratio:1.35;border:0;border-radius:13px;padding:0;background:#e4f1e8;cursor:zoom-in}
    .vdp-gallery button:after{content:"";position:absolute;inset:0;display:grid;place-items:center;background:#062e1b00;color:#fff;font-size:18px;opacity:0;transition:.2s}
    .vdp-gallery button:hover:after{background:#062e1b55;opacity:1}
    .vdp-gallery img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .35s}
    .vdp-gallery button:hover img{transform:scale(1.07)}
    .vdp-company{padding:20px;border:1px solid var(--vd-line);border-radius:17px;background:linear-gradient(135deg,#fbfdfb,#f3f8f4)}
    .vdp-company-title{display:flex;align-items:center;gap:10px;margin:0 0 15px;color:#173b2b;font-size:16px;font-weight:850}
    .vdp-company-title i{width:34px;height:34px;display:grid;place-items:center;border-radius:11px;background:#e4f4e9;color:var(--vd-green)}
    .vdp-company-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .vdp-company-grid small{display:block;margin-bottom:4px;color:#89958d;font-size:10px;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
    .vdp-company-grid span{display:block;color:#34513f;font-size:12px;line-height:1.6;overflow-wrap:anywhere}
    .vdp-company-desc{margin:15px 0 0;padding-top:14px;border-top:1px solid #e4ece6;color:#63766a;font-size:12px;line-height:1.7}
    .vdp-side{position:sticky;top:20px;display:grid;gap:13px}
    .vdp-side-card{overflow:hidden;border:1px solid var(--vd-line);border-radius:17px;background:#fff;box-shadow:0 10px 28px #153e290b}
    .vdp-side-head{padding:17px 18px;background:linear-gradient(135deg,#075b38,#0d7948);color:#fff}
    .vdp-side-head small{display:block;color:#c5e8d1;font-size:10px;font-weight:850;letter-spacing:.1em;text-transform:uppercase}
    .vdp-side-head strong{display:block;margin-top:5px;color:#fff;font-size:17px;font-weight:850}
    .vdp-side-body{padding:17px 18px}
    .vdp-side-line{display:flex;gap:10px;align-items:flex-start;margin-bottom:14px;color:#64776b;font-size:12px;line-height:1.55}
    .vdp-side-line:last-child{margin-bottom:0}
    .vdp-side-line i{width:16px;margin-top:2px;color:var(--vd-green);text-align:center}
    .vdp-side-line strong{display:block;color:#294a37;font-size:12px}
    .vdp-side-button{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:43px;margin-top:13px;padding:10px 13px;border-radius:11px;background:#0c7b47;color:#fff!important;font-size:12px;font-weight:850;transition:.2s}
    .vdp-side-button:hover{background:#075b38;transform:translateY(-1px)}
    .vdp-side-button.secondary{margin-top:8px;border:1px solid #dcebe1;background:#f5faf6;color:#087a45!important}
    .vdp-court-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
    .vdp-court{display:flex;min-width:0;overflow:hidden;flex-direction:column;border:1px solid var(--vd-line);border-radius:18px;background:#fff;box-shadow:0 8px 24px #153e2909;transition:transform .22s,box-shadow .22s}
    .vdp-court:hover{transform:translateY(-3px);box-shadow:0 16px 32px #153e2915}
    .vdp-court-photo{position:relative;height:190px;overflow:hidden;background:linear-gradient(135deg,#e4f4e9,#bfdfc9)}
    .vdp-court-photo img{width:100%;height:100%;display:block;object-fit:cover;transition:transform .4s}
    .vdp-court:hover .vdp-court-photo img{transform:scale(1.04)}
    .vdp-court-photo.empty{display:grid;place-items:center;color:#18804b;font-size:45px}
    .vdp-court-status{position:absolute;top:12px;left:12px;padding:7px 10px;border-radius:999px;background:#e9fff0ed;color:#087a45;font-size:10px;font-weight:850;box-shadow:0 3px 10px #0001}
    .vdp-court-status.warn{background:#fff2dced;color:#945b08}
    .vdp-court-content{display:flex;flex:1;flex-direction:column;gap:11px;padding:16px}
    .vdp-chips{display:flex;flex-wrap:wrap;gap:6px}
    .vdp-chip{padding:6px 9px;border-radius:7px;background:#eff8f2;color:#34704b;font-size:10px;font-weight:800}
    .vdp-court-title{margin:0;color:#173b2b;font-size:18px;font-weight:900;letter-spacing:-.02em}
    .vdp-court-meta{display:flex;align-items:flex-start;gap:8px;margin:0;color:#7b8980;font-size:11px;line-height:1.55}
    .vdp-court-meta i{width:13px;margin-top:2px;color:#168b50}
    .vdp-court-rating{display:flex;align-items:center;gap:8px;color:#6e7d73;font-size:11px}
    .vdp-court-rating .star{color:#efa927}
    .vdp-note{padding:10px 11px;border:1px solid #f1dfba;border-radius:10px;background:#fff9eb;color:#815b1d;font-size:11px;line-height:1.55}
    .vdp-price-row{display:flex;align-items:flex-end;justify-content:space-between;gap:8px;margin-top:auto;padding-top:12px;border-top:1px solid #edf2ee}
    .vdp-price{color:#087a45;font-size:19px;font-weight:900;letter-spacing:-.03em}
    .vdp-price small{display:block;margin-top:2px;color:#8b968e;font-size:10px;font-weight:650;letter-spacing:0}
    .vdp-book{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:39px;padding:0 12px;border-radius:10px;background:#0c7b47;color:#fff!important;font-size:11px;font-weight:850;white-space:nowrap}
    .vdp-book:hover{background:#075b38}
    .vdp-book.disabled{background:#e9efeb;color:#87948b!important;cursor:not-allowed}
    .vdp-empty{grid-column:1/-1;padding:38px 20px;border:1px dashed #bfd9c7;border-radius:17px;background:#f7fbf8;text-align:center;color:#829087}
    .vdp-empty i{display:block;margin-bottom:12px;color:#5b9c72;font-size:34px}
    .vdp-empty strong{display:block;color:#355642;font-size:15px}
    .vdp-empty p{margin:5px 0 0;font-size:12px}
    #vdp-lightbox{display:none;position:fixed;inset:0;z-index:99999;align-items:center;justify-content:center;padding:22px;background:rgba(3,17,10,.94);backdrop-filter:blur(8px)}
    #vdp-lightbox img{display:block;max-width:min(1120px,94vw);max-height:86vh;object-fit:contain;border-radius:12px;box-shadow:0 20px 70px #0008}
    .vdp-lightbox-close{position:absolute;top:18px;right:20px;width:44px;height:44px;border:1px solid #ffffff44;border-radius:50%;background:#ffffff20;color:#fff;font-size:22px;cursor:pointer}
    @media(max-width:1050px){.vdp-layout{grid-template-columns:minmax(0,1fr) 280px;gap:18px}.vdp-stat{padding:12px}.vdp-court-grid{grid-template-columns:1fr}}
    @media(max-width:800px){.vdp-hero,.vdp-cover-track,.vdp-cover-slide,.vdp-cover-empty{min-height:390px;height:390px}.vdp-layout{grid-template-columns:1fr}.vdp-side{position:static;grid-row:1}.vdp-stats{grid-template-columns:repeat(2,minmax(0,1fr));margin:0;border-top:1px solid var(--vd-line);border-radius:0 0 16px 16px}.vdp-stat:nth-child(2){border-right:0}.vdp-stat:nth-child(-n+2){border-bottom:1px solid var(--vd-line)}.vdp-stat{min-height:70px}.vdp-hero-shade{background:linear-gradient(0deg,rgba(3,30,18,.84),rgba(3,30,18,.06) 90%)}.vdp-hero-content{bottom:26px}.vdp-cover-dots{bottom:15px;right:18px}}
    @media(max-width:560px){.vdp{padding-top:0}.vdp-crumb{margin-bottom:12px}.vdp-hero{min-height:370px;border-radius:18px}.vdp-cover-track,.vdp-cover-slide,.vdp-cover-empty{height:370px;min-height:370px}.vdp-hero-content{left:19px;right:19px;bottom:22px}.vdp-title{font-size:34px}.vdp-description{font-size:12px;line-height:1.55}.vdp-eyebrow{font-size:9px}.vdp-cover-control{width:34px;height:34px}.vdp-cover-control.prev{left:9px}.vdp-cover-control.next{right:9px}.vdp-cover-dots{display:none}.vdp-stats{margin:0;padding:0 8px}.vdp-stat{gap:9px;padding:10px 8px}.vdp-stat-icon{flex-basis:33px;width:33px;height:33px;border-radius:10px;font-size:13px}.vdp-stat strong{font-size:12px}.vdp-stat small{font-size:9px}.vdp-layout{margin-top:24px}.vdp-section-title{font-size:19px}.vdp-info-grid{grid-template-columns:1fr}.vdp-gallery{grid-template-columns:repeat(2,minmax(0,1fr))}.vdp-company-grid{grid-template-columns:1fr}.vdp-court-grid{grid-template-columns:1fr}.vdp-court-photo{height:205px}.vdp-price{font-size:17px}.vdp-book{padding:0 10px;font-size:10px}}
    @media(prefers-reduced-motion:reduce){.vdp *{scroll-behavior:auto!important;transition:none!important}}


    /* Balanced redesign: photo-led venue profile, restrained information panels, rounded court cards */
    .vdp{max-width:1460px;margin:0 auto;padding:18px 24px 56px;color:#173b2b}
    .vdp-hero{min-height:390px;height:clamp(350px,33vw,430px);border-radius:20px;box-shadow:0 10px 28px rgba(20,55,35,.08)}
    .vdp-cover-track,.vdp-cover-slide,.vdp-cover-empty{height:100%;min-height:350px}
    .vdp-hero-shade{background:linear-gradient(90deg,rgba(3,30,18,.76),rgba(3,30,18,.34) 58%,rgba(3,30,18,.04)),linear-gradient(0deg,rgba(2,28,16,.42),transparent 55%)}
    .vdp-hero-content{left:clamp(22px,4vw,54px);bottom:30px;max-width:700px}
    .vdp-title{font-size:clamp(32px,4vw,50px);font-weight:850;letter-spacing:-.035em}
    .vdp-stats{margin:16px 12px 0;padding:0 8px;border:1px solid #e5eee8;border-radius:14px;background:#fff;box-shadow:0 5px 18px rgba(20,55,35,.045)}
    .vdp-stat{min-height:72px;padding:12px 14px}
    .vdp-stat-icon{width:35px;height:35px;flex-basis:35px;border-radius:11px}
    .vdp-stat strong{font-size:13px}
    .vdp-layout{grid-template-columns:minmax(0,1fr) 290px;gap:26px;margin-top:30px}
    .vdp-section{margin-top:34px}
    .vdp-section-title{font-size:22px;font-weight:850}
    .vdp-info-grid{gap:10px}
    .vdp-info{padding:14px;border-radius:13px;background:#fff;box-shadow:0 3px 12px rgba(20,55,35,.035)}
    .vdp-info:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(20,55,35,.07)}
    .vdp-info-icon{width:35px;height:35px;flex-basis:35px;border-radius:10px}
    .vdp-facility{padding:7px 10px;border-radius:8px;background:#f6faf7}
    .vdp-gallery{gap:10px}
    .vdp-gallery button{border-radius:12px}
    .vdp-company{border-radius:14px;background:#f8fbf9}
    .vdp-side{gap:13px}
    .vdp-side-card{border-radius:15px;box-shadow:0 5px 18px rgba(20,55,35,.045)}
    .vdp-side-head{background:#087a45}
    .vdp-side-button{border-radius:9px}
    .vdp-court-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
    .vdp-court{display:flex;flex-direction:column;overflow:hidden;border:1px solid #e3ece6;border-radius:17px;background:#fff;box-shadow:0 5px 18px rgba(20,55,35,.055);transition:transform .2s,box-shadow .2s}
    .vdp-court:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(20,55,35,.09)}
    .vdp-court-photo{height:185px;border-radius:0;background:#e7f1e9}
    .vdp-court-photo img{transition:transform .3s}
    .vdp-court:hover .vdp-court-photo img{transform:scale(1.025)}
    .vdp-court-status{top:12px;left:12px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.08)}
    .vdp-court-content{padding:16px;gap:10px}
    .vdp-chip{border-radius:6px}
    .vdp-court-title{font-size:18px;font-weight:850}
    .vdp-price-row{margin-top:auto;padding-top:12px}
    .vdp-book{min-height:39px;border-radius:8px}
    .vdp-empty{border-radius:14px}
    @media(max-width:1050px){
        .vdp-layout{grid-template-columns:minmax(0,1fr) 260px;gap:18px}
        .vdp-court-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .vdp-court-photo{height:165px}
    }
    @media(max-width:800px){
        .vdp{padding:12px 16px 42px}
        .vdp-layout{grid-template-columns:1fr}
        .vdp-side{position:static;grid-row:auto;grid-template-columns:repeat(2,minmax(0,1fr))}
        .vdp-stats{grid-template-columns:repeat(2,minmax(0,1fr));margin:12px 0 0;padding:0 8px}
        .vdp-stat:nth-child(2){border-right:0}
        .vdp-stat:nth-child(-n+2){border-bottom:1px solid #e5eee8}
        .vdp-court-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        .vdp-gallery{grid-template-columns:repeat(3,minmax(0,1fr))}
    }
    @media(max-width:560px){
        .vdp{padding:8px 12px 36px}
        .vdp-hero,.vdp-cover-track,.vdp-cover-slide,.vdp-cover-empty{height:350px;min-height:350px}
        .vdp-hero{border-radius:14px}
        .vdp-hero-content{left:18px;right:18px;bottom:20px}
        .vdp-title{font-size:32px}
        .vdp-description{font-size:12px}
        .vdp-stat{min-height:64px;padding:10px 8px}
        .vdp-stat-icon{width:31px;height:31px;flex-basis:31px}
        .vdp-stat strong{font-size:11px}
        .vdp-layout{margin-top:24px}
        .vdp-section{margin-top:30px}
        .vdp-info-grid,.vdp-company-grid{grid-template-columns:1fr}
        .vdp-gallery{grid-template-columns:repeat(2,minmax(0,1fr))}
        .vdp-side{grid-template-columns:1fr}
        .vdp-court-grid{grid-template-columns:1fr}
        .vdp-court{border-radius:15px}
        .vdp-court-photo{height:195px}
        .vdp-court-content{padding:15px}
    }

</style>

<div class="vdp">
    <nav class="vdp-crumb" aria-label="Breadcrumb">
        <a href="{{ route('user.venues') }}">Cari Venue</a><i class="fa-solid fa-chevron-right" style="font-size:9px"></i><span>{{ $venueTitle }}</span>
    </nav>

    <section class="vdp-hero" aria-label="{{ __('Foto dan profil venue') }}">
        @if(count($gallery) > 0)
            <div class="vdp-cover-track" id="vdp-cover-track">
                @foreach($gallery as $image)
                    <div class="vdp-cover-slide">
                        <img src="{{ $image }}" alt="{{ $venueTitle }} - foto {{ $loop->iteration }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" onerror="this.parentElement.classList.add('image-failed')">
                    </div>
                @endforeach
            </div>
        @else
            <div class="vdp-cover-empty"><i class="fa-solid fa-building"></i></div>
        @endif
        <div class="vdp-hero-shade"></div>
        <div class="vdp-hero-content">
            <span class="vdp-eyebrow"><i class="fa-solid fa-location-dot"></i> ArenaSports Venue</span>
            <h1 class="vdp-title">{{ $venueTitle }}</h1>
            @if($venue->managed_by)<p class="vdp-managed"><i class="fa-solid fa-user-tie"></i> Dikelola oleh <strong>{{ $venue->managed_by }}</strong></p>@endif
            <p class="vdp-description">{{ $venue->description ?: 'Temukan lapangan olahraga dan jadwalkan permainanmu di venue ini.' }}</p>
            <div class="vdp-hero-actions">
                <a class="vdp-action" href="#daftar-lapangan"><i class="fa-solid fa-calendar-check"></i> Pilih Lapangan</a>
                @if($venue->google_maps_url)<a class="vdp-action ghost" href="{{ $venue->google_maps_url }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-diamond-turn-right"></i> Petunjuk Lokasi</a>@endif
            </div>
        </div>
        @if(count($gallery) > 1)
            <button type="button" class="vdp-cover-control prev" id="vdp-cover-prev" aria-label="Foto sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" class="vdp-cover-control next" id="vdp-cover-next" aria-label="Foto berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
            <div class="vdp-cover-dots" id="vdp-cover-dots">
                @foreach($gallery as $index => $image)<button type="button" data-cover-index="{{ $index }}" class="{{ $loop->first ? 'active' : '' }}" aria-label="Tampilkan foto {{ $loop->iteration }}"></button>@endforeach
            </div>
        @endif
    </section>

    <section class="vdp-stats" aria-label="Ringkasan venue">
        <div class="vdp-stat"><span class="vdp-stat-icon"><i class="fa-solid fa-futbol"></i></span><div><strong>{{ $venueSports }}</strong><small>Jenis olahraga</small></div></div>
        <div class="vdp-stat"><span class="vdp-stat-icon"><i class="fa-solid fa-table-tennis-paddle-ball"></i></span><div><strong>{{ $courts->count() }} Lapangan</strong><small>{{ $availableCount }} siap dipesan</small></div></div>
        <div class="vdp-stat"><span class="vdp-stat-icon"><i class="fa-regular fa-clock"></i></span><div><strong>{{ $venue->operating_hours_text }}</strong><small>Jam operasional</small></div></div>
        <div class="vdp-stat"><span class="vdp-stat-icon"><i class="fa-solid fa-store"></i></span><div><strong class="vdp-status {{ $isOperating ? '' : 'closed' }}">{{ $venue->operational_status ?: 'Beroperasi' }}</strong><small>Status venue</small></div></div>
    </section>

    <div class="vdp-layout">
        <div class="vdp-maincol">
            <section class="vdp-section">
                <div class="vdp-section-head"><div><span class="vdp-kicker">Venue details</span><h2 class="vdp-section-title">Informasi Venue</h2><p class="vdp-section-sub">Informasi penting sebelum kamu datang dan bermain.</p></div></div>
                <div class="vdp-info-grid">
                    <div class="vdp-info"><span class="vdp-info-icon"><i class="fa-solid fa-map-location-dot"></i></span><div class="vdp-info-copy"><small>Alamat venue</small><span>{{ $venue->address ?: 'Belum diisi' }}</span></div></div>
                    <div class="vdp-info"><span class="vdp-info-icon"><i class="fa-solid fa-phone"></i></span><div class="vdp-info-copy"><small>Kontak venue</small><span>{{ $venue->contact_phone ?: 'Belum diisi' }}</span></div></div>
                    <div class="vdp-info"><span class="vdp-info-icon"><i class="fa-regular fa-calendar-days"></i></span><div class="vdp-info-copy"><small>Hari operasional</small><span>{{ $venue->operating_days_text }}</span></div></div>
                    <div class="vdp-info"><span class="vdp-info-icon"><i class="fa-solid fa-location-crosshairs"></i></span><div class="vdp-info-copy"><small>Kota / Provinsi</small><span>{{ collect([$venue->city, $venue->province])->filter()->implode(', ') ?: 'Belum diisi' }}</span></div></div>
                </div>
                @if(count($venueFacilities) > 0)
                    <div class="vdp-facility-list">@foreach($venueFacilities as $facility)<span class="vdp-facility"><i class="fa-solid fa-check"></i>{{ $facility }}</span>@endforeach</div>
                @endif
            </section>

            @if(count($gallery) > 0)
                <section class="vdp-section">
                    <div class="vdp-section-head"><div><span class="vdp-kicker">Photo collection</span><h2 class="vdp-section-title">Galeri Venue</h2><p class="vdp-section-sub">Lihat suasana dan fasilitas venue lebih dekat.</p></div><span style="color:#829087;font-size:11px;font-weight:750">{{ count($gallery) }} Foto</span></div>
                    <div class="vdp-gallery">@foreach($gallery as $index => $image)<button type="button" data-gallery-open="{{ $index }}" aria-label="Perbesar foto {{ $loop->iteration }}"><img src="{{ $image }}" alt="Galeri {{ $venueTitle }} {{ $loop->iteration }}" loading="lazy" onerror="this.closest('button').style.display='none'"></button>@endforeach</div>
                </section>
            @endif

            @if($venue->company_information_available)
                <section class="vdp-section vdp-company">
                    <h3 class="vdp-company-title"><i class="fa-solid fa-building"></i> Informasi Pengelola</h3>
                    <div class="vdp-company-grid">
                        @if($venue->company_name)<div><small>Nama perusahaan</small><span>{{ $venue->company_name }}</span></div>@endif
                        @if($venue->business_type)<div><small>Jenis usaha</small><span>{{ $venue->business_type }}</span></div>@endif
                        @if($venue->nib)<div><small>NIB</small><span>{{ $venue->nib }}</span></div>@endif
                        @if($venue->company_phone)<div><small>Telepon perusahaan</small><span>{{ $venue->company_phone }}</span></div>@endif
                        @if($venue->company_address)<div><small>Alamat perusahaan</small><span>{{ $venue->company_address }}</span></div>@endif
                    </div>
                    @if($venue->company_description)<p class="vdp-company-desc">{{ $venue->company_description }}</p>@endif
                </section>
            @endif

            <section class="vdp-section" id="daftar-lapangan">
                <div class="vdp-section-head"><div><span class="vdp-kicker">Find your court</span><h2 class="vdp-section-title">Pilih Lapangan</h2><p class="vdp-section-sub">Bandingkan lapangan, fasilitas, dan harga sebelum booking.</p></div></div>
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
                                @if(count($courtPhotos))<img src="{{ $courtPhotos[0] }}" alt="{{ $court->nama }}" loading="lazy" onerror="this.style.display='none';this.parentElement.classList.add('empty')">@else<i class="fa-solid fa-futbol"></i>@endif
                                <span class="vdp-court-status {{ $canBook ? '' : 'warn' }}">{{ $court->operational_status ?: 'Beroperasi' }}</span>
                            </div>
                            <div class="vdp-court-content">
                                <div class="vdp-chips"><span class="vdp-chip">{{ $court->jenis }}</span>@if($court->area_type)<span class="vdp-chip">{{ $court->area_type }}</span>@endif @if($court->floor_type)<span class="vdp-chip">{{ $court->floor_type }}</span>@endif</div>
                                <h3 class="vdp-court-title">{{ $court->nama }}</h3>
                                <p class="vdp-court-meta"><i class="fa-solid fa-location-dot"></i><span>{{ $court->display_location }}</span></p>
                                <div class="vdp-court-rating"><span><i class="fa-solid fa-star star"></i> {{ $rating ? number_format((float) $rating, 1) : 'Belum ada rating' }}</span><span>·</span><span>{{ (int) $court->bookings_count }} booking</span></div>
                                @if($court->court_facilities_list)<p class="vdp-court-meta"><i class="fa-solid fa-list-check"></i><span>{{ implode(', ', array_slice($court->court_facilities_list, 0, 4)) }}</span></p>@endif
                                @if($isMaintenance)<div class="vdp-note"><strong><i class="fa-solid fa-triangle-exclamation"></i> {{ $court->operational_status }}</strong><br>{{ $court->maintenance_note ?: 'Lapangan sedang dalam perawatan/perbaikan.' }}</div>@elseif(!$canBook)<div class="vdp-note">Lapangan ini sementara belum dapat dipesan.</div>@endif
                                <div class="vdp-price-row"><div class="vdp-price">Rp {{ number_format($court->min_price, 0, ',', '.') }}<small>Mulai dari / jam</small></div>@if($canBook)<a class="vdp-book" href="{{ route('courts.detail', $court) }}">Booking <i class="fa-solid fa-arrow-right"></i></a>@else<span class="vdp-book disabled"><i class="fa-solid fa-ban"></i> Tidak tersedia</span>@endif</div>
                            </div>
                        </article>
                    @empty
                        <div class="vdp-empty"><i class="fa-solid fa-volleyball"></i><strong>Belum ada lapangan tersedia</strong><p>Venue ini belum memiliki data lapangan untuk ditampilkan.</p></div>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="vdp-side">
            <div class="vdp-side-card">
                <div class="vdp-side-head"><small>Plan your visit</small><strong>Informasi Kunjungan</strong></div>
                <div class="vdp-side-body">
                    <div class="vdp-side-line"><i class="fa-regular fa-clock"></i><div><strong>Jam operasional</strong>{{ $venue->operating_hours_text }}</div></div>
                    <div class="vdp-side-line"><i class="fa-regular fa-calendar"></i><div><strong>Hari operasional</strong>{{ $venue->operating_days_text }}</div></div>
                    <div class="vdp-side-line"><i class="fa-solid fa-phone"></i><div><strong>Kontak</strong>{{ $venue->contact_phone ?: 'Belum diinformasikan' }}</div></div>
                    <div class="vdp-side-line"><i class="fa-solid fa-map-pin"></i><div><strong>Alamat</strong>{{ $venue->address ?: 'Belum diinformasikan' }}</div></div>
                    @if($venue->google_maps_url)<a class="vdp-side-button" href="{{ $venue->google_maps_url }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-diamond-turn-right"></i> Buka Google Maps</a>@elseif($venue->latitude && $venue->longitude)<a class="vdp-side-button" href="https://www.google.com/maps?q={{ $venue->latitude }},{{ $venue->longitude }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-diamond-turn-right"></i> Lihat Lokasi</a>@endif
                    <a class="vdp-side-button secondary" href="{{ route('user.venues') }}"><i class="fa-solid fa-arrow-left"></i> Kembali ke daftar venue</a>
                </div>
            </div>
            <div class="vdp-side-card"><div class="vdp-side-body"><div style="display:flex;align-items:center;gap:11px"><span style="width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:#eaf6ee;color:#087a45"><i class="fa-solid fa-shield-heart"></i></span><div><strong style="display:block;color:#234632;font-size:13px">Booking lebih mudah</strong><small style="color:#829087;font-size:11px">Pilih lapangan dan cek detail jadwal.</small></div></div><a class="vdp-side-button" href="#daftar-lapangan">Lihat Lapangan <i class="fa-solid fa-arrow-down"></i></a></div></div>
        </aside>
    </div>
</div>

<div id="vdp-lightbox" role="dialog" aria-modal="true" aria-label="Foto venue">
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
        lightbox.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };
    document.querySelectorAll('[data-gallery-open]').forEach(button => {
        button.addEventListener('click', () => openLightbox(Number(button.dataset.galleryOpen)));
    });
    const closeLightbox = () => {
        if (!lightbox) return;
        lightbox.style.display = 'none';
        document.body.style.overflow = '';
    };
    document.getElementById('vdp-lightbox-close')?.addEventListener('click', closeLightbox);
    lightbox?.addEventListener('click', event => { if (event.target === lightbox) closeLightbox(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeLightbox(); });
})();
</script>
@endsection
