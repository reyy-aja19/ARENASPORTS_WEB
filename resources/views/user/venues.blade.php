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

    <form class="u-search" method="GET" style="margin-bottom:26px;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama venue, pengelola, kota, atau alamat...') }}">
        @if(request()->filled('q'))
            <a href="{{ route('user.venues') }}" class="u-btn ghost" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                <i class="fa-solid fa-xmark"></i> {{ __('Hapus Filter') }}
            </a>
        @endif
        <button class="u-btn" type="submit">
            <i class="fa-solid fa-magnifying-glass"></i> {{ __('Cari') }}
        </button>
    </form>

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
