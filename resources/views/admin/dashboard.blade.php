@extends('layouts.admin', [
    'title' => ($isVenueAdmin ?? false) ? 'Dashboard Admin Venue' : 'Dashboard Super Admin',
    'heading' => ($isVenueAdmin ?? false) ? 'Dashboard Venue' : 'Dashboard Platform'
])

@section('content')
<div class="dashboard-hero surface dashboard-hero-clean" style="margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; background:linear-gradient(135deg, {{ ($isVenueAdmin ?? false) ? '#0d5633, #15803d' : '#0a3622, #0d5633' }}); color:#fff; padding:24px 28px; border-radius:20px; box-shadow:0 12px 28px rgba(10,54,34,0.12);">
    <div>
        <span class="eyebrow" style="background:rgba(255,255,255,0.18); color:#bbf7d0; padding:4px 12px; border-radius:999px; font-size:11px; font-weight:700; letter-spacing:.5px; text-transform:uppercase;">
            {{ ($isVenueAdmin ?? false) ? 'Panel Pengelola Venue' : 'Pusat Kontrol Super Admin' }}
        </span>
        <h2 style="color:#ffffff; margin:8px 0 4px; font-size:24px; font-weight:800;">
            {{ ($isVenueAdmin ?? false) ? 'Selamat Datang, Pengelola ' . ($adminUser->name ?? 'Venue') : 'Ringkasan Ekosistem ArenaSports' }}
        </h2>
        <p style="margin:0; color:#dcfce7; font-size:13px;">
            {{ ($isVenueAdmin ?? false)
                ? 'Pantau booking, pembayaran, pendapatan bersih, dan operasional seluruh venue/cabang Anda.'
                : 'Pantau performa venue, booking, komisi platform, dan konfirmasi pembayaran secara realtime.' }}
        </p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        @if($isVenueAdmin ?? false)
        
        @else
            <a href="{{ route('admin.venue-applications') }}" class="btn-ui btn-gray" style="background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.3); text-decoration:none;">
                <i class="fa-solid fa-file-signature"></i> Verifikasi Venue
            </a>
            <a href="{{ route('admin.users') }}" class="btn-ui btn-green" style="background:#a3e635; color:#14532d; font-weight:800; text-decoration:none;">
                <i class="fa-solid fa-users"></i> Manajemen User
            </a>
        @endif
    </div>
</div>

<div class="stats-grid">
    @foreach($stats as $stat)
        <div class="stat-card anim-click">
            <div class="stat-icon"><i class="fa-solid {{ $stat['icon'] ?? 'fa-chart-line' }}"></i></div>
            <div class="label">{{ $stat['label'] }}</div>
            <div class="value">{{ $stat['value'] }}</div>
        </div>
    @endforeach
</div>

<div class="card-grid-2 dashboard-charts">
    <div class="panel-card highlight anim-click">
        <div class="panel-title">
            <i class="fa-solid fa-calendar-check"></i>
            {{ ($isSuper ?? false) ? 'Booking Platform per Bulan' : 'Booking Venue per Bulan' }}
        </div>
        <div class="chart-wrap"><canvas id="chartBookings"></canvas></div>
    </div>

    <div class="panel-card anim-click">
        <div class="panel-title">
            <i class="fa-solid fa-money-bill-trend-up"></i>
            {{ ($isSuper ?? false) ? 'Pendapatan Kotor vs Komisi Platform' : 'Pendapatan Kotor vs Bersih' }}
        </div>
        <div class="chart-wrap"><canvas id="chartRevenue"></canvas></div>
    </div>

    <div class="panel-card anim-click" style="grid-column: 1 / -1;">
        <div class="panel-title"><i class="fa-solid fa-circle-half-stroke"></i> Status Booking</div>
        <div class="chart-wrap" style="max-width:520px;margin:0 auto;"><canvas id="chartStatus"></canvas></div>
    </div>
</div>

