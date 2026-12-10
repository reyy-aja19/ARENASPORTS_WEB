@php
    $banner = $promo->banner_url;
    $isFreeHour = $promo->type === 'free_hour';
@endphp
<a class="promo-card" href="{{ route('promo.show', $promo) }}">
    <div class="promo-card-media">
        @if($banner)
            <img src="{{ $banner }}" alt="{{ $promo->name }}" loading="lazy">
        @else
            <span class="promo-card-ph"><i class="fa-solid fa-bolt"></i></span>
        @endif
        <span class="promo-card-chip">{{ $isFreeHour ? 'Gratis Jam' : $promo->value_label }}</span>
    </div>
    <div class="promo-card-body">
        <span class="promo-card-venue">{{ $promo->venue_label }}</span>
        <h3>{{ $promo->name }}</h3>
        <p>{{ \Illuminate\Support\Str::limit((string) $promo->description, 90) ?: 'Promo spesial dari venue pilihan.' }}</p>
        <div class="promo-card-foot">
            <span><i class="fa-regular fa-calendar"></i> {{ $promo->period_label }}</span>
            @if($promo->quota !== null)
                <span class="promo-card-quota">{{ max(0, $promo->quota - $promo->used_count) }} slot tersisa</span>
            @endif
        </div>
    </div>
</a>
