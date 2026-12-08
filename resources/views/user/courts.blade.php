@extends('layouts.user')

@section('content')

<div class="u-section-head">
    <div>
        <h2>{{ __('Cari lapangan') }}</h2>
        <p>{{ __('Temukan lapangan futsal atau badminton yang cocok untukmu. Filter harga, tanggal, dan jam sesuai kebutuhan.') }}</p>
    </div>
</div>

@php
    $activeFilterCount = collect([
        request('jenis'), request('venue'), request('lokasi'), request('min_price'), request('max_price'), request('date'), request('start_time'), request('status'),
    ])->filter(fn ($v) => filled($v))->count();
    $hasActiveFilters = $activeFilterCount > 0 || request('q');
@endphp

<style>
.courts-grid.u-cards{display:grid;grid-template-columns:repeat(1,minmax(0,1fr));gap:18px}
@media(min-width:640px){.courts-grid.u-cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(min-width:1024px){.courts-grid.u-cards{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(min-width:1400px){.courts-grid.u-cards{grid-template-columns:repeat(4,minmax(0,1fr))}}
.cf-bar{display:flex;gap:10px;align-items:center;margin-bottom:14px;flex-wrap:wrap}
.cf-search{flex:1 1 280px;display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #dcece1;border-radius:14px;padding:10px 14px;box-shadow:0 6px 18px rgba(13,81,55,.04)}
.cf-search i{color:#168653}
.cf-search input{border:0;outline:0;width:100%;font:inherit;background:transparent;color:#1b3d2d}
.cf-icon-btn{position:relative;display:inline-flex;align-items:center;justify-content:center;width:46px;height:46px;border-radius:12px;border:1px solid #dcece1;background:#fff;color:#2f5740;cursor:pointer;box-shadow:0 6px 18px rgba(13,81,55,.04)}
.cf-icon-btn:hover,.cf-icon-btn.active{border-color:#168653;color:#168653}
.cf-icon-btn .cf-count{position:absolute;top:-6px;right:-6px;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:#ef4444;color:#fff;font-size:10px;font-weight:800;display:grid;place-items:center}
.cf-chip-row{display:flex;flex-wrap:wrap;gap:8px;margin:-2px 0 14px}
.cf-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:#e9f9f1;color:#156b45;font-size:11px;font-weight:700}
.cf-modal{display:none;position:fixed;inset:0;z-index:12000}
.cf-modal.open{display:block}
.cf-backdrop{position:absolute;inset:0;background:rgba(15,23,42,.45);backdrop-filter:blur(2px)}
.cf-dialog{position:relative;width:min(680px,calc(100vw - 24px));margin:40px auto;background:#fff;border-radius:20px;box-shadow:0 24px 60px rgba(0,0,0,.18);overflow:hidden;max-height:calc(100vh - 80px);display:flex;flex-direction:column}
.cf-head{display:flex;align-items:center;justify-content:space-between;padding:18px 20px;border-bottom:1px solid #e8f0eb}
.cf-head h3{margin:0;font-size:18px;color:#143e26}
.cf-close{width:36px;height:36px;border-radius:10px;border:1px solid #dce5df;background:#fff;cursor:pointer;color:#4b5f54}
.cf-body{padding:20px;overflow:auto;display:grid;gap:16px}
.cf-section{border:1px solid #e8f0eb;border-radius:14px;padding:14px}
.cf-section h4{margin:0 0 12px;font-size:13px;color:#143e26;display:flex;align-items:center;gap:8px}
.cf-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.cf-field label{display:block;font-size:12px;font-weight:700;color:#4a6055;margin-bottom:6px}
.cf-field input,.cf-field select{width:100%;border:1px solid #d7e2da;border-radius:10px;padding:11px 12px;font:inherit;background:#fff}
.cf-foot{display:flex;gap:10px;justify-content:flex-end;padding:16px 20px;border-top:1px solid #e8f0eb;background:#fbfdfc}
@media(max-width:640px){.cf-grid{grid-template-columns:1fr}.cf-dialog{margin:16px auto;width:calc(100vw - 16px);max-height:calc(100vh - 32px)}}
</style>

<form method="GET" id="courtFilterForm">
    <div class="cf-bar">
        <div class="cf-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama lapangan, venue, atau lokasi...') }}">
        </div>

        <button type="button" class="cf-icon-btn {{ $activeFilterCount > 0 ? 'active' : '' }}" id="cfOpenFilter" aria-label="Buka filter">
            <i class="fa-solid fa-sliders"></i>
            @if($activeFilterCount > 0)<span class="cf-count">{{ $activeFilterCount }}</span>@endif
        </button>

        <button class="u-btn" type="submit" style="padding:11px 16px">
            <i class="fa-solid fa-magnifying-glass"></i> Cari
        </button>
    </div>

    @if($hasActiveFilters)
        <div class="cf-chip-row">
            @if(request('q')) <span class="cf-chip"><i class="fa-solid fa-magnifying-glass"></i> "{{ request('q') }}"</span> @endif
            @if(request('venue')) <span class="cf-chip"><i class="fa-solid fa-building"></i> {{ request('venue') }}</span> @endif
            @if(request('lokasi')) <span class="cf-chip"><i class="fa-solid fa-location-dot"></i> {{ request('lokasi') }}</span> @endif
            @if(request('jenis')) <span class="cf-chip">{{ request('jenis') }}</span> @endif
            @if(request('status')) <span class="cf-chip">Status: {{ ucfirst(request('status')) }}</span> @endif
            @if(request('min_price') || request('max_price')) <span class="cf-chip">Harga: Rp {{ number_format((int) request('min_price', 0),0,',','.') }} - {{ request('max_price') ? 'Rp '.number_format((int) request('max_price'),0,',','.') : 'Maks' }}</span> @endif
            @if(request('date')) <span class="cf-chip"><i class="fa-regular fa-calendar"></i> {{ request('date') }}</span> @endif
            @if(request('start_time')) <span class="cf-chip"><i class="fa-regular fa-clock"></i> {{ request('start_time') }} ({{ request('duration', 1) }} jam)</span> @endif
            @if(request('sort') && request('sort') !== 'newest') <span class="cf-chip"><i class="fa-solid fa-arrow-up-wide-short"></i> {{ str_replace('_',' ', request('sort')) }}</span> @endif
            <a href="{{ route('user.courts') }}" style="font-size:12px;color:#b23b3b;font-weight:700;text-decoration:none;align-self:center">Reset semua</a>
        </div>
    @endif

    <div class="cf-modal" id="cfModal" aria-hidden="true">
        <div class="cf-backdrop" data-cf-close></div>
        <div class="cf-dialog" role="dialog" aria-modal="true" aria-label="Filter lapangan">
            <div class="cf-head">
                <h3><i class="fa-solid fa-sliders" style="color:#168653"></i> Filter & Urutkan Lapangan</h3>
                <button type="button" class="cf-close" data-cf-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="cf-body">
                <div class="cf-section">
                    <h4><i class="fa-solid fa-filter" style="color:#168653"></i> Filter</h4>
                    <div class="cf-grid">
                        <div class="cf-field">
                            <label>Venue</label>
                            <select name="venue">
                                <option value="">{{ __('Semua venue') }}</option>
                                @foreach(($venueOptions ?? collect()) as $venueName)
                                    <option value="{{ $venueName }}" @selected(request('venue') === $venueName)>{{ $venueName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="cf-field">
                            <label>Lokasi</label>
                            <select name="lokasi">
                                <option value="">{{ __('Semua lokasi') }}</option>
                                @foreach(($locationOptions ?? collect()) as $loc)
                                    <option value="{{ $loc }}" @selected(request('lokasi') === $loc)>{{ $loc }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="cf-field">
                            <label>Olahraga</label>
                            <select name="jenis">
                                <option value="">{{ __('Semua olahraga') }}</option>
                                <option value="Futsal" @selected(request('jenis') === 'Futsal')>Futsal</option>
                                <option value="Badminton" @selected(request('jenis') === 'Badminton')>Badminton</option>
                            </select>
                        </div>
                        <div class="cf-field">
                            <label>Status</label>
                            <select name="status">
                                <option value="">{{ __('Semua status') }}</option>
                                <option value="tersedia" @selected(request('status') === 'tersedia')>Tersedia</option>
                                <option value="penuh" @selected(request('status') === 'penuh')>Penuh</option>
                            </select>
                        </div>
                        <div class="cf-field">
                            <label>Urutkan</label>
                            <select name="sort">
                                <option value="newest" @selected(($sort ?? 'newest') === 'newest')>Terbaru</option>
                                <option value="name_asc" @selected(($sort ?? '') === 'name_asc')>Nama A-Z</option>
                                <option value="name_desc" @selected(($sort ?? '') === 'name_desc')>Nama Z-A</option>
                                <option value="price_asc" @selected(($sort ?? '') === 'price_asc')>Harga terendah</option>
                                <option value="price_desc" @selected(($sort ?? '') === 'price_desc')>Harga tertinggi</option>
                                <option value="rating" @selected(($sort ?? '') === 'rating')>Rating tertinggi</option>
                                <option value="popular" @selected(($sort ?? '') === 'popular')>Paling populer</option>
                                <option value="nearest" @selected(($sort ?? '') === 'nearest')>Terdekat</option>
                            </select>
                        </div>
                        <div class="cf-field">
                            <label>Harga minimum (per jam)</label>
                            <input type="number" name="min_price" min="0" value="{{ request('min_price') }}" placeholder="Rp 0">
                        </div>
                        <div class="cf-field">
                            <label>Harga maksimum (per jam)</label>
                            <input type="number" name="max_price" min="0" value="{{ request('max_price') }}" placeholder="Rp 500000">
                        </div>
                        <div class="cf-field">
                            <label>Tanggal main (opsional)</label>
                            <input type="date" name="date" min="{{ now()->toDateString() }}" value="{{ request('date') }}">
                        </div>
                        <div class="cf-field">
                            <label>Jam mulai (opsional)</label>
                            <input type="time" name="start_time" value="{{ request('start_time') }}">
                        </div>
                        <div class="cf-field">
                            <label>Durasi</label>
                            <select name="duration">
                                @for($h = 1; $h <= 6; $h++)
                                    <option value="{{ $h }}" @selected((int) request('duration', 1) === $h)>{{ $h }} jam</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="cf-foot">
                <a href="{{ route('user.courts') }}" class="u-btn ghost" style="text-decoration:none">Reset</a>
                <button type="submit" class="u-btn"><i class="fa-solid fa-check"></i> Terapkan</button>
            </div>
        </div>
    </div>
</form>

@if($date || $startTime || request('min_price') || request('max_price'))
    <div class="u-panel" style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between">
        <div style="font-size:13px;color:#4a6055">
            <i class="fa-solid fa-filter" style="color:#12834e"></i>
            Menampilkan {{ $courts->count() }} lapangan
            @if($date) · {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('d M Y') }} @endif
            @if($startTime) · mulai {{ $startTime }} ({{ $duration }} jam) @endif
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="u-btn" id="use-location-btn" style="background:#eef4ef;color:#2f5740;font-size:12px">
                <i class="fa-solid fa-location-crosshairs"></i> Gunakan lokasi saya
            </button>
            @if(session('user_lat') && session('user_lng'))
                <a href="{{ route('user.courts', array_merge(request()->query(), ['clear_location' => 1])) }}" class="u-btn" style="background:#fff;color:#b23b3b;font-size:12px;border:1px solid #f1c7c7;text-decoration:none">
                    Hapus lokasi
                </a>
            @endif
        </div>
    </div>
@endif

<div class="u-cards courts-grid">
    @forelse($courts as $court)
        @php
            $courtPhotos = $court->gallery_urls;
            $rating = $court->avg_rating ?? $court->reviews_avg_rating;
            $reviewsCount = (int) ($court->reviews_count ?? 0);
            $isAvailable = (bool) ($court->is_available ?? $court->is_bookable);
            $availability = $court->availability_status ?? ($isAvailable ? 'Tersedia' : 'Penuh');
            $price = (int) ($court->effective_price ?? $court->min_price ?? $court->harga ?? 0);
            $isSlotSearch = !empty($date) && !empty($startTime);
            $hasRealRating = $reviewsCount > 0 && $rating !== null;
        @endphp

        <article class="u-card">
            <div class="u-card-img u-court-gallery" data-user-slider>
                <div class="u-gallery-track">
                    @forelse($courtPhotos as $photo)
                        <img
                            class="u-gallery-slide {{ $loop->first ? 'active' : '' }}"
                            src="{{ $photo }}"
                            alt="{{ $court->nama }} foto {{ $loop->iteration }}"
                            loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                        >
                    @empty
                        <div class="u-gallery-empty" style="display:grid;place-items:center;min-height:220px;background:linear-gradient(135deg,#e8f7ef,#f4faf7);color:#6a8a7a">
                            <div style="text-align:center">
                                <i class="fa-solid fa-image" style="font-size:34px;display:block;margin-bottom:8px"></i>
                                <span style="font-size:12px;font-weight:700">Foto belum tersedia</span>
                            </div>
                        </div>
                    @endforelse
                </div>

                @if(count($courtPhotos) > 1)
                    <button type="button" class="u-gallery-arrow prev" data-user-prev aria-label="Foto sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="u-gallery-arrow next" data-user-next aria-label="Foto berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
                    <span class="u-gallery-count"><span data-user-current>1</span> / {{ count($courtPhotos) }}</span>
                @endif

                <span class="u-tag" style="position:absolute;top:10px;left:10px;background:{{ $isAvailable ? '#ecfdf3' : '#fff1f2' }};color:{{ $isAvailable ? '#087747' : '#be123c' }};font-weight:800;font-size:11px;z-index:2;border:1px solid {{ $isAvailable ? '#bde7cf' : '#fecdd3' }}">
                    <i class="fa-solid {{ $isAvailable ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i> {{ $availability }}
                </span>
            </div>

            <div class="u-card-body">
                <div class="u-row" style="gap:6px;align-items:flex-start">
                    <span class="u-tag">{{ $court->jenis }}</span>
                    @if($court->area_type)
                        <span class="u-tag" style="background:#f2f8f4;color:#29523a">{{ $court->area_type }}</span>
                    @endif
                    <span class="u-meta" style="margin-left:auto;white-space:nowrap">
                        <i class="fa-solid fa-star" style="color:#efa927"></i>
                        @if($hasRealRating)
                            {{ number_format((float) $rating, 1) }}
                            <span style="color:#7a8a82">({{ $reviewsCount }} ulasan)</span>
                        @else
                            <span style="color:#7a8a82">Belum ada ulasan</span>
                        @endif
                    </span>
                </div>

                <h3 style="margin-top:12px;margin-bottom:2px">{{ $court->nama }}</h3>

                <div class="u-meta" style="margin-top:8px">
                    <i class="fa-solid fa-building"></i>
                    <span>
                        @if($court->venue)
                            <a href="{{ route('user.venues.show', $court->venue) }}" style="color:#16a36b;font-weight:700;text-decoration:none;">
                                {{ $court->venue->name }}
                            </a>
                        @else
                            <span style="color:#94a3b8">{{ __('Belum terhubung dengan venue') }}</span>
                        @endif
                    </span>
                </div>

                <div class="u-meta" style="margin-top:7px">
                    <i class="fa-solid fa-location-dot"></i>
                    {{ \Illuminate\Support\Str::limit($court->display_location ?: ($court->venue?->city ?: 'Lokasi belum diisi'), 55) }}
                    @if(isset($court->distance_km) && $court->distance_km !== null)
                        <span class="u-tag" style="margin-left:5px">{{ number_format($court->distance_km, 1) }} km</span>
                    @endif
                </div>

                <div class="u-meta" style="margin-top:7px;align-items:flex-start">
                    <i class="fa-solid fa-list-check" style="margin-top:2px"></i>
                    <span>{{ !empty($court->court_facilities_list) ? \Illuminate\Support\Str::limit(implode(', ', array_slice($court->court_facilities_list, 0, 4)), 70) : 'Fasilitas belum diisi' }}</span>
                </div>

                @if($isSlotSearch)
                    <div class="u-meta" style="margin-top:7px;color:{{ $isAvailable ? '#0f766e' : '#b42318' }}">
                        <i class="fa-regular fa-calendar-check"></i>
                        <span>{{ $isAvailable ? 'Tersedia untuk jadwal dipilih' : ($court->availability_reason ?: 'Tidak tersedia untuk jadwal dipilih') }}</span>
                    </div>
                @endif

                <div style="margin-top:14px;padding-top:12px;border-top:1px solid #edf2ef;display:flex;align-items:flex-end;justify-content:space-between;gap:10px;flex-wrap:wrap">
                    <div>
                        <div class="u-meta" style="font-size:11px;margin-bottom:2px">Mulai dari</div>
                        <div class="u-price" style="margin-top:0">
                            Rp {{ number_format((int) $price, 0, ',', '.') }}
                            <span class="u-meta">/ jam</span>
                        </div>
                        @if($isSlotSearch)
                            <div class="u-meta" style="font-size:11px;margin-top:4px">Estimasi {{ $duration }} jam: Rp {{ number_format((int) $price, 0, ',', '.') }}</div>
                        @endif
                    </div>
                </div>

                @if($isAvailable)
                    <a class="u-btn" style="display:block;text-align:center;text-decoration:none;margin-top:14px;" href="{{ route('courts.detail', $court) }}">
                        {{ __('Lihat Detail') }}
                    </a>
                @else
                    <div style="display:grid;gap:8px;margin-top:14px">
                        <span class="u-btn" style="display:block;text-align:center;text-decoration:none;background:#e7ece9;color:#6b7b71;cursor:default">
                            {{ __('Penuh / Tidak Tersedia') }}
                        </span>
                        <a class="u-btn ghost" style="display:block;text-align:center;text-decoration:none;" href="{{ route('courts.detail', $court) }}">
                            {{ __('Lihat Detail') }}
                        </a>
                    </div>
                @endif
            </div>
        </article>
    @empty
        <div class="u-panel u-empty">
            <i class="fa-solid fa-magnifying-glass"></i>
            <strong>{{ __('Lapangan tidak ditemukan') }}</strong>
            {{ __('Coba ubah kata kunci, harga, tanggal, jam, atau jenis olahraga.') }}
        </div>
    @endforelse
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('cfModal');
    const openBtn = document.getElementById('cfOpenFilter');
    function openModal(){ modal?.classList.add('open'); modal?.setAttribute('aria-hidden','false'); document.body.style.overflow='hidden'; }
    function closeModal(){ modal?.classList.remove('open'); modal?.setAttribute('aria-hidden','true'); document.body.style.overflow=''; }
    openBtn?.addEventListener('click', openModal);
    modal?.querySelectorAll('[data-cf-close]').forEach(el => el.addEventListener('click', closeModal));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

    const btn = document.getElementById('use-location-btn');
    if (btn) {
        btn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Browser tidak mendukung deteksi lokasi.');
                return;
            }
            btn.disabled = true;
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mendeteksi...';
            navigator.geolocation.getCurrentPosition(function (position) {
                const url = new URL(window.location.href);
                url.searchParams.set('lat', position.coords.latitude.toFixed(6));
                url.searchParams.set('lng', position.coords.longitude.toFixed(6));
                window.location.href = url.toString();
            }, function () {
                btn.disabled = false;
                btn.innerHTML = original;
                alert('Gagal mendeteksi lokasi. Pastikan izin lokasi diaktifkan.');
            }, { enableHighAccuracy: true, timeout: 10000 });
        });
    }
});
</script>
@endsection
