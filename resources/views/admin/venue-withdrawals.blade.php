@extends('layouts.admin',['title'=>'Penarikan Venue','heading'=>'Penarikan Venue'])
@section('content')
<div class="stats-grid" style="margin-bottom:20px">
    <div class="stat-card"><div class="label">Menunggu Verifikasi</div><div class="value">Rp {{ number_format($summary['menunggu'] ?? 0,0,',','.') }}</div><div style="font-size:12px;color:#64748b">{{ $summary['count_menunggu'] ?? 0 }} permintaan</div></div>
    <div class="stat-card"><div class="label">Sedang Diproses</div><div class="value">Rp {{ number_format($summary['diproses'] ?? 0,0,',','.') }}</div></div>
    <div class="stat-card"><div class="label">Sudah Dibayar</div><div class="value" style="color:#15803d">Rp {{ number_format($summary['dibayar'] ?? 0,0,',','.') }}</div></div>
</div>

<div class="panel-card" style="margin-bottom:20px">
    <div class="panel-title">Alur Proses Penarikan</div>
    <div style="font-size:13px;color:#475569;line-height:1.8">
        <strong>Menunggu</strong> → cek data tujuan transfer → klik <b>Proses</b>. &nbsp;
        <strong>Diproses</strong> → transfer dana manual ke bank/e-wallet venue → klik <b>Tandai Dibayar</b>. &nbsp;
        Jika data bermasalah, klik <b>Tolak</b> dengan catatan. Saldo yang ditolak/dibayar sudah tercatat di riwayat withdrawal.
    </div>
</div>

<div class="panel-card">
    <div class="panel-title">Permintaan Penarikan Admin Venue</div>
    <div style="overflow-x:auto">
        <table class="marketplace-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Venue / Pemilik</th>
                    <th>Jumlah</th>
                    <th>Tujuan Transfer</th>
                    <th>Status</th>
                    <th>Aksi / Catatan</th>
                </tr>
            </thead>
            <tbody>
            @forelse($withdrawals as $w)
                @php
                    $wColor = match($w->status) { 'Dibayar' => '#166534', 'Diproses' => '#1d4ed8', 'Ditolak' => '#991b1b', default => '#92400e' };
                    $wBg = match($w->status) { 'Dibayar' => '#dcfce7', 'Diproses' => '#dbeafe', 'Ditolak' => '#fee2e2', default => '#fef3c7' };
                @endphp
                <tr>
                    <td>{{ $w->created_at->format('d/m/Y H:i') }}@if($w->processed_at)<br><small style="color:#64748b">Diproses: {{ $w->processed_at->format('d/m/Y H:i') }}</small>@endif</td>
                    <td>
                        <strong>{{ $w->venue?->name ?? '-' }}</strong><br>
                        <small style="color:#64748b">{{ $w->user?->name ?? '-' }} · {{ $w->user?->email ?? '-' }}</small>
                    </td>
                    <td><strong>Rp {{ number_format($w->amount,0,',','.') }}</strong></td>
                    <td>
                        <div style="font-weight:700">{{ $w->bank_name }}</div>
                        <div>{{ $w->account_number }}</div>
                        <small style="color:#64748b">a.n. {{ $w->account_holder }}</small>
                    </td>
                    <td><span style="display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700;background:{{ $wBg }};color:{{ $wColor }}">{{ $w->status }}</span></td>
                    <td>
                        @if(!in_array($w->status,['Dibayar','Ditolak']))
                            <form method="POST" action="{{ route('admin.venue-withdrawals.process',$w) }}" style="display:grid;gap:8px;min-width:220px">
                                @csrf
                                <input name="admin_note" value="{{ old('admin_note', $w->admin_note) }}" placeholder="Catatan (opsional, mis. ref transfer)" style="padding:8px;border:1px solid #d5dee7;border-radius:8px">
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    @if($w->status==='Menunggu')
                                        <button name="action" value="process" class="btn-ui" type="submit">Proses</button>
                                    @elseif($w->status==='Diproses')
                                        <button name="action" value="paid" class="btn-ui btn-green" type="submit" onclick="return confirm('Pastikan dana sudah ditransfer ke {{ $w->bank_name }} {{ $w->account_number }} a.n. {{ $w->account_holder }}. Tandai dibayar?')">Tandai Dibayar</button>
                                    @endif
                                    <button name="action" value="reject" class="btn-ui btn-red" type="submit" onclick="return confirm('Tolak penarikan ini? Pastikan beri catatan alasan.')">Tolak</button>
                                </div>
                            </form>
                        @else
                            <div style="font-size:13px;color:#475569">{{ $w->admin_note ?: '-' }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:24px;color:#64748b">Belum ada permintaan penarikan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
