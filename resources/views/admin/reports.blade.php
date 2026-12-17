@extends('layouts.admin', ['title' => 'Export Laporan', 'heading' => 'Export Laporan'])

@section('head')
<style>
    .reports-page{width:100%;max-width:none;display:grid;gap:18px}
    .reports-hero{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:22px;padding:26px 28px;border-radius:24px;background:linear-gradient(112deg,#123b30 0%,#0b674b 100%);color:#fff;box-shadow:0 12px 24px rgba(6,78,59,.12)}
    .reports-hero:after{content:"";position:absolute;width:230px;height:230px;border:34px solid rgba(255,255,255,.09);border-radius:50%;right:9%;top:-125px;pointer-events:none}
    .reports-hero-copy,.reports-hero-actions{position:relative;z-index:1}
    .reports-eyebrow{display:inline-flex;align-items:center;gap:8px;padding:7px 11px;border:1px solid rgba(255,255,255,.24);background:rgba(255,255,255,.13);border-radius:999px;font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
    .reports-hero h2{margin:13px 0 6px;font-size:clamp(22px,3vw,30px);line-height:1.2;color:#fff;font-weight:850;letter-spacing:-.03em}
    .reports-hero p{margin:0;color:rgba(255,255,255,.84);font-size:13px;max-width:620px;line-height:1.6}
    .reports-hero-actions{display:flex;gap:10px;flex-wrap:wrap;flex-shrink:0}
    .reports-download{display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:12px 16px;border-radius:13px;background:#fff;color:#087b38;font-size:12px;font-weight:850;box-shadow:0 8px 20px rgba(0,0,0,.12);transition:.18s ease}
    .reports-download:hover{transform:translateY(-2px);box-shadow:0 12px 24px rgba(0,0,0,.16)}
    .reports-download.excel{border:1px solid rgba(255,255,255,.32);background:rgba(255,255,255,.12);color:#fff;box-shadow:none}
    .reports-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
    .reports-stat{display:flex;align-items:center;gap:14px;padding:17px 19px;border:1px solid rgba(16,98,47,.10);border-radius:18px;background:rgba(255,255,255,.92);box-shadow:0 9px 24px rgba(16,120,58,.06);min-width:0}
    .reports-stat-icon{width:43px;height:43px;display:grid;place-items:center;flex:0 0 43px;border-radius:14px;background:#e9f9ee;color:#0b8b3c;font-size:17px}
    .reports-stat-icon.warn{background:#fff5df;color:#b97900}
    .reports-stat-icon.money{background:#e8f0ff;color:#1d5bd1}
    .reports-stat small{display:block;color:#708477;font-size:11px;font-weight:750;margin-bottom:4px}
    .reports-stat strong{display:block;color:#123c24;font-size:20px;font-weight:850;overflow-wrap:anywhere}
    .reports-panel{padding:22px;border:1px solid rgba(16,98,47,.11);border-radius:22px;background:rgba(255,255,255,.95);box-shadow:0 12px 30px rgba(16,120,58,.07);min-width:0}
    .reports-panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:18px}
    .reports-panel-head h3{margin:0;color:#1e293b;font-size:17px;font-weight:700}
    .reports-panel-head p{margin:5px 0 0;color:#718477;font-size:12px;line-height:1.5}
    .reports-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;align-items:end}
    .reports-field label{display:block;margin:0 0 7px;color:#385b45;font-size:12px;font-weight:800}
    .reports-field .input-ui,.reports-field .select-ui{width:100%;min-height:45px;background:#fbfefc;border:1px solid #dcebe0;border-radius:12px;padding:10px 12px;color:#173c25}
    .reports-filter-actions{display:flex;justify-content:flex-end;gap:9px;flex-wrap:wrap;margin-top:16px;padding-top:15px;border-top:1px solid #edf3ee}
    .reports-filter-actions .btn-ui{min-height:42px;padding-inline:17px}
    .reports-table-wrap{overflow:auto;border:1px solid #e5eee7;border-radius:15px}
    .reports-table{width:100%;min-width:940px;border-collapse:separate;border-spacing:0;font-size:12px}
    .reports-table th{padding:14px 15px;background:#f8fafc;color:#475569;text-align:left;font-size:10px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;white-space:nowrap;border-bottom:1px solid #e2e8f0}
    .reports-table td{padding:14px 15px;border-bottom:1px solid #edf3ee;color:#405b49;vertical-align:middle}
    .reports-table tbody tr:last-child td{border-bottom:0}
    .reports-table tbody tr:hover{background:#f8fdf9}
    .reports-date{font-weight:750;color:#244a31;white-space:nowrap}
    .reports-sub{display:block;margin-top:3px;color:#87958b;font-size:11px;white-space:nowrap}
    .reports-trx{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11px;font-weight:700;color:#2f5a41;white-space:nowrap}
    .reports-user{font-weight:800;color:#183d26}
    .reports-email{display:block;margin-top:3px;color:#87958b;font-size:11px}
    .reports-amount{font-weight:850;color:#176b36;white-space:nowrap}
    .reports-court{font-weight:750;color:#264d33}
    .reports-venue{display:block;margin-top:3px;color:#87958b;font-size:11px}
    .reports-status{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border-radius:999px;background:#e8f8ed;color:#0b8138;font-size:10px;font-weight:850;white-space:nowrap}
    .reports-status.pending{background:#fff5df;color:#9a6500}
    .reports-empty{text-align:center!important;padding:42px 18px!important;color:#7b8d80!important}
    .reports-empty i{display:block;margin-bottom:10px;color:#9ab6a1;font-size:25px}
    .reports-table-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:12px;color:#7a8d80;font-size:11px;flex-wrap:wrap}
    .reports-pagination{margin-top:18px}
    @media(max-width:1024px){.reports-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.reports-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:900px){.reports-hero{align-items:flex-start;flex-direction:column}.reports-hero-actions{width:100%}.reports-download{flex:1}}
    @media(max-width:600px){.reports-hero,.reports-panel{padding:18px;border-radius:18px}.reports-stats{grid-template-columns:1fr}.reports-stat{padding:13px 15px}.reports-filter-grid{grid-template-columns:1fr}.reports-hero-actions{display:grid;grid-template-columns:1fr 1fr}.reports-download{padding:11px 8px;font-size:11px}.reports-panel-head{flex-direction:column}}
</style>
@endsection

@section('content')
@php
    $isSuperAdminView = ($adminRole ?? session('admin_role')) === 'superadmin';
    $exportQuery = request()->query();
    $methodValue = $filters['method'] ?? 'Semua Metode';
    $typeValue = $filters['type'] ?? 'Semua Transaksi';
    $statusLabel = $typeValue === 'Semua Transaksi' ? 'Semua status' : $typeValue;
    $methodLabel = ($methodValue === 'Semua Metode' || ! $methodValue) ? 'Semua metode' : $methodValue;
@endphp

<div class="reports-page">
    <section class="reports-hero">
        <div class="reports-hero-copy">
            <span class="reports-eyebrow"><i class="fa-solid fa-file-arrow-down"></i> Pusat Export Data</span>
            <h2>Laporan Booking & Pembayaran</h2>
            <p>{{ $isSuperAdminView ? 'Pantau dan unduh rekap transaksi dari panel Superadmin.' : 'Pantau dan unduh rekap transaksi venue yang berada dalam pengelolaan Anda.' }} Atur filter terlebih dahulu agar file yang diunduh sesuai kebutuhan.</p>
        </div>
        <div class="reports-hero-actions">
            <a class="reports-download" href="{{ route('admin.reports.export.csv', $exportQuery) }}"><i class="fa-solid fa-file-csv"></i> Export CSV</a>
            <a class="reports-download excel" href="{{ route('admin.reports.export.excel', $exportQuery) }}"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
        </div>
    </section>

    <section class="reports-stats" aria-label="Ringkasan laporan">
        <div class="reports-stat"><span class="reports-stat-icon"><i class="fa-solid fa-receipt"></i></span><div><small>Total Transaksi</small><strong>{{ number_format($reportCount, 0, ',', '.') }}</strong></div></div>
        <div class="reports-stat"><span class="reports-stat-icon"><i class="fa-solid fa-circle-check"></i></span><div><small>Transaksi Lunas</small><strong>{{ number_format($paidCount, 0, ',', '.') }}</strong></div></div>
        <div class="reports-stat"><span class="reports-stat-icon warn"><i class="fa-solid fa-clock"></i></span><div><small>Menunggu Pembayaran</small><strong>{{ number_format($pendingCount, 0, ',', '.') }}</strong></div></div>
        <div class="reports-stat"><span class="reports-stat-icon money"><i class="fa-solid fa-wallet"></i></span><div><small>Total Nominal</small><strong style="font-size:clamp(16px,2vw,20px)">Rp {{ number_format($reportTotal, 0, ',', '.') }}</strong></div></div>
    </section>

    <section class="reports-panel">
        <div class="reports-panel-head">
            <div><h3><i class="fa-solid fa-sliders" style="color:#0c9842;margin-right:7px"></i> Filter Laporan</h3><p>Pilih rentang tanggal, status, dan metode pembayaran untuk menyaring data.</p></div>
        </div>
        <form method="GET" action="{{ route('admin.reports') }}">
            <div class="reports-filter-grid">
                <div class="reports-field"><label for="report-from">Tanggal Mulai</label><input id="report-from" class="input-ui" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
                <div class="reports-field"><label for="report-to">Tanggal Akhir</label><input id="report-to" class="input-ui" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
                <div class="reports-field">
                    <label for="report-type">Status Transaksi</label>
                    <select id="report-type" class="select-ui" name="type">
                        <option value="Semua Transaksi" {{ $typeValue === 'Semua Transaksi' ? 'selected' : '' }}>Semua Transaksi</option>
                        <option value="Lunas" {{ $typeValue === 'Lunas' ? 'selected' : '' }}>Lunas</option>
                        <option value="Menunggu" {{ $typeValue === 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                    </select>
                </div>
                <div class="reports-field">
                    <label for="report-method">Metode Pembayaran</label>
                    <select id="report-method" class="select-ui" name="method">
                        <option value="Semua Metode" {{ $methodValue === 'Semua Metode' ? 'selected' : '' }}>Semua Metode</option>
                        <option value="Cash" {{ $methodValue === 'Cash' ? 'selected' : '' }}>Cash</option>
                        <option value="Midtrans" {{ $methodValue === 'Midtrans' ? 'selected' : '' }}>Midtrans</option>
                    </select>
                </div>
            </div>
            <div class="reports-filter-actions"><a class="btn-ui btn-gray" href="{{ route('admin.reports') }}"><i class="fa-solid fa-rotate-left"></i> Reset</a><button class="btn-ui btn-green" type="submit"><i class="fa-solid fa-filter"></i> Terapkan Filter</button></div>
        </form>
    </section>

    <section class="reports-panel">
        <div class="reports-panel-head">
            <div><h3><i class="fa-solid fa-table-list" style="color:#0c9842;margin-right:7px"></i> Data Transaksi</h3><p>Daftar transaksi berdasarkan filter yang sedang diterapkan.</p></div>
            <span class="reports-eyebrow" style="background:#eaf8ee;border-color:#d8efdf;color:#16723a"><i class="fa-solid fa-database"></i> {{ number_format($reportCount, 0, ',', '.') }} Data</span>
        </div>
        <div class="reports-table-wrap">
            <table class="reports-table">
                <thead><tr><th>Tanggal</th><th>ID Transaksi</th><th>Pemesan</th><th>Venue / Lapangan</th><th>Jadwal</th><th>Metode</th><th>Jumlah</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($reports as $report)
                        @php
                            $isPaid = in_array(strtolower((string) $report->status), ['lunas', 'settlement', 'capture', 'success', 'paid'], true);
                            $trxId = $report->transaction_id ?: ($report->midtrans_order_id ?: 'PAY-' . $report->id);
                            $booking = $report->booking;
                            $bookingDate = optional($booking?->booking_date)->format('d M Y');
                            $startTime = $booking?->start_time ? substr((string) $booking->start_time, 0, 5) : '';
                            $endTime = $booking?->end_time ? substr((string) $booking->end_time, 0, 5) : '';
                            $schedule = $bookingDate ? ($bookingDate . ($startTime ? ' - ' . $startTime . ($endTime ? '-' . $endTime : '') : '')) : '-';
                        @endphp
                        <tr>
                            <td>
                                <span class="reports-date">{{ optional($report->created_at)->format('d M Y') ?? '-' }}</span>
                                <span class="reports-sub">{{ optional($report->created_at)->format('H:i') ?? '' }}</span>
                            </td>
                            <td><span class="reports-trx">{{ $trxId }}</span></td>
                            <td><span class="reports-user">{{ $report->user?->name ?? '-' }}</span><span class="reports-email">{{ $report->user?->email ?? '' }}</span></td>
                            <td><span class="reports-court">{{ $booking?->lapangan?->nama ?? '-' }}</span><span class="reports-venue">{{ $booking?->lapangan?->venue?->name ?? '' }}</span></td>
                            <td><span class="reports-date" style="font-weight:700">{{ $schedule }}</span></td>
                            <td>{{ $report->method ?? '-' }}</td>
                            <td><span class="reports-amount">Rp {{ number_format((float) ($report->amount ?? 0), 0, ',', '.') }}</span></td>
                            <td><span class="reports-status {{ $isPaid ? '' : 'pending' }}"><i class="fa-solid {{ $isPaid ? 'fa-circle-check' : 'fa-clock' }}"></i>{{ $report->status ?? 'Tidak diketahui' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="reports-empty"><i class="fa-regular fa-folder-open"></i><strong>Belum ada data laporan</strong><br>Ubah filter tanggal, status, atau metode, lalu coba kembali.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="reports-table-footer">
            <span>Status: {{ $statusLabel }} - Metode: {{ $methodLabel }}</span>
            <span><i class="fa-solid fa-circle-info"></i> Export mengikuti filter aktif.</span>
        </div>
        @if($reports->total() > 0)
            <div class="reports-pagination">{{ $reports->links('vendor.pagination.arenasports', ['itemLabel' => 'transaksi']) }}</div>
        @endif
    </section>
</div>
@endsection
