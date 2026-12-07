@extends('layouts.admin', [
    'title' => 'Manajemen Booking',
    'heading' => 'Management Booking'
])

@section('content')

@if(session('success'))
    <div class="surface" style="padding:14px 18px;margin-bottom:16px;color:#166534;background:#dcfce7;border-radius:10px;">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="surface" style="padding:14px 18px;margin-bottom:16px;color:#991b1b;background:#fee2e2;border-radius:10px;">
        {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div class="surface" style="padding:14px 18px;margin-bottom:16px;color:#991b1b;background:#fee2e2;border-radius:10px;">
        <strong>Terjadi kesalahan:</strong>
        <ul style="margin:8px 0 0 18px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- FORM TAMBAH BOOKING --}}
<form class="surface compact-form"
      id="adminBookingCreateForm"
      action="{{ route('admin.bookings.store') }}"
      method="POST">

    @csrf

    <h3 style="margin-bottom:8px;">Tambah Booking Manual</h3>
    <p style="margin:0 0 18px;color:#64748b;font-size:13px;line-height:1.6">Gunakan form ini untuk mencatat booking offline/walk-in. Pilih metode dan status pembayaran sesuai kondisi sebenarnya. Untuk booking online user biasa, gunakan alur booking aplikasi.</p>

    <div class="grid-4">

        <div class="form-group">
            <label>User</label>
            <select class="select-ui" name="user_id" required>
                @foreach($users as $user)
                    <option value="{{ $user->id }}"
                        {{ old('user_id') == $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label>Lapangan</label>
            <select class="select-ui" name="lapangan_id" required>
                @foreach($courts as $court)
                    <option value="{{ $court->id }}"
                        {{ old('lapangan_id') == $court->id ? 'selected' : '' }}>
                        {{ $court->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label>Metode Pembayaran</label>
            <select class="select-ui" name="payment_method" required>
                @foreach(['Cash' => 'Cash / Tunai', 'Transfer Manual' => 'Transfer Manual'] as $value => $label)
                    <option value="{{ $value }}" {{ old('payment_method', 'Cash') == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <small style="color:#64748b">Catat metode pembayaran yang diterima secara offline.</small>
        </div>

        <div class="form-group">
            <label>Tanggal</label>
            <input class="input-ui"
                   type="date"
                   name="booking_date"
                   value="{{ old('booking_date', date('Y-m-d', strtotime('+1 day'))) }}"
                   required>
        </div>

        <div class="form-group">
            <label>Jam Mulai</label>
            <input class="input-ui"
                   type="time"
                   name="start_time"
                   value="{{ old('start_time', '08:00') }}"
                   required>
        </div>

        <div class="form-group">
            <label>Jam Selesai</label>
            <input class="input-ui"
                   type="time"
                   name="end_time"
                   value="{{ old('end_time', '09:00') }}"
                   required>
        </div>

        <div class="form-group">
            <label>Durasi (jam)</label>
            <input class="input-ui"
                   type="number"
                   min="1"
                   name="hours"
                   value="{{ old('hours', 1) }}"
                   required>
        </div>

        <div class="form-group">
            <label>Status Pembayaran</label>
            <select class="select-ui" name="payment_status" required>
                <option value="Menunggu" {{ old('payment_status', 'Menunggu') == 'Menunggu' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                <option value="Lunas" {{ old('payment_status') == 'Lunas' ? 'selected' : '' }}>Lunas / Sudah Dibayar</option>
            </select>
            <small style="color:#64748b">Pilih “Lunas” jika pembayaran sudah diterima admin.</small>
        </div>

    </div>

    <div style="display:flex;justify-content:flex-end;margin-top:16px;">
        <button class="btn-ui btn-green" type="submit">
            Tambah Booking
        </button>
    </div>
</form>


{{-- TABEL DATA BOOKING --}}
<div class="data-table mt-16">

    <div style="padding:16px 18px;">
        <h3>Daftar Booking Lapangan</h3>
        <p style="margin-top:5px;color:#64748b;">
            Kelola booking, pembayaran, dan perpanjangan waktu sewa lapangan.
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Pembayaran</th>
                <th>Booking</th>
                <th>Waktu</th>
                <th>Total</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            @forelse($bookings as $i => $booking)

                <tr>
                    <td>{{ $i + 1 }}</td>

                    <td>
                        <strong>{{ $booking->user?->name ?? '-' }}</strong>
                    </td>

                    <td>
                        {{ $booking->payment_method ?? '-' }}
                    </td>

                    <td>
                        {{ $booking->lapangan?->nama ?? '-' }}
                    </td>

                    <td>
                        {{ $booking->booking_date?->format('d M Y') ?? '-' }}
                        <br>
                        <small>
                            @if($booking->slots && $booking->slots->count())
                                {{ $booking->slots->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->implode(', ') }}
                            @else
                                {{ substr($booking->start_time, 0, 5) }} - {{ substr($booking->end_time, 0, 5) }}
                            @endif
                        </small>
                    </td>

                    <td>
                        Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                    </td>

                    <td>
                        @if($booking->status === 'Lunas')
                            <span style="color:#15803d;font-weight:700;">Lunas</span>
                        @elseif($booking->status === 'Menunggu')
                            <span style="color:#b45309;font-weight:700;">Menunggu</span>
                        @elseif($booking->status === 'Dibatalkan')
                            <span style="color:#dc2626;font-weight:700;">Dibatalkan</span>
                        @else
                            {{ $booking->status }}
                        @endif
                    </td>

                    <td>
                        <div class="btn-row wrap">

                            {{-- KONFIRMASI PEMBAYARAN CASH --}}
                            @php
                                $bookingPayment = $booking->payment;
                                $bookingPaymentStatus = strtolower((string) ($bookingPayment?->status ?? ''));
                                $bookingIsCash = strtolower((string) ($bookingPayment?->method ?? $booking->payment_method ?? '')) === 'cash';
                                $bookingIsPaid = in_array($bookingPaymentStatus, ['lunas', 'settlement', 'capture', 'success', 'paid'], true);
                            @endphp
                            @if($bookingIsCash && $bookingPayment && !$bookingIsPaid && !in_array($bookingPaymentStatus, ['gagal', 'failed', 'deny', 'cancel', 'expire', 'expired'], true))
                                <form method="POST" action="{{ route('admin.payments.verify', $bookingPayment) }}" onsubmit="return confirm('Pastikan uang tunai sudah diterima. Lanjutkan konfirmasi?')">
                                    @csrf
                                    <button class="btn-ui btn-green" type="submit">Konfirmasi Cash</button>
                                </form>
                            @elseif($bookingPayment && $bookingIsPaid)
                                <a class="btn-ui btn-green" href="{{ route('admin.payments.receipt', $bookingPayment) }}" target="_blank" rel="noopener">Cetak Struk</a>
                            @endif

                            {{-- HAPUS BOOKING --}}
                            <form method="POST"
                                  action="{{ route('admin.bookings.delete', $booking) }}"
                                  onsubmit="return confirm('Yakin ingin menghapus booking ini?')">

                                @csrf
                                @method('DELETE')

                                <button class="btn-ui btn-red" type="submit">
                                    Hapus
                                </button>
                            </form>

                            {{-- PERPANJANG BOOKING --}}
                            @if($booking->status === 'Lunas')

                                <button class="btn-ui btn-green"
                                        type="button"
                                        onclick="toggleExtension('extension-{{ $booking->id }}')">
                                    Perpanjang
                                </button>

                            @endif

                        </div>
                    </td>
                </tr>

                {{-- FORM PERPANJANGAN --}}
                @if($booking->status === 'Lunas')

                    <tr id="extension-{{ $booking->id }}" style="display:none;">
                        <td colspan="8">

                            <div class="surface"
                                 style="padding:18px;margin:8px 0;border:1px solid #d1d5db;border-radius:12px;">

                                <h3 style="margin-bottom:8px;">
                                    Perpanjang Booking #{{ $booking->id }}
                                </h3>

                                <p style="color:#64748b;margin-bottom:15px;">
                                    {{ $booking->user?->name ?? '-' }}
                                    |
                                    {{ $booking->lapangan?->nama ?? '-' }}
                                    |
                                    Jam selesai saat ini:
                                    <strong>{{ substr($booking->end_time, 0, 5) }}</strong>
                                </p>

                                <form method="POST"
                                      action="{{ route('admin.booking-extensions.manual', $booking->id) }}"
                                      class="admin-extension-form"
                                      data-availability-url="{{ route('user.courts.availability', $booking->lapangan_id) }}"
                                      data-booking-date="{{ $booking->booking_date?->toDateString() }}"
                                      data-end-time="{{ substr((string) $booking->end_time, 0, 5) }}">

                                    @csrf

                                    <div class="grid-4">

                                        <div class="form-group">
                                            <label>Durasi Tambahan</label>
                                            <select class="select-ui"
                                                    name="hours"
                                                    id="admin-extension-hours-{{ $booking->id }}"
                                                    required>
                                                @for($hour = 1; $hour <= 8; $hour++)
                                                    <option value="{{ $hour }}">
                                                        {{ $hour }} Jam
                                                    </option>
                                                @endfor
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label>Metode Pembayaran</label>
                                            <select class="select-ui"
                                                    name="payment_type"
                                                    id="admin-extension-payment-{{ $booking->id }}"
                                                    onchange="(function(sel){var reason=document.getElementById('admin-extension-reason-wrap-{{ $booking->id }}');var input=document.getElementById('admin-extension-reason-{{ $booking->id }}');var isFree=sel.value==='Gratis'; if(reason) reason.style.display=isFree?'block':'none'; if(input){ input.required=isFree; if(!isFree) input.value=''; } })(this)"
                                                    required>
                                                <option value="Tunai">Tunai (konfirmasi setelah uang diterima)</option>
                                                <option value="Gratis">Gratis</option>
                                            </select>
                                        </div>

                                        <div class="form-group" id="admin-extension-reason-wrap-{{ $booking->id }}" style="grid-column:span 2; display:none;">
                                            <label>Alasan Gratis <span style="color:#dc2626">*</span></label>
                                            <input class="input-ui"
                                                   type="text"
                                                   name="reason"
                                                   id="admin-extension-reason-{{ $booking->id }}"
                                                   maxlength="1000"
                                                   placeholder="Contoh: kompensasi, bonus pelanggan, kebijakan venue, kesalahan operasional">
                                        </div>

                                        <div class="form-group" style="grid-column:span 2;">
                                            <label>Catatan (Opsional)</label>
                                            <input class="input-ui"
                                                   type="text"
                                                   name="note"
                                                   maxlength="1000"
                                                   placeholder="Contoh: Perpanjangan atas permintaan pelanggan">
                                        </div>

                                    </div>

                                    <div id="admin-extension-availability-{{ $booking->id }}" style="margin-top:12px;font-size:13px;line-height:1.7"></div>

                                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:15px;">

                                        <button type="button"
                                                class="btn-ui"
                                                onclick="toggleExtension('extension-{{ $booking->id }}')">
                                            Batal
                                        </button>

                                        <button type="submit"
                                                class="btn-ui btn-green"
                                                id="admin-extension-submit-{{ $booking->id }}">
                                            Proses Perpanjangan
                                        </button>

                                    </div>

                                </form>

                            </div>

                        </td>
                    </tr>

                @endif


                {{-- RIWAYAT PERPANJANGAN --}}
                @if($booking->extensions && $booking->extensions->count() > 0)

                    <tr>
                        <td colspan="8">

                            <details style="padding:8px 12px;">
                                <summary style="cursor:pointer;font-weight:700;color:#166534;">
                                    Riwayat Perpanjangan
                                    ({{ $booking->extensions->count() }})
                                </summary>

                                <div style="overflow-x:auto;margin-top:12px;">

                                    <table style="width:100%;min-width:650px;">
                                        <thead>
                                            <tr>
                                                <th>Durasi</th>
                                                <th>Jam Sebelumnya</th>
                                                <th>Jam Baru</th>
                                                <th>Metode</th>
                                                <th>Biaya</th>
                                                <th>Status</th>
                                                <th>Tanggal Proses</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            @foreach($booking->extensions as $extension)

                                                <tr>
                                                    <td>
                                                        {{ $extension->hours }} jam
                                                    </td>

                                                    <td>
                                                        {{ substr($extension->previous_end_time, 0, 5) }}
                                                    </td>

                                                    <td>
                                                        {{ substr($extension->new_end_time, 0, 5) }}
                                                    </td>

                                                    <td>
                                                        {{ $extension->payment_method ?? '-' }}
                                                    </td>

                                                    <td>
                                                        Rp {{ number_format($extension->amount, 0, ',', '.') }}
                                                    </td>

                                                    <td>
                                                        @if($extension->status === 'Lunas')
                                                            <span style="color:#15803d;font-weight:700;">Lunas / Aktif</span>
                                                        @elseif($extension->status === 'Menunggu')
                                                            @php $extPayStatus = $extension->payment?->status ?? null; @endphp
                                                            <span style="color:#b45309;font-weight:700;">{{ $extPayStatus === 'Menunggu Konfirmasi' ? 'Menunggu Konfirmasi Tunai' : 'Menunggu Pembayaran' }}</span>
                                                        @elseif(in_array($extension->status, ['Kedaluwarsa','Expired']))
                                                            <span style="color:#b45309;font-weight:700;">Kedaluwarsa</span>
                                                        @elseif(in_array($extension->status, ['Gagal','Ditolak']))
                                                            <span style="color:#dc2626;font-weight:700;">{{ $extension->status }}</span>
                                                        @else
                                                            {{ $extension->status }}
                                                        @endif
                                                    </td>

                                                    <td>
                                                        {{ $extension->processed_at?->format('d M Y H:i') ?? '-' }}
                                                    </td>
                                                </tr>

                                            @endforeach

                                        </tbody>
                                    </table>

                                </div>
                            </details>

                        </td>
                    </tr>

                @endif

            @empty

                <tr>
                    <td colspan="8" style="text-align:center;padding:25px;">
                        Belum ada data booking.
                    </td>
                </tr>

            @endforelse

        </tbody>
    </table>
</div>


<script>
    function toggleExtension(id) {
        const element = document.getElementById(id);
        if (!element) return;
        element.style.display = element.style.display === 'none' ? 'table-row' : 'none';
    }

    document.addEventListener('DOMContentLoaded', function () {
        const bookingForm = document.getElementById('adminBookingCreateForm');
        if (bookingForm) {
            const start = bookingForm.querySelector('input[name="start_time"]');
            const end = bookingForm.querySelector('input[name="end_time"]');
            const hours = bookingForm.querySelector('input[name="hours"]');
            const syncEnd = () => {
                if (!start?.value || !hours?.value) return;
                const [h,m] = start.value.split(':').map(Number);
                const total = (h*60 + (m||0)) + (Math.max(1, Number(hours.value||1))*60);
                const eh = String(Math.floor(total/60)%24).padStart(2,'0');
                const em = String(total%60).padStart(2,'0');
                end.value = eh + ':' + em;
            };
            start?.addEventListener('change', syncEnd);
            hours?.addEventListener('change', syncEnd);
        }
        const fmt = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(n || 0)));
        document.querySelectorAll('.admin-extension-form').forEach(function (form) {
            const select = form.querySelector('select[name="hours"]');
            const bookingId = (select?.id || '').replace('admin-extension-hours-', '');
            const availabilityEl = document.getElementById('admin-extension-availability-' + bookingId);
            const submitBtn = document.getElementById('admin-extension-submit-' + bookingId);
            const availabilityUrl = form.dataset.availabilityUrl;
            const bookingDate = form.dataset.bookingDate;
            const endTime = (form.dataset.endTime || '').substring(0, 5);
            let slots = [], loading = false, loadError = false;

            function setStatus(html, ok) {
                if (availabilityEl) { availabilityEl.innerHTML = html; availabilityEl.style.color = ok ? '#166534' : '#991b1b'; }
                if (submitBtn) { submitBtn.disabled = !ok || loading; submitBtn.style.opacity = (!ok || loading) ? '.6' : ''; }
            }
            function render() {
                const hours = Math.max(1, Number(select.value || 1));
                const needed = [];
                let cursor = endTime;
                for (let i = 0; i < hours; i++) {
                    const [h, m] = cursor.split(':').map(Number);
                    const startMin = h * 60 + (m || 0), endMin = startMin + 60;
                    const s = String(Math.floor(startMin / 60)).padStart(2, '0') + ':' + String(startMin % 60).padStart(2, '0');
                    const e = String(Math.floor(endMin / 60)).padStart(2, '0') + ':' + String(endMin % 60).padStart(2, '0');
                    needed.push({ start: s, end: e }); cursor = e;
                }
                if (loading) { setStatus('<i class="fa-solid fa-spinner fa-spin"></i> Mengecek ketersediaan...', false); return; }
                if (loadError) { setStatus('<span style="color:#92400e"><i class="fa-solid fa-triangle-exclamation"></i> Gagal memuat ketersediaan.</span>', false); return; }
                let ok = true, total = 0, lines = [];
                for (const n of needed) {
                    const slot = slots.find(s => String(s.start_time).substring(0,5) === n.start);
                    if (!slot) { ok = false; lines.push('<div><span style="color:#991b1b">●</span> ' + n.start + '–' + n.end + ': tidak tersedia / di luar jam operasional</div>'); continue; }
                    total += Number(slot.price || 0);
                    if (slot.booked) { ok = false; lines.push('<div><span style="color:#991b1b">●</span> ' + n.start + '–' + n.end + ': sudah dibooking (' + fmt(slot.price) + ')</div>'); }
                    else { lines.push('<div><span style="color:#166534">●</span> ' + n.start + '–' + n.end + ': tersedia (' + fmt(slot.price) + ')</div>'); }
                }
                const head = ok ? '<div style="font-weight:700;margin-bottom:4px;color:#166534"><i class="fa-solid fa-circle-check"></i> Slot tersedia. Estimasi: ' + fmt(total) + '</div>'
                                : '<div style="font-weight:700;margin-bottom:4px;color:#991b1b"><i class="fa-solid fa-circle-xmark"></i> Ada slot bentrok. Estimasi: ' + fmt(total) + '</div>';
                setStatus(head + lines.join(''), ok);
            }
            async function load() {
                if (!availabilityUrl || !bookingDate) { setStatus('<span style="color:#92400e">Cek ketersediaan tidak tersedia.</span>', true); return; }
                loading = true; loadError = false; render();
                try {
                    const url = new URL(availabilityUrl, window.location.origin);
                    url.searchParams.set('date', bookingDate);
                    const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    slots = Array.isArray(data.slots) ? data.slots : [];
                } catch (e) { slots = []; loadError = true; }
                finally { loading = false; render(); }
            }
            form.addEventListener('submit', function (e) {
                if (submitBtn && submitBtn.disabled) { e.preventDefault(); return; }
                if (!confirm('Proses perpanjangan booking ini?')) e.preventDefault();
            });
            select?.addEventListener('change', render);
            load();
        });
    });
</script>

@endsection