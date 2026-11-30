@extends('layouts.admin',['title'=>'Saldo Venue','heading'=>'Saldo & Penarikan'])
@section('content')
@if(isset($venues) && $venues->count() > 1)
<form method="GET" action="{{ route('admin.venue-finance') }}" style="margin-bottom:16px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    <label for="venue_id">Pilih venue:</label>
    <select id="venue_id" name="venue_id" onchange="this.form.submit()" style="padding:10px;border:1px solid #d5dee7;border-radius:8px">
        @foreach($venues as $item)<option value="{{ $item->id }}" @selected($venue->id===$item->id)>{{ $item->name }}</option>@endforeach
    </select>
</form>
@endif

<div class="stats-grid">
    <div class="stat-card"><div class="label">Total Pembayaran Berhasil</div><div class="value">Rp {{ number_format($gross,0,',','.') }}</div></div>
    <div class="stat-card"><div class="label">Saldo Dapat Ditarik (setelah komisi {{ config('arenasports.venue_commission_percent',10) }}%)</div><div class="value">Rp {{ number_format($balance,0,',','.') }}</div></div>
</div>

<div class="panel-card" style="margin-bottom:22px">
    <div class="panel-title">Ajukan Penarikan</div>
    <p>Komisi platform saat ini {{ config('arenasports.venue_commission_percent',10) }}%. Penarikan diproses manual oleh Superadmin setelah verifikasi.</p>
    <form method="POST" action="{{ route('admin.venue-finance.withdraw') }}" class="marketplace-form-grid">
        @csrf<input type="hidden" name="venue_id" value="{{ $venue->id }}">
        <label>Jumlah penarikan (Rp)<input type="number" name="amount" min="10000" max="{{ $balance }}" required></label>
        <label>Bank / e-wallet<input name="bank_name" required></label>
        <label>Nomor rekening / akun<input name="account_number" required></label>
        <label>Nama pemilik rekening<input name="account_holder" required></label>
        <button class="btn-ui btn-green">Kirim Permintaan</button>
    </form>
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
    <div style="overflow-x:auto"><table class="marketplace-table"><thead><tr><th>Tanggal</th><th>Jumlah</th><th>Tujuan</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
        @forelse($withdrawals as $w)
            <tr><td>{{ $w->created_at->format('d/m/Y H:i') }}</td><td>Rp {{ number_format($w->amount,0,',','.') }}</td><td>{{ $w->bank_name }} · {{ $w->account_number }}<br>{{ $w->account_holder }}</td><td>{{ $w->status }}</td><td>{{ $w->admin_note ?? '-' }}</td></tr>
        @empty<tr><td colspan="5">Belum ada penarikan.</td></tr>@endforelse
    </tbody></table></div>
</div>
@endsection