@if($isVenueAdmin ?? false)
<div class="panel-card" style="margin-top:22px; padding:22px;">
    <div class="panel-title" style="display:flex;align-items:center;gap:10px;margin-bottom:18px;"><i class="fa-solid fa-wallet" style="color:#168653;"></i> Riwayat Pendapatan</div>
    <form method="GET" action="{{ route('admin.dashboard') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:20px;align-items:end;">
        <div><label for="income_from" style="display:block;font-size:12px;font-weight:700;margin-bottom:6px;">Tanggal Awal</label><input id="income_from" type="date" name="income_from" value="{{ $incomeFilters['income_from'] ?? '' }}" style="width:100%;padding:10px;border:1px solid #d1e5d7;border-radius:10px;"></div>
        <div><label for="income_to" style="display:block;font-size:12px;font-weight:700;margin-bottom:6px;">Tanggal Akhir</label><input id="income_to" type="date" name="income_to" value="{{ $incomeFilters['income_to'] ?? '' }}" style="width:100%;padding:10px;border:1px solid #d1e5d7;border-radius:10px;"></div>
        <div><label for="income_method" style="display:block;font-size:12px;font-weight:700;margin-bottom:6px;">Metode Pembayaran</label><select id="income_method" name="income_method" style="width:100%;padding:10px;border:1px solid #d1e5d7;border-radius:10px;"><option value="all" @selected(($incomeFilters['income_method'] ?? 'all') === 'all')>Semua metode</option><option value="Cash" @selected(($incomeFilters['income_method'] ?? '') === 'Cash')>Cash / Tunai</option><option value="Midtrans" @selected(($incomeFilters['income_method'] ?? '') === 'Midtrans')>Midtrans</option></select></div>
        <div style="display:flex;gap:8px;"><button type="submit" class="btn-ui btn-green" style="flex:1;background:#15803d;color:white;border:0;">Terapkan Filter</button><a href="{{ route('admin.dashboard') }}" class="btn-ui btn-gray" style="text-decoration:none;">Reset</a></div>
    </form>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px;">
        <div style="background:#ecfdf5;border:1px solid #bbf7d0;border-radius:14px;padding:16px;"><small style="color:#166534;">Total Pendapatan Kotor (sesuai filter)</small><div style="font-size:21px;font-weight:800;color:#14532d;margin-top:4px;">Rp {{ number_format($incomeTotal,0,',','.') }}</div></div>
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:14px;padding:16px;"><small style="color:#166534;">Transaksi Berhasil</small><div style="font-size:21px;font-weight:800;color:#14532d;margin-top:4px;">{{ $incomeCount }}</div></div>
        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:14px;padding:16px;"><small style="color:#9a3412;">Transaksi Cash</small><div style="font-size:21px;font-weight:800;color:#9a3412;margin-top:4px;">{{ $incomeCashCount }}</div></div>
        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:14px;padding:16px;"><small style="color:#1d4ed8;">Transaksi Midtrans</small><div style="font-size:21px;font-weight:800;color:#1d4ed8;margin-top:4px;">{{ $incomeMidtransCount }}</div></div>
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:900px;font-size:13px;">
            <thead><tr style="background:#f0fdf4;color:#14532d;text-align:left;">@foreach(['No','ID Transaksi','Nama Pemesan','Venue','Lapangan','Tanggal Pembayaran','Metode','Nominal','Status'] as $head)<th style="padding:11px 9px;white-space:nowrap;">{{ $head }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($incomeHistory as $payment)
                    <tr style="border-bottom:1px solid #e5e7eb;">
                        <td style="padding:10px 9px;">{{ $incomeHistory->firstItem()+$loop->index }}</td><td style="padding:10px 9px;">{{ $payment->transaction_id ?: ($payment->midtrans_order_id ?: 'PAY-'.$payment->id) }}</td><td style="padding:10px 9px;">{{ $payment->user?->name ?? '-' }}</td><td style="padding:10px 9px;">{{ $payment->booking?->lapangan?->venue?->name ?? '-' }}</td><td style="padding:10px 9px;">{{ $payment->booking?->lapangan?->nama ?? '-' }}</td><td style="padding:10px 9px;white-space:nowrap;">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</td><td style="padding:10px 9px;"><span style="background:{{ $payment->method === 'Cash' ? '#ffedd5' : '#dbeafe' }};color:{{ $payment->method === 'Cash' ? '#9a3412' : '#1d4ed8' }};padding:4px 8px;border-radius:20px;font-weight:700;">{{ $payment->method }}</span></td><td style="padding:10px 9px;white-space:nowrap;font-weight:700;">Rp {{ number_format($payment->amount,0,',','.') }}</td><td style="padding:10px 9px;"><span style="background:#dcfce7;color:#166534;padding:4px 8px;border-radius:20px;">{{ $payment->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="padding:28px;text-align:center;color:#6b7280;">Belum ada transaksi pendapatan pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $incomeHistory->links('vendor.pagination.arenasports', ['itemLabel' => 'transaksi']) }}</div>
</div>
@endif

@endsection

@push('scripts')
<script>
const labels = @json($chartLabels ?? []);
const bookings = @json($chartBookings ?? []);
const revenue = @json($chartRevenue ?? []);
const gross = @json($chartGross ?? []);
const statusLabels = @json($bookingStatusLabels ?? []);
const statusValues = @json($bookingStatusValues ?? []);
const isSuper = @json($isSuper ?? false);

const moneyTick = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value || 0);

