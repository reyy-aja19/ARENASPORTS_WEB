@extends('layouts.user')
@section('content')
@php
    $redeemedId = session('redeemed_id');
    $highlightRedemption = $redeemedId ? $redemptions->firstWhere('id', $redeemedId) : $redemptions->first();
    $statusClass = function ($status) {
        return match ($status) {
            'Terverifikasi', 'Terpakai', 'Aktif' => 'is-ok',
            'Ditolak', 'Kedaluwarsa' => 'is-bad',
            default => 'is-wait',
        };
    };
    $statusLabel = function ($redemption) {
        $status = $redemption->status ?? 'Menunggu Verifikasi';
        if ($redemption->isExpired() && !in_array($status, ['Terverifikasi','Terpakai','Ditolak'])) {
            $status = 'Kedaluwarsa';
        }
        return $status;
    };
    $activeVouchers = $redemptions->filter(function ($item) use ($statusLabel) {
        $status = $statusLabel($item);
        $isVoucher = $item->reward?->is_voucher;
        return $isVoucher && !$item->used_at && in_array($status, ['Aktif', 'Terverifikasi']) && !$item->isExpired();
    })->values();
@endphp

<style>
    .rw,.rw-modal{--g:#15803D;--gd:#166534;--gdark:#064E3B;--ink:#173b2b;--muted:#6b7c72;--line:#e6ece8}
    .rw{max-width:1400px;margin:0 auto;padding:18px 24px 56px;color:var(--ink)}
    .rw *{box-sizing:border-box}
    .rw a{text-decoration:none}
    .rw-hero{position:relative;overflow:hidden;display:grid;grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr);gap:24px;align-items:end;padding:34px 34px;border-radius:24px;background:linear-gradient(135deg,#064E3B 0%,#166534 58%,#1a7a45 100%);color:#fff;box-shadow:0 14px 34px rgba(6,78,59,.18)}
    .rw-hero:before{content:"";position:absolute;right:-60px;top:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.05)}
    .rw-hero:after{content:"";position:absolute;right:18%;bottom:-90px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.04)}
    .rw-kicker{display:inline-flex;align-items:center;gap:8px;padding:7px 12px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#d7f2e2}
    .rw-hero h1{margin:16px 0 10px;font-size:clamp(30px,4vw,48px);line-height:1.08;font-weight:850;letter-spacing:-.03em;max-width:720px}
    .rw-hero p{margin:0;max-width:680px;color:rgba(255,255,255,.84);font-size:15px;line-height:1.8}
    .rw-hero-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}
    .rw-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:46px;padding:0 18px;border-radius:12px;border:1px solid transparent;font-size:13px;font-weight:800;cursor:pointer;transition:.2s}
    .rw-btn.primary{background:#fff;color:#0f5a37}
    .rw-btn.primary:hover{transform:translateY(-1px);box-shadow:0 8px 18px rgba(0,0,0,.12)}
    .rw-btn.ghost{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.22);color:#fff}
    .rw-points-panel{position:relative;z-index:1;justify-self:end;width:min(100%,340px);padding:24px;border-radius:20px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);backdrop-filter:blur(4px)}
    .rw-points-label{font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#cfead9}
    .rw-points-value{display:flex;align-items:flex-end;gap:10px;margin-top:10px}
    .rw-points-value strong{font-size:46px;line-height:1;font-weight:900;color:#fff}
    .rw-points-value span{padding-bottom:6px;color:#dcefe4;font-size:14px;font-weight:700}
    .rw-points-note{margin-top:14px;padding-top:14px;border-top:1px solid rgba(255,255,255,.14);color:rgba(255,255,255,.8);font-size:12px;line-height:1.7}
    .rw-balance-list{display:grid;gap:8px;margin-top:14px}
    .rw-balance-item{display:flex;justify-content:space-between;gap:12px;font-size:12px;color:#e8f5ec}
    .rw-balance-item b{color:#fff}

    .rw-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:20px}
    .rw-stat{display:flex;align-items:flex-start;gap:14px;padding:20px;border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 5px 16px rgba(22,53,36,.04)}
    .rw-stat-icon{width:44px;height:44px;display:grid;place-items:center;border-radius:12px;background:#edf7f0;color:var(--g);font-size:16px;flex:0 0 44px}
    .rw-stat strong{display:block;color:#183d2b;font-size:24px;line-height:1.1;font-weight:850}
    .rw-stat span{display:block;margin-top:5px;color:#73827a;font-size:12px;line-height:1.6}

    .rw-section{margin-top:34px}
    .rw-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:18px;flex-wrap:wrap}
    .rw-k{display:block;margin-bottom:5px;color:var(--g);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
    .rw-title{margin:0;color:#173b2b;font-size:28px;font-weight:850;letter-spacing:-.02em}
    .rw-sub{margin:6px 0 0;color:#74837a;font-size:13px;line-height:1.7}

    .rw-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}
    .rw-card{display:flex;flex-direction:column;overflow:hidden;border:1px solid #e3ece6;border-radius:18px;background:#fff;box-shadow:0 6px 18px rgba(22,53,36,.05)}
    .rw-card-media{position:relative;aspect-ratio:4/3.2;background:linear-gradient(135deg,#eef6f1,#dfeee5);overflow:hidden}
    .rw-card-media img{width:100%;height:100%;object-fit:cover;display:block}
    .rw-card-media .rw-placeholder{width:100%;height:100%;display:grid;place-items:center;color:#6a9a7d;font-size:42px}
    .rw-badge-type{position:absolute;top:12px;left:12px;padding:7px 10px;border-radius:999px;background:rgba(255,255,255,.94);color:#1f5a3d;font-size:10px;font-weight:800;box-shadow:0 4px 10px rgba(0,0,0,.06)}
    .rw-card-body{display:flex;flex-direction:column;gap:10px;padding:18px;flex:1}
    .rw-meta{display:flex;gap:8px;flex-wrap:wrap}
    .rw-pill{display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border-radius:999px;background:#f3f8f5;color:#446a56;font-size:10px;font-weight:800}
    .rw-pill.point{background:#f0faf3;color:#166534}
    .rw-pill.warn{background:#fff8e7;color:#a16207}
    .rw-card h3{margin:0;color:#173b2b;font-size:18px;line-height:1.35;font-weight:850}
    .rw-card p{margin:0;color:#6f7f76;font-size:12px;line-height:1.75}
    .rw-provider{font-size:11px;color:#73827a}
    .rw-provider strong{color:#355647}
    .rw-card-foot{margin-top:auto;padding-top:14px;border-top:1px solid #edf2ee;display:grid;gap:10px}
    .rw-need{display:flex;justify-content:space-between;gap:10px;font-size:12px;color:#6f7f76}
    .rw-need strong{color:#173b2b}
    .rw-redeem{min-height:44px;border:0;border-radius:12px;background:var(--g);color:#fff;font:inherit;font-size:13px;font-weight:800;cursor:pointer}
    .rw-redeem:hover:not(:disabled){background:var(--gd)}
    .rw-redeem:disabled{background:#dbe5df;color:#7f8d86;cursor:not-allowed}

    .rw-panel{border:1px solid var(--line);border-radius:18px;background:#fff;box-shadow:0 6px 18px rgba(22,53,36,.04);overflow:hidden}
    .rw-highlight{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:24px;align-items:center;padding:24px}
    .rw-highlight h3{margin:0;color:#173b2b;font-size:20px;font-weight:850}
    .rw-highlight p{margin:6px 0 0;color:#708079;font-size:13px;line-height:1.7}
    .rw-code{display:inline-block;margin-top:12px;padding:10px 12px;border-radius:10px;background:#f5faf7;border:1px solid #deebe3;font-family:ui-monospace,SFMono-Regular,monospace;font-size:13px;color:#234634;font-weight:700}
    .rw-qr{padding:14px;border:1px solid #e5ece7;border-radius:16px;background:#fff;justify-self:end}
    .rw-qr img{display:block;width:160px;height:160px}

    .rw-history{display:grid;gap:14px;padding:18px}
    .rw-history-item{display:grid;grid-template-columns:88px minmax(0,1fr) auto;gap:16px;align-items:start;padding:16px;border:1px solid #e8eeea;border-radius:16px;background:#fbfdfc}
    .rw-history-img{width:88px;height:88px;border-radius:14px;overflow:hidden;background:#eef6f1;display:grid;place-items:center;color:#6a9a7d}
    .rw-history-img img{width:100%;height:100%;object-fit:cover;display:block}
    .rw-history h4{margin:0;color:#173b2b;font-size:16px;font-weight:800}
    .rw-history-meta{display:flex;flex-wrap:wrap;gap:8px 14px;margin-top:8px;color:#718079;font-size:12px;line-height:1.7}
    .rw-history-meta span{display:inline-flex;align-items:center;gap:6px}
    .rw-status{display:inline-flex;align-items:center;padding:7px 10px;border-radius:999px;font-size:10px;font-weight:800;white-space:nowrap}
    .rw-status.is-wait{background:#fff8e8;color:#a16207}
    .rw-status.is-ok{background:#ecfdf3;color:#166534}
    .rw-status.is-bad{background:#fef2f2;color:#b91c1c}
    .rw-history-right{display:grid;gap:10px;justify-items:end}
    .rw-qr-mini{padding:8px;border:1px solid #e7ece9;border-radius:12px;background:#fff}
    .rw-qr-mini img{width:92px;height:92px;display:block}
    .rw-empty{padding:32px 20px;text-align:center;color:#74837a}
    .rw-empty i{display:block;font-size:34px;color:#9bb7a7;margin-bottom:10px}
    .rw-empty strong{display:block;color:#294739;margin-bottom:4px}

    /* modal */
    .rw-modal{display:none;position:fixed;inset:0;z-index:10050;background:rgba(15,23,42,.42);padding:20px;align-items:center;justify-content:center}
    .rw-modal.show{display:flex}
    .rw-modal-card{width:min(100%,560px);background:#fff;border-radius:20px;border:1px solid #e5ece7;box-shadow:0 20px 60px rgba(0,0,0,.18);overflow:hidden}
    .rw-modal-head{display:flex;justify-content:space-between;gap:16px;padding:20px 22px;border-bottom:1px solid #edf2ee}
    .rw-modal-head h3{margin:0;color:#173b2b;font-size:20px;font-weight:850}
    .rw-modal-close{width:36px;height:36px;border:0;border-radius:10px;background:#f5f7f6;color:#5f6f68;font-size:20px;cursor:pointer}
    .rw-modal-body{padding:22px}
    .rw-modal-reward{display:flex;gap:16px;align-items:center;margin-bottom:18px}
    .rw-modal-reward img,.rw-modal-reward .ph{width:84px;height:84px;border-radius:14px;object-fit:cover;background:#eef6f1;display:grid;place-items:center;color:#6a9a7d;flex:0 0 84px}
    .rw-modal-reward h4{margin:0;color:#173b2b;font-size:18px;font-weight:800}
    .rw-modal-reward p{margin:5px 0 0;color:#72817a;font-size:12px;line-height:1.7}
    .rw-modal-rows{display:grid;gap:0;border:1px solid #edf2ee;border-radius:14px;overflow:hidden}
    .rw-modal-row{display:flex;justify-content:space-between;gap:16px;padding:12px 14px;background:#fff;border-bottom:1px solid #edf2ee;font-size:13px}
    .rw-modal-row:last-child{border-bottom:0}
    .rw-modal-row span{color:#708079}
    .rw-modal-row strong{color:#173b2b}
    .rw-modal-note{margin-top:14px;padding:12px 14px;border-radius:12px;background:#f7fbf8;border:1px solid #e3eee7;color:#5f7268;font-size:12px;line-height:1.7}
    .rw-modal-foot{display:flex;justify-content:flex-end;gap:10px;padding:18px 22px;border-top:1px solid #edf2ee;background:#fafcfb}
    .rw-btn-muted{background:#f3f5f4;color:#52625a;border:1px solid #e5e9e7}
    .rw-btn-green{background:#15803D;background:var(--g);color:#fff;border:1px solid #15803D}
    .rw-btn-green:hover:not(:disabled){background:#166534}
    .rw-btn-green:disabled{background:#c7d6ce;color:#7f8d86;cursor:not-allowed;border-color:#c7d6ce}

    @media(max-width:1100px){.rw-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:860px){.rw{padding:12px 16px 42px}.rw-hero{grid-template-columns:1fr;padding:26px}.rw-points-panel{justify-self:stretch;width:100%}.rw-stats{grid-template-columns:1fr}.rw-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.rw-highlight{grid-template-columns:1fr}.rw-qr{justify-self:start}.rw-history-item{grid-template-columns:72px minmax(0,1fr)}.rw-history-right{grid-column:1/-1;justify-items:start}}
    @media(max-width:560px){.rw{padding:8px 12px 36px}.rw-hero h1{font-size:34px}.rw-grid{grid-template-columns:1fr}.rw-history-item{grid-template-columns:1fr}.rw-history-img{width:100%;height:180px}.rw-modal-foot{flex-direction:column}.rw-btn{width:100%}}
</style>

<div class="rw">
    <section class="rw-hero" aria-label="Arena Rewards">
        <div>
            <span class="rw-kicker"><i class="fa-solid fa-award" aria-hidden="true"></i> Arena Rewards</span>
            <h1>Setiap Aktivitas Punya Reward</h1>
            <p>Kumpulkan poin dari aktivitas olahraga dan tukarkan dengan hadiah menarik dari partner ArenaSports.</p>
            <div class="rw-hero-actions">
                <a class="rw-btn primary" href="#hadiah-tersedia"><i class="fa-solid fa-gift" aria-hidden="true"></i> Lihat Hadiah</a>
                <a class="rw-btn ghost" href="#riwayat-penukaran"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Riwayat Penukaran</a>
            </div>
        </div>
        <div class="rw-points-panel">
            <div class="rw-points-label">Poin Tersedia</div>
            <div class="rw-points-value">
                <strong>{{ number_format($totalPoints) }}</strong>
                <span>poin</span>
            </div>
            <div class="rw-points-note">
                Poin dihitung per venue/partner. Reward venue tertentu memakai saldo venue tersebut, sedangkan reward Global ArenaSports dapat ditukar menggunakan total poin gabungan Anda.
            </div>
            @if($pointBalances->count() > 0)
                <div class="rw-balance-list">
                    @foreach($pointBalances->take(4) as $balance)
                        <div class="rw-balance-item">
                            <span>{{ $balance->venue?->name ?? 'ArenaSports (Global)' }}</span>
                            <b>{{ number_format((int) $balance->balance) }} poin</b>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
        <a class="rw-btn {{ ($tab ?? '') !== 'wallet' ? 'primary' : 'ghost' }}" href="{{ route('user.rewards') }}" style="{{ ($tab ?? '') !== 'wallet' ? '' : 'background:#fff;color:#166534;border:1px solid #dbe7e0' }}"><i class="fa-solid fa-gift"></i> Katalog Hadiah</a>
        <a class="rw-btn {{ ($tab ?? '') === 'wallet' ? 'primary' : 'ghost' }}" href="{{ route('user.rewards.wallet') }}" style="{{ ($tab ?? '') === 'wallet' ? '' : 'background:#fff;color:#166534;border:1px solid #dbe7e0' }}"><i class="fa-solid fa-ticket"></i> Reward Saya</a>
    </div>

    <section class="rw-stats" aria-label="Ringkasan poin">
        <div class="rw-stat">
            <div class="rw-stat-icon"><i class="fa-solid fa-coins" aria-hidden="true"></i></div>
            <div>
                <strong>{{ number_format($totalPoints) }}</strong>
                <span>Total poin tersedia</span>
            </div>
        </div>
        <div class="rw-stat">
            <div class="rw-stat-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></div>
            <div>
                <strong>{{ number_format($totalSpentPoints) }}</strong>
                <span>Total poin yang sudah digunakan</span>
            </div>
        </div>
        <div class="rw-stat">
            <div class="rw-stat-icon"><i class="fa-solid fa-gift" aria-hidden="true"></i></div>
            <div>
                <strong>{{ number_format($totalRedeemed) }}</strong>
                <span>Total hadiah yang sudah ditukarkan</span>
            </div>
        </div>
    </section>

    @if(session('redeemed_code') && $highlightRedemption)
        <section class="rw-section" aria-label="Penukaran terbaru">
            <div class="rw-panel rw-highlight">
                <div>
                    <span class="rw-k">Penukaran Berhasil</span>
                    <h3>{{ $highlightRedemption->reward?->title ?? 'Reward' }}</h3>
                    <p>
                        @if($highlightRedemption->reward?->is_voucher)
                            Voucher digital Anda sudah aktif. Simpan kode ini dan gunakan saat booking/perpanjangan sesuai ketentuan.
                        @else
                            Simpan kode ini dan tunjukkan QR kepada pengelola/venue saat verifikasi atau pengambilan hadiah.
                        @endif
                    </p>
                    <div class="rw-code">{{ $highlightRedemption->qr_code }}</div>
                    <div class="rw-history-meta" style="margin-top:14px">
                        <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $highlightRedemption->redeemed_at?->format('d M Y H:i') }}</span>
                        <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $highlightRedemption->venue?->name ?? $highlightRedemption->reward?->venue?->name ?? 'ArenaSports' }}</span>
                        <span><i class="fa-solid fa-circle-info" aria-hidden="true"></i> {{ $statusLabel($highlightRedemption) }}</span>
                    </div>
                </div>
                <div class="rw-qr">
                    @php
                        $qrText = "ArenaSports Rewards\nKode: {$highlightRedemption->qr_code}\nHadiah: " . ($highlightRedemption->reward?->title ?? '-') . "\nUser: " . ($user->name ?? '-');
                    @endphp
                    <img loading="lazy" src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&ecc=M&data={{ urlencode($qrText) }}" alt="QR penukaran {{ $highlightRedemption->qr_code }}">
                </div>
            </div>
        </section>
    @endif

    <section class="rw-section" id="hadiah-tersedia">
        <div class="rw-head">
            <div>
                <span class="rw-k">Katalog Reward</span>
                <h2 class="rw-title">Hadiah Tersedia</h2>
                <p class="rw-sub">Tukarkan poin sesuai saldo venue/partner yang berlaku.</p>
            </div>
        </div>

        <div class="rw-grid">
            @forelse($rewards as $reward)
                @php
                    $availableBalance = (int) ($rewardBalances[$reward->id] ?? 0);
                    $canRedeem = $reward->isAvailable() && $availableBalance >= (int) $reward->points_required;
                    $venueName = $reward->venue?->name;
                    $isOutOfStock = !is_null($reward->stock) && (int) $reward->stock <= 0;
                    $isRewardActive = $reward->status === 'Aktif';
                    $availabilityLabel = $reward->availability_label;
                    $scopeLabel = $reward->scope_label;
                    $balanceLabel = $venueName
                        ? 'Saldo ' . $venueName
                        : 'Saldo global ArenaSports (gabungan seluruh venue)';
                @endphp
                <article class="rw-card">
                    <div class="rw-card-media">
                        @if($reward->image_url)
                            <img src="{{ $reward->image_url }}" alt="{{ $reward->title }}" loading="lazy">
                        @else
                            <div class="rw-placeholder"><i class="fa-solid fa-gift" aria-hidden="true"></i></div>
                        @endif
                        <span class="rw-badge-type">{{ $reward->type_label }}</span>
                    </div>
                    <div class="rw-card-body">
                        <div class="rw-meta">
                            <span class="rw-pill point"><i class="fa-solid fa-coins" aria-hidden="true"></i> {{ number_format($reward->points_required) }} poin</span>
                            <span class="rw-pill"><i class="fa-solid {{ $reward->is_voucher ? 'fa-ticket' : 'fa-box' }}" aria-hidden="true"></i> {{ $reward->category_label }}</span>
                            @if($venueName)
                                <span class="rw-pill"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $venueName }}</span>
                            @else
                                <span class="rw-pill"><i class="fa-solid fa-globe" aria-hidden="true"></i> Global ArenaSports</span>
                            @endif
                            <span class="rw-pill {{ $availabilityLabel === 'Tersedia' ? '' : 'warn' }}">{{ $availabilityLabel }}</span>
                        </div>
                        <h3>{{ $reward->title }}</h3>
                        <p>{{ \Illuminate\Support\Str::limit($reward->description ?: 'Reward menarik dari ArenaSports.', 110) }}</p>
                        <div class="rw-provider">Penyedia: <strong>{{ $reward->provider_label }}</strong></div>
                        <div class="rw-provider">Cakupan: <strong>{{ $scopeLabel }}</strong> · {{ $venueName ? 'Hanya berlaku di venue ini' : 'Berlaku di venue peserta' }}</div>
                        <div class="rw-card-foot">
                            <div class="rw-need">
                                <span>{{ $balanceLabel }}</span>
                                <strong>{{ number_format($availableBalance) }} poin</strong>
                            </div>
                            <button
                                type="button"
                                class="rw-redeem"
                                data-redeem-btn
                                data-action="{{ route('user.rewards.redeem', $reward) }}"
                                data-title="{{ e($reward->title) }}"
                                data-image="{{ e($reward->image_url ?? '') }}"
                                data-points="{{ (int) $reward->points_required }}"
                                data-balance="{{ $availableBalance }}"
                                data-venue="{{ e($venueName ?: 'ArenaSports (Global)') }}"
                                data-type="{{ e($reward->benefit_label) }}"
                                data-category="{{ e($reward->category_label) }}"
                                data-scope="{{ e($scopeLabel) }}"
                                data-provider="{{ e($reward->provider_label) }}"
                                data-balance-label="{{ e($balanceLabel) }}"
                                data-terms="{{ e(\Illuminate\Support\Str::limit($reward->terms ?: $reward->description ?: 'Tunjukkan kode/QR saat verifikasi. Berlaku sesuai ketentuan.', 180)) }}"
                                {{ $canRedeem ? '' : 'disabled' }}
                            >
                                {{ ! $isRewardActive ? 'Nonaktif' : ($isOutOfStock ? 'Stok Habis' : ($availableBalance < (int) $reward->points_required ? 'Poin Tidak Cukup' : 'Tukar Hadiah')) }}
                            </button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rw-panel rw-empty" style="grid-column:1/-1">
                    <i class="fa-solid fa-gift" aria-hidden="true"></i>
                    <strong>Belum ada hadiah aktif</strong>
                    <div>Silakan cek kembali nanti.</div>
                </div>
            @endforelse
        </div>
    </section>

    <section class="rw-section" id="voucher-saya">
        <div class="rw-head">
            <div>
                <span class="rw-k">Reward Saya</span>
                <h2 class="rw-title">Voucher Siap Pakai</h2>
                <p class="rw-sub">Voucher digital yang sudah aktif bisa langsung dipakai saat booking/perpanjangan.</p>
            </div>
        </div>
        <div class="rw-panel">
            <div class="rw-history">
                @forelse($activeVouchers as $item)
                    @php
                        $status = $statusLabel($item);
                        $venueName = $item->venue?->name ?? $item->reward?->venue?->name ?? 'ArenaSports';
                        $type = $item->reward?->type;
                        $usageHint = $type === 'playtime_voucher'
                            ? 'Pakai di Booking Saya > Perpanjang Jam Bermain.'
                            : ($type === 'discount_voucher' ? 'Pakai saat booking lapangan di halaman detail lapangan.' : 'Tunjukkan kode/QR ke pengelola.');
                    @endphp
                    <article class="rw-history-item">
                        <div class="rw-history-img">
                            @if($item->reward?->image_url)
                                <img src="{{ $item->reward->image_url }}" alt="{{ $item->reward?->title }}" loading="lazy">
                            @else
                                <i class="fa-solid fa-gift" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div>
                            <h4>{{ $item->reward?->title ?? 'Reward' }}</h4>
                            <div class="rw-history-meta">
                                <span><i class="fa-solid fa-ticket" aria-hidden="true"></i> {{ $item->reward?->type_label ?? 'Voucher' }}</span>
                                <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $venueName }}</span>
                                <span><i class="fa-solid fa-barcode" aria-hidden="true"></i> {{ $item->qr_code ?? '-' }}</span>
                            </div>
                            <div class="rw-history-meta" style="margin-top:4px">
                                <span><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $item->expires_at ? 'Berlaku sampai '.$item->expires_at->format('d M Y H:i') : 'Tanpa batas waktu' }}</span>
                            </div>
                            <div class="rw-history-meta" style="margin-top:6px;color:#4f6a5a">
                                <span><i class="fa-solid fa-circle-info" aria-hidden="true"></i> {{ $usageHint }}</span>
                            </div>
                        </div>
                        <div class="rw-history-right">
                            <span class="rw-status {{ $statusClass($status) }}">{{ $status }}</span>
                        </div>
                    </article>
                @empty
                    <div class="rw-empty">
                        <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                        <strong>Belum ada voucher aktif</strong>
                        <div>Voucher digital yang kamu tukar akan muncul di sini dan bisa langsung dipakai.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="rw-section" id="riwayat-penukaran">
        <div class="rw-head">
            <div>
                <span class="rw-k">Riwayat</span>
                <h2 class="rw-title">Riwayat Penukaran</h2>
                <p class="rw-sub">Pantau status penukaran, kode, dan QR reward Anda.</p>
            </div>
        </div>

        <div class="rw-panel">
            <div class="rw-history">
                @forelse($redemptions as $item)
                    @php
                        $status = $statusLabel($item);
                        $qrText = "ArenaSports Rewards\nKode: " . ($item->qr_code ?? '-') . "\nHadiah: " . ($item->reward?->title ?? '-') . "\nStatus: " . $status;
                        $venueName = $item->venue?->name ?? $item->reward?->venue?->name ?? 'ArenaSports';
                    @endphp
                    <article class="rw-history-item">
                        <div class="rw-history-img">
                            @if($item->reward?->image_url)
                                <img src="{{ $item->reward->image_url }}" alt="{{ $item->reward?->title }}" loading="lazy">
                            @else
                                <i class="fa-solid fa-gift" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div>
                            <h4>{{ $item->reward?->title ?? 'Reward' }}</h4>
                            <div class="rw-history-meta">
                                <span><i class="fa-solid fa-coins" aria-hidden="true"></i> {{ number_format((int) ($item->points_spent ?? $item->reward?->points_required ?? 0)) }} poin</span>
                                <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $item->redeemed_at?->format('d M Y H:i') ?? '-' }}</span>
                                <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $venueName }}</span>
                                <span><i class="fa-solid fa-barcode" aria-hidden="true"></i> {{ $item->qr_code ?? '-' }}</span>
                            </div>
                            @if($item->expires_at)
                                <div class="rw-history-meta" style="margin-top:4px">
                                    <span><i class="fa-regular fa-clock" aria-hidden="true"></i> Berlaku sampai: {{ $item->expires_at->format('d M Y H:i') }}</span>
                                </div>
                            @endif
                            @if($item->used_at)
                                <div class="rw-history-meta" style="margin-top:4px">
                                    <span><i class="fa-solid fa-check-double" aria-hidden="true"></i> Digunakan: {{ $item->used_at->format('d M Y H:i') }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="rw-history-right">
                            <span class="rw-status {{ $statusClass($status) }}">{{ $status }}</span>
                            @if($item->qr_code)
                                <div class="rw-qr-mini">
                                    <img loading="lazy" width="92" height="92" src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=8&ecc=M&data={{ urlencode($qrText) }}" alt="QR {{ $item->qr_code }}">
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rw-empty">
                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                        <strong>Belum ada riwayat penukaran</strong>
                        <div>Hadiah yang kamu tukar akan muncul di sini.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</div>

<div class="rw-modal" id="redeemModal" aria-hidden="true" role="dialog" aria-label="Konfirmasi penukaran hadiah">
    <div class="rw-modal-card">
        <div class="rw-modal-head">
            <h3>Konfirmasi Penukaran</h3>
            <button type="button" class="rw-modal-close" id="redeemModalClose" aria-label="Tutup">&times;</button>
        </div>
        <div class="rw-modal-body">
            <div class="rw-modal-reward">
                <img id="redeemModalImage" src="" alt="" style="display:none">
                <div class="ph" id="redeemModalPlaceholder"><i class="fa-solid fa-gift"></i></div>
                <div>
                    <h4 id="redeemModalTitle">-</h4>
                    <p id="redeemModalMeta">-</p>
                </div>
            </div>
            <div class="rw-modal-rows">
                <div class="rw-modal-row"><span>Kategori</span><strong id="redeemModalCategory">-</strong></div>
                <div class="rw-modal-row"><span>Jenis reward</span><strong id="redeemModalType">-</strong></div>
                <div class="rw-modal-row"><span>Penyedia</span><strong id="redeemModalProvider">-</strong></div>
                <div class="rw-modal-row"><span>Cakupan</span><strong id="redeemModalScope">-</strong></div>
                <div class="rw-modal-row"><span>Poin diperlukan</span><strong id="redeemModalPoints">0 poin</strong></div>
                <div class="rw-modal-row"><span id="redeemModalBalanceLabel">Poin Anda (saldo berlaku)</span><strong id="redeemModalBalance">0 poin</strong></div>
                <div class="rw-modal-row"><span>Sisa poin setelah penukaran</span><strong id="redeemModalRemaining">0 poin</strong></div>
                <div class="rw-modal-row"><span>Berlaku di</span><strong id="redeemModalVenue">-</strong></div>
            </div>
            <div class="rw-modal-note" id="redeemModalTerms"></div>
            <div class="rw-modal-note" id="redeemModalWarning" style="display:none;background:#fff8f1;border-color:#f3dfc8;color:#9a5b1a"></div>
        </div>
        <div class="rw-modal-foot">
            <button type="button" class="rw-btn rw-btn-muted" id="redeemModalCancel">Batal</button>
            <form method="POST" id="redeemModalForm" action="">
                @csrf
                <button type="submit" class="rw-btn rw-btn-green" id="redeemModalSubmit">Konfirmasi Penukaran</button>
            </form>
        </div>
    </div>
</div>

@if(($tab ?? '') === 'wallet')
<script>window.addEventListener('load',()=>{document.getElementById('voucher-saya')?.scrollIntoView({behavior:'smooth',block:'start'});});</script>
@endif
<script>
(() => {
    const modal = document.getElementById('redeemModal');
    const form = document.getElementById('redeemModalForm');
    const closeBtn = document.getElementById('redeemModalClose');
    const cancelBtn = document.getElementById('redeemModalCancel');
    const submitBtn = document.getElementById('redeemModalSubmit');
    const titleEl = document.getElementById('redeemModalTitle');
    const metaEl = document.getElementById('redeemModalMeta');
    const typeEl = document.getElementById('redeemModalType');
    const categoryEl = document.getElementById('redeemModalCategory');
    const providerEl = document.getElementById('redeemModalProvider');
    const scopeEl = document.getElementById('redeemModalScope');
    const pointsEl = document.getElementById('redeemModalPoints');
    const balanceEl = document.getElementById('redeemModalBalance');
    const balanceLabelEl = document.getElementById('redeemModalBalanceLabel');
    const remainingEl = document.getElementById('redeemModalRemaining');
    const venueEl = document.getElementById('redeemModalVenue');
    const termsEl = document.getElementById('redeemModalTerms');
    const warningEl = document.getElementById('redeemModalWarning');
    const imgEl = document.getElementById('redeemModalImage');
    const phEl = document.getElementById('redeemModalPlaceholder');

    function fmt(n){ return new Intl.NumberFormat('id-ID').format(Number(n||0)); }
    function close(){ modal.classList.remove('show'); modal.setAttribute('aria-hidden','true'); }
    function open(data){
        form.action = data.action;
        titleEl.textContent = data.title;
        metaEl.textContent = 'Berlaku di ' + data.venue;
        categoryEl.textContent = data.category || '-';
        typeEl.textContent = data.type;
        providerEl.textContent = data.provider || '-';
        scopeEl.textContent = data.scope || '-';
        balanceLabelEl.textContent = data.balanceLabel || 'Poin Anda (saldo berlaku)';
        pointsEl.textContent = fmt(data.points) + ' poin';
        balanceEl.textContent = fmt(data.balance) + ' poin';
        remainingEl.textContent = fmt(Math.max(0, data.balance - data.points)) + ' poin';
        venueEl.textContent = data.venue;
        termsEl.textContent = data.terms || 'Tunjukkan kode/QR saat verifikasi. Berlaku sesuai ketentuan.';
        if (data.image) { imgEl.src = data.image; imgEl.alt = data.title; imgEl.style.display='block'; phEl.style.display='none'; }
        else { imgEl.style.display='none'; phEl.style.display='grid'; }

        const enough = Number(data.balance) >= Number(data.points);
        warningEl.style.display = enough ? 'none' : 'block';
        warningEl.textContent = enough ? '' : 'Poin pada saldo yang berlaku belum mencukupi untuk reward ini.';
        submitBtn.disabled = !enough;
        modal.classList.add('show');
        modal.setAttribute('aria-hidden','false');
    }

    document.querySelectorAll('[data-redeem-btn]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (btn.disabled) return;
            open({
                action: btn.dataset.action,
                title: btn.dataset.title,
                image: btn.dataset.image,
                points: Number(btn.dataset.points || 0),
                balance: Number(btn.dataset.balance || 0),
                venue: btn.dataset.venue,
                type: btn.dataset.type,
                category: btn.dataset.category,
                provider: btn.dataset.provider,
                scope: btn.dataset.scope,
                balanceLabel: btn.dataset.balanceLabel,
                terms: btn.dataset.terms,
            });
        });
    });

    closeBtn.addEventListener('click', close);
    cancelBtn.addEventListener('click', close);
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    form.addEventListener('submit', () => { submitBtn.disabled = true; submitBtn.textContent = 'Memproses...'; });
})();
</script>
@endsection
