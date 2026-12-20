@props(['venue', 'variant' => 'detailed', 'promoSummary' => null])
@php
    $variant = $variant === 'compact' ? 'compact' : 'detailed';
    $name = $venue->name ?: ($venue->company_name ?: 'Venue ArenaSports');
    $cityLine = collect([$venue->city, $venue->province])->filter(fn($v)=>trim((string)$v) !== '')->implode(', ');
    $shortLocation = $cityLine !== '' ? $cityLine : (\Illuminate\Support\Str::limit((string)($venue->address ?: 'Lokasi belum tersedia'), 42));
    $fullAddress = trim((string) ($venue->address ?: ''));
    $addressDisplay = $fullAddress !== '' ? \Illuminate\Support\Str::limit($fullAddress, 70) : 'Alamat belum tersedia';
    $courtCount = (int) ($venue->lapangans_count ?? 0);
    $hasReviews = ((int) ($venue->review_count ?? 0)) > 0 && !is_null($venue->avg_rating);
    $avgRating = $hasReviews ? number_format((float)$venue->avg_rating, 1) : null;
    $reviewCount = (int) ($venue->review_count ?? 0);
    $minPrice = isset($venue->min_price) && is_numeric($venue->min_price) && (float)$venue->min_price > 0 ? (float)$venue->min_price : null;
    $facilities = $venue->facilities ?? [];
    if (!is_array($facilities)) { $facilities = []; }
    $facilities = array_values(array_filter($facilities, fn($f)=>is_string($f) && trim($f) !== ''));
    $mainFacilities = array_slice($facilities, 0, 3);
    $photoUrl = $venue->photo_url ?? null;
    $fallback = $venue->fallback_photo_url ?? null;
    $detailUrl = route('user.venues.show', $venue);

    // Simulasi harga promo untuk card. Perhitungan final tetap di backend saat booking.
    $promoBadge = null;
    $promoFinalPrice = null;
    if ($promoSummary && $minPrice) {
        $promoBadge = $promoSummary['label'] ?? 'Promo';
        $type = $promoSummary['type'] ?? null;
        $value = (int) ($promoSummary['value'] ?? 0);
        if ($type === 'percentage') {
            $cut = (int) floor($minPrice * max(1, min(100, $value)) / 100);
            if (!empty($promoSummary['max_discount'])) {
                $cut = min($cut, (int) $promoSummary['max_discount']);
            }
            $promoFinalPrice = max(0, (int) $minPrice - $cut);
        } elseif ($type === 'nominal') {
            $promoFinalPrice = max(0, (int) $minPrice - min($value, (int) $minPrice));
        } elseif ($type === 'special_price' && $value > 0) {
            $promoFinalPrice = min((int) $minPrice, $value);
        }
    }
@endphp

