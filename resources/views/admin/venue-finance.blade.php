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

<div class="panel-card" style="margin-bottom:22px">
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
        <label>Bank / E-Wallet
            <input name="bank_name" list="bank-options" value="{{ old('bank_name', $latestWithdrawal?->bank_name) }}" placeholder="Contoh: BCA / BRI / Mandiri / GoPay / DANA" required>
            <datalist id="bank-options">
                <option value="BCA"><option value="BRI"><option value="BNI"><option value="Mandiri"><option value="BSI"><option value="CIMB Niaga"><option value="Permata"><option value="SeaBank"><option value="GoPay"><option value="OVO"><option value="DANA"><option value="ShopeePay">
            </datalist>
        </label>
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
@else
    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:60vh;text-align:center;">
        <div class="venue-alert venue-alert-error" style="max-width:400px;margin-bottom:20px;">
            Anda belum memiliki venue. Silakan mengajukan venue terlebih dahulu untuk mengakses halaman ini.
        </div>
        <a href="{{ route('admin.venue-register') }}" class="venue-save-button" style="display:inline-block;">Daftarkan Venue Baru</a>
    </div>
@endif
@endsection
