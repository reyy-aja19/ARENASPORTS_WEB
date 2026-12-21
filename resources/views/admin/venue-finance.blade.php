@extends('layouts.admin',['title'=>'Penarikan Saldo','heading'=>'Penarikan Saldo'])
@section('content')
<style>
    .venue-save-button {
        border: none;
        border-radius: 11px;
        background: linear-gradient(135deg, #0baa50, #07833c);
        color: #ffffff;
        padding: 14px 23px;
        font-size: 14px;
        font-weight: 750;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        box-shadow: 0 5px 13px rgba(8, 145, 63, .18);
        transition: all .2s ease;
    }

    .venue-save-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(8, 145, 63, .25);
    }

    .venue-save-button:active {
        transform: translateY(0);
    }

    .venue-alert {
        padding: 14px 17px;
        border-radius: 11px;
        margin-bottom: 20px;
        font-size: 13px;
        font-weight: 600;
    }

    .venue-alert-error {
        background: #fff0f0;
        color: #bd3030;
        border: 1px solid #f4cccc;
    }

    /* === BANK / E-WALLET PICKER === */
    .marketplace-form-grid > .bank-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        font-weight: 700;
        font-size: 12px;
        color: #46594e;
    }

    .bank-picker {
        position: relative;
    }

    .bank-picker .bank-picker-control {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 46px;
        padding: 0 10px 0 12px;
        border: 1px solid #dce8df;
        border-radius: 12px;
        background: #fff;
        transition: border-color .18s ease, box-shadow .18s ease;
    }

    .bank-picker .bank-picker-control:focus-within {
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, .14);
    }

    .bank-picker .bank-picker-control > i {
        color: #0f9c40;
        font-size: 14px;
        flex: 0 0 auto;
    }

    .marketplace-form-grid .bank-picker-input {
        flex: 1;
        min-width: 0;
        width: 100%;
        padding: 12px 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
    }

    .bank-picker-toggle {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        width: 28px;
        height: 28px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #64748b;
        cursor: pointer;
        transition: background .16s ease, color .16s ease;
    }

    .bank-picker-toggle:hover {
        background: #f0fdf4;
        color: #15803d;
    }

    .bank-picker-toggle i {
        transition: transform .2s ease;
    }

    .bank-picker.is-open .bank-picker-toggle i {
        transform: rotate(180deg);
    }

    .bank-picker-panel {
        position: absolute;
        z-index: 60;
        top: calc(100% + 6px);
        right: 0;
        left: 0;
        max-height: 300px;
        overflow-y: auto;
        padding: 8px;
        border: 1px solid #dbe7e0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 18px 42px rgba(16, 120, 58, .16);
        opacity: 0;
        visibility: hidden;
        transform: translateY(-6px);
        transition: opacity .16s ease, transform .16s ease, visibility .16s;
    }

    .bank-picker.is-open .bank-picker-panel {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .bank-group + .bank-group {
        margin-top: 6px;
        padding-top: 6px;
        border-top: 1px dashed #e6f0e9;
    }

    .bank-group[hidden] {
        display: none;
    }

    .bank-group-label {
        padding: 6px 10px;
        color: #94a3a0;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .bank-option {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 8px 10px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: #173c26;
        font: inherit;
        text-align: left;
        cursor: pointer;
        transition: background .14s ease;
    }

    .bank-option[hidden] {
        display: none;
    }

    .bank-option:hover,
    .bank-option.is-active {
        background: #f0fdf4;
    }

    .bank-option.is-selected {
        background: #e8f8ee;
    }

    .bank-badge {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        width: 40px;
        height: 30px;
        border-radius: 9px;
        background: linear-gradient(135deg, #e9f9ef, #d7f2e1);
        color: #0b7a3b;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .02em;
    }

    .bank-option .bank-name {
        flex: 1;
        font-size: 13px;
        font-weight: 700;
    }

    .bank-option .bank-check {
        color: #16a34a;
        font-size: 12px;
        opacity: 0;
    }

    .bank-option.is-selected .bank-check {
        opacity: 1;
    }

    .bank-picker-empty {
        padding: 14px 12px;
        color: #64748b;
        font-size: 12px;
        text-align: center;
    }

    .bank-picker-empty[hidden] {
        display: none;
    }

    /* === WITHDRAWAL FORM === */
    .wd-panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:16px}
    .wd-panel-sub{margin:4px 0 0;font-size:12.5px;color:#64748b;line-height:1.55}
    .wd-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:18px}
    .wd-summary-item{padding:11px 13px;border-radius:12px;background:#f8fbf9;border:1px solid #e4efe8}
    .wd-summary-item span{display:block;font-size:11px;font-weight:700;color:#718078;letter-spacing:.02em}
    .wd-summary-item strong{display:block;margin-top:3px;font-size:14px;color:#143c2a;font-weight:800}
    .wd-summary-item.available strong{color:#15803d}
    .wd-form-wrap .marketplace-form-grid{align-items:start}
    .wd-form-wrap label{display:grid;gap:7px;font-size:12.5px;font-weight:700;color:#46594e}
    .wd-form-wrap input,
    .wd-form-wrap select{width:100%;min-height:46px;padding:11px 13px;border:1px solid #dce8df;border-radius:12px;font:inherit;font-size:14px;color:#173c26;background:#fff;transition:border-color .18s ease,box-shadow .18s ease}
    .wd-form-wrap input:focus,
    .wd-form-wrap select:focus{outline:none;border-color:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.14)}
    .wd-form-wrap input.is-invalid{border-color:#dc2626;box-shadow:0 0 0 3px rgba(220,38,38,.12)}
    .wd-form-wrap .marketplace-form-grid .bank-picker-input{min-height:0;padding:12px 0!important;border:0!important;border-radius:0!important;box-shadow:none!important}
    .wd-help{font-size:11.5px;font-weight:500;color:#718078;line-height:1.5}
    .wd-amount-box{display:flex;align-items:center;gap:8px;min-height:46px;padding:0 13px;border:1px solid #dce8df;border-radius:12px;background:#fff;transition:border-color .18s ease,box-shadow .18s ease}
    .wd-amount-box:focus-within{border-color:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.14)}
    .wd-amount-box.is-invalid{border-color:#dc2626;box-shadow:0 0 0 3px rgba(220,38,38,.12)}
    .wd-amount-box .prefix{font-weight:800;color:#0f7a3c;font-size:14px}
    .wd-amount-box input{flex:1;min-width:0;min-height:0;border:0!important;border-radius:0!important;box-shadow:none!important;padding:12px 0!important;font-weight:800;font-size:16px;letter-spacing:.01em}
    .wd-quick{display:flex;gap:6px;flex-wrap:wrap;margin-top:2px}
    .wd-quick button{border:1px solid #cfe5d8;background:#f4fbf7;color:#146c3c;border-radius:999px;padding:5px 11px;font:inherit;font-size:11.5px;font-weight:700;cursor:pointer;transition:background .15s ease,border-color .15s ease}
    .wd-quick button:hover{background:#e7f7ee;border-color:#a8d6bb}
    .wd-submit-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding-top:4px}
    .wd-submit-row .venue-save-button[disabled]{opacity:.55;cursor:not-allowed;transform:none;box-shadow:none}
    .wd-submit-note{font-size:12px;color:#718078;line-height:1.5;flex:1;min-width:160px}
    @media (max-width: 900px) {
        .wd-summary { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .venue-save-button {
            width: 100%;
        }
        .wd-submit-row { align-items: stretch; }
    }
</style>
@if($venue)
@if(isset($venues) && $venues->count() > 1)
<form method="GET" action="{{ route('admin.venue-finance') }}" style="margin-bottom:16px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    <label for="venue_id">Pilih venue:</label>
    <select id="venue_id" name="venue_id" onchange="this.form.submit()" style="padding:10px;border:1px solid #d5dee7;border-radius:8px">
        @foreach($venues as $item)<option value="{{ $item->id }}" @selected($venue->id===$item->id)>{{ $item->name }}</option>@endforeach
    </select>
</form>
@endif

<div class="stats-grid">
    <div class="stat-card"><div class="label">Pendapatan Kotor (Paid)</div><div class="value">Rp {{ number_format($gross,0,',','.') }}</div>@if(($platformSubsidy ?? 0) > 0)<div style="margin-top:6px;font-size:12px;color:#64748b">Termasuk subsidi promo/voucher platform: Rp {{ number_format($platformSubsidy,0,',','.') }}</div>@endif</div>
    <div class="stat-card"><div class="label">Pendapatan Bersih (setelah komisi {{ rtrim(rtrim(number_format($commissionPercent,2,'.',''), '0'), '.') }}%)</div><div class="value">Rp {{ number_format($netIncome,0,',','.') }}</div></div>
    <div class="stat-card"><div class="label">Saldo Dapat Ditarik</div><div class="value" style="color:#15803d">Rp {{ number_format($balance,0,',','.') }}</div></div>
</div>


<div class="panel-card" style="margin-bottom:22px;overflow:visible;position:relative;z-index:2">
    <div class="wd-panel-head">
        <div>
            <div class="panel-title" style="margin-bottom:0">Ajukan Penarikan Saldo</div>
            <p class="wd-panel-sub">Tarik pendapatan venue yang sudah lunas ke rekening bank atau e-wallet milikmu. Permintaan akan diverifikasi oleh Superadmin.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="venue-alert venue-alert-error">{{ $errors->first() }}</div>
    @endif

    <div class="wd-summary">
        <div class="wd-summary-item available"><span>SALDO TERSEDIA</span><strong>Rp {{ number_format($balance,0,',','.') }}</strong></div>
        <div class="wd-summary-item"><span>DALAM PROSES</span><strong>Rp {{ number_format($pendingWithdrawals,0,',','.') }}</strong></div>
        <div class="wd-summary-item"><span>SUDAH DIBAYAR</span><strong>Rp {{ number_format($paidWithdrawals,0,',','.') }}</strong></div>
    </div>

    <form method="POST" action="{{ route('admin.venue-finance.withdraw') }}" class="marketplace-form-grid wd-form-wrap" id="withdrawForm">
        @csrf
        <input type="hidden" name="venue_id" value="{{ $venue->id }}">
        <label for="wdAmountDisplay">Jumlah Penarikan (Rp)
            <div class="wd-amount-box" id="wdAmountBox">
                <span class="prefix">Rp</span>
                <input type="text" id="wdAmountDisplay" inputmode="numeric" autocomplete="off" placeholder="0" value="{{ old('amount') ? number_format((int) old('amount'),0,',','.') : '' }}" aria-describedby="wdAmountHelp">
                <input type="hidden" name="amount" id="wdAmount" value="{{ old('amount') }}">
            </div>
            <div class="wd-quick">
                <button type="button" data-amount-fill="{{ $balance }}">Tarik semua (Rp {{ number_format($balance,0,',','.') }})</button>
                <button type="button" data-amount-fill="10000">Rp 10.000</button>
                <button type="button" data-amount-fill="50000">Rp 50.000</button>
                <button type="button" data-amount-fill="100000">Rp 100.000</button>
            </div>
            <small class="wd-help" id="wdAmountHelp">Minimal Rp 10.000 dan maksimal Rp {{ number_format($balance,0,',','.') }} (sesuai saldo tersedia).</small>
        </label>
        <div class="bank-field">
            <label for="bank_name">Bank / E-Wallet</label>
            <div class="bank-picker" data-bank-picker>
                <div class="bank-picker-control">
                    <i class="fa-solid fa-building-columns"></i>
                    <input
                        type="text"
                        name="bank_name"
                        id="bank_name"
                        class="bank-picker-input"
                        value="{{ old('bank_name', $latestWithdrawal?->bank_name) }}"
                        placeholder="Pilih atau ketik bank / e-wallet"
                        autocomplete="off"
                        role="combobox"
                        aria-expanded="false"
                        aria-controls="bank-picker-panel"
                        aria-autocomplete="list"
                        required
                    >
                    <button type="button" class="bank-picker-toggle" aria-label="Buka pilihan bank atau e-wallet" tabindex="-1">
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                </div>
                <div class="bank-picker-panel" id="bank-picker-panel" role="listbox" aria-label="Pilihan bank atau e-wallet">
                    @php
                        $bankGroups = [
                            'Bank' => ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'Danamon', 'BTN', 'Bank Mega', 'Bank Jago', 'SeaBank', 'Bank Neo Commerce', 'Blu', 'Allo Bank', 'Bank Sinarmas', 'Bank Muamalat', 'OCBC', 'Panin Bank', 'Bank DKI'],
                            'E-Wallet' => ['GoPay', 'OVO', 'DANA', 'ShopeePay', 'LinkAja', 'Jenius', 'Sakuku'],
                        ];
                    @endphp
                    @foreach($bankGroups as $groupLabel => $banks)
                        <div class="bank-group">
                            <div class="bank-group-label">{{ $groupLabel }}</div>
                            @foreach($banks as $bank)
                                @php
                                    $badgeSource = preg_replace('/^Bank\s+/i', '', $bank);
                                    $badge = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $badgeSource), 0, 3));
                                @endphp
                                <button type="button" class="bank-option" role="option" data-name="{{ $bank }}" aria-selected="false">
                                    <span class="bank-badge">{{ $badge }}</span>
                                    <span class="bank-name">{{ $bank }}</span>
                                    <i class="fa-solid fa-check bank-check"></i>
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                    <div class="bank-picker-empty" hidden>
                        Tidak ada hasil. Kamu tetap bisa mengetik nama bank/e-wallet secara manual.
                    </div>
                </div>
            </div>
            <small style="color:#64748b">Pilih dari daftar atau ketik manual jika tidak ada.</small>
        </div>
        <label for="wdAccountNumber">Nomor Rekening / Nomor Akun
            <input name="account_number" id="wdAccountNumber" inputmode="numeric" pattern="[0-9]{6,20}" maxlength="20" value="{{ old('account_number', $latestWithdrawal?->account_number) }}" placeholder="Contoh: 1234567890" autocomplete="off" required>
            <small class="wd-help">Hanya angka, 6-20 digit. Untuk e-wallet, isi nomor HP yang terdaftar di akun.</small>
        </label>
        <label for="wdAccountHolder">Nama Pemilik Rekening / Akun
            <input name="account_holder" id="wdAccountHolder" value="{{ old('account_holder', $latestWithdrawal?->account_holder) }}" placeholder="Sesuai nama pada rekening atau akun e-wallet" autocomplete="off" required>
            <small class="wd-help">Pastikan nama sama dengan data di bank/e-wallet agar transfer tidak gagal.</small>
        </label>
        <div class="wd-submit-row" style="grid-column:1/-1">
            <button class="venue-save-button" type="submit" id="wdSubmitBtn" {{ $balance < 10000 ? 'disabled' : '' }}>
                <i class="fa-solid fa-money-bill-transfer"></i>
                Kirim Permintaan Penarikan
            </button>
            <span class="wd-submit-note">Data rekening terakhir akan diisi otomatis untuk memudahkan pengajuan berikutnya. Kamu tetap bisa menggantinya.</span>
        </div>
    </form>
    @if($balance < 10000)
        <div style="margin-top:12px;font-size:13px;color:#92400e;background:#fffbeb;padding:10px 12px;border-radius:8px">Saldo tersedia belum mencapai minimum penarikan Rp 10.000.</div>
    @endif
</div>

<div class="panel-card" style="margin-bottom:22px">
    <div class="panel-title">Riwayat Pendapatan</div>
    <form method="GET" action="{{ route('admin.venue-finance') }}" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:16px 0">
        @if(isset($venues) && $venues->count() > 1)<input type="hidden" name="venue_id" value="{{ $venue->id }}">@endif
        <label style="display:grid;gap:6px">Dari tanggal<input type="date" name="from" value="{{ $from }}" style="padding:10px;border:1px solid #d5dee7;border-radius:8px"></label>
        <label style="display:grid;gap:6px">Sampai tanggal<input type="date" name="to" value="{{ $to }}" min="{{ $from }}" style="padding:10px;border:1px solid #d5dee7;border-radius:8px"></label>
        <label style="display:grid;gap:6px">Metode pembayaran
            <select name="method" style="padding:10px;border:1px solid #d5dee7;border-radius:8px;min-width:150px">
                <option value="">Semua metode</option>
                @foreach($paymentMethods as $paymentMethod)<option value="{{ $paymentMethod }}" @selected($method===$paymentMethod)>{{ $paymentMethod }}</option>@endforeach
            </select>
        </label>
        <button type="submit" class="btn-action-soft btn-soft-sky">Terapkan Filter</button>
        <a href="{{ route('admin.venue-finance', isset($venues) && $venues->count() > 1 ? ['venue_id'=>$venue->id] : []) }}" class="btn-action-soft btn-soft-slate">Reset</a>
    </form>
    <div style="padding:14px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;margin-bottom:16px">
        <div style="font-size:12px;color:#166534;font-weight:700">TOTAL PENDAPATAN SESUAI FILTER</div>
        <div style="font-size:24px;font-weight:800;color:#15803d">Rp {{ number_format($filteredGross,0,',','.') }}</div>
        @if(($filteredPlatformSubsidy ?? 0) > 0)<div style="margin-top:4px;font-size:12px;color:#64748b">Termasuk subsidi platform: Rp {{ number_format($filteredPlatformSubsidy,0,',','.') }}</div>@endif
    </div>
    <div style="overflow-x:auto">
        <table class="marketplace-table">
            <thead><tr><th>Tanggal Pembayaran</th><th>Nomor Transaksi</th><th>Pelanggan</th><th>Lapangan</th><th>Metode</th><th>Jumlah</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($incomeHistory as $payment)
                <tr>
                    <td>{{ optional($payment->paid_at ?? $payment->created_at)->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $payment->transaction_id ?: ('PAY-'.$payment->id) }}</td>
                    <td>{{ $payment->user?->name ?? '-' }}</td>
                    <td>{{ $payment->booking?->lapangan?->nama ?? '-' }}</td>
                    <td>{{ $payment->method ?: '-' }}</td>
                    <td><strong>Rp {{ number_format((int)$payment->amount,0,',','.') }}</strong></td>
                    <td><span class="status-badge status-success">{{ $payment->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:24px;color:#64748b">Belum ada pendapatan untuk filter tersebut.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($incomeHistory->hasPages())<div style="margin-top:16px">{{ $incomeHistory->links('vendor.pagination.arenasports', ['itemLabel' => 'transaksi']) }}</div>@endif
</div>

<div class="panel-card">
    <div class="panel-title">Riwayat Penarikan</div>
    <div style="overflow-x:auto"><table class="marketplace-table"><thead><tr><th>Tanggal Ajuan</th><th>Jumlah</th><th>Tujuan Transfer</th><th>Status</th><th>Catatan / Waktu Proses</th></tr></thead><tbody>
        @forelse($withdrawals as $w)
            @php
                $wColor = match($w->status) { 'Dibayar' => '#166534', 'Diproses' => '#1d4ed8', 'Ditolak' => '#991b1b', default => '#92400e' };
                $wBg = match($w->status) { 'Dibayar' => '#dcfce7', 'Diproses' => '#dbeafe', 'Ditolak' => '#fee2e2', default => '#fef3c7' };
            @endphp
            <tr>
                <td>{{ $w->created_at->format('d/m/Y H:i') }}</td>
                <td><strong>Rp {{ number_format($w->amount,0,',','.') }}</strong></td>
                <td>{{ $w->bank_name }}<br><small>{{ $w->account_number }} a.n. {{ $w->account_holder }}</small></td>
                <td><span style="display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700;background:{{ $wBg }};color:{{ $wColor }}">{{ $w->status }}</span></td>
                <td>{{ $w->admin_note ?? '-' }}@if($w->processed_at)<br><small style="color:#64748b">{{ $w->processed_at->format('d/m/Y H:i') }}</small>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5" style="text-align:center;padding:20px;color:#64748b">Belum ada penarikan.</td></tr>
        @endforelse
    </tbody></table></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('withdrawForm');
    if (form) {
        var display = document.getElementById('wdAmountDisplay');
        var hidden = document.getElementById('wdAmount');
        var box = document.getElementById('wdAmountBox');
        var balance = {{ (int) $balance }};
        var fmt = function (n) { return n ? new Intl.NumberFormat('id-ID').format(n) : ''; };
        var digits = function (v) { return String(v || '').replace(/\D+/g, ''); };

        function syncAmount(raw) {
            var clean = digits(raw).replace(/^0+(?=\d)/, '');
            hidden.value = clean;
            display.value = fmt(clean ? Number(clean) : 0);
            var invalid = clean !== '' && (Number(clean) < 10000 || Number(clean) > balance);
            box.classList.toggle('is-invalid', invalid);
        }

        display.addEventListener('input', function () {
            var raw = digits(display.value);
            var pos = raw.length;
            syncAmount(raw);
            if (pos === 0) display.value = '';
        });
        display.addEventListener('blur', function () {
            if (!digits(display.value)) { display.value = ''; hidden.value = ''; box.classList.remove('is-invalid'); }
        });

        document.querySelectorAll('[data-amount-fill]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                syncAmount(btn.getAttribute('data-amount-fill'));
                display.focus();
            });
        });

        var acc = document.getElementById('wdAccountNumber');
        acc && acc.addEventListener('input', function () {
            var val = digits(acc.value).slice(0, 20);
            if (acc.value !== val) acc.value = val;
        });

        form.addEventListener('submit', function (e) {
            var amt = digits(display.value);
            var accVal = digits(acc ? acc.value : '');
            if (!amt || Number(amt) < 10000 || Number(amt) > balance) {
                e.preventDefault();
                box.classList.add('is-invalid');
                display.focus();
                return;
            }
            if (accVal.length < 6 || accVal.length > 20) {
                e.preventDefault();
                acc.classList.add('is-invalid');
                acc.focus();
                return;
            }
            hidden.value = amt;
        });

        if (hidden.value) syncAmount(hidden.value);
    }
});

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-bank-picker]').forEach(function (picker) {
        var input = picker.querySelector('.bank-picker-input');
        var toggle = picker.querySelector('.bank-picker-toggle');
        var panel = picker.querySelector('.bank-picker-panel');
        var options = Array.prototype.slice.call(panel.querySelectorAll('.bank-option'));
        var groups = Array.prototype.slice.call(panel.querySelectorAll('.bank-group'));
        var empty = panel.querySelector('.bank-picker-empty');
        var activeIndex = -1;

        function isOpen() {
            return picker.classList.contains('is-open');
        }

        function visibleOptions() {
            return options.filter(function (option) {
                return !option.hidden;
            });
        }

        function syncSelection() {
            var value = input.value.trim().toLowerCase();

            options.forEach(function (option) {
                var selected = option.getAttribute('data-name').toLowerCase() === value;
                option.classList.toggle('is-selected', selected);
                option.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
        }

        function setActive(index) {
            var visible = visibleOptions();
            options.forEach(function (option) {
                option.classList.remove('is-active');
            });

            activeIndex = index;
            var active = visible[index];

            if (active) {
                active.classList.add('is-active');
                if (typeof active.scrollIntoView === 'function') {
                    active.scrollIntoView({ block: 'nearest' });
                }
            }
        }

        function applyFilter() {
            var query = input.value.trim().toLowerCase();
            var count = 0;

            options.forEach(function (option) {
                var match = query === '' || option.getAttribute('data-name').toLowerCase().indexOf(query) !== -1;
                option.hidden = !match;
                if (match) {
                    count++;
                }
            });

            groups.forEach(function (group) {
                group.hidden = group.querySelectorAll('.bank-option:not([hidden])').length === 0;
            });

            empty.hidden = count > 0;
            setActive(-1);
            syncSelection();
        }

        function open() {
            picker.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
            applyFilter();
        }

        function close() {
            picker.classList.remove('is-open');
            input.setAttribute('aria-expanded', 'false');
            setActive(-1);
        }

        function choose(option) {
            input.value = option.getAttribute('data-name');
            syncSelection();
            close();
            input.focus();
        }

        toggle.addEventListener('click', function (event) {
            event.preventDefault();
            if (isOpen()) {
                close();
            } else {
                open();
                input.focus();
            }
        });

        input.addEventListener('focus', function () {
            if (!isOpen()) {
                open();
            }
        });

        input.addEventListener('click', function () {
            if (!isOpen()) {
                open();
            }
        });

        input.addEventListener('input', function () {
            if (!isOpen()) {
                open();
            } else {
                applyFilter();
            }
        });

        input.addEventListener('keydown', function (event) {
            if (!isOpen() && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
                event.preventDefault();
                open();
                return;
            }

            var visible = visibleOptions();

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActive(activeIndex + 1 >= visible.length ? 0 : activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(activeIndex - 1 < 0 ? visible.length - 1 : activeIndex - 1);
            } else if (event.key === 'Enter') {
                if (isOpen() && activeIndex >= 0 && visible[activeIndex]) {
                    event.preventDefault();
                    choose(visible[activeIndex]);
                }
            } else if (event.key === 'Escape') {
                close();
            } else if (event.key === 'Tab') {
                close();
            }
        });

        options.forEach(function (option) {
            option.addEventListener('mousedown', function (event) {
                event.preventDefault();
            });
            option.addEventListener('click', function () {
                choose(option);
            });
        });

        document.addEventListener('click', function (event) {
            if (!picker.contains(event.target)) {
                close();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen()) {
                close();
            }
        });

        applyFilter();
    });
});
</script>

@else
    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:60vh;text-align:center;">
        <div class="venue-alert venue-alert-error" style="max-width:400px;margin-bottom:20px;">
            Anda belum memiliki venue. Silakan mengajukan venue terlebih dahulu untuk mengakses halaman ini.
        </div>
        <a href="{{ route('admin.venue-register') }}" class="venue-save-button" style="display:inline-block;">Daftarkan Venue Baru</a>
    </div>
@endif
@endsection
