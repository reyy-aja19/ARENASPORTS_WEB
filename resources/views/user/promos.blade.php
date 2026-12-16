@extends('layouts.user')
@section('content')
@include('user.partials.promo-styles')
<style>
    .promo-list-hero{max-width:1460px;margin:0 auto;padding:18px 24px 4px}
    .promo-list-hero .inner{border-radius:20px;padding:28px;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff}
    .promo-list-hero h1{margin:0 0 6px;font-size:clamp(24px,3vw,34px);letter-spacing:-.02em}
    .promo-list-hero p{margin:0;color:#d1fae5;font-size:13px;max-width:640px}
    .promo-list-search{max-width:1460px;margin:14px auto 0;padding:0 24px;display:flex;gap:9px;flex-wrap:wrap}
    .promo-list-search input{flex:1;min-width:200px;padding:11px 14px;border:1px solid #dbe8e0;border-radius:10px;font-size:13px}
    .promo-list-search button{padding:11px 18px;border:0;border-radius:10px;background:#07834f;color:#fff;font-weight:800;font-size:13px;cursor:pointer}
    .promo-list-body{max-width:1460px;margin:0 auto;padding:18px 24px 56px}
    .promo-list-empty{background:#fff;border:1px dashed #cfe3d7;border-radius:16px;padding:40px;text-align:center;color:#829087}
    @media(max-width:640px){.promo-list-hero,.promo-list-search,.promo-list-body{padding-left:14px;padding-right:14px}}
</style>
<section class="promo-list-hero">
    <div class="inner">
        <h1>{{ !empty($venueFilter) ? 'Promo di ' . $venueFilter->name : 'Promo Menarik di Sekitarmu' }}</h1>
        <p>
            @if(!empty($venueFilter))
                Promo aktif yang berlaku di venue ini. Promo juga bisa berasal dari voucher/promo platform ArenaSports yang mendukung venue terkait.
            @else
                Temukan penawaran aktif dari venue pilihan ARENASPORTS. Promo dihitung otomatis saat booking.
            @endif
        </p>
        @if(!empty($venueFilter))
            <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
                <a href="{{ route('user.venues.show', $venueFilter) }}" style="display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border-radius:10px;background:rgba(255,255,255,.14);color:#fff;text-decoration:none;font-weight:700;font-size:13px;border:1px solid rgba(255,255,255,.22)"><i class="fa-solid fa-arrow-left"></i> Kembali ke venue</a>
                <a href="{{ route('promos.index') }}" style="display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border-radius:10px;background:#fff;color:#0d6b45;text-decoration:none;font-weight:700;font-size:13px">Lihat semua promo</a>
            </div>
        @endif
    </div>
</section>
<form class="promo-list-search" method="GET" action="{{ route('promos.index') }}">
    @if(!empty($venueFilter))
        <input type="hidden" name="venue_id" value="{{ $venueFilter->id }}">
    @endif
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari promo{{ !empty($venueFilter) ? ' di venue ini' : ' atau venue' }}...">
    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
</form>
<div class="promo-list-body">
    @if($promos->isEmpty())
        <div class="promo-list-empty">
            <i class="fa-solid fa-tags" style="font-size:30px;color:#b9d8c7"></i>
            <p>Belum ada promo aktif saat ini. Cek kembali nanti.</p>
        </div>
    @else
        <div class="promo-cards">
            @foreach($promos as $promo)
                @include('user.partials.promo-card', ['promo' => $promo])
            @endforeach
        </div>
        <div style="margin-top:20px;">{{ $promos->links() }}</div>
    @endif
</div>
@endsection
