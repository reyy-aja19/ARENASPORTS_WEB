@extends('layouts.admin',['title'=>'Penarikan Saldo','heading'=>'Penarikan Saldo'])
@section('content')
<style>
    .wd-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:20px}
    .wd-stat{background:#fff;border:1px solid #e5eee9;border-radius:16px;padding:17px 18px;display:flex;gap:13px;align-items:center;min-width:0}
    .wd-stat .ico{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;font-size:17px;flex:0 0 auto}
    .wd-stat .ico.wait{background:#fef3c7;color:#b45309}
    .wd-stat .ico.proc{background:#dbeafe;color:#1d4ed8}
    .wd-stat .ico.done{background:#dcfce7;color:#15803d}
    .wd-stat small{display:block;font-size:12px;color:#718078}
    .wd-stat strong{display:block;font-size:19px;color:#123c2b;margin-top:3px;font-weight:800}
    .wd-note{font-size:12px;color:#64748b;margin-top:3px}
    .wd-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border-radius:999px;font-size:11.5px;font-weight:800}
    .wd-badge::before{content:'';width:6px;height:6px;border-radius:999px;background:currentColor;opacity:.75}
    .wd-badge.wait{background:#fef3c7;color:#92400e}
    .wd-badge.proc{background:#dbeafe;color:#1d4ed8}
    .wd-badge.done{background:#dcfce7;color:#166534}
    .wd-badge.reject{background:#fee2e2;color:#991b1b}
    .wd-dest{display:grid;gap:2px}
    .wd-dest strong{color:#162a1d;font-size:13px}
    .wd-dest span{font-size:13px;color:#334155;font-variant-numeric:tabular-nums;letter-spacing:.02em}
    .wd-dest small{font-size:11.5px;color:#718078}
    .wd-form{display:grid;gap:8px;min-width:250px}
    .wd-form textarea{width:100%;min-height:64px;resize:vertical;padding:9px 11px;border:1px solid #d5dee7;border-radius:10px;font:inherit;font-size:12.5px;line-height:1.5;color:#1e293b;background:#fff}
    .wd-form textarea:focus{outline:none;border-color:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.12)}
    .wd-form textarea.is-invalid{border-color:#dc2626;box-shadow:0 0 0 3px rgba(220,38,38,.12)}
    .wd-actions{display:flex;gap:6px;flex-wrap:wrap}
    .wd-actions .btn-ui{padding:8px 12px;font-size:12px}
    .wd-note-err{display:none;font-size:11.5px;color:#b42318;font-weight:600}
    .wd-note-err.is-visible{display:block}
    .wd-info{display:grid;gap:4px;font-size:12.5px;color:#475569}
    .wd-info .note{margin-top:2px;padding:8px 10px;border-radius:9px;background:#f8fafc;border:1px solid #e9eef3;color:#334155;line-height:1.5;word-break:break-word}
    .wd-info .meta{font-size:11.5px;color:#718078;display:flex;align-items:center;gap:5px;flex-wrap:wrap}
    .wd-info .meta i{color:#94a3b8}
    @media (max-width:820px){.wd-stats{grid-template-columns:1fr}}
</style>

<div class="wd-stats">
    <div class="wd-stat">
        <div class="ico wait"><i class="fa-solid fa-hourglass-half"></i></div>
        <div><small>Menunggu Verifikasi</small><strong>Rp {{ number_format($summary['menunggu'] ?? 0,0,',','.') }}</strong><div class="wd-note">{{ $summary['count_menunggu'] ?? 0 }} permintaan</div></div>
    </div>
    <div class="wd-stat">
        <div class="ico proc"><i class="fa-solid fa-arrows-rotate"></i></div>
        <div><small>Sedang Diproses</small><strong>Rp {{ number_format($summary['diproses'] ?? 0,0,',','.') }}</strong></div>
    </div>
    <div class="wd-stat">
        <div class="ico done"><i class="fa-solid fa-circle-check"></i></div>
        <div><small>Sudah Dibayar</small><strong style="color:#15803d">Rp {{ number_format($summary['dibayar'] ?? 0,0,',','.') }}</strong></div>
    </div>
</div>

<div class="panel-card">
    <div class="panel-title">Permintaan Penarikan Saldo</div>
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
                    $wClass = match($w->status) { 'Dibayar' => 'done', 'Diproses' => 'proc', 'Ditolak' => 'reject', default => 'wait' };
                    $wIcon = match($w->status) { 'Dibayar' => 'fa-solid fa-circle-check', 'Diproses' => 'fa-solid fa-arrows-rotate', 'Ditolak' => 'fa-solid fa-circle-xmark', default => 'fa-solid fa-hourglass-half' };
                @endphp
                <tr>
                    <td>
                        <div style="font-weight:600;color:#162a1d">{{ $w->created_at->format('d/m/Y H:i') }}</div>
                        @if($w->processed_at)
                            <small style="color:#718078">Diproses: {{ $w->processed_at->format('d/m/Y H:i') }}</small>
                        @endif
                    </td>
                    <td>
                        <strong style="color:#162a1d">{{ $w->venue?->name ?? '-' }}</strong><br>
                        <small style="color:#718078">{{ $w->user?->name ?? '-' }} ({{ $w->user?->email ?? '-' }})</small>
                    </td>
                    <td><strong style="color:#087847;white-space:nowrap">Rp {{ number_format($w->amount,0,',','.') }}</strong></td>
                    <td>
                        <div class="wd-dest">
                            <strong>{{ $w->bank_name }}</strong>
                            <span>{{ $w->account_number }}</span>
                            <small>a.n. {{ $w->account_holder }}</small>
                        </div>
                    </td>
                    <td><span class="wd-badge {{ $wClass }}"><i class="{{ $wIcon }}" style="font-size:10px"></i> {{ $w->status }}</span></td>
                    <td>
                        @if(!in_array($w->status,['Dibayar','Ditolak']))
                            <form method="POST" action="{{ route('admin.venue-withdrawals.process',$w) }}" class="wd-form js-wd-form">
                                @csrf
                                <textarea name="admin_note" placeholder="Catatan (wajib diisi jika menolak, mis. alasan atau nomor referensi transfer)" maxlength="1000">{{ old('admin_note', $w->admin_note) }}</textarea>
                                <div class="wd-note-err" role="alert">Catatan alasan wajib diisi sebelum menolak penarikan.</div>
                                <div class="wd-actions">
                                    @if($w->status==='Menunggu')
                                        <button name="action" value="process" class="btn-action-soft btn-soft-slate" type="submit"
                                                data-confirm="Proses permintaan penarikan dari {{ $w->venue?->name ?? 'venue' }} sebesar Rp {{ number_format($w->amount,0,',','.') }}?"
                                                data-confirm-title="Proses Penarikan"
                                                data-confirm-variant="neutral"
                                                data-confirm-button="Ya, Proses"
                                                data-confirm-icon="fa-solid fa-arrows-rotate"><i class="fa-solid fa-play"></i> Proses</button>
                                    @elseif($w->status==='Diproses')
                                        <button name="action" value="paid" class="btn-action-soft btn-soft-emerald" type="submit"
                                                data-confirm="Pastikan dana sudah ditransfer ke {{ $w->bank_name }} {{ $w->account_number }} a.n. {{ $w->account_holder }}. Tandai dibayar?"
                                                data-confirm-title="Tandai Sudah Dibayar"
                                                data-confirm-variant="success"
                                                data-confirm-button="Ya, Tandai Dibayar"><i class="fa-solid fa-check"></i> Tandai Dibayar</button>
                                    @endif
                                    <button name="action" value="reject" class="btn-action-soft btn-soft-rose js-wd-reject" type="submit"
                                            data-confirm="Tolak penarikan ini? Dana akan dikembalikan ke saldo venue. Pastikan alasan sudah ditulis di catatan."
                                            data-confirm-title="Tolak Penarikan"
                                            data-confirm-variant="danger"
                                            data-confirm-button="Ya, Tolak"><i class="fa-solid fa-xmark"></i> Tolak</button>
                                </div>
                            </form>
                        @else
                            <div class="wd-info">
                                <div class="note">{{ $w->admin_note ?: '-' }}</div>
                                <div class="meta">
                                    <i class="fa-regular fa-user"></i>
                                    Diproses oleh <strong>{{ $w->processedBy?->name ?? 'Superadmin' }}</strong>
                                </div>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:24px;color:#64748b">Belum ada permintaan penarikan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($withdrawals->hasPages())
        <div style="margin-top:16px">{{ $withdrawals->links('vendor.pagination.arenasports', ['itemLabel' => 'penarikan']) }}</div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-wd-form').forEach(function (form) {
        var note = form.querySelector('textarea[name="admin_note"]');
        var rejectBtn = form.querySelector('.js-wd-reject');
        var err = form.querySelector('.wd-note-err');
        if (!note || !rejectBtn) return;

        note.addEventListener('input', function () {
            if (note.value.trim() !== '') {
                note.classList.remove('is-invalid');
                err?.classList.remove('is-visible');
            }
        });

        // Listener capture berjalan sebelum modal konfirmasi global.
        rejectBtn.addEventListener('click', function (e) {
            if (note.value.trim() === '') {
                e.preventDefault();
                e.stopImmediatePropagation();
                note.classList.add('is-invalid');
                err?.classList.add('is-visible');
                note.focus();
            }
        }, true);
    });
});
</script>
@endsection