@once
<style>
.vc{display:flex;flex-direction:column;background:#fff;border:1px solid #e3ece6;border-radius:16px;overflow:hidden;box-shadow:0 6px 18px rgba(22,53,36,.05);transition:transform .2s,box-shadow .2s;text-decoration:none;color:inherit;height:100%}
.vc:hover{transform:translateY(-3px);box-shadow:0 14px 28px rgba(22,53,36,.1)}
.vc-media{position:relative;aspect-ratio:4/3;background:linear-gradient(135deg,#e8f5ec,#cfe7d8);overflow:hidden}
.vc-media img{width:100%;height:100%;object-fit:cover;display:block}
.vc-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:8px;color:#6a9a7d;background:linear-gradient(135deg,#edf7f1,#d7e8dd)}
.vc-ph i{font-size:34px}.vc-ph span{font-size:11px;font-weight:700;letter-spacing:.03em}
.vc-promo{position:absolute;left:12px;bottom:12px;display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:linear-gradient(135deg,#f59e0b,#ef4444);color:#fff;font-size:10px;font-weight:900;letter-spacing:.03em;box-shadow:0 6px 14px rgba(239,68,68,.35);max-width:calc(100% - 24px)}
.vc-op-badge{position:absolute;top:12px;right:12px;display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:999px;font-size:10px;font-weight:800;backdrop-filter:blur(4px);box-shadow:0 4px 10px rgba(0,0,0,.15)}
.vc-op-badge.open{background:rgba(21,128,61,.92);color:#fff}
.vc-op-badge.closed{background:rgba(180,83,9,.94);color:#fff}
.vc-promo span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.vc-price-old{text-decoration:line-through;color:#98a39c;font-size:12px;margin-right:4px}
.vc-price-promo{color:#b42318;font-weight:900}
.vc-body{padding:16px;display:flex;flex-direction:column;gap:10px;flex:1}
.vc-name{margin:0;color:#173b2b;font-size:17px;line-height:1.35;font-weight:700;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.7em}
.vc.compact .vc-name{font-size:15px;min-height:2.7em}
.vc-meta{display:flex;flex-direction:column;gap:7px}
.vc-row{display:flex;align-items:flex-start;gap:8px;color:#647e71;font-size:12px;line-height:1.55}
.vc-row i{color:#15803D;width:14px;text-align:center;flex:0 0 14px;margin-top:2px}
.vc-row strong{color:#173b2b}
.vc-line{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.vc-stats{display:flex;flex-wrap:wrap;gap:10px 14px;margin-top:auto;padding-top:4px}
.vc-stat{display:inline-flex;align-items:center;gap:7px;font-size:12px;color:#526b5c;font-weight:600}
.vc-stat i{color:#15803D}
.vc-stat.rating i{color:#f59e0b}
.vc-stat.muted{color:#8a968f}
.vc-facilities{display:flex;flex-wrap:wrap;gap:6px}
.vc-facility{display:inline-flex;padding:5px 8px;border-radius:999px;background:#f3f8f5;color:#4e6a5b;font-size:10px;font-weight:700}
.vc-price{font-size:13px;color:#526b5c}
.vc-price strong{color:#166534;font-size:15px}
.vc-foot{padding:0 16px 16px;margin-top:auto}
.vc-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:42px;padding:0 14px;border-radius:12px;background:#15803D;color:#fff;font-size:13px;font-weight:800;text-decoration:none;border:0}
.vc-btn:hover{background:#166534;color:#fff}
.vc.compact .vc-body{padding:14px;gap:8px}
.vc.compact .vc-foot{padding:0 14px 14px}
.vc.compact .vc-btn{min-height:40px;font-size:12px}
@media(max-width:640px){
  .vc.compact .vc-media{aspect-ratio:4/3.2}
  .vc.compact .vc-name{font-size:14px;min-height:2.5em}
  .vc.compact .vc-row,.vc.compact .vc-stat{font-size:11px}
  .uh-venue-cards-home{grid-template-columns:repeat(2,minmax(0,1fr)) !important;gap:12px !important}
  .uh-venue-cards-home .vc.compact .vc-body{padding:12px}
  .uh-venue-cards-home .vc.compact .vc-foot{padding:0 12px 12px}
  .uh-venue-cards-home .vc.compact .vc-btn{min-height:38px;font-size:11px}
}
@media(max-width:420px){
  .uh-venue-cards-home{grid-template-columns:1fr !important}
}
</style>
@endonce

<article class="vc {{ $variant }}" style="position:relative">
    <a href="{{ $detailUrl }}" class="vc-media" aria-label="Lihat venue {{ $name }}">
        @if($photoUrl)
            <img src="{{ $photoUrl }}" alt="Foto {{ $name }}" loading="lazy" decoding="async"
                 @if($fallback) data-fallback="{{ $fallback }}" onerror="if(this.dataset.fallback && !this.dataset.fallbackTried){this.dataset.fallbackTried='1';this.src=this.dataset.fallback;return;}this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';" @endif>
            <div class="vc-ph" style="display:none"><i class="fa-solid fa-building-circle-check"></i><span>Foto venue belum tersedia</span></div>
        @else
            <div class="vc-ph"><i class="fa-solid fa-building-circle-check"></i><span>Foto venue belum tersedia</span></div>
        @endif
        @if($promoBadge)
            <span class="vc-promo" title="Promo aktif: {{ $promoBadge }}"><i class="fa-solid fa-tags"></i><span>PROMO - {{ $promoBadge }}</span></span>
        @endif
        @php
            $vcIsOpen = (bool) ($venue->is_open_now ?? true);
            $vcOpLabel = !$venue->is_operating
                ? ($venue->operational_status ?: 'Tutup')
                : ($vcIsOpen ? 'Buka Sekarang' : 'Tutup (Di Luar Jam)');
        @endphp
        <span class="vc-op-badge {{ $vcIsOpen ? 'open' : 'closed' }}">
            <i class="fa-solid {{ $vcIsOpen ? 'fa-circle-check' : 'fa-clock' }}"></i>
            <span>{{ $vcOpLabel }}</span>
        </span>
    </a>

    <div class="vc-body">
        <h3 class="vc-name"><a href="{{ $detailUrl }}" style="color:inherit;text-decoration:none">{{ $name }}</a></h3>

        <div class="vc-meta">
            <div class="vc-row">
                <i class="fa-solid fa-location-dot"></i>
                <span class="vc-line">{{ $variant === 'compact' ? $shortLocation : $addressDisplay }}</span>
            </div>

            @if($variant === 'detailed' && $cityLine !== '')
                <div class="vc-row">
                    <i class="fa-solid fa-map"></i>
                    <span class="vc-line">{{ $cityLine }}</span>
                </div>
            @endif
        </div>

        @if($variant === 'detailed' && count($mainFacilities) > 0)
            <div class="vc-facilities" aria-label="Fasilitas utama">
                @foreach($mainFacilities as $facility)
                    <span class="vc-facility">{{ $facility }}</span>
                @endforeach
                @if(count($facilities) > count($mainFacilities))
                    <span class="vc-facility">+{{ count($facilities) - count($mainFacilities) }}</span>
                @endif
            </div>
        @endif

        <div class="vc-stats">
            <span class="vc-stat {{ $courtCount > 0 ? '' : 'muted' }}">
                <i class="fa-solid fa-layer-group"></i>
                <span>{{ $courtCount > 0 ? $courtCount.' Lapangan' : 'Belum tersedia' }}</span>
            </span>

            @if($hasReviews)
                <span class="vc-stat rating">
                    <i class="fa-solid fa-star"></i>
                    <span>{{ $avgRating }} ({{ $reviewCount }})</span>
                </span>
            @endif

            @if($variant === 'detailed' && isset($venue->distance_km) && $venue->distance_km !== null)
                <span class="vc-stat"><i class="fa-solid fa-route"></i><span>{{ number_format((float)$venue->distance_km, 1) }} km</span></span>
            @endif
        </div>

        @if($variant === 'detailed')
            <div class="vc-price">
                @if($minPrice)
                    @if($promoFinalPrice !== null && $promoFinalPrice < (int) $minPrice)
                        <span class="vc-price-old">Rp {{ number_format($minPrice, 0, ',', '.') }}</span>
                        <strong class="vc-price-promo">Rp {{ number_format($promoFinalPrice, 0, ',', '.') }}</strong>
                        <span style="font-size:11px;color:#7b8a83">/ jam (estimasi promo)</span>
                    @else
                        Mulai dari <strong>Rp {{ number_format($minPrice, 0, ',', '.') }}</strong> <span style="font-size:11px;color:#7b8a83">/ jam</span>
                    @endif
                @else
                    <span style="color:#7b8a83;font-size:12px">Harga belum tersedia</span>
                @endif
            </div>
        @endif
    </div>

    <div class="vc-foot">
        <a class="vc-btn" href="{{ $detailUrl }}">
            {{ $variant === 'compact' ? 'Lihat Venue' : 'Lihat Detail Venue' }}
            <i class="fa-solid fa-arrow-right"></i>
        </a>
    </div>
    <a href="{{ $detailUrl }}" aria-label="Buka detail {{ $name }}" style="position:absolute;inset:0;z-index:1;border-radius:16px"></a>
    <style>.vc .vc-btn,.vc .vc-name a,.vc .vc-facility{position:relative;z-index:2}</style>
</article>
