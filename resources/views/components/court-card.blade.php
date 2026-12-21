@props([
    'court',
    'showVenue' => false,
    'showAddress' => false,
    'status' => null,
    'statusTone' => 'available',
    'price' => null,
    'isSlotSearch' => false,
    'duration' => 1,
    'availabilityReason' => null,
    'distanceKm' => null,
])

@php
    $photos = $court->gallery_urls ?? [];
    $rating = $court->avg_rating ?? $court->reviews_avg_rating ?? null;
    $reviewsCount = (int) ($court->reviews_count ?? 0);
    $hasRealRating = $reviewsCount > 0 && $rating !== null;

    $operationalStatus = (string) ($court->operational_status ?? 'Beroperasi');
    $isMaintenance = in_array(strtolower($operationalStatus), ['perbaikan', 'maintenance', 'perawatan'], true);
    $isBookableCourt = (bool) ($court->is_bookable ?? true) && ! $isMaintenance;

    $isAvailable = (bool) ($court->is_available ?? $court->is_bookable ?? false);
    $statusText = $status
        ?: ($court->availability_status
        ?: ($operationalStatus ?: ($isAvailable ? 'Tersedia' : 'Tidak Tersedia')));

    if ($isMaintenance) {
        $statusText = match (strtolower($operationalStatus)) {
            'perawatan' => 'Perawatan',
            'perbaikan' => 'Perbaikan',
            default => (trim($operationalStatus) !== '' ? $operationalStatus : 'Perbaikan'),
        };
    }

    $priceValue = $price !== null
        ? (int) $price
        : (int) ($court->effective_price ?? $court->min_price ?? $court->harga ?? 0);

    $facilities = is_array($court->court_facilities_list ?? null) ? $court->court_facilities_list : [];
    $venue = $court->venue ?? null;
    $address = $court->display_location
        ?: trim(implode(', ', array_filter([$venue->city ?? null, $venue->province ?? null])));
    $distance = $distanceKm ?? ($court->distance_km ?? null);
    $detailUrl = route('courts.detail', $court);

    $tones = ['available', 'unavailable', 'warning', 'info'];
    $tone = in_array($statusTone, $tones, true) ? $statusTone : 'available';
    if ($isMaintenance) {
        $tone = 'warning';
    }
@endphp

