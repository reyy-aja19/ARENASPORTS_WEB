@extends('layouts.user')

@section('content')

<style>
    .venue-page { color:#153b2c; padding-bottom:45px; }
    .venue-page * { box-sizing:border-box; }
    .venue-hero {
        position:relative; overflow:hidden; min-height:200px; padding:36px 40px; margin-bottom:28px;
        border-radius:24px; display:flex; align-items:center;
        background: linear-gradient(90deg, rgba(0,65,42,.97), rgba(0,105,65,.85), rgba(0,90,55,.25)),
            url('https://images.unsplash.com/photo-1522778119026-d647f0596c20?auto=format&fit=crop&w=1600&q=85') center 55% / cover;
        box-shadow:0 12px 30px rgba(0,90,55,.14);
    }
    .venue-hero::before { content:''; position:absolute; width:7px; height:75%; left:22px; top:12%; border-radius:10px; background:#a3ed69; }
    .venue-hero-content { position:relative; z-index:2; max-width:720px; color:white; }
    .venue-hero h1 { margin:0 0 10px; color:white; font-size:clamp(27px,4vw,40px); font-weight:800; letter-spacing:-.8px; }
    .venue-hero h1 span { color:#b5f56e; }
    .venue-hero p { margin:0; color:rgba(255,255,255,.9); font-size:15px; line-height:1.7; }
    .venue-section-heading { display:flex; align-items:center; justify-content:space-between; gap:15px; margin-bottom:20px; }
    .venue-section-heading h2 { margin:0 0 5px; color:#123d2c; font-size:23px; font-weight:800; }
    .venue-section-heading p { margin:0; color:#71847a; font-size:14px; }
    .venue-count { padding:10px 16px; background:#e2f6e9; color:#087a49; border-radius:30px; font-size:13px; font-weight:700; white-space:nowrap; }
    .venue-sports { display:flex; flex-wrap:wrap; gap:6px; margin:10px 0 12px; }
    .venue-sport-tag { display:inline-flex; align-items:center; gap:5px; padding:5px 10px; border-radius:999px; background:#e4f7eb; color:#087847; font-size:11px; font-weight:700; }
    .venue-court-count { display:flex; align-items:center; gap:8px; margin:12px 0; padding:10px 12px; border-radius:10px; background:#eff9f2; color:#17633e; font-size:13px; font-weight:700; }
    .venue-court-count i { color:#148653; }
    .venue-empty { grid-column:1/-1; padding:45px 20px; text-align:center; background:linear-gradient(135deg,#f0fbf3,#e0f5e7); border:1px dashed #a9dabc; border-radius:20px; }
    .venue-empty i { margin-bottom:12px; color:#15905a; font-size:42px; }
    .venue-empty h3 { margin:0 0 8px; color:#145a39; font-size:18px; }
    .venue-empty p { margin:0; color:#71847a; font-size:14px; }
    @media(max-width:850px){ .venue-hero{padding:32px 26px;} }
    @media(max-width:550px){
        .venue-hero{min-height:180px;padding:26px 22px;border-radius:17px;}
        .venue-hero::before{left:10px;}
        .venue-section-heading{align-items:flex-start;flex-direction:column;}
    }
</style>

<div class="venue-page">

    @php
        $promoSlides = ($promoBanners ?? collect())->take(8)->values();
    @endphp
    <section class="promo-hero" id="promo-untukmu" aria-label="Promo Untukmu">
        <div class="promo-hero-head">
            <div>
                <span class="section-kicker">PROMO SPESIAL</span>
                <h2>Promo Untukmu</h2>
            </div>
            <a class="section-link" href="{{ route('promos.index') }}">Lihat Semua Promo <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="promo-carousel" id="promoCarousel">
            <div class="promo-carousel-track" id="promoCarouselTrack">
                @forelse($promoSlides as $promo)
                    <a class="promo-slide {{ $loop->first ? 'is-active' : '' }}" href="{{ route('promo.show', $promo) }}" aria-label="Lihat promo {{ $promo->name }}">
                        <div class="promo-slide-media">
                            @if($promo->banner_url)
                                <img src="{{ $promo->banner_url }}" alt="Banner promo {{ $promo->name }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                            @else
                                <div class="promo-slide-fallback">
                                    <div class="promo-slide-fallback-orb orb-a"></div>
                                    <div class="promo-slide-fallback-orb orb-b"></div>
                                    <div class="promo-slide-fallback-inner">
                                        <span class="promo-slide-badge"><i class="fa-solid fa-ticket"></i> PROMO ARENASPORTS</span>
                                        <strong>{{ $promo->name }}</strong>
                                        <p>{{ $promo->description ?: 'Temukan penawaran menarik untuk booking lapangan favoritmu.' }}</p>
                                    </div>
                                </div>
                            @endif
                            <div class="promo-slide-overlay"></div>
                        </div>
                        <div class="promo-slide-content">
                            <span class="promo-slide-badge"><i class="fa-solid fa-tags"></i> {{ $promo->value_label ?? 'Promo' }}</span>
                            <h3>{{ $promo->name }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($promo->description ?: 'Klik untuk melihat detail promo dan gunakan saat booking.', 110) }}</p>
                            <div class="promo-slide-meta">
                                <span><i class="fa-solid fa-store"></i> {{ $promo->venue_label ?? 'ArenaSports' }}</span>
                                <span><i class="fa-regular fa-calendar"></i> {{ $promo->period_label ?? 'Periode terbatas' }}</span>
                            </div>
                        </div>
                    </a>
                @empty
                    <a class="promo-slide is-active" href="{{ route('promos.index') }}" aria-label="Lihat semua promo">
                        <div class="promo-slide-media">
                            <div class="promo-slide-fallback">
                                <div class="promo-slide-fallback-orb orb-a"></div>
                                <div class="promo-slide-fallback-orb orb-b"></div>
                                <div class="promo-slide-fallback-inner">
                                    <span class="promo-slide-badge"><i class="fa-solid fa-ticket"></i> ARENASPORTS</span>
                                    <strong>Promo Spesial Untukmu</strong>
                                    <p>Temukan penawaran menarik untuk booking lapangan favoritmu.</p>
                                </div>
                            </div>
                            <div class="promo-slide-overlay"></div>
                        </div>
                        <div class="promo-slide-content">
                            <span class="promo-slide-badge"><i class="fa-solid fa-ticket"></i> Promo</span>
                            <h3>Promo Spesial Untukmu</h3>
                            <p>Temukan penawaran menarik untuk booking lapangan favoritmu.</p>
                            <div class="promo-slide-meta"><span><i class="fa-solid fa-arrow-right"></i> Lihat semua promo</span></div>
                        </div>
                    </a>
                @endforelse
            </div>
            @if($promoSlides->count() > 1)
                <button type="button" class="promo-carousel-nav prev" id="promoCarouselPrev" aria-label="Promo sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
                <button type="button" class="promo-carousel-nav next" id="promoCarouselNext" aria-label="Promo berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
                <div class="promo-carousel-dots" id="promoCarouselDots" aria-label="Navigasi slide promo">
                    @foreach($promoSlides as $promo)
                        <button type="button" class="promo-dot {{ $loop->first ? 'is-active' : '' }}" data-slide="{{ $loop->index }}" aria-label="Ke promo {{ $loop->iteration }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <style>
        .promo-hero{margin:0 0 16px}
        .promo-hero-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:14px}
        .promo-hero-head h2{margin:4px 0 0;font-size:clamp(22px,3vw,30px);line-height:1.15;color:#123d2c;font-weight:800}
        .promo-hero .section-kicker{display:inline-block;font-size:12px;font-weight:800;letter-spacing:.08em;color:#158a57}
        .promo-hero .section-link{display:inline-flex;align-items:center;gap:8px;color:#158a57;font-weight:700;text-decoration:none;white-space:nowrap}
        .promo-hero .section-link:hover{color:#0d6a43}
        .promo-carousel{position:relative;border-radius:20px;overflow:hidden;box-shadow:0 14px 30px rgba(13,59,38,.12);background:#0f5132}
        .promo-carousel-track{position:relative;min-height:140px;background:#0f5132}
        .promo-slide{position:absolute;inset:0;display:block;text-decoration:none;color:#fff;opacity:0;pointer-events:none;transition:opacity .45s ease}
        .promo-slide.is-active{opacity:1;pointer-events:auto;z-index:2;position:relative}
        .promo-slide-media{position:relative;min-height:140px}
        .promo-slide-media img{width:100%;height:auto;max-height:380px;object-fit:contain;display:block;margin:0 auto;background:#0f5132}
        .promo-slide-overlay{position:absolute;inset:0;background:linear-gradient(90deg,rgba(6,40,26,.78) 0%,rgba(6,40,26,.45) 34%,rgba(6,40,26,.14) 72%,rgba(6,40,26,.06) 100%),linear-gradient(180deg,rgba(0,0,0,.05),rgba(0,0,0,.18))}
        .promo-slide-fallback{position:relative;min-height:220px;background:linear-gradient(135deg,#0b4f31 0%,#157a50 45%,#a7d96f 100%)}
        .promo-slide-fallback-orb{position:absolute;border-radius:50%;filter:blur(2px);opacity:.35;background:#fff}
        .promo-slide-fallback-orb.orb-a{width:220px;height:220px;right:-40px;top:-40px}
        .promo-slide-fallback-orb.orb-b{width:160px;height:160px;right:20%;bottom:-50px;background:#d8ff9d}
        .promo-slide-fallback-inner{position:absolute;inset:0;display:flex;flex-direction:column;justify-content:center;padding:34px;max-width:58%}
        .promo-slide-fallback-inner strong{font-size:clamp(24px,3.5vw,38px);line-height:1.1;margin:10px 0 8px;display:block}
        .promo-slide-fallback-inner p{margin:0;font-size:15px;line-height:1.7;color:rgba(255,255,255,.9)}
        .promo-slide-content{position:absolute;left:0;bottom:0;z-index:3;max-width:min(560px,72%);padding:24px 28px}
        .promo-slide-badge{display:inline-flex;align-items:center;gap:8px;padding:7px 12px;border-radius:999px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.24);backdrop-filter:blur(6px);font-size:12px;font-weight:800}
        .promo-slide-content h3{margin:10px 0 8px;font-size:clamp(22px,3vw,34px);line-height:1.1;font-weight:900;color:#fff;text-shadow:0 6px 24px rgba(0,0,0,.18)}
        .promo-slide-content p{margin:0;font-size:14px;line-height:1.6;color:rgba(255,255,255,.92);max-width:520px}
        .promo-slide-meta{display:flex;flex-wrap:wrap;gap:8px 16px;margin-top:12px;font-size:12px;color:rgba(255,255,255,.92);font-weight:600}
        .promo-slide-meta span{display:inline-flex;align-items:center;gap:8px}
        .promo-carousel-nav{position:absolute;top:50%;transform:translateY(-50%);width:42px;height:42px;border-radius:50%;border:1px solid rgba(255,255,255,.28);background:rgba(9,35,23,.28);color:#fff;display:grid;place-items:center;cursor:pointer;z-index:5;backdrop-filter:blur(6px);opacity:0;transition:all .2s ease}
        .promo-carousel:hover .promo-carousel-nav,.promo-carousel:focus-within .promo-carousel-nav{opacity:1}
        .promo-carousel-nav:hover{background:rgba(255,255,255,.96);color:#115f3c}
        .promo-carousel-nav.prev{left:14px}.promo-carousel-nav.next{right:14px}
        .promo-carousel-dots{position:absolute;left:50%;bottom:14px;transform:translateX(-50%);display:flex;gap:8px;z-index:5}
        .promo-dot{width:8px;height:8px;border-radius:999px;border:0;background:rgba(255,255,255,.42);cursor:pointer;padding:0;transition:all .2s ease}
        .promo-dot.is-active{width:24px;background:#d8ff7a}
        @media (max-width: 900px){.promo-slide-media img{max-height:300px}.promo-slide-content{max-width:85%;padding:20px}.promo-slide-fallback-inner{max-width:80%;padding:24px}}
        @media (max-width: 640px){.promo-hero-head{flex-direction:column;align-items:flex-start;gap:10px}.promo-hero-head h2{font-size:24px}.promo-carousel{border-radius:16px}.promo-slide-media img{max-height:220px}.promo-slide-fallback{min-height:190px}.promo-slide-overlay{background:linear-gradient(180deg,rgba(6,40,26,.08) 0%,rgba(6,40,26,.28) 30%,rgba(6,40,26,.78) 100%)}.promo-slide-content{max-width:100%;padding:14px 14px 40px}.promo-slide-content h3{font-size:22px;margin:8px 0 6px}.promo-slide-content p{font-size:13px;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.promo-slide-meta{gap:6px 12px;font-size:11px;margin-top:8px}.promo-carousel-nav{opacity:1;width:38px;height:38px}.promo-carousel-nav.prev{left:10px}.promo-carousel-nav.next{right:10px}.promo-slide-fallback-inner{max-width:100%;justify-content:flex-end;padding:20px 20px 48px}}
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const carousel = document.getElementById('promoCarousel');
            if (!carousel) return;
            const slides = Array.from(carousel.querySelectorAll('.promo-slide'));
            const dots = Array.from(carousel.querySelectorAll('.promo-dot'));
            const prev = document.getElementById('promoCarouselPrev');
            const next = document.getElementById('promoCarouselNext');
            if (slides.length <= 1) return;
            let current = slides.findIndex(s => s.classList.contains('is-active'));
            if (current < 0) current = 0;
            let timer = null; const delay = 4500;
            function goTo(index){ current=(index+slides.length)%slides.length; slides.forEach((s,i)=>s.classList.toggle('is-active',i===current)); dots.forEach((d,i)=>d.classList.toggle('is-active',i===current)); }
            function start(){ stop(); timer=setInterval(()=>goTo(current+1), delay); }
            function stop(){ if(timer){ clearInterval(timer); timer=null; } }
            prev?.addEventListener('click', function(e){ e.preventDefault(); goTo(current-1); start(); });
            next?.addEventListener('click', function(e){ e.preventDefault(); goTo(current+1); start(); });
            dots.forEach(dot=>dot.addEventListener('click', function(e){ e.preventDefault(); goTo(Number(dot.dataset.slide||0)); start(); }));
            carousel.addEventListener('mouseenter', stop); carousel.addEventListener('mouseleave', start);
            carousel.addEventListener('focusin', stop); carousel.addEventListener('focusout', start);
            let touchStartX=0;
            carousel.addEventListener('touchstart', e=>{ touchStartX=e.changedTouches[0]?.clientX||0; stop(); }, {passive:true});
            carousel.addEventListener('touchend', e=>{ const dx=(e.changedTouches[0]?.clientX||0)-touchStartX; if(Math.abs(dx)>40) goTo(current+(dx<0?1:-1)); start(); }, {passive:true});
            goTo(current); start();
        });
    </script>
    <div class="venue-section-heading">
        <div>
            <h2><i class="fa-solid fa-location-dot" style="color:#168653"></i> {{ __('Venue Pilihan') }}</h2>
            <p>{{ __('Pilih venue olahraga favoritmu, lalu lihat dan pesan lapangan yang tersedia di dalamnya.') }}</p>
        </div>
        <span class="venue-count"><i class="fa-solid fa-store"></i> {{ $venues->count() }} {{ __('Venue tersedia') }}</span>
    </div>

    @php
        $isGpsActive = session()->has('user_lat') && session()->has('user_lng');
        $activeVenueFilters = collect([
            request('city'),
            request('sport'),
            request('sort') && request('sort') !== 'newest' ? request('sort') : null,
        ])->filter(fn($v) => filled($v))->count();
    @endphp
    <style>
        .vf-bar{display:flex;gap:10px;align-items:center;margin-bottom:16px}
        .vf-search{flex:1;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #dcece1;border-radius:14px;padding:10px 14px;box-shadow:0 6px 18px rgba(13,81,55,.04)}
        .vf-search i{color:#168653}
        .vf-search input{border:0;outline:0;width:100%;font:inherit;background:transparent;color:#1b3d2d}
        .vf-icon-btn{position:relative;display:inline-flex;align-items:center;justify-content:center;width:46px;height:46px;border-radius:12px;border:1px solid #dcece1;background:#fff;color:#2f5740;cursor:pointer;box-shadow:0 6px 18px rgba(13,81,55,.04)}
        .vf-icon-btn:hover,.vf-icon-btn.active{border-color:#168653;color:#168653}
        .vf-icon-btn .vf-count{position:absolute;top:-6px;right:-6px;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:#ef4444;color:#fff;font-size:10px;font-weight:800;display:grid;place-items:center}
        .vf-modal{display:none;position:fixed;inset:0;z-index:12000}
        .vf-modal.open{display:block}
        .vf-backdrop{position:absolute;inset:0;background:rgba(15,23,42,.45);backdrop-filter:blur(2px)}
        .vf-dialog{position:relative;width:min(560px,calc(100vw - 24px));margin:60px auto;background:#fff;border-radius:20px;box-shadow:0 24px 60px rgba(0,0,0,.18);overflow:hidden;max-height:calc(100vh - 120px);display:flex;flex-direction:column}
        .vf-body{overflow:auto}
        .vf-head{display:flex;align-items:center;justify-content:space-between;padding:18px 20px;border-bottom:1px solid #e8f0eb}
        .vf-head h3{margin:0;font-size:18px;color:#143e26}
        .vf-close{width:36px;height:36px;border-radius:10px;border:1px solid #dce5df;background:#fff;cursor:pointer;color:#4b5f54}
        .vf-body{padding:20px;display:grid;gap:14px}
        .vf-field label{display:block;font-size:12px;font-weight:700;color:#4a6055;margin-bottom:6px}
        .vf-field input,.vf-field select{width:100%;border:1px solid #d7e2da;border-radius:10px;padding:11px 12px;font:inherit;background:#fff}
        .vf-foot{display:flex;gap:10px;justify-content:flex-end;padding:16px 20px;border-top:1px solid #e8f0eb;background:#fbfdfc}
        .vf-chip-row{display:flex;flex-wrap:wrap;gap:8px;margin:-4px 0 14px}
        .vf-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:#e9f9f1;color:#156b45;font-size:11px;font-weight:700}
        @media(max-width:560px){.vf-dialog{margin:20px auto;width:calc(100vw - 16px)}}
    </style>
    <form method="GET" id="venueFilterForm">
        <div class="vf-bar">
            <div class="vf-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama venue, kota, atau alamat...">
            </div>
            <button type="button" class="vf-icon-btn {{ $activeVenueFilters > 0 ? 'active' : '' }}" id="vfOpenFilter" aria-label="Buka filter">
                <i class="fa-solid fa-sliders"></i>
                @if($activeVenueFilters > 0)<span class="vf-count">{{ $activeVenueFilters }}</span>@endif
            </button>
            <button type="button" class="vf-icon-btn {{ $isGpsActive ? 'active' : '' }}" id="venueUseLocation" aria-label="Gunakan lokasi saya" title="{{ $isGpsActive ? 'Perbarui lokasi' : 'Gunakan lokasi saya' }}">
                <i class="fa-solid fa-location-crosshairs"></i>
            </button>
            <button class="u-btn" type="submit" style="padding:11px 16px"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
        </div>

        @if($activeVenueFilters > 0 || request('q') || $isGpsActive)
            <div class="vf-chip-row">
                @if(request('q'))<span class="vf-chip"><i class="fa-solid fa-magnifying-glass"></i> "{{ request('q') }}"</span>@endif
                @if(request('city'))<span class="vf-chip"><i class="fa-solid fa-city"></i> {{ request('city') }}</span>@endif
                @if(request('sport'))<span class="vf-chip"><i class="fa-solid fa-futbol"></i> {{ request('sport') }}</span>@endif
                @if(request('sort') && request('sort') !== 'newest')<span class="vf-chip"><i class="fa-solid fa-arrow-up-wide-short"></i> {{ request('sort') }}</span>@endif
                @if($isGpsActive)
                    <span class="vf-chip"><i class="fa-solid fa-location-crosshairs"></i> Terdekat dari lokasimu</span>
                    <a href="{{ route('user.venues', array_merge(request()->except(['clear_location']), ['clear_location' => 1])) }}" id="venueClearLocation" style="font-size:12px;color:#b23b3b;font-weight:700;text-decoration:none;align-self:center">Hapus lokasi</a>
                @endif
                <a href="{{ route('user.venues') }}" style="font-size:12px;color:#b23b3b;font-weight:700;text-decoration:none;align-self:center">Reset semua</a>
            </div>
        @endif

        <div class="vf-modal" id="vfModal" aria-hidden="true">
            <div class="vf-backdrop" data-vf-close></div>
            <div class="vf-dialog" role="dialog" aria-modal="true" aria-label="Filter venue">
                <div class="vf-head">
                    <h3><i class="fa-solid fa-sliders" style="color:#168653"></i> Filter & Urutkan Venue</h3>
                    <button type="button" class="vf-close" data-vf-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="vf-body">
                    <div class="vf-field">
                        <label>Kota</label>
                        <select name="city">
                            <option value="">Semua kota</option>
                            @foreach(($availableCities ?? collect()) as $city)
                                <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="vf-field">
                        <label>Cabang Olahraga</label>
                        <select name="sport">
                            <option value="">Semua cabang</option>
                            @foreach(($availableSports ?? collect()) as $sport)
                                <option value="{{ $sport }}" @selected(request('sport') === $sport)>{{ $sport }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="vf-field">
                        <label>Urutkan</label>
                        <select name="sort">
                            <option value="newest" @selected(($sort ?? 'newest') === 'newest')>Terbaru</option>
                            <option value="nearest" @selected(($sort ?? '') === 'nearest')>Terdekat {{ ($hasGps ?? false) ? '' : '(aktifkan GPS)' }}</option>
                            <option value="name_asc" @selected(($sort ?? '') === 'name_asc')>Nama A-Z</option>
                            <option value="courts_desc" @selected(($sort ?? '') === 'courts_desc')>Lapangan terbanyak</option>
                            <option value="price_asc" @selected(($sort ?? '') === 'price_asc')>Harga rata-rata termurah</option>
                        </select>
                    </div>
                </div>
                <div class="vf-foot">
                    <a href="{{ route('user.venues') }}" class="u-btn ghost" style="text-decoration:none">Reset</a>
                    <button type="submit" class="u-btn"><i class="fa-solid fa-check"></i> Terapkan</button>
                </div>
            </div>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('vfModal');
        const openBtn = document.getElementById('vfOpenFilter');
        function open() { modal?.classList.add('open'); modal?.setAttribute('aria-hidden','false'); document.body.style.overflow='hidden'; }
        function close() { modal?.classList.remove('open'); modal?.setAttribute('aria-hidden','true'); document.body.style.overflow=''; }
        openBtn?.addEventListener('click', open);
        modal?.querySelectorAll('[data-vf-close]').forEach(el => el.addEventListener('click', close));
        document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
    });
    </script>

    <style>
        .venue-cards-detailed{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
        @media(max-width:1100px){.venue-cards-detailed{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:640px){.venue-cards-detailed{grid-template-columns:1fr;gap:14px}}
    </style>
    <div class="u-cards venue-cards-detailed">
        @forelse($venues as $venue)
            @include('user.partials.venue-card', ['venue' => $venue, 'variant' => 'detailed', 'promoSummary' => ($promoSummaries ?? collect())->get($venue->id)])
        @empty
            <div class="venue-empty" style="grid-column:1/-1">
                <i class="fa-solid fa-store-slash"></i>
                <h3>{{ __('Belum Ada Venue Aktif') }}</h3>
                <p>{{ __('Saat ini belum ada venue yang tersedia. Silakan kunjungi kembali nanti.') }}</p>
            </div>
        @endforelse
    </div>

</div>

<form id="gpsSessionForm" method="GET" action="{{ route('user.venues') }}" style="display:none;">
    <input type="hidden" name="lat" id="gpsFormLat">
    <input type="hidden" name="lng" id="gpsFormLng">
    @if(request('q'))
        <input type="hidden" name="q" value="{{ request('q') }}">
    @endif
</form>

<script>
(function () {
    const isGpsActive = @json($isGpsActive);
    const skipKey = 'arena_geo_skip_venues';
    const btn = document.getElementById('venueUseLocation');
    const clearLink = document.getElementById('venueClearLocation');

    function setLoading(on) {
        if (!btn) return;
        btn.disabled = !!on;
        btn.innerHTML = on
            ? '<i class="fa-solid fa-spinner fa-spin"></i>'
            : '<i class="fa-solid fa-location-crosshairs"></i>';
    }

    function requestLocation(manual) {
        if (!navigator.geolocation) {
            if (manual) alert('Browser Anda tidak mendukung layanan geolokasi GPS.');
            return;
        }
        setLoading(true);
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                try { sessionStorage.removeItem(skipKey); } catch (e) {}
                document.getElementById('gpsFormLat').value = pos.coords.latitude;
                document.getElementById('gpsFormLng').value = pos.coords.longitude;
                document.getElementById('gpsSessionForm').submit();
            },
            function () {
                try { sessionStorage.setItem(skipKey, '1'); } catch (e) {}
                setLoading(false);
                if (manual) alert('Izin lokasi tidak tersedia. Aktifkan izin lokasi di browser lalu coba lagi.');
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 }
        );
    }

    btn?.addEventListener('click', function () { requestLocation(true); });
    clearLink?.addEventListener('click', function () { try { sessionStorage.setItem(skipKey, '1'); } catch (e) {} });

    document.addEventListener('DOMContentLoaded', function () {
        let skipped = false;
        try { skipped = sessionStorage.getItem(skipKey) === '1'; } catch (e) {}
        if (isGpsActive || skipped) return;
        requestLocation(false);
    });
})();
</script>

@endsection
