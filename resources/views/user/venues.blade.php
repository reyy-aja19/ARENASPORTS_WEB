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

    <section class="venue-hero">
        <div class="venue-hero-content">
            <h1>{!! __('Temukan <span>Venue</span>') !!}</h1>
            <p>{{ __('Temukan tempat olahraga favoritmu, pilih venue terbaik, dan lihat berbagai lapangan yang tersedia di dalamnya.') }}</p>
        </div>
    </section>

    <div class="venue-section-heading">
        <div>
            <h2><i class="fa-solid fa-location-dot" style="color:#168653"></i> {{ __('Venue Pilihan') }}</h2>
            <p>{{ __('Pilih venue olahraga favoritmu, lalu lihat dan pesan lapangan yang tersedia di dalamnya.') }}</p>
        </div>
        <span class="venue-count"><i class="fa-solid fa-store"></i> {{ $venues->count() }} {{ __('Venue tersedia') }}</span>
    </div>

    @php $isGpsActive = session()->has('user_lat') && session()->has('user_lng'); @endphp
    <div class="u-location-bar" style="margin-bottom:20px;">
        <span style="display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-location-crosshairs" style="color:#168653; font-size:16px;"></i>
            @if($isGpsActive)
                <strong>{{ __('Lokasi GPS aktif!') }}</strong> {{ __('Menampilkan venue terurut dari yang terdekat dengan lokasimu.') }}
            @else
                {{ __('Aktifkan GPS untuk menemukan venue olahraga yang paling dekat dengan posisimu.') }}
            @endif
        </span>
        <div style="display:flex; gap:8px; align-items:center;">
            @if($isGpsActive)
                <a href="{{ route('user.venues', array_merge(request()->except(['clear_location']), ['clear_location' => 1])) }}" class="u-btn ghost" style="padding:8px 12px; font-size:11px; text-decoration:none;">
                    <i class="fa-solid fa-rotate-left"></i> {{ __('Reset Jarak') }}
                </a>
            @endif
            <button class="u-btn ghost" type="button" id="venueNearbyButton" style="white-space:nowrap;">
                <i class="fa-solid fa-location-dot"></i>
                {{ $isGpsActive ? __('Perbarui Lokasi GPS') : __('Cari Venue Terdekat') }}
            </button>
        </div>
    </div>

    @php
        $activeVenueFilters = collect([request('city'), request('sport'), request('sort') && request('sort') !== 'newest' ? request('sort') : null])->filter(fn($v)=>filled($v))->count();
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
            <button class="u-btn" type="submit" style="padding:11px 16px"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
        </div>

        @if($activeVenueFilters > 0 || request('q'))
            <div class="vf-chip-row">
                @if(request('q'))<span class="vf-chip"><i class="fa-solid fa-magnifying-glass"></i> "{{ request('q') }}"</span>@endif
                @if(request('city'))<span class="vf-chip"><i class="fa-solid fa-city"></i> {{ request('city') }}</span>@endif
                @if(request('sport'))<span class="vf-chip"><i class="fa-solid fa-futbol"></i> {{ request('sport') }}</span>@endif
                @if(request('sort') && request('sort') !== 'newest')<span class="vf-chip"><i class="fa-solid fa-arrow-up-wide-short"></i> {{ request('sort') }}</span>@endif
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

    <div class="u-cards">
        @forelse($venues as $venue)
            @php
                $sports = $venue->sports ?? [];
                if (!is_array($sports)) { $sports = []; }
                $venuePhotoUrl = $venue->photo_url;
            @endphp

            <article class="u-card">
                <div class="u-card-img">
                    @if($venuePhotoUrl)
                        <img
                            src="{{ $venuePhotoUrl }}"
                            data-fallback-src="{{ $venue->fallback_photo_url }}"
                            alt="Foto {{ $venue->name }}"
                            loading="lazy"
                            decoding="async"
                            onerror="if(!this.dataset.fallbackTried && this.dataset.fallbackSrc && this.getAttribute('src') !== this.dataset.fallbackSrc){this.dataset.fallbackTried='1';this.src=this.dataset.fallbackSrc;}else{this.onerror=null;const placeholder=document.createElement('div');placeholder.className='u-gallery-empty';placeholder.innerHTML='<i class=&quot;fa-solid fa-store&quot;></i>';this.replaceWith(placeholder);}"
                        >
                    @else
                        <div class="u-gallery-empty"><i class="fa-solid fa-store"></i></div>
                    @endif
                    <span class="u-tag" style="position:absolute;top:10px;left:10px;background:#ffffffee;color:#087747;font-weight:800;font-size:11px;z-index:2">
                        <i class="fa-solid fa-check-circle"></i> {{ __('Venue ArenaSports') }}
                    </span>
                </div>

                <div class="u-card-body">
                    <div class="u-row" style="flex-wrap:wrap;gap:6px">
                        <span class="u-tag">{{ $venue->lapangans_count ?? 0 }} {{ __('Lapangan') }}</span>
                        @if(isset($venue->distance_km) && $venue->distance_km !== null)
                            <span class="u-tag" style="background:#e8f7ec;color:#146c43;border:1px solid #c3e6cb">
                                <i class="fa-solid fa-route"></i> {{ number_format($venue->distance_km, 1) }} km
                            </span>
                        @endif
                    </div>

                    <h3 style="margin-top:12px">{{ $venue->name ?: $venue->company_name }}</h3>

                    @if($venue->company_name && $venue->name !== $venue->company_name)
                        <div class="u-meta" style="margin-top:4px">
                            <i class="fa-solid fa-building"></i> {{ $venue->company_name }}
                        </div>
                    @endif

                    <div class="u-meta" style="margin-top:8px">
                        <i class="fa-solid fa-location-dot"></i>
                        {{ $venue->address ?: __('Alamat belum tersedia') }}
                    </div>

                    @if(count($sports))
                        <div class="venue-sports">
                            @foreach($sports as $sport)
                                <span class="venue-sport-tag"><i class="fa-solid fa-medal"></i> {{ $sport }}</span>
                            @endforeach
                        </div>
                    @else
                        <div class="u-meta" style="margin-top:10px"><i class="fa-solid fa-info-circle"></i> {{ __('Informasi olahraga belum tersedia.') }}</div>
                    @endif

                    <div class="venue-court-count">
                        <i class="fa-solid fa-layer-group"></i>
                        <span>{{ $venue->lapangans_count ?? 0 }} {{ __('Lapangan di venue ini') }}</span>
                    </div>

                    <a class="u-btn" style="display:block;text-align:center;text-decoration:none;margin-top:14px;" href="{{ route('user.venues.show', $venue) }}">
                        {{ __('Lihat Venue') }} <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </article>
        @empty
            <div class="venue-empty">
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
document.getElementById('venueNearbyButton')?.addEventListener('click', function () {
    const button = this;
    const originalText = button.innerHTML;
    button.disabled = true;
    button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mendeteksi koordinat GPS…';
    if (!navigator.geolocation) {
        alert('Browser Anda tidak mendukung layanan geolokasi GPS.');
        button.disabled = false;
        button.innerHTML = originalText;
        return;
    }
    navigator.geolocation.getCurrentPosition(
        function (pos) {
            document.getElementById('gpsFormLat').value = pos.coords.latitude;
            document.getElementById('gpsFormLng').value = pos.coords.longitude;
            document.getElementById('gpsSessionForm').submit();
        },
        function (err) {
            let msg = 'Izin lokasi tidak tersedia. Silakan izinkan akses lokasi pada browser Anda.';
            if (err.code === err.PERMISSION_DENIED) msg = 'Akses lokasi ditolak. Buka izin lokasi di pengaturan browser untuk mencari venue terdekat.';
            else if (err.code === err.POSITION_UNAVAILABLE) msg = 'Sinyal GPS / posisi saat ini tidak terdeteksi. Silakan coba kembali.';
            else if (err.code === err.TIMEOUT) msg = 'Waktu pencarian lokasi habis. Silakan coba kembali.';
            alert(msg);
            button.disabled = false;
            button.innerHTML = originalText;
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 }
    );
});
</script>

@endsection