new Chart(document.getElementById('chartBookings'), {
    type: 'line',
    data: {
        labels,
        datasets: [{
            label: 'Booking',
            data: bookings,
            borderColor: '#10b04a',
            backgroundColor: 'rgba(16,176,74,.12)',
            fill: true,
            tension: .35,
            pointRadius: 4,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#0a7f34',
            pointBorderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, ticks: { precision: 0 } }
        }
    }
});

new Chart(document.getElementById('chartRevenue'), {
    type: 'bar',
    data: {
        labels,
        datasets: [
            {
                label: isSuper ? 'Pendapatan Kotor (GMV)' : 'Pendapatan Kotor',
                data: gross,
                backgroundColor: 'rgba(16,176,74,.35)',
                borderColor: '#10b04a',
                borderWidth: 1,
                borderRadius: 8,
            },
            {
                label: isSuper ? 'Komisi Platform' : 'Pendapatan Bersih',
                data: revenue,
                backgroundColor: 'rgba(10,127,52,.85)',
                borderColor: '#0a7f34',
                borderWidth: 1,
                borderRadius: 8,
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            tooltip: {
                callbacks: {
                    label: (ctx) => ctx.dataset.label + ': ' + moneyTick(ctx.raw)
                }
            }
        },
        scales: {
            x: { grid: { display: false } },
            y: {
                beginAtZero: true,
                ticks: { callback: (v) => moneyTick(v) }
            }
        }
    }
});

new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
        labels: statusLabels,
        datasets: [{
            data: statusValues,
            backgroundColor: ['#f59e0b', '#10b981', '#3b82f6', '#ef4444'],
            borderColor: '#fff',
            borderWidth: 4,
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

// Live booking update (dashboard) - ringan, tanpa reload manual
(() => {
    const feedUrl = @json(route('admin.bookings.feed'));
    if (!feedUrl) return;
    let latestId = null;
    let latestUpdated = null;
    let timer = null;
    let fetching = false;
    let pendingReload = false;

    function showToast(msg) {
        let el = document.getElementById('adminLiveBookingToast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'adminLiveBookingToast';
            el.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:9999;max-width:320px;padding:12px 14px;border-radius:12px;background:#166534;color:#fff;font-weight:700;font-size:13px;box-shadow:0 10px 24px rgba(0,0,0,.18);display:none';
            document.body.appendChild(el);
        }
        el.textContent = msg;
        el.style.display = 'block';
    }

    async function poll() {
        if (fetching || pendingReload || document.visibilityState !== 'visible') return;
        fetching = true;
        try {
            const res = await fetch(feedUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            const nextId = Number(data.latest_id || 0);
            const nextUpdated = Number(data.latest_updated_at || 0);
            if (latestId === null) { latestId = nextId; latestUpdated = nextUpdated; return; }
            if (nextId > latestId || nextUpdated > latestUpdated) {
                pendingReload = true;
                showToast('Ada booking baru/perubahan status. Dashboard diperbarui otomatis...');
                setTimeout(() => window.location.reload(), 1500);
            }
        } catch (e) { console.error('Dashboard booking feed error:', e); }
        finally { fetching = false; }
    }

    function start() { if (!timer) timer = window.setInterval(poll, 10000); }
    function stop() { if (timer) { window.clearInterval(timer); timer = null; } }
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') { poll(); start(); } else { stop(); } });
    poll();
    start();
})();
</script>
@endpush