@once
<style>
    .court-card-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:20px}
    .court-card{display:flex;flex-direction:column;min-width:0;overflow:hidden;background:#fff;border:1px solid #e3ece6;border-radius:16px;box-shadow:0 4px 16px rgba(20,50,35,.07);transition:transform .22s ease,box-shadow .22s ease}
    .court-card:hover{transform:translateY(-3px);box-shadow:0 9px 24px rgba(20,50,35,.10)}
    .court-card__media{position:relative;width:100%;height:185px;overflow:hidden;background:linear-gradient(135deg,#eaf6ee,#cfe6d7)}
    .court-card__media .u-gallery-track{position:absolute;inset:0;width:100%;height:100%;overflow:hidden}
    .court-card__media .u-gallery-slide{display:none;width:100%;min-width:100%;height:100%;object-fit:cover;position:absolute;inset:0;transition:transform .35s ease}
    .court-card__media .u-gallery-slide.active{display:block}
    .court-card:hover .court-card__media .u-gallery-slide.active{transform:scale(1.03)}
     .court-card__media .u-gallery-arrow{position:absolute;top:50%;transform:translateY(-50%);z-index:20;width:32px;height:32px;border:1px solid rgba(20,50,35,.08);border-radius:50%;background:rgba(255,255,255,.92);color:#166534;box-shadow:0 2px 8px rgba(20,50,35,.10);cursor:pointer;display:grid;place-items:center;font-size:12px;transition:background .18s ease,color .18s ease,box-shadow .18s ease,transform .18s ease}
    .court-card__media .u-gallery-arrow:hover{background:#fff;color:#0f7a45;box-shadow:0 4px 12px rgba(20,50,35,.14)}
    .court-card__media .u-gallery-arrow.prev{left:10px}
    .court-card__media .u-gallery-arrow.next{right:10px}
     .court-card__media .u-gallery-count{position:absolute;right:10px;bottom:10px;top:auto;left:auto;height:auto;z-index:20;padding:5px 9px;border-radius:20px;background:rgba(255,255,255,.92);border:1px solid rgba(20,50,35,.08);color:#14532d;font-size:11px;font-weight:800;line-height:1.2;white-space:nowrap;pointer-events:none;box-shadow:0 2px 8px rgba(20,50,35,.08)}
    .court-card__empty{display:grid;place-items:center;width:100%;height:100%;color:#5f9578;text-align:center;font-size:12px;font-weight:700}
    .court-card__empty i{display:block;margin-bottom:8px;font-size:32px}
    .court-card__status{position:absolute;top:12px;left:12px;z-index:20;display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border-radius:9px;font-size:10px;font-weight:800;letter-spacing:.01em;box-shadow:0 2px 8px rgba(20,50,35,.07)}
    .court-card__status.available{background:rgba(233,255,240,.96);color:#15803d}
    .court-card__status.unavailable{background:rgba(255,241,242,.97);color:#be123c}
    .court-card__status.warning{background:rgba(255,244,219,.97);color:#9a5b07}
    .court-card__status.info{background:rgba(236,245,255,.97);color:#1d4ed8}
    .court-card__body{display:flex;flex:1;flex-direction:column;gap:10px;padding:16px}
    .court-card__top{display:flex;align-items:center;gap:8px;flex-wrap:wrap;min-width:0}
    .court-card__sport{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:7px;background:#eff7f2;color:#356d4b;font-size:10px;font-weight:800;white-space:nowrap}
    .court-card__rating{display:inline-flex;align-items:center;gap:6px;margin-left:auto;color:#6f7e74;font-size:11px;white-space:nowrap}
    .court-card__rating .fa-star{color:#f0a927}
    .court-card__rating small{color:#8a988f;font-size:10px}
    .court-card__title{margin:0;color:#173b2b;font-size:17px;font-weight:850;letter-spacing:-.02em;line-height:1.3;overflow-wrap:anywhere;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .court-card__meta{display:flex;align-items:flex-start;gap:8px;margin:0;color:#7a8881;font-size:11px;line-height:1.6;min-width:0}
    .court-card__meta i{width:13px;margin-top:2px;color:#169056;flex:0 0 13px}
    .court-card__meta span{min-width:0;overflow-wrap:anywhere}
    .court-card__meta a{color:#16a36b;font-weight:700}
    .court-card__meta a:hover{text-decoration:underline}
    .court-card__distance{display:inline-flex;align-items:center;margin-left:4px;padding:3px 7px;border-radius:20px;background:#eff7f2;color:#2f6b49;font-size:10px;font-weight:800;white-space:nowrap}
    .court-card__facilities{display:flex;flex-wrap:wrap;gap:5px}
    .court-card__facility{padding:4px 8px;border-radius:6px;background:#f4f9f6;border:1px solid #e7f0ea;color:#557065;font-size:10px;font-weight:650}
    .court-card__facilities-empty{color:#95a29a;font-size:11px}
    .court-card__note{padding:8px 10px;border-radius:9px;background:#fff9ec;border:1px solid #f1e0bc;color:#7f5a1a;font-size:11px;line-height:1.5}
    .court-card__footer{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:auto;padding-top:12px;border-top:1px solid #edf2ee}
    .court-card__price{min-width:0}
    .court-card__price small{display:block;margin-bottom:3px;color:#88958d;font-size:10px;font-weight:700;letter-spacing:.02em}
    .court-card__price strong{color:#15803d;font-size:18px;font-weight:900;letter-spacing:-.02em;overflow-wrap:anywhere}
    .court-card__price strong span{color:#88958d;font-size:10px;font-weight:650;letter-spacing:0}
    .court-card__estimate{display:block;margin-top:4px;color:#8a988f;font-size:10px}
    .court-card__btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:0 15px;border-radius:10px;background:#15803d;color:#fff !important;font-size:11px;font-weight:800;white-space:nowrap;text-decoration:none;transition:background .18s ease,transform .18s ease}
    .court-card__btn:hover{background:#166534;color:#fff;transform:translateY(-1px)}
    .court-card__btn i{font-size:10px}
    @media(max-width:520px){
        .court-card__media{height:170px}
        .court-card__footer{align-items:stretch}
        .court-card__btn{width:100%}
    }
    @media(max-width:640px){
        .court-card-grid{grid-template-columns:1fr}
    }
</style>
@endonce

<article class="court-card">
    <div class="court-card__media">
        @if(count($photos))
            <div class="u-gallery-track" data-user-slider>
                @foreach($photos as $photo)
                    <img
                        class="u-gallery-slide {{ $loop->first ? 'active' : '' }}"
                        src="{{ $photo }}"
                        alt="{{ $court->nama }} foto {{ $loop->iteration }}"
                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                        onerror="this.style.display='none'"
                    >
                @endforeach

                @if(count($photos) > 1)
                    <button type="button" class="u-gallery-arrow prev" data-user-prev aria-label="Foto sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="u-gallery-arrow next" data-user-next aria-label="Foto berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
                    <span class="u-gallery-count"><span data-user-current>1</span> / {{ count($photos) }}</span>
                @endif
            </div>
        @else
            <div class="court-card__empty">
                <div>
                    <i class="fa-solid fa-image" aria-hidden="true"></i>
                    Foto belum tersedia
                </div>
            </div>
        @endif

        <span class="court-card__status {{ $tone }}">
            <i class="fa-solid {{ $tone === 'available' ? 'fa-circle-check' : ($tone === 'warning' ? 'fa-wrench' : 'fa-circle-xmark') }}" aria-hidden="true"></i>
            {{ $statusText }}
        </span>
    </div>

    <div class="court-card__body">
        <div class="court-card__top">
            <span class="court-card__sport">
                <i class="fa-solid fa-medal" aria-hidden="true"></i>
                {{ $court->jenis }}
            </span>
            @if($court->area_type)
                <span class="court-card__sport" style="background:#f2f8f4;color:#29523a">{{ $court->area_type }}</span>
            @endif
            <span class="court-card__rating">
                <i class="fa-solid fa-star" aria-hidden="true"></i>
                @if($hasRealRating)
                    {{ number_format((float) $rating, 1) }}
                    <small>({{ $reviewsCount }} ulasan)</small>
                @else
                    <small>Belum ada ulasan</small>
                @endif
            </span>
        </div>

        <h3 class="court-card__title">{{ $court->nama }}</h3>

        @if($showVenue)
            <p class="court-card__meta">
                <i class="fa-solid fa-building" aria-hidden="true"></i>
                <span>
                    @if($venue)
                        <a href="{{ route('user.venues.show', $venue) }}">{{ $venue->name }}</a>
                    @else
                        <span style="color:#94a3b8">Belum terhubung dengan venue</span>
                    @endif
                </span>
            </p>
        @endif

        @if($showAddress && $address !== '')
            <p class="court-card__meta">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <span>
                    {{ \Illuminate\Support\Str::limit($address, 60) }}
                    @if($distance !== null)
                        <span class="court-card__distance">{{ number_format((float) $distance, 1) }} km</span>
                    @endif
                </span>
            </p>
        @endif

        @if(count($facilities))
            <div class="court-card__facilities" aria-label="Fasilitas lapangan">
                @foreach($facilities as $facility)
                    <span class="court-card__facility">{{ $facility }}</span>
                @endforeach
            </div>
        @else
            <span class="court-card__facilities-empty">Fasilitas belum diisi</span>
        @endif

        @if($isSlotSearch)
            <div class="court-card__note">
                <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                {{ $isAvailable ? 'Tersedia untuk jadwal dipilih.' : ($availabilityReason ?: 'Tidak tersedia untuk jadwal dipilih.') }}
            </div>
        @endif

        <div class="court-card__footer">
            <div class="court-card__price">
                <small>Mulai dari</small>
                <strong>
                    Rp {{ number_format((int) $priceValue, 0, ',', '.') }}
                    <span>/ jam</span>
                </strong>
                @if($isSlotSearch)
                    <span class="court-card__estimate">Estimasi {{ (int) $duration }} jam: Rp {{ number_format((int) $priceValue, 0, ',', '.') }}</span>
                @endif
            </div>
            @if($isMaintenance)
                <a class="court-card__btn" href="{{ $detailUrl }}" style="background:#f59e0b;border-color:#f59e0b;">
                    Lihat Detail ({{ $statusText }}) <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            @else
                <a class="court-card__btn" href="{{ $detailUrl }}">
                    Lihat Detail <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            @endif
        </div>
    </div>
</article>

@once
<script>
document.addEventListener('DOMContentLoaded', function () {
    function initUserGallerySliders(root) {
        (root || document).querySelectorAll('[data-user-slider]').forEach(function (slider) {
            if (slider.dataset.sliderInit === '1') return;
            slider.dataset.sliderInit = '1';

            var slides = Array.prototype.slice.call(slider.querySelectorAll('.u-gallery-slide'));
            var prev = slider.querySelector('[data-user-prev]');
            var next = slider.querySelector('[data-user-next]');
            var current = slider.querySelector('[data-user-current]');
            if (slides.length === 0) return;

            var index = slides.findIndex(function (s) { return s.classList.contains('active'); });
            if (index < 0) index = 0;

            function render() {
                slides.forEach(function (slide, i) {
                    var active = i === index;
                    slide.classList.toggle('active', active);
                    slide.style.display = active ? 'block' : 'none';
                });
                if (current) current.textContent = String(index + 1);
            }

            function go(step, e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                if (slides.length <= 1) return;
                index = (index + step + slides.length) % slides.length;
                render();
            }

            if (prev) prev.addEventListener('click', function (e) { go(-1, e); });
            if (next) next.addEventListener('click', function (e) { go(1, e); });

            // Cegah klik kontrol memicu link kartu.
            slider.addEventListener('click', function (e) {
                if (e.target.closest('[data-user-prev], [data-user-next]')) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });

            render();
        });
    }

    initUserGallerySliders(document);
    document.addEventListener('turbo:load', function () { initUserGallerySliders(document); });
});
</script>
@endonce
