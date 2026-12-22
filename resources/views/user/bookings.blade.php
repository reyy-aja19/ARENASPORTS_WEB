@extends('layouts.user')

@section('suppress_layout_alerts', '1')

@section('content')
<style>
    .ticket-page{max-width:1100px;margin:0 auto;padding-bottom:35px}
    .ticket-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px}
    .ticket-eyebrow{display:block;font-size:11px;letter-spacing:.16em;font-weight:800;color:#16846b;margin-bottom:7px}
    .ticket-heading h2{margin:0 0 6px;font-size:clamp(24px,3vw,32px);font-weight:800}
    .ticket-heading p{margin:0;color:#687385}
    .ticket-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:18px}
    .ticket-summary-item{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid #e7ebef;border-radius:16px;padding:16px}
    .ticket-summary-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;background:#e8f7f2;color:#13785f;font-size:18px}
    .ticket-summary-item small{display:block;color:#6b7280;font-size:12px;margin-bottom:3px}
    .ticket-summary-item strong{font-size:22px}
    .ticket-filters{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;padding:6px;background:#f4f7f9;border:1px solid #e5eaee;border-radius:14px}
    .ticket-filter{display:inline-flex;align-items:center;gap:7px;border:0;background:transparent;color:#5b6b7c;padding:10px 15px;border-radius:10px;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer}
    .ticket-filter:hover{background:#e9f0f4;color:#1c2938}
    .ticket-filter.active{background:#13785f;color:#fff;box-shadow:0 4px 12px rgba(19,120,95,.28)}
    .ticket-filter span{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 6px;border-radius:999px;background:rgba(0,0,0,.08);font-size:11px}
    .ticket-filter.active span{background:rgba(255,255,255,.22)}
    .ticket-list{display:grid;gap:18px}
    .ticket-card{background:#fff;border:1px solid #e3e8ed;border-radius:20px;overflow:hidden;box-shadow:0 8px 28px rgba(25,42,60,.05);color:#1c2938}
    .ticket-main{padding:22px}
    .ticket-top{display:flex;align-items:flex-start;gap:14px}
    .ticket-sport-icon{width:48px;height:48px;flex:0 0 48px;display:grid;place-items:center;border-radius:14px;background:#e8f7f2;color:#13785f;font-size:20px}
    .ticket-title{flex:1;min-width:0}
    .ticket-code{font-size:11px;letter-spacing:.12em;font-weight:800;color:#718096}
    .ticket-title h3{margin:5px 0;font-size:20px;font-weight:800}
    .ticket-title p{margin:0;color:#687385;font-size:13px}
    .ticket-status{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;border-radius:999px;padding:7px 11px;font-size:12px;font-weight:800;background:#fff2d6;color:#8b5b00}
    .ticket-status.paid{background:#e4f7ed;color:#167348}
    .ticket-status.done{background:#e8eefc;color:#2c4d9e}
    .ticket-status.failed{background:#fde8e7;color:#a52d2d}
    .ticket-status.neutral{background:#edf1f5;color:#536273}
    .ticket-fields{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:22px}
    .ticket-field{padding:13px;border-radius:12px;background:#f7f9fb;min-width:0}
    .ticket-field small{display:block;font-size:11px;color:#718096;margin-bottom:7px}
    .ticket-field strong{display:block;font-size:14px;overflow-wrap:anywhere}
    .ticket-divider{position:relative;border-top:1px dashed #cbd4dc;margin:0 22px}
    .ticket-divider:before,.ticket-divider:after{content:"";position:absolute;top:-10px;width:20px;height:20px;background:#f4f6f8;border-radius:50%;border:1px solid #e3e8ed}
    .ticket-divider:before{left:-33px}.ticket-divider:after{right:-33px}
    .ticket-payment{padding:20px 22px;background:#fcfdfd}
    .ticket-payment-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
    .ticket-payment-head h4{margin:0;font-size:14px;font-weight:800}
    .ticket-payment-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
    .ticket-payment-grid small{display:block;color:#718096;font-size:11px;margin-bottom:5px}
    .ticket-payment-grid strong{font-size:13px;overflow-wrap:anywhere}
    .ticket-total{font-size:20px!important;color:#13785f}
    .ticket-actions{display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin-top:18px}
    .ticket-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:10px;padding:11px 15px;background:#13785f;color:white;text-decoration:none;font-weight:700;font-size:13px;cursor:pointer}
    .ticket-btn:hover{filter:brightness(.94);color:white}
    .ticket-btn.secondary{background:#edf5f2;color:#176e5b}
    .ticket-btn.danger{background:#fdeceb;color:#a52d2d}
    .ticket-btn.danger:hover{background:#fbdad8;color:#8f2020}
    .ticket-btn.wa{background:#25d366;color:#0b3d1c}
    .ticket-note{margin:12px 0 0;padding:12px 14px;border-radius:10px;background:#fff8e8;border:1px solid #f2dfb3;color:#805a12;font-size:12px;line-height:1.7}
    .ticket-note.info{background:#eef6ff;border-color:#cfe3f8;color:#2b5c8a}
    .ticket-review{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin-top:16px;padding-top:16px;border-top:1px solid #e8edf0}
    .ticket-review label{font-size:12px;font-weight:700}
    .ticket-review select,.ticket-review input{min-width:0;border:1px solid #d9e0e6;border-radius:9px;padding:10px 12px;background:#fff;font:inherit;font-size:13px}
    .ticket-review input:focus{outline:none;border-color:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.12)}
    .ticket-review input{flex:1}
    .review-star-picker{display:inline-flex;flex-direction:row-reverse;gap:4px;margin-bottom:10px}
    .review-star-picker input{position:absolute;opacity:0;pointer-events:none}
    .review-star-picker label{cursor:pointer;font-size:26px;line-height:1;color:#d7e2db;margin:0;transition:transform .12s ease,color .12s ease}
    .review-star-picker label:hover,
    .review-star-picker label:hover~label,
    .review-star-picker input:checked~label{color:#f0a927}
    .review-star-picker label:hover{transform:scale(1.08)}
    .sr-only{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    .ticket-empty{padding:42px 20px;text-align:center;background:#fff;border:1px dashed #cbd5df;border-radius:18px;color:#647184}
    .ticket-empty i{font-size:30px;color:#16846b;margin-bottom:12px}
    .ticket-empty strong{display:block;color:#1c2938;font-size:18px;margin-bottom:7px}

    .extension-panel{margin-top:20px;padding:18px;border:1px solid #dcece5;border-radius:15px;background:#f7fcf9}
    .extension-heading{display:flex;align-items:center;gap:10px;margin-bottom:15px}
    .extension-icon{width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:#dff3e9;color:#13785f;font-size:17px}
    .extension-heading h4{margin:0;font-size:15px;font-weight:800;color:#183d2c}
    .extension-heading p{margin:4px 0 0;font-size:12px;color:#687385}
    .extension-form{display:grid;grid-template-columns:1fr 1fr auto;align-items:end;gap:12px}
    .extension-form label{display:block;font-size:12px;font-weight:700;color:#405365;margin-bottom:7px}
    .extension-form select{width:100%;padding:12px;border:1px solid #d9e0e6;border-radius:9px;background:white;color:#263445}
    .extension-estimate{padding:10px 12px;background:white;border:1px solid #e0e9e4;border-radius:9px}
    .extension-estimate small{display:block;font-size:11px;color:#718096}
    .extension-estimate strong{font-size:17px;color:#13785f}
    .extension-note{margin:12px 0 0;font-size:11px;color:#687385;line-height:1.7}
    .extension-pending{margin-top:10px;padding:13px;background:#fff8e8;border:1px solid #f2dfb3;border-radius:10px;color:#805a12;font-size:12px;line-height:1.7}
    .extension-history{margin-top:18px;padding-top:16px;border-top:1px solid #e1ebe5}
    .extension-history h5{font-size:13px;font-weight:800;margin:0 0 12px;color:#183d2c}
    .extension-item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px;background:white;border:1px solid #e6ece8;border-radius:10px;margin-top:8px}
    .extension-item-info{min-width:0}
    .extension-item-info strong{display:block;font-size:13px;color:#263445}
    .extension-item-info small{display:block;margin-top:5px;font-size:11px;color:#718096}
    .extension-item-right{text-align:right;flex:0 0 auto}
    .extension-item-right strong{display:block;font-size:13px;color:#13785f}
    .extension-item-right small{display:block;font-size:10px;color:#718096;margin-top:4px}
    .extension-receipt-link{display:inline-flex;align-items:center;gap:6px;margin-top:8px;padding:7px 10px;border-radius:8px;background:#edf5f2;color:#176e5b;font-size:11px;font-weight:700;text-decoration:none}
    .extension-receipt-link:hover{background:#e0efe9;color:#0f5c47}
    .extension-badge{display:inline-block;margin-top:7px;padding:4px 9px;border-radius:20px;font-size:10px;font-weight:800;background:#fff2d6;color:#8b5b00}
    .extension-badge.paid{background:#e4f7ed;color:#167348}
    .extension-badge.failed{background:#fde8e7;color:#a52d2d}
    .extension-badge.neutral{background:#edf1f5;color:#536273}
    .reschedule-panel{margin-top:20px;border:1px solid #d3e9dd;border-radius:16px;background:#fff;overflow:hidden;box-shadow:0 6px 18px rgba(15,74,45,.05)}
    .rs-head{display:flex;align-items:center;gap:12px;padding:15px 18px;background:linear-gradient(135deg,#ecfdf5,#f0fdf4);border-bottom:1px solid #d9efe3}
    .rs-head-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:13px;background:linear-gradient(135deg,#15803d,#22c55e);color:#fff;font-size:17px;box-shadow:0 6px 14px rgba(21,128,61,.25);flex:0 0 auto}
    .rs-head h4{margin:0;font-size:15px;font-weight:800;color:#123d2c}
    .rs-head p{margin:3px 0 0;font-size:12px;color:#61756a}
    .rs-chip{margin-left:auto;padding:5px 11px;border-radius:999px;background:#dcfce7;color:#166534;font-size:10px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}
    .rs-body{padding:16px 18px}
    .rs-current{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:11px 13px;border-radius:12px;background:#f7faf8;border:1px dashed #cfe3d8;margin-bottom:14px;font-size:12px;color:#4b6256}
    .rs-current strong{color:#143b2a;font-size:12.5px}
    .rs-current i{color:#15803d}
    .rs-current .rs-tag{padding:3px 9px;border-radius:999px;background:#e6f5ec;color:#166534;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
    .rs-grid{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr) minmax(0,2fr) minmax(0,5fr);gap:16px;align-items:start}
.rs-field label{display:block;min-height:18px}
.rs-field .input-ui[readonly]{background:#f8fafc !important;color:#64748b;cursor:not-allowed;border-color:#dbe3ea}
    .rs-field label{display:block;font-size:11px;font-weight:800;color:#3d5548;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em}
    .rs-field .input-ui{width:100%;min-height:42px;padding:9px 11px;border:1px solid #d5e2da;border-radius:10px;background:#fff;font-size:13px;color:#20352a;outline:none;transition:border-color .15s ease,box-shadow .15s ease}
    .rs-field .input-ui:focus{border-color:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.14)}
    .rs-info{display:flex;gap:9px;align-items:flex-start;margin-top:13px;padding:11px 13px;border-radius:11px;background:#f0fdf4;border:1px solid #d5efe0;font-size:11.5px;line-height:1.65;color:#3f5c4c}
    .rs-info i{color:#15803d;margin-top:2px}
    .rs-inline-warning{display:flex;gap:8px;align-items:flex-start;margin-top:12px;padding:10px 12px;border-radius:10px;background:#fffbeb;border:1px solid #fde68a;font-size:11.5px;line-height:1.6;color:#92400e}
.rs-inline-warning[hidden]{display:none !important;}
    .rs-inline-warning i{color:#b45309;margin-top:2px}
    .rs-alert{display:flex;gap:12px;align-items:flex-start;margin-top:14px;padding:13px 15px;border-radius:12px;font-size:12.5px;line-height:1.6;animation:rsFadeIn .22s ease}
    .rs-alert-icon{width:34px;height:34px;display:grid;place-items:center;border-radius:10px;font-size:15px;flex:0 0 auto;margin-top:1px}
    .rs-alert.error{background:linear-gradient(135deg,#fff5f5,#fef2f2);border:1px solid #fecaca;color:#991b1b;box-shadow:0 4px 12px rgba(220,38,38,.08)}
    .rs-alert.error .rs-alert-icon{background:#fee2e2;color:#dc2626}
    .rs-alert.success{background:linear-gradient(135deg,#ecfdf5,#f0fdf4);border:1px solid #bbf7d0;color:#14532d;box-shadow:0 4px 12px rgba(21,128,61,.08)}
    .rs-alert.success .rs-alert-icon{background:#dcfce7;color:#15803d}
    .rs-alert strong{display:block;font-size:13px;font-weight:800;margin-bottom:3px}
    .rs-alert ul{margin:4px 0 0;padding-left:18px}
    .rs-alert li+li{margin-top:2px}
    .rs-field .input-ui.is-invalid{border-color:#ef4444;background:#fffafa;box-shadow:0 0 0 3px rgba(239,68,68,.12)}
    @keyframes rsFadeIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
    .rs-actions{display:flex;justify-content:flex-end;margin-top:14px}
    .rs-submit{display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border:0;border-radius:11px;background:linear-gradient(135deg,#15803d,#16a34a);color:#fff;font-size:13px;font-weight:800;cursor:pointer;box-shadow:0 8px 18px rgba(21,128,61,.22);transition:transform .15s ease,box-shadow .15s ease}
    .rs-submit:hover{transform:translateY(-1px);box-shadow:0 11px 22px rgba(21,128,61,.28)}
    .rs-pending{display:flex;gap:12px;align-items:flex-start;padding:14px;border-radius:12px;background:#fffbeb;border:1px solid #fde68a}
    .rs-pending-icon{width:36px;height:36px;display:grid;place-items:center;border-radius:10px;background:#fef3c7;color:#b45309;font-size:15px;flex:0 0 auto}
    .rs-pending strong{display:block;font-size:13px;color:#78350f;font-weight:800}
    .rs-pending span{display:block;margin-top:3px;font-size:12px;color:#92400e;line-height:1.6}
    .rs-history{margin-top:16px;padding-top:14px;border-top:1px solid #e4eee8}
    .rs-history h5{margin:0 0 10px;font-size:12px;font-weight:800;color:#183d2c;display:flex;align-items:center;gap:7px;text-transform:uppercase;letter-spacing:.04em}
    .rs-history-item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 13px;border:1px solid #e3ece7;border-radius:11px;background:#fbfdfc;margin-top:8px}
    .rs-history-item strong{display:block;font-size:12.5px;color:#20352a}
    .rs-history-item small{display:block;margin-top:4px;font-size:11px;color:#6b7f73;line-height:1.55}
    .rs-status{padding:4px 10px;border-radius:999px;font-size:10px;font-weight:800;white-space:nowrap}
    .rs-status.pending{background:#fef3c7;color:#92400e}
    .rs-status.approved{background:#dcfce7;color:#166534}
    .rs-status.rejected{background:#fee2e2;color:#991b1b}
    .rs-status.expired{background:#fef3c7;color:#92400e}

    @media(max-width:760px){
        .ticket-heading{align-items:flex-start;flex-direction:column}
        .ticket-summary{grid-template-columns:1fr 1fr}
        .ticket-fields{grid-template-columns:repeat(2,minmax(0,1fr))}
        .ticket-payment-grid{grid-template-columns:1fr 1fr}
        .ticket-top{flex-wrap:wrap}
        .ticket-status{margin-left:62px}
        .ticket-main{padding:17px}
        .ticket-payment{padding:17px}
        .ticket-divider{margin:0 17px}
        .extension-form{grid-template-columns:1fr 1fr}
        .extension-form button{grid-column:1/-1}
    }
    @media(max-width:420px){
        .ticket-summary{grid-template-columns:1fr}
        .ticket-fields,.ticket-payment-grid{grid-template-columns:1fr 1fr}
        .ticket-field{padding:10px}
        .ticket-title h3{font-size:17px}
        .ticket-review{align-items:stretch;flex-direction:column}
        .ticket-review select,.ticket-review input{width:100%}
        .ticket-actions .ticket-btn{width:100%}
        .ticket-actions form{width:100%}
        .extension-form{grid-template-columns:1fr}
        .extension-form button{grid-column:auto;width:100%}
        .extension-item{align-items:flex-start;flex-direction:column}
        .extension-item-right{text-align:left}
        .rs-grid{grid-template-columns:1fr}
        .rs-actions .rs-submit{width:100%;justify-content:center}
        .rs-history-item{flex-direction:column;align-items:flex-start}
    }
    @media(max-width:820px){.rs-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:460px){.rs-grid{grid-template-columns:1fr}}
    @media print{
        body{background:#fff!important}
        .no-print,nav,header,footer,.sidebar,.u-sidebar,.u-topbar{display:none!important}
        .ticket-page{max-width:none;padding:0}
        .ticket-card{box-shadow:none;break-inside:avoid;border:1px solid #bbb;margin-bottom:16px}
        .ticket-card *{-webkit-print-color-adjust:exact;print-color-adjust:exact}
        .ticket-actions form,.ticket-review,.extension-form{display:none!important}
    }
</style>

<div class="ticket-page">
    <div class="ticket-heading">
        <div>
        <h2>{{ __('Booking Saya') }}</h2>
            <p>{{ __('Semua booking dan status pembayaran kamu ada di sini.') }}</p>
        </div>
        <a class="ticket-btn no-print" href="{{ route('user.venues') }}">
            <i class="fa-solid fa-plus"></i> {{ __('Booking baru') }}
        </a>
    </div>

    @if(!session('reschedule_booking_id'))
        @if(session('success'))
            <div class="alert alert-success no-print">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger no-print">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger no-print">
                <strong>Pengajuan belum berhasil:</strong>
                <ul style="margin:6px 0 0;padding-left:20px">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    <div class="ticket-summary">
        <div class="ticket-summary-item">
            <span class="ticket-summary-icon"><i class="fa-regular fa-calendar-check"></i></span>
            <div>
                <small>{{ __('Total booking') }}</small>
                <strong>{{ $counts['total'] }}</strong>
            </div>
        </div>
        <div class="ticket-summary-item">
            <span class="ticket-summary-icon"><i class="fa-solid fa-hourglass-half"></i></span>
            <div>
                <small>{{ __('Menunggu pembayaran') }}</small>
                <strong>{{ $counts['menunggu'] }}</strong>
            </div>
        </div>
        <div class="ticket-summary-item">
            <span class="ticket-summary-icon"><i class="fa-solid fa-circle-check"></i></span>
            <div>
                <small>{{ __('Lunas') }}</small>
                <strong>{{ $counts['lunas'] }}</strong>
            </div>
        </div>
        <div class="ticket-summary-item">
            <span class="ticket-summary-icon"><i class="fa-solid fa-flag-checkered"></i></span>
            <div>
                <small>{{ __('Selesai') }}</small>
                <strong>{{ $counts['selesai'] }}</strong>
            </div>
        </div>
    </div>

    @php
        $filters = [
            'semua' => ['label' => __('Semua'), 'count' => $counts['total']],
            'menunggu' => ['label' => __('Menunggu'), 'count' => $counts['menunggu']],
            'lunas' => ['label' => __('Lunas'), 'count' => $counts['lunas']],
            'selesai' => ['label' => __('Selesai'), 'count' => $counts['selesai']],
            'dibatalkan' => ['label' => __('Dibatalkan'), 'count' => $counts['dibatalkan']],
        ];
    @endphp

    <nav class="ticket-filters no-print" aria-label="Filter booking">
        @foreach($filters as $key => $meta)
            <a class="ticket-filter {{ $filter === $key ? 'active' : '' }}"
               href="{{ route('user.bookings', $key === 'semua' ? [] : ['status' => $key]) }}">
                {{ $meta['label'] }}
                <span>{{ $meta['count'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="ticket-list">
        @forelse($bookings as $booking)
            @php
                $payment = $booking->payment;
                $category = $booking->booking_category ?? 'menunggu';
                $method = $payment?->method ?? $booking->payment_method ?? 'Belum dipilih';
                $isMidtrans = strtolower((string) $method) === 'midtrans';

                $statusMeta = match ($category) {
                    'lunas' => ['class' => 'paid', 'icon' => 'fa-circle-check', 'label' => 'LUNAS'],
                    'selesai' => ['class' => 'done', 'icon' => 'fa-flag-checkered', 'label' => 'SELESAI'],
                    'dibatalkan' => ['class' => 'failed', 'icon' => 'fa-circle-xmark', 'label' => 'DIBATALKAN'],
                    default => ['class' => 'neutral', 'icon' => 'fa-clock', 'label' => 'MENUNGGU PEMBAYARAN'],
                };

                $canCancel = $category === 'menunggu' && ! $booking->is_paid;

                $bookingCode = 'AS-' .
                    optional($booking->booking_date)->format('Ymd') .
                    '-' . str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT);

                $extensions = $booking->extensions ?? collect();

                $pendingExtension = $extensions->first(function ($ext) {
                    return strtolower((string) $ext->status) === 'menunggu';
                });

                $reschedules = $booking->rescheduleRequests ?? collect();
                $pendingReschedule = $reschedules->first(function ($req) {
                    return strtolower((string) $req->status) === 'menunggu';
                });

                $fieldPrice = (int) ($booking->lapangan?->harga ?? 0);
            @endphp

            <article class="ticket-card">
                <div class="ticket-main">
                    <div class="ticket-top">
                        <div class="ticket-sport-icon">
                            <i class="fa-solid fa-ticket"></i>
                        </div>

                        <div class="ticket-title">
                            <span class="ticket-code">E-TICKET - {{ $bookingCode }}</span>
                            <h3>{{ $booking->lapangan?->nama ?? 'Lapangan' }}</h3>
                            <p>
                                {{ $booking->lapangan?->jenis ?? 'Olahraga' }}
                                - {{ $booking->lapangan?->lokasi ?? 'Lokasi venue' }}
                            </p>
                        </div>

                        <span class="ticket-status {{ $statusMeta['class'] }}">
                            <i class="fa-solid {{ $statusMeta['icon'] }}"></i>
                            {{ $statusMeta['label'] }}
                        </span>
                    </div>

                    <div class="ticket-fields">
                        <div class="ticket-field">
                            <small>TANGGAL BERMAIN</small>
                            <strong>
                                <i class="fa-regular fa-calendar"></i>
                                {{ $booking->booking_date?->format('d M Y') ?? '-' }}
                            </strong>
                        </div>

                        <div class="ticket-field">
                            <small>JAM BERMAIN</small>
                            <strong>
                                <i class="fa-regular fa-clock"></i>
                                @if($booking->slots && $booking->slots->count())
                                    {{ $booking->slots->pluck('start_time')->map(fn($t) => substr((string)$t,0,5))->implode(', ') }}
                                @else
                                    {{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}
                                @endif
                            </strong>
                        </div>

                        <div class="ticket-field">
                            <small>DURASI</small>
                            <strong>{{ $booking->hours ?? 1 }} jam</strong>
                        </div>

                        <div class="ticket-field">
                            <small>TOTAL BOOKING</small>
                            <strong class="ticket-total">
                                Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}
                            </strong>
                        </div>
                    </div>

                    @if($category === 'menunggu')
                        <div class="ticket-note">
                            @if($isMidtrans)
                                <i class="fa-solid fa-circle-info"></i>
                                Selesaikan pembayaran sebelum batas waktu agar booking tidak dibatalkan otomatis.
                            @else
                                <i class="fa-solid fa-money-bill-wave"></i>
                                Pembayaran tunai dipilih. Selesaikan/konfirmasi pembayaran sebelum batas waktu agar booking tidak dibatalkan otomatis.
                            @endif
                            @if($payment?->expired_at)
                                <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                                    <span style="font-weight:700;color:#b45309"><i class="fa-regular fa-clock"></i> Sisa waktu: <span class="js-payment-countdown" data-expired-at="{{ $payment->expired_at->toIso8601String() }}" data-booking-id="{{ $booking->id }}">--:--</span></span>
                                    <span style="font-size:12px;color:#6b7280">Batas pembayaran: {{ $payment->expired_at->format('d M Y H:i') }} WIB</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="ticket-actions no-print">
                        @if($category === 'menunggu' && $isMidtrans)
                            <form method="POST" action="{{ route('user.midtrans.checkout', $booking) }}" class="js-pay-form" data-booking-id="{{ $booking->id }}">
                                @csrf
                                <button class="ticket-btn" type="submit">
                                    <i class="fa-solid fa-credit-card"></i>
                                    Bayar Sekarang
                                </button>
                            </form>
                        @endif

                        @if(in_array($category, ['lunas', 'selesai'], true))
                            @php $isCash = strtolower((string) $payment?->method) === 'cash'; @endphp
                            <a class="ticket-btn" href="{{ route('user.bookings.ticket', $booking) }}" title="{{ $isCash ? 'Struk pembayaran cash dan tiket check-in' : 'Tiket QR untuk check-in di venue' }}">
                                <i class="fa-solid fa-ticket"></i>
                                {{ $isCash ? 'Lihat Struk & Tiket' : 'Lihat Tiket & QR Check-in' }}
                            </a>

                            @if($payment)
                                <a class="ticket-btn secondary" href="{{ route('user.payments.success', $payment) }}" title="Detail transaksi/konfirmasi pembayaran">
                                    <i class="fa-solid fa-receipt"></i>
                                    Lihat Bukti Pembayaran
                                </a>
                            @endif
                            <div style="width:100%;font-size:12px;color:#64748b;margin-top:2px;">
                                <i class="fa-solid fa-circle-info"></i>
                                {{ $isCash ? 'Struk & Tiket dipakai untuk bukti bayar/check-in. Bukti Pembayaran berisi detail transaksi.' : 'Tiket & QR untuk check-in di venue. Bukti Pembayaran berisi detail transaksi pembayaran.' }}
                            </div>
                        @endif

                        @if($canCancel)
                            <form method="POST"
                                  action="{{ route('user.bookings.cancel', $booking) }}"
                                  data-confirm="Batalkan booking ini? Booking yang dibatalkan tidak dapat diaktifkan kembali." data-confirm-title="Batalkan Booking" data-confirm-variant="danger" data-confirm-button="Ya, Batalkan">
                                @csrf
                                <button class="ticket-btn danger" type="submit">
                                    <i class="fa-solid fa-ban"></i>
                                    Batalkan booking
                                </button>
                            </form>
                        @endif

                        @if($category === 'dibatalkan')
                            <a class="ticket-btn" href="{{ $booking->lapangan?->venue ? route('user.venues.show', $booking->lapangan->venue) : route('user.venues') }}">
                                <i class="fa-solid fa-repeat"></i>
                                Pesan lagi
                            </a>
                        @endif

                        @if($payment)
                            <a class="ticket-btn secondary" href="{{ route('user.bookings.receipt', $payment) }}" target="_blank" rel="noopener" title="{{ $booking->is_paid ? 'Cetak struk bukti pembayaran' : 'Lihat tagihan booking' }}">
                                <i class="fa-solid {{ $booking->is_paid ? 'fa-print' : 'fa-file-invoice' }}"></i>
                                {{ $booking->is_paid ? 'Cetak Struk' : 'Lihat Tagihan' }}
                            </a>
                        @else
                            <button class="ticket-btn secondary" type="button" onclick="window.print()">
                                <i class="fa-solid fa-print"></i>
                                Cetak / Simpan PDF
                            </button>
                        @endif
                    </div>

                    {{-- FORM PERPANJANGAN --}}
                    @php
                        $bookingStartAt = \Carbon\Carbon::parse($booking->booking_date?->toDateString() . ' ' . substr((string) $booking->start_time, 0, 8));
                        $canExtendByTime = now()->lt($bookingStartAt);
                    @endphp
                    @if($category === 'lunas' && $canExtendByTime)
                        <section class="extension-panel no-print">
                            <div class="extension-heading">
                                <span class="extension-icon">
                                    <i class="fa-solid fa-clock"></i>
                                </span>
                                <div>
                                    <h4>Perpanjang Jam Bermain</h4>
                                    <p>Tambah waktu bermain tanpa membuat booking baru.</p>
                                </div>
                            </div>

                            @if($pendingExtension)
                                @php
                                    $extExpiredAt = $pendingExtension->expired_at ?? $pendingExtension->payment?->expired_at;
                                    $extIsTunai = strtolower((string) $pendingExtension->payment_method) === 'tunai';
                                @endphp
                                <div class="extension-pending">
                                    <strong>
                                        <i class="fa-solid fa-hourglass-half"></i>
                                        {{ $extIsTunai ? 'Pengajuan perpanjangan menunggu konfirmasi tunai.' : 'Pengajuan perpanjangan menunggu pembayaran.' }}
                                    </strong>
                                    <br>
                                    @if($extIsTunai)
                                        Metode <b>Tunai</b> dipilih. Jadwal booking belum berubah sampai admin venue mengonfirmasi pembayaran tunai.
                                    @else
                                        Jadwal booking belum berubah. Selesaikan pembayaran Midtrans terlebih dahulu.
                                    @endif
                                    @if($extExpiredAt)
                                        <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                                            <span style="font-weight:700;color:#b45309"><i class="fa-regular fa-clock"></i> Sisa waktu: <span class="js-payment-countdown" data-expired-at="{{ \Carbon\Carbon::parse($extExpiredAt)->toIso8601String() }}" data-ext-id="{{ $pendingExtension->id }}">--:--</span></span>
                                            <span style="font-size:12px;color:#6b7280">Batas: {{ \Carbon\Carbon::parse($extExpiredAt)->format('d M Y H:i') }} WIB</span>
                                        </div>
                                    @endif
                                    @if(!$extIsTunai)
                                        <div style="margin-top:12px" class="js-ext-pay" data-ext-id="{{ $pendingExtension->id }}">
                                            <a class="ticket-btn"
                                               href="{{ route('user.booking-extensions.midtrans', $pendingExtension->id) }}">
                                                <i class="fa-solid fa-credit-card"></i>
                                                Bayar Sekarang
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @else
                                @if($fieldPrice > 0)
                                    <form method="POST"
                                          action="{{ route('user.booking-extensions.store', $booking) }}"
                                          class="extension-form"
                                          data-hourly-price="{{ $fieldPrice }}"
                                          data-availability-url="{{ route('user.courts.availability', $booking->lapangan_id) }}"
                                          data-booking-date="{{ $booking->booking_date?->toDateString() }}"
                                          data-end-time="{{ substr((string) $booking->end_time, 0, 5) }}">
                                        @csrf

                                        @php
                                            $bookingVenueId = (int) ($booking->lapangan?->venue_id ?? 0);
                                            $eligiblePlaytimeVouchers = ($playtimeVouchers ?? collect())->filter(function ($v) use ($bookingVenueId) {
                                                $voucherVenueId = (int) ($v->venue_id ?? $v->reward?->venue_id ?? 0);
                                                return $voucherVenueId === 0 || $voucherVenueId === $bookingVenueId;
                                            })->values();
                                        @endphp
                                        @if($eligiblePlaytimeVouchers->count() > 0)
                                        <div style="grid-column:1/-1">
                                            <label for="extension-voucher-{{ $booking->id }}">Voucher Gratis Jam (opsional)</label>
                                            <select name="playtime_voucher_id" id="extension-voucher-{{ $booking->id }}" class="extension-voucher-select" data-hours-target="extension-hours-{{ $booking->id }}" data-payment-target="extension-payment-{{ $booking->id }}">
                                                <option value="">Tanpa voucher</option>
                                                @foreach($eligiblePlaytimeVouchers as $voucher)
                                                    @php $fh = max(1, (int) ($voucher->reward?->free_hours ?? 1)); @endphp
                                                    <option value="{{ $voucher->id }}" data-free-hours="{{ $fh }}">
                                                        {{ $voucher->reward?->title ?? 'Voucher' }} - Gratis {{ $fh }} jam ({{ $voucher->qr_code }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small style="display:block;margin-top:6px;color:#6b7c72;font-size:12px">Jika voucher dipilih, tambahan jam harus sesuai voucher dan biaya menjadi Rp0.</small>
                                        </div>
                                        @endif

                                        <div>
                                            <label for="extension-hours-{{ $booking->id }}">
                                                Tambahan durasi
                                            </label>
                                            <select name="hours"
                                                    id="extension-hours-{{ $booking->id }}"
                                                    required>
                                                @for($hour = 1; $hour <= 8; $hour++)
                                                    <option value="{{ $hour }}">
                                                        {{ $hour }} jam
                                                    </option>
                                                @endfor
                                            </select>
                                        </div>

                                        <div>
                                            <label for="extension-payment-{{ $booking->id }}">
                                                Metode pembayaran
                                            </label>
                                            <select name="payment_method"
                                                    id="extension-payment-{{ $booking->id }}"
                                                    required>
                                                <option value="Midtrans">Midtrans (otomatis)</option>
                                                <option value="Tunai">Tunai (bayar ke pengelola, konfirmasi admin)</option>
                                            </select>
                                            <small id="extension-payment-note-{{ $booking->id }}" style="display:none;margin-top:6px;color:#6b7c72;font-size:12px">Voucher gratis dipilih: pembayaran otomatis Rp0.</small>
                                        </div>

                                        <div class="extension-estimate">
                                            <small>Estimasi biaya tambahan</small>
                                            <strong id="extension-price-{{ $booking->id }}">
                                                Rp {{ number_format($fieldPrice, 0, ',', '.') }}
                                            </strong>
                                        </div>

                                        <button class="ticket-btn" type="submit" id="extension-submit-{{ $booking->id }}">
                                            <i class="fa-solid fa-plus-circle"></i>
                                            Ajukan perpanjangan
                                        </button>
                                    </form>

                                    <div id="extension-availability-{{ $booking->id }}" style="margin-top:12px;font-size:12px;color:#475569;line-height:1.7"></div>
                                @else
                                    <div class="extension-pending">
                                        Harga lapangan belum tersedia. Silakan hubungi admin venue
                                        untuk mengonfirmasi harga perpanjangan.
                                    </div>
                                @endif
                            @endif
                        </section>
                    @endif

                    {{-- RESCHEDULE BOOKING --}}
                    @if($category === 'lunas' && $canExtendByTime)
                        @php
                            $isThisRescheduleTarget = (int) session('reschedule_booking_id') === (int) $booking->id;
                        @endphp
                        <section class="reschedule-panel no-print" id="reschedule-panel-{{ $booking->id }}">
                            <div class="rs-head" style="align-items:flex-start;">
                                <span class="rs-head-icon" style="display:inline-flex;align-items:center;justify-content:center;color:#fff;">
                                    <i class="fa-regular fa-calendar-days" style="color:#fff;font-size:18px;line-height:1;"></i>
                                </span>
                                <div style="flex:1;min-width:0;">
                                    <h4 style="margin:0;">Reschedule Booking</h4>
                                    <p style="margin:4px 0 0;">Pindah jadwal dengan durasi yang sama. Pengajuan dikonfirmasi admin venue.</p>
                                </div>
                                <span class="rs-chip" style="align-self:flex-start;white-space:nowrap;">Tanpa biaya</span>
                            </div>
                            <div class="rs-body">
                                <div class="rs-current" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;">
                                    <i class="fa-regular fa-calendar-check" style="color:#15803d;"></i>
                                    <span style="color:#64748b;font-weight:600;">Jadwal saat ini:</span>
                                    <strong style="color:#123d2c;">{{ $booking->booking_date?->translatedFormat('d M Y') }}, {{ substr((string) $booking->start_time, 0, 5) }}-{{ substr((string) $booking->end_time, 0, 5) }}</strong>
                                    <span class="rs-tag" style="display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-weight:800;">{{ max(1, (int) $booking->hours) }} jam</span>
                                    @if($booking->lapangan?->venue)
                                        <span class="rs-tag" style="display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;background:#eef4ff;color:#1d4ed8;font-weight:700;">
                                            Operasional Venue: {{ $booking->lapangan->venue->operating_hours_text }} ({{ $booking->lapangan->venue->operating_days_text }})
                                        </span>
                                    @endif
                                </div>

                                @if($pendingReschedule)
                                    <div class="rs-pending">
                                        <span class="rs-pending-icon"><i class="fa-solid fa-hourglass-half"></i></span>
                                        <div>
                                            <strong>Menunggu persetujuan admin venue</strong>
                                            <span>Pengajuan ke <b>{{ $pendingReschedule->requested_date?->translatedFormat('d M Y') }}, {{ substr((string) $pendingReschedule->requested_start_time, 0, 5) }}-{{ substr((string) $pendingReschedule->requested_end_time, 0, 5) }}</b>. Jadwal booking belum berubah sampai disetujui.</span>
                                        </div>
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('user.bookings.reschedule', $booking) }}" class="js-reschedule-form" data-hours="{{ max(1, (int) $booking->hours) }}" data-open="{{ substr((string) ($booking->lapangan?->venue?->opening_time ?? ''), 0, 5) }}" data-close="{{ substr((string) ($booking->lapangan?->venue?->closing_time ?? ''), 0, 5) }}" data-confirm="Ajukan reschedule ke jadwal baru ini? Admin venue akan meninjau pengajuanmu." data-confirm-title="Ajukan Reschedule" data-confirm-variant="success" data-confirm-button="Ya, Ajukan">
                                        @csrf
                                        <div class="rs-grid">
                                            <div class="rs-field">
                                                <label for="rs-date-{{ $booking->id }}">Tanggal Baru</label>
                                                <input class="input-ui {{ ($isThisRescheduleTarget && $errors->has('requested_date')) ? 'is-invalid' : '' }}" id="rs-date-{{ $booking->id }}" type="date" name="requested_date" min="{{ now()->toDateString() }}" value="{{ $isThisRescheduleTarget ? old('requested_date', now()->toDateString()) : now()->toDateString() }}" required>
                                            </div>
                                            <div class="rs-field">
                                                <label for="rs-start-{{ $booking->id }}">Jam Mulai</label>
                                                <input class="input-ui js-rs-start {{ ($isThisRescheduleTarget && $errors->has('requested_start_time')) ? 'is-invalid' : '' }}" id="rs-start-{{ $booking->id }}" type="time" name="requested_start_time" value="{{ $isThisRescheduleTarget ? old('requested_start_time', substr((string) $booking->start_time, 0, 5)) : substr((string) $booking->start_time, 0, 5) }}" required>
                                            </div>
                                            <div class="rs-field">
                                                <label for="rs-end-{{ $booking->id }}">Jam Selesai</label>
                                                <input class="input-ui js-rs-end {{ ($isThisRescheduleTarget && $errors->has('requested_end_time')) ? 'is-invalid' : '' }}" id="rs-end-{{ $booking->id }}" type="time" name="requested_end_time" value="{{ $isThisRescheduleTarget ? old('requested_end_time', substr((string) $booking->end_time, 0, 5)) : substr((string) $booking->end_time, 0, 5) }}" required readonly tabindex="-1" style="background:#f8fafc;color:#64748b;cursor:not-allowed;">
                                            </div>
                                            <div class="rs-field">
                                                <label for="rs-note-{{ $booking->id }}">Catatan (Opsional)</label>
                                                <input class="input-ui" id="rs-note-{{ $booking->id }}" type="text" name="note" maxlength="1000" value="{{ $isThisRescheduleTarget ? old('note') : '' }}" placeholder="Contoh: ada keperluan mendadak">
                                            </div>
                                        </div>
                                        <div class="rs-inline-warning" hidden role="status" style="display:none;">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                            <span></span>
                                        </div>
                                        <div class="rs-actions" style="margin-top:14px;">
                                            <button class="rs-submit" type="submit">
                                                <i class="fa-solid fa-paper-plane"></i>
                                                Ajukan Reschedule
                                            </button>
                                        </div>
                                        @if($isThisRescheduleTarget && (session('error') || $errors->any()))
                                            <div class="rs-alert error" role="alert" style="margin-top:12px;">
                                                <span class="rs-alert-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                                                <div>
                                                    <strong>Pengajuan Reschedule Belum Berhasil</strong>
                                                    @if(session('error'))
                                                        <div>{{ session('error') }}</div>
                                                    @else
                                                        @foreach($errors->all() as $error)
                                                            <div>{{ $error }}</div>
                                                        @endforeach
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </form>
                                @endif
                                @if($isThisRescheduleTarget && session('success'))
                                    <div class="rs-alert success" role="status">
                                        <span class="rs-alert-icon"><i class="fa-solid fa-circle-check"></i></span>
                                        <div>
                                            <strong>Pengajuan Reschedule Terkirim</strong>
                                            <div>{{ session('success') }}</div>
                                        </div>
                                    </div>
                                @endif
                                @if($reschedules->isNotEmpty())
                                    <div class="rs-history">
                                        <h5><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Reschedule</h5>
                                        @foreach($reschedules as $req)
                                            @php
                                                $reqClass = match($req->status) {
                                                    'Disetujui' => 'approved',
                                                    'Ditolak' => 'rejected',
                                                    'Kedaluwarsa' => 'expired',
                                                    default => 'pending',
                                                };
                                                $reqStyle = match($reqClass) {
                                                    'rejected' => 'border-color:#fecaca;background:#fff8f8;',
                                                    'expired' => 'border-color:#fde68a;background:#fffbeb;',
                                                    default => '',
                                                };
                                                $reqNoteColor = match($reqClass) {
                                                    'rejected' => '#b91c1c',
                                                    'expired' => '#92400e',
                                                    default => '#166534',
                                                };
                                                $reqNoteIcon = match($reqClass) {
                                                    'rejected' => 'fa-circle-xmark',
                                                    'expired' => 'fa-clock',
                                                    default => 'fa-circle-check',
                                                };
                                                $reqNoteLabel = match($reqClass) {
                                                    'rejected' => 'Penolakan',
                                                    'expired' => 'Kedaluwarsa',
                                                    default => 'Admin',
                                                };
                                            @endphp
                                            <div class="rs-history-item" style="{{ $reqStyle }}">
                                                <div>
                                                    <strong>{{ $req->requested_date?->translatedFormat('d M Y') }}, {{ substr((string) $req->requested_start_time, 0, 5) }}-{{ substr((string) $req->requested_end_time, 0, 5) }}</strong>
                                                    <small>Diajukan {{ $req->created_at?->format('d M Y, H:i') ?? '-' }}</small>
                                                    @if($req->note)<small>Catatan kamu: {{ $req->note }}</small>@endif
                                                    @if($req->admin_note)
                                                        <small style="color:{{ $reqNoteColor }};font-weight:700;">
                                                            <i class="fa-solid {{ $reqNoteIcon }}"></i>
                                                            Alasan {{ $reqNoteLabel }}: {{ $req->admin_note }}
                                                        </small>
                                                    @elseif($reqClass === 'rejected' || $reqClass === 'expired')
                                                        <small style="color:{{ $reqNoteColor }};font-weight:600;">
                                                            <i class="fa-solid {{ $reqNoteIcon }}"></i>
                                                            {{ $reqClass === 'expired' ? 'Permintaan kedaluwarsa karena jadwal booking awal sudah dimulai atau terlewat.' : 'Ditolak oleh admin venue (jadwal di luar operasional atau slot tidak tersedia).' }}
                                                        </small>
                                                    @endif
                                                </div>
                                                <span class="rs-status {{ $reqClass }}">{{ strtoupper($req->status) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </section>
                    @endif

                    {{-- RIWAYAT PERPANJANGAN --}}
                    @if($extensions->isNotEmpty())
                        <div class="extension-history">
                            <h5>
                                <i class="fa-solid fa-clock-rotate-left"></i>
                                Riwayat Perpanjangan
                            </h5>

                            @foreach($extensions->sortByDesc('created_at') as $extension)
                                @php
                                    $extensionPayment = $extension->payment;

                                    $extensionPaymentStatus = strtolower((string) (
                                        $extensionPayment?->status ?? $extension->status
                                    ));

                                    $extensionPaid = in_array($extensionPaymentStatus, [
                                        'lunas','selesai','settlement','capture','success'
                                    ]);

                                    $extensionFailed = in_array($extensionPaymentStatus, [
                                        'gagal','failed','deny','cancel','expire','expired','dibatalkan'
                                    ]);

                                    $extensionStatus = $extensionPaid
                                        ? 'Lunas'
                                        : ($extensionFailed ? 'Gagal / Dibatalkan' : ($extension->status ?? 'Menunggu'));

                                    $extensionBadge = $extensionPaid
                                        ? 'paid'
                                        : ($extensionFailed ? 'failed' : 'neutral');
                                @endphp

                                <div class="extension-item">
                                    <div class="extension-item-info">
                                        <strong>
                                            Tambah {{ $extension->hours }} jam
                                            - {{ substr((string) $extension->previous_end_time, 0, 5) }}
                                            – {{ substr((string) $extension->new_end_time, 0, 5) }}
                                        </strong>

                                        <small>
                                            Diajukan {{ $extension->created_at?->format('d M Y, H:i') ?? '-' }}
                                            - {{ $extensionPayment?->method ?? $extension->payment_method ?? '-' }}
                                        </small>

                                        <span class="extension-badge {{ $extensionBadge }}">
                                            {{ strtoupper($extensionStatus) }}
                                        </span>
                                    </div>

                                    <div class="extension-item-right">
                                        <strong>
                                            Rp {{ number_format((float) $extension->amount, 0, ',', '.') }}
                                        </strong>
                                        <small>
                                            {{ $extensionPayment?->paid_at?->format('d M Y, H:i') ?? 'Belum dibayar' }}
                                        </small>
                                        @if($extensionPayment)
                                            <a class="extension-receipt-link no-print" href="{{ route('user.bookings.receipt', $extensionPayment) }}" target="_blank" rel="noopener">
                                                <i class="fa-solid {{ $extensionPaid ? 'fa-print' : 'fa-file-invoice' }}"></i>
                                                {{ $extensionPaid ? 'Cetak Struk' : 'Lihat Tagihan' }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- ULASAN --}}
                    @if($category === 'selesai')
                        @php
                            $existingReview = ($reviewedBookings ?? collect())->get($booking->id);
                        @endphp
                        @if($existingReview)
                            <div class="ticket-review no-print" style="display:block;background:#f7fbf8;border:1px solid #dbece3;border-radius:12px;padding:14px 16px">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:8px">
                                    <strong style="font-size:13px;color:#173b2b"><i class="fa-solid fa-circle-check" style="color:#16a34a"></i> Ulasan kamu sudah terkirim</strong>
                                    <span style="color:#f0a927;font-size:13px" aria-label="Rating {{ (int) $existingReview->rating }} dari 5">
                                        @for($i=1;$i<=5;$i++)
                                            <i class="fa-{{ $i <= (int) $existingReview->rating ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
                                        @endfor
                                        <span style="color:#64748b;font-size:12px;font-weight:700;margin-left:4px">{{ (int) $existingReview->rating }}/5</span>
                                    </span>
                                </div>
                                <p style="margin:0;color:#4f6359;font-size:13px;line-height:1.7;white-space:pre-line">{{ $existingReview->message }}</p>
                                @if($existingReview->reply_message)
                                    <div style="margin-top:10px;padding:10px 12px;border-left:3px solid #0b8b55;background:#eff9f2;border-radius:0 10px 10px 0;font-size:12px;color:#315743;line-height:1.6">
                                        <strong style="display:block;color:#087847;margin-bottom:2px"><i class="fa-solid fa-reply"></i> Balasan venue</strong>
                                        {{ $existingReview->reply_message }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <form method="POST"
                                  action="{{ route('user.reviews.store', $booking) }}"
                                  class="ticket-review no-print"
                                  style="display:block">
                                @csrf

                                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px">
                                    <label style="margin:0;font-size:13px;font-weight:800;color:#173b2b">Beri ulasan untuk lapangan ini</label>
                                    <span style="font-size:11px;color:#718078">1 ulasan per booking</span>
                                </div>

                                <div class="review-star-picker" data-star-picker>
                                    @for($r = 5; $r >= 1; $r--)
                                        @php $labels = [5=>'Sangat puas',4=>'Puas',3=>'Cukup',2=>'Kurang',1=>'Tidak puas']; @endphp
                                        <input type="radio" id="rating-{{ $booking->id }}-{{ $r }}" name="rating" value="{{ $r }}" {{ $r === 5 ? 'checked' : '' }} required>
                                        <label for="rating-{{ $booking->id }}-{{ $r }}" title="{{ $r }} - {{ $labels[$r] }}">
                                            <i class="fa-solid fa-star" aria-hidden="true"></i>
                                            <span class="sr-only">{{ $r }} bintang</span>
                                        </label>
                                    @endfor
                                </div>
                                <div style="font-size:12px;color:#64748b;margin:-2px 0 10px">Pilih bintang sesuai pengalaman bermainmu.</div>

                                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:stretch">
                                    <input name="message" maxlength="1500"
                                           placeholder="Ceritakan pengalamanmu (kebersihan, fasilitas, pelayanan, dll)..." required
                                           style="flex:1;min-width:220px">
                                    <button class="ticket-btn" type="submit" style="white-space:nowrap">
                                        <i class="fa-solid fa-paper-plane"></i> Kirim ulasan
                                    </button>
                                </div>
                            </form>
                        @endif
                    @endif
                </div>

                <div class="ticket-divider"></div>

                {{-- PEMBAYARAN BOOKING UTAMA --}}
                <div class="ticket-payment">
                    <div class="ticket-payment-head">
                        <h4><i class="fa-solid fa-receipt"></i> Rincian pembayaran</h4>
                        <span class="ticket-code">
                            PAY-{{ str_pad((string) ($payment?->id ?? 0), 5, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>

                    <div class="ticket-payment-grid">
                        <div>
                            <small>METODE</small>
                            <strong>{{ $method }}</strong>
                        </div>
                        <div>
                            <small>STATUS PEMBAYARAN</small>
                            <strong>{{ $payment?->status ?? $booking->status ?? 'Menunggu' }}</strong>
                        </div>
                        <div>
                            <small>NOMINAL DIBAYAR</small>
                            <strong class="ticket-total">
                                Rp {{ number_format((float) ($payment?->amount ?? $booking->total_price), 0, ',', '.') }}
                            </strong>
                        </div>
                        <div>
                            <small>WAKTU PEMBAYARAN</small>
                            <strong>{{ $payment?->paid_at?->format('d M Y, H:i') ?? 'Belum tercatat' }}</strong>
                        </div>
                        <div>
                            <small>ID TRANSAKSI MIDTRANS</small>
                            <strong>{{ $payment?->transaction_id ?: 'Belum tersedia' }}</strong>
                        </div>
                        <div>
                            <small>NAMA PEMESAN</small>
                            <strong>{{ $booking->user?->name ?? $user->name ?? '-' }}</strong>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="ticket-empty">
                <i class="fa-regular fa-calendar-xmark"></i>
                <strong>Belum ada booking di kategori ini</strong>
                Semua booking yang kamu buat akan tampil di sini, termasuk yang masih menunggu pembayaran.

                <div style="margin-top:16px">
                    <a class="ticket-btn" href="{{ route('user.venues') }}">Cari venue</a>
                </div>
            </div>
        @endforelse
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const fmt = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(n || 0)));

    document.querySelectorAll('.extension-form').forEach(function (form) {
        const select = form.querySelector('select[name="hours"]');
        const priceElement = form.querySelector('[id^="extension-price-"]');
        const bookingId = (select?.id || '').replace('extension-hours-', '');
        const availabilityEl = document.getElementById('extension-availability-' + bookingId);
        const submitBtn = document.getElementById('extension-submit-' + bookingId);
        const availabilityUrl = form.dataset.availabilityUrl;
        const bookingDate = form.dataset.bookingDate;
        const endTime = (form.dataset.endTime || '').substring(0, 5);
        const hourlyPrice = Number(form.dataset.hourlyPrice || 0);

        if (!select || !priceElement) return;

        let slots = [];
        let loading = false;
        let loadError = false;

        function setStatus(html, ok) {
            if (availabilityEl) {
                availabilityEl.innerHTML = html;
                availabilityEl.style.color = ok ? '#166534' : '#991b1b';
            }
            if (submitBtn) {
                submitBtn.disabled = !ok || loading;
                submitBtn.style.opacity = (!ok || loading) ? '0.6' : '';
                submitBtn.style.cursor = (!ok || loading) ? 'not-allowed' : '';
            }
        }

        function render() {
            const hours = Math.max(1, Number(select.value || 1));
            const needed = [];
            let cursor = endTime;
            for (let i = 0; i < hours; i++) {
                const [h, m] = cursor.split(':').map(Number);
                const startMin = h * 60 + (m || 0);
                const endMin = startMin + 60;
                const s = String(Math.floor(startMin / 60)).padStart(2, '0') + ':' + String(startMin % 60).padStart(2, '0');
                const e = String(Math.floor(endMin / 60)).padStart(2, '0') + ':' + String(endMin % 60).padStart(2, '0');
                needed.push({ start: s, end: e });
                cursor = e;
            }

            if (!availabilityUrl || !bookingDate) {
                priceElement.textContent = fmt(hourlyPrice * hours);
                setStatus('<span style="color:#92400e"><i class="fa-solid fa-circle-info"></i> Cek ketersediaan tidak tersedia. Sistem tetap akan memvalidasi saat pengajuan.</span>', true);
                return;
            }

            if (loading) {
                priceElement.textContent = fmt(hourlyPrice * hours);
                setStatus('<i class="fa-solid fa-spinner fa-spin"></i> Mengecek ketersediaan jam perpanjangan...', false);
                return;
            }

            if (loadError) {
                priceElement.textContent = fmt(hourlyPrice * hours);
                setStatus('<span style="color:#92400e"><i class="fa-solid fa-triangle-exclamation"></i> Gagal memuat ketersediaan. Coba ubah durasi atau refresh halaman.</span>', false);
                return;
            }

            let total = 0;
            let ok = true;
            const lines = [];

            for (const n of needed) {
                const slot = slots.find(s => String(s.start_time).substring(0,5) === n.start);
                if (!slot) {
                    ok = false;
                    total += hourlyPrice;
                    lines.push('<div><span style="color:#991b1b">●</span> ' + n.start + '–' + n.end + ': tidak tersedia / di luar jam operasional</div>');
                    continue;
                }
                total += Number(slot.price || 0);
                if (slot.blocked) {
                    ok = false;
                    lines.push('<div><span style="color:#92400e">●</span> ' + n.start + '–' + n.end + ': diblokir pengelola venue (' + fmt(slot.price) + ')</div>');
                } else if (slot.booked) {
                    ok = false;
                    lines.push('<div><span style="color:#991b1b">●</span> ' + n.start + '–' + n.end + ': sudah dibooking (' + fmt(slot.price) + ')</div>');
                } else {
                    lines.push('<div><span style="color:#166534">●</span> ' + n.start + '–' + n.end + ': tersedia (' + fmt(slot.price) + ')</div>');
                }
            }

            priceElement.textContent = fmt(total);
            const head = ok
                ? '<div style="font-weight:700;margin-bottom:4px;color:#166534"><i class="fa-solid fa-circle-check"></i> Slot perpanjangan tersedia</div>'
                : '<div style="font-weight:700;margin-bottom:4px;color:#991b1b"><i class="fa-solid fa-circle-xmark"></i> Ada jam perpanjangan yang tidak bisa dipilih</div>';
            setStatus(head + lines.join(''), ok);
        }

        async function load() {
            if (!availabilityUrl || !bookingDate) { render(); return; }
            loading = true;
            loadError = false;
            render();
            try {
                const url = new URL(availabilityUrl, window.location.origin);
                url.searchParams.set('date', bookingDate);
                const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                slots = Array.isArray(data.slots) ? data.slots : [];
            } catch (e) {
                slots = [];
                loadError = true;
            } finally {
                loading = false;
                render();
            }
        }

        form.addEventListener('submit', function (e) {
            if (submitBtn && submitBtn.disabled) { e.preventDefault(); return; }
            if (form.dataset.asConfirmed === '1') { delete form.dataset.asConfirmed; return; }
            e.preventDefault();
            const paymentMethod = form.querySelector('select[name="payment_method"]')?.value || 'Midtrans';
            const msg = paymentMethod === 'Tunai'
                ? 'Ajukan perpanjangan dengan pembayaran Tunai? Slot akan diblokir sementara selama 10 menit menunggu pembayaran/konfirmasi.'
                : 'Ajukan perpanjangan booking dan lanjutkan pembayaran Midtrans?';
            window.asConfirm({
                title: 'Ajukan Perpanjangan',
                message: msg,
                variant: 'success',
                confirmText: 'Ya, Ajukan'
            }).then(function (ok) {
                if (!ok) return;
                form.dataset.asConfirmed = '1';
                if (typeof form.requestSubmit === 'function') form.requestSubmit(submitBtn || undefined);
                else form.submit();
            });
        });

        select.addEventListener('change', render);
        load();
    });
});
</script>
<script>
document.addEventListener('change', function(e){
  if(!e.target.classList.contains('extension-voucher-select')) return;
  const opt = e.target.options[e.target.selectedIndex];
  const hours = opt?.dataset?.freeHours;
  const hoursSel = document.getElementById(e.target.dataset.hoursTarget);
  const paySel = document.getElementById(e.target.dataset.paymentTarget);
  const noteEl = document.getElementById((e.target.dataset.paymentTarget || '').replace('extension-payment-','extension-payment-note-'));
  if(hours && hoursSel){
    hoursSel.value = hours;
    [...hoursSel.options].forEach(o => { o.disabled = o.value !== String(hours); });
  } else if(hoursSel) {
    [...hoursSel.options].forEach(o => { o.disabled = false; });
  }
  if(paySel){
    if(e.target.value){
      // Voucher dipilih: kirim value Voucher secara internal, tapi UI pembayaran disembunyikan.
      let hiddenVoucherOpt = paySel.querySelector('option[value="Voucher"]');
      if(!hiddenVoucherOpt){ hiddenVoucherOpt = document.createElement('option'); hiddenVoucherOpt.value='Voucher'; hiddenVoucherOpt.text='Voucher (gratis)'; paySel.appendChild(hiddenVoucherOpt); }
      paySel.value = 'Voucher';
      paySel.disabled = true;
      if(noteEl) noteEl.style.display = 'block';
    } else {
      paySel.disabled = false;
      if(paySel.value === 'Voucher'){ paySel.value = 'Midtrans'; }
      const hiddenVoucherOpt = paySel.querySelector('option[value="Voucher"]');
      if(hiddenVoucherOpt) hiddenVoucherOpt.remove();
      if(noteEl) noteEl.style.display = 'none';
    }
  }
});
// before submit, ensure disabled select value is submitted
document.addEventListener('submit', function(e){
  const form = e.target;
  if(!form.classList || !form.classList.contains('extension-form')) return;
  form.querySelectorAll('select[disabled]').forEach(s => { s.disabled = false; });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function pad(n){ return String(n).padStart(2,'0'); }
    function tick() {
        const now = new Date();
        document.querySelectorAll('.js-payment-countdown').forEach(function(el){
            const exp = new Date(el.dataset.expiredAt);
            if (isNaN(exp.getTime())) return;
            const diff = exp - now;
            const bookingId = el.dataset.bookingId;
            const extId = el.dataset.extId;
            const payForm = bookingId ? document.querySelector('.js-pay-form[data-booking-id="'+bookingId+'"]') : null;
            const extPay = extId ? document.querySelector('.js-ext-pay[data-ext-id="'+extId+'"]') : null;
            if (diff <= 0) {
                el.textContent = 'Kedaluwarsa';
                el.style.color = '#b91c1c';
                if (payForm) payForm.style.display = 'none';
                if (extPay) extPay.style.display = 'none';
                const card = el.closest('.ticket-card');
                if (card && !card.dataset.expiredMarked && bookingId) {
                    card.dataset.expiredMarked = '1';
                    const badge = card.querySelector('.ticket-status');
                    if (badge) { badge.className = 'ticket-status neutral'; badge.innerHTML = '<i class="fa-solid fa-clock"></i> KEDALUWARSA'; }
                }
                return;
            }
            const totalSec = Math.floor(diff/1000);
            const m = Math.floor(totalSec/60);
            const s = totalSec % 60;
            el.textContent = pad(m) + ':' + pad(s);
            if (totalSec <= 60) el.style.color = '#b91c1c';
        });
    }
    tick();
    setInterval(tick, 1000);
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-reschedule-form').forEach(function (form) {
        const hours = Math.max(1, parseInt(form.dataset.hours || '1', 10) || 1);
        const startInput = form.querySelector('.js-rs-start');
        const endInput = form.querySelector('.js-rs-end');
        const dateInput = form.querySelector('input[type="date"]');
        const warning = form.querySelector('.rs-inline-warning');
        if (!startInput || !endInput) return;

        const toMinutes = function (value) {
            const parts = (value || '').split(':');
            if (parts.length < 2) return null;
            const h = parseInt(parts[0], 10);
            const m = parseInt(parts[1], 10);
            if (!Number.isFinite(h) || !Number.isFinite(m)) return null;
            return (h * 60) + m;
        };
        const pad2 = function (n) { return String(n).padStart(2, '0'); };
        const showWarning = function (message) {
            if (!warning) return;
            const textEl = warning.querySelector('span');
            if (!message) {
                warning.hidden = true;
                warning.style.display = 'none';
                if (textEl) textEl.textContent = '';
                return;
            }
            if (textEl) textEl.textContent = message;
            warning.hidden = false;
            warning.style.display = 'flex';
        };
        const normalizeClose = function (openMin, closeMin) {
            if (openMin === null || closeMin === null) return closeMin;
            // 00:00 = akhir hari (24:00)
            if (closeMin === 0) return 24 * 60;
            // Tutup lintas hari (mis. buka 08:00 tutup 01:00)
            if (closeMin <= openMin) return closeMin + 24 * 60;
            return closeMin;
        };
        const validateOperationalHours = function () {
            if (!warning) return true;
            const openMin = toMinutes(form.dataset.open);
            const closeRaw = toMinutes(form.dataset.close);
            const closeMin = normalizeClose(openMin, closeRaw);

            const start = toMinutes(startInput.value);
            const endRaw = toMinutes(endInput.value);
            if (start === null || endRaw === null) {
                showWarning('');
                return true;
            }

            // Hitung end sebagai menit absolut dari start + durasi (sumber kebenaran = start + hours)
            const expectedEnd = start + (hours * 60);
            const endDisplayMin = ((expectedEnd % (24 * 60)) + (24 * 60)) % (24 * 60);
            const expectedEndLabel = pad2(Math.floor(endDisplayMin / 60)) + ':' + pad2(endDisplayMin % 60);

            // Jika jam tutup venue tidak tersedia, tetap pastikan durasi tidak ngawur.
            if (openMin === null || closeMin === null) {
                if (endInput.value !== expectedEndLabel) {
                    showWarning('Jam selesai tidak sesuai dengan durasi booking (' + hours + ' jam).');
                    return false;
                }
                showWarning('');
                return true;
            }

            const hoursText = (form.dataset.open || '-') + ' - ' + (form.dataset.close || '-') + ' WIB';
            const maxStart = closeMin - (hours * 60);

            if (dateInput && dateInput.value) {
                const now = new Date();
                const todayStr = [now.getFullYear(), pad2(now.getMonth() + 1), pad2(now.getDate())].join('-');
                if (dateInput.value === todayStr) {
                    const nowMin = now.getHours() * 60 + now.getMinutes();
                    // Jika hari ini dan sudah melewati waktu terakhir yang memungkinkan mulai
                    if (nowMin >= Math.min(closeMin, 24 * 60)) {
                        showWarning('Reschedule tidak dapat dilakukan karena sudah melewati jam operasional venue (' + hoursText + '). Silakan pilih tanggal lain.');
                        return false;
                    }
                }
            }

            if (start < openMin) {
                showWarning('Jam mulai (' + startInput.value + ' WIB) lebih awal dari jam buka venue. Pilih jam mulai dalam rentang ' + hoursText + '.');
                return false;
            }

            if (start > maxStart) {
                const maxStartLabel = pad2(Math.floor(((maxStart % (24 * 60)) + (24 * 60)) % (24 * 60) / 60)) + ':' + pad2(((maxStart % (24 * 60)) + (24 * 60)) % 60);
                showWarning('Jam mulai terlalu mepet. Untuk durasi ' + hours + ' jam, jam mulai maksimal adalah ' + maxStartLabel + ' WIB agar tidak melewati jam tutup venue (' + hoursText + ').');
                return false;
            }

            // Pastikan input end sesuai durasi (anti manipulasi)
            if (endInput.value !== expectedEndLabel) {
                endInput.value = expectedEndLabel;
            }

            showWarning('');
            return true;
        };

        const syncEndTime = function () {
            const start = toMinutes(startInput.value);
            if (start === null) return;
            const totalMin = start + (hours * 60);
            const endMin = ((totalMin % (24 * 60)) + (24 * 60)) % (24 * 60); // 24-jam, termasuk lewat tengah malam
            const eh = pad2(Math.floor(endMin / 60));
            const em = pad2(endMin % 60);
            endInput.value = eh + ':' + em;
        };

        // Pastikan end time terkunci (readonly sudah ada, ini pengaman ekstra)
        endInput.readOnly = true;
        endInput.setAttribute('tabindex', '-1');

        startInput.addEventListener('change', function () {
            syncEndTime();
            validateOperationalHours();
        });
        startInput.addEventListener('input', function () {
            syncEndTime();
            validateOperationalHours();
        });
        if (dateInput) dateInput.addEventListener('change', validateOperationalHours);

        // Inisialisasi awal
        syncEndTime();
        validateOperationalHours();

        // Cegah submit jika melewati jam operasional
        form.addEventListener('submit', function (e) {
            syncEndTime();
            const ok = validateOperationalHours();
            if (!ok) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });
});
</script>

@if(session('reschedule_booking_id'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const panel = document.getElementById('reschedule-panel-{{ (int) session('reschedule_booking_id') }}');
    if (panel) {
        panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>
@endif

@endsection
