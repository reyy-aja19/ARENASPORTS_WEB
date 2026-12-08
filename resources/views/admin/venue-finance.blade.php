@extends('layouts.admin',['title'=>'Saldo Venue','heading'=>'Saldo & Penarikan'])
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

    @media (max-width: 640px) {
        .venue-save-button {
            width: 100%;
        }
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
    <div class="stat-card"><div class="label">Pendapatan Kotor (Paid)</div><div class="value">Rp {{ number_format($gross,0,',','.') }}</div></div>
    <div class="stat-card"><div class="label">Pendapatan Bersih (setelah komisi {{ rtrim(rtrim(number_format($commissionPercent,2,'.',''), '0'), '.') }}%)</div><div class="value">Rp {{ number_format($netIncome,0,',','.') }}</div></div>
    <div class="stat-card"><div class="label">Saldo Dapat Ditarik</div><div class="value" style="color:#15803d">Rp {{ number_format($balance,0,',','.') }}</div></div>
</div>

<div class="panel-card" style="margin-bottom:22px">
    <div class="panel-title">Alur Saldo & Penarikan</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:14px">
        <div style="padding:14px;border:1px solid #dbe7e0;border-radius:12px;background:#f8fffb"><strong>1. Saldo masuk</strong><div style="font-size:13px;color:#64748b;margin-top:4px">Dari pembayaran booking yang sudah lunas/berhasil. Komisi platform dipotong otomatis.</div></div>
        <div style="padding:14px;border:1px solid #dbe7e0;border-radius:12px;background:#f8fffb"><strong>2. Ajukan penarikan</strong><div style="font-size:13px;color:#64748b;margin-top:4px">Isi jumlah dan tujuan transfer (Bank/E-Wallet, nomor rekening/akun, nama pemilik).</div></div>
        <div style="padding:14px;border:1px solid #dbe7e0;border-radius:12px;background:#f8fffb"><strong>3. Diproses Superadmin</strong><div style="font-size:13px;color:#64748b;margin-top:4px">Superadmin verifikasi dan transfer dana secara manual ke rekening/e-wallet tujuan.</div></div>
        <div style="padding:14px;border:1px solid #dbe7e0;border-radius:12px;background:#f8fffb"><strong>4. Status akhir</strong><div style="font-size:13px;color:#64748b;margin-top:4px">Status menjadi <b>Dibayar</b> setelah transfer dilakukan, atau <b>Ditolak</b> jika ada kendala.</div></div>
    </div>
    <div style="padding:12px 14px;border-radius:10px;background:#eff6ff;color:#1e3a8a;font-size:13px;line-height:1.7">
        <strong><i class="fa-solid fa-circle-info"></i> Ke mana saldo ditarik?</strong>
        Saldo ditransfer manual oleh Superadmin ArenaSports ke <b>rekening bank/e-wallet tujuan</b> yang Anda isi pada form penarikan. Pastikan nama bank/e-wallet, nomor rekening/akun, dan nama pemilik benar.
    </div>
</div>

<div class="panel-card" style="margin-bottom:22px;overflow:visible;position:relative;z-index:2">
    <div class="panel-title">Ajukan Penarikan</div>
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px;font-size:13px;color:#475569">
        <span>Saldo tersedia: <strong style="color:#15803d">Rp {{ number_format($balance,0,',','.') }}</strong></span>
        <span>Dalam proses: <strong>Rp {{ number_format($pendingWithdrawals,0,',','.') }}</strong></span>
        <span>Sudah dibayar: <strong>Rp {{ number_format($paidWithdrawals,0,',','.') }}</strong></span>
    </div>
    <form method="POST" action="{{ route('admin.venue-finance.withdraw') }}" class="marketplace-form-grid">
        @csrf
        <input type="hidden" name="venue_id" value="{{ $venue->id }}">
        <label>Jumlah penarikan (Rp)
            <input type="number" name="amount" min="10000" max="{{ $balance }}" value="{{ old('amount') }}" required>
            <small style="color:#64748b">Minimal Rp 10.000, maksimal sesuai saldo tersedia.</small>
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
        <label>Nomor Rekening / Akun
            <input name="account_number" value="{{ old('account_number', $latestWithdrawal?->account_number) }}" placeholder="Masukkan nomor rekening atau akun e-wallet" required>
        </label>
        <label>Nama Pemilik Rekening / Akun
            <input name="account_holder" value="{{ old('account_holder', $latestWithdrawal?->account_holder) }}" placeholder="Sesuai nama di rekening/e-wallet" required>
        </label>
        <div style="display:flex;align-items:flex-end">
            <button class="btn-ui btn-green" type="submit" {{ $balance < 10000 ? 'disabled' : '' }}>Kirim Permintaan Penarikan</button>
        </div>
    </form>
    @if($balance < 10000)
        <div style="margin-top:12px;font-size:13px;color:#92400e;background:#fffbeb;padding:10px 12px;border-radius:8px">Saldo tersedia belum mencapai minimum penarikan Rp 10.000.</div>
    @endif
</div>

<div class="panel-card" style="margin-bottom:22px">
    <div class="panel-title">Riwayat Pendapatan</div>
    <p style="color:#64748b;margin-top:-6px">Filter transaksi yang sudah berhasil dibayar berdasarkan tanggal pembayaran dan metode.</p>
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
        <button type="submit" class="btn-ui btn-green">Terapkan Filter</button>
        <a href="{{ route('admin.venue-finance', isset($venues) && $venues->count() > 1 ? ['venue_id'=>$venue->id] : []) }}" class="btn-ui btn-gray">Reset</a>
    </form>
    <div style="padding:14px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;margin-bottom:16px">
        <div style="font-size:12px;color:#166534;font-weight:700">TOTAL PENDAPATAN SESUAI FILTER</div>
        <div style="font-size:24px;font-weight:800;color:#15803d">Rp {{ number_format($filteredGross,0,',','.') }}</div>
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
    @if($incomeHistory->hasPages())<div style="margin-top:16px">{{ $incomeHistory->links() }}</div>@endif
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
