@extends('layouts.admin', [
    'title' => 'Manajemen Booking',
    'heading' => 'Management Booking'
])

@section('content')
<style>
    .adm-rs{margin-top:10px;border:1px solid #fde68a;border-radius:14px;background:#fffdf5;overflow:hidden;min-width:280px;max-width:420px}
    .adm-rs-head{display:flex;align-items:center;gap:9px;padding:10px 13px;background:linear-gradient(135deg,#fffbeb,#fef3c7);border-bottom:1px solid #fde68a}
    .adm-rs-ic{width:32px;height:32px;display:grid;place-items:center;border-radius:9px;background:#f59e0b;color:#fff;font-size:13px;flex:0 0 auto}
    .adm-rs-head strong{display:block;font-size:12px;color:#78350f;font-weight:800}
    .adm-rs-head small{display:block;font-size:10.5px;color:#a16207}
    .adm-rs-badge{margin-left:auto;padding:3px 9px;border-radius:999px;background:#fef3c7;border:1px solid #fcd34d;color:#92400e;font-size:9.5px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
    .adm-rs-body{padding:12px 13px}
    .adm-rs-flow{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:8px;margin-bottom:10px}
    .adm-rs-box{padding:8px 10px;border-radius:10px;background:#fff;border:1px solid #e7e5d8}
    .adm-rs-box span{display:block;font-size:9.5px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#8a8a6a;margin-bottom:3px}
    .adm-rs-box strong{display:block;font-size:11.5px;color:#3f3f2a;line-height:1.45}
    .adm-rs-box.new{background:#f0fdf4;border-color:#bbf7d0}
    .adm-rs-box.new span{color:#166534}
    .adm-rs-box.new strong{color:#14532d}
    .adm-rs-arrow{color:#d97706;font-size:11px}
    .adm-rs-note{padding:8px 10px;border-radius:9px;background:#fff;border:1px solid #ece9d8;font-size:11px;color:#57534e;line-height:1.55;margin-bottom:10px}
    .adm-rs-note b{color:#3f3f2a}
    .adm-rs-reject{margin-top:8px}
    .adm-rs-reject textarea{width:100%;min-height:54px;padding:8px 10px;border:1px solid #e5dcc2;border-radius:9px;font-size:11px;font-family:inherit;resize:vertical;background:#fff;color:#3f3f2a;outline:none}
    .adm-rs-reject textarea:focus{border-color:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.12)}
    .adm-rs-actions{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:9px}
    .adm-rs-actions .btn-ui{padding:7px 12px;font-size:11.5px;border-radius:9px}
    .adm-rs-history{margin-top:8px}
    .adm-rs-history summary{cursor:pointer;font-weight:800;font-size:11.5px;color:#166534;padding:8px 11px;border-radius:10px;background:#f0fdf4;border:1px solid #d7efe0;list-style:none;display:flex;align-items:center;gap:7px}
    .adm-rs-history summary::-webkit-details-marker{display:none}
    .adm-rs-history summary::after{content:"\f078";font-family:"Font Awesome 6 Free";font-weight:900;margin-left:auto;font-size:9px;transition:transform .18s ease}
    .adm-rs-history[open] summary::after{transform:rotate(180deg)}
    .adm-rs-hist-item{padding:9px 11px;margin-top:6px;border-radius:10px;background:#fbfdfc;border:1px solid #e6efea;font-size:11px;color:#475569;line-height:1.55}

    /* Soft-tinted action buttons (booking table) */
    .btn-action-soft{
        display:inline-flex;align-items:center;gap:6px;padding:6px 12px;
        font-size:12.5px;font-weight:600;border-radius:8px;line-height:1.2;
        text-decoration:none;transition:all .15s ease;cursor:pointer;
        border:1px solid transparent;background:#fff;
    }
    .btn-action-soft i{font-size:12px;}
    .btn-soft-slate{background-color:#f8fafc;color:#334155;border-color:#cbd5e1;}
    .btn-soft-slate:hover{background-color:#f1f5f9;border-color:#94a3b8;color:#0f172a;}
    .btn-soft-amber{background-color:#fffbeb;color:#b45309;border-color:#fde68a;}
    .btn-soft-amber:hover{background-color:#fef3c7;border-color:#fcd34d;color:#92400e;}
    .btn-soft-rose{background-color:#fff1f2;color:#be123c;border-color:#fecdd3;}
    .btn-soft-rose:hover{background-color:#ffe4e6;border-color:#fda4af;color:#9f1239;}
    .btn-soft-emerald{background-color:#ecfdf5;color:#047857;border-color:#a7f3d0;}
    .btn-soft-emerald:hover{background-color:#d1fae5;border-color:#6ee7b7;color:#065f46;}
    .btn-row.wrap{display:flex;flex-wrap:wrap;gap:6px;align-items:center;}
    /* Manual booking slot picker */
    .mb-top-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:end;}
    @media (max-width:1200px){.mb-top-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
    @media (max-width:760px){.mb-top-grid{grid-template-columns:1fr;}}
    .mb-venue-info{margin:12px 0 0;padding:10px 12px;border-radius:10px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:12px;line-height:1.55}
    .mb-venue-info.is-empty{background:#f8fafc;border-color:#e2e8f0;color:#64748b}
    .mb-field-hint{display:block;margin-top:4px;font-size:11px;color:#64748b;line-height:1.4}
    .mb-slot-wrap{margin-top:18px;border:1px solid #e2e8f0;border-radius:14px;background:#fcfefd;padding:16px;}
    .mb-slot-head{display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap;margin-bottom:14px;}
    .mb-slot-title{margin:0;font-size:15px;font-weight:800;color:#0f172a;}
    .mb-slot-sub{margin:4px 0 0;font-size:12px;color:#64748b;}
    .mb-legends{display:flex;gap:14px;flex-wrap:wrap;align-items:center;font-size:12px;font-weight:600;color:#475569;}
    .mb-legend{display:inline-flex;align-items:center;gap:7px;}
    .mb-dot{width:10px;height:10px;border-radius:999px;display:inline-block;flex:0 0 auto;}
    .mb-dot.pick{background:#059669;}
    .mb-dot.booked{background:#e11d48;}
    .mb-dot.blocked{background:#d97706;}
    .mb-dot.avail{background:#fff;border:1px solid #cbd5e1;box-sizing:border-box;}
    .mb-dot.past{background:#94a3b8;}
    .mb-slots-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(125px,1fr));gap:10px;}
    .mb-slot-btn{min-height:74px;border-radius:10px;padding:10px 8px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;text-align:center;transition:all .15s ease;font-family:inherit;width:100%;}
    .mb-slot-time{font-size:13px;font-weight:800;line-height:1.2;}
    .mb-slot-status{font-size:11px;font-weight:700;line-height:1.2;display:inline-flex;align-items:center;gap:5px;}
    .mb-slot-btn.is-available{background:#ffffff;border:1px solid #cbd5e1;color:#0f172a;cursor:pointer;}
    .mb-slot-btn.is-available:hover{border-color:#059669;box-shadow:0 0 0 3px rgba(5,150,105,.06);}
    .mb-slot-btn.is-available .mb-slot-status{color:#059669;}
    .mb-slot-btn.is-selected{background:#059669;border:1px solid #059669;color:#ffffff;cursor:pointer;box-shadow:0 8px 18px rgba(5,150,105,.18);}
    .mb-slot-btn.is-selected .mb-slot-status,.mb-slot-btn.is-selected .mb-slot-time{color:#ffffff;}
    .mb-slot-btn.is-booked{background:#fff1f2;border:1px solid #fecdd3;color:#be123c;cursor:not-allowed;}
    .mb-slot-btn.is-blocked{background:#fffbeb;border:1px solid #fde68a;color:#b45309;cursor:not-allowed;}
    .mb-slot-btn.is-past{background:#f1f5f9;border:1px solid #cbd5e1;color:#94a3b8;cursor:not-allowed;}
    .mb-slot-btn:disabled{opacity:1;}
    .mb-bottom{margin-top:16px;display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;}
    .mb-summary-pill{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:12.5px;font-weight:700;line-height:1.5;}
    .mb-summary-pill.is-empty{background:#f8fafc;border-color:#e2e8f0;color:#64748b;}
    .mb-submit{background:#059669;color:#fff;border:none;border-radius:10px;padding:10px 18px;font-size:13px;font-weight:800;display:inline-flex;align-items:center;gap:8px;cursor:pointer;transition:all .15s ease;}
    .mb-submit:hover{background:#047857;}
    .mb-submit:disabled{background:#a7f3d0;color:#ecfdf5;cursor:not-allowed;box-shadow:none;}
    .mb-loading{padding:18px 10px;text-align:center;color:#64748b;font-size:13px;grid-column:1/-1;}
    .adm-rs-hist-item strong{display:block;font-size:11.5px;color:#334155}
    .adm-rs-hist-item .tag{display:inline-block;margin-left:6px;padding:2px 7px;border-radius:999px;font-size:9px;font-weight:800;text-transform:uppercase}
    .adm-rs-hist-item .tag.ok{background:#dcfce7;color:#166534}
    .adm-rs-hist-item .tag.no{background:#fee2e2;color:#991b1b}
    .adm-rs-hist-item .tag.expired{background:#fef3c7;color:#92400e}
</style>

{{-- FORM TAMBAH BOOKING --}}
@php
    $selectedVenueId = (string) old('venue_id', $venues->count() === 1 ? (string) $venues->first()->id : '');
    $selectedCourtId = old('lapangan_id');
@endphp

<form class="surface compact-form"
      id="adminBookingCreateForm"
      action="{{ route('admin.bookings.store') }}"
      method="POST"
      data-slots-url="{{ route('admin.bookings.available-slots') }}"
      data-courts-url="{{ route('admin.bookings.venue-courts', ['venue' => '__VENUE__']) }}">

    @csrf

    <h3 style="margin-bottom:8px;">Tambah Booking Manual</h3>
    <p style="margin:0 0 18px;color:#64748b;font-size:13px;line-height:1.6">Buat booking langsung dari panel admin. Pilih venue terlebih dahulu, lalu lapangan dan jam yang tersedia agar jadwal serta total tarif tersinkron otomatis.</p>

    <div class="mb-top-grid">
        <div class="form-group" style="margin:0;">
            <label>PILIH VENUE</label>
            <select class="select-ui" name="venue_id" id="mbVenue" required {{ $venues->isEmpty() ? 'disabled' : '' }}>
                <option value="">-- Pilih Venue --</option>
                @foreach($venues as $venue)
                    <option value="{{ $venue->id }}"
                            data-name="{{ $venue->name }}"
                            {{ $selectedVenueId === (string) $venue->id ? 'selected' : '' }}>
                        {{ $venue->name }}
                    </option>
                @endforeach
            </select>
            <span class="mb-field-hint">Venue menentukan lapangan dan jam operasional.</span>
        </div>

        <div class="form-group" style="margin:0;">
            <label>USER</label>
            <select class="select-ui" name="user_id" required>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group" style="margin:0;">
            <label>LAPANGAN</label>
            <select class="select-ui" name="lapangan_id" id="mbLapangan" required {{ $selectedVenueId === '' ? 'disabled' : '' }}>
                <option value="">-- Pilih Lapangan --</option>
                @foreach($courts->filter(fn ($court) => (int) $court->venue_id === (int) $selectedVenueId) as $court)
                    <option value="{{ $court->id }}"
                            data-venue-id="{{ $court->venue_id }}"
                            {{ (string) $selectedCourtId === (string) $court->id ? 'selected' : '' }}>
                        {{ $court->nama ?: ('Lapangan #'.$court->id) }}
                    </option>
                @endforeach
            </select>
            <span class="mb-field-hint" id="mbCourtHint">Pilih venue terlebih dahulu untuk melihat lapangan.</span>
        </div>

        <div class="form-group" style="margin:0;">
            <label>METODE PEMBAYARAN</label>
            <select class="select-ui" name="payment_method" required>
                @foreach(['Cash' => 'Cash / Tunai', 'Transfer Manual' => 'Transfer Manual'] as $value => $label)
                    <option value="{{ $value }}" {{ old('payment_method', 'Cash') == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group" style="margin:0;">
            <label>TANGGAL BOOKING</label>
            <input class="input-ui"
                   type="date"
                   name="booking_date"
                   id="mbDate"
                   min="{{ now('Asia/Jakarta')->toDateString() }}"
                   value="{{ old('booking_date', now('Asia/Jakarta')->toDateString()) }}"
                   required>
        </div>

        <div class="form-group" style="margin:0;">
            <label>JAM MULAI</label>
            <input class="input-ui" type="time" name="start_time" id="mbStartTime" value="{{ old('start_time') }}" required>
        </div>

        <div class="form-group" style="margin:0;">
            <label>JAM SELESAI</label>
            <input class="input-ui" type="time" name="end_time" id="mbEndTime" value="{{ old('end_time') }}" required>
        </div>

        <div class="form-group" style="margin:0;">
            <label>DURASI (JAM)</label>
            <input class="input-ui" type="number" name="hours" id="mbHours" min="1" max="8" value="{{ old('hours') }}" required>
            <span class="mb-field-hint">Ikuti selisih jam mulai dan selesai.</span>
        </div>

        <div class="form-group" style="margin:0;">
            <label>STATUS PEMBAYARAN</label>
            <select class="select-ui" name="payment_status" required>
                <option value="Menunggu" {{ old('payment_status', 'Menunggu') == 'Menunggu' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                <option value="Lunas" {{ old('payment_status') == 'Lunas' ? 'selected' : '' }}>Lunas / Sudah Dibayar</option>
            </select>
        </div>

        <div class="form-group" style="margin:0;">
            <button class="mb-submit" type="submit" id="mbSubmitBtn" disabled>
                <i class="fa-solid fa-plus"></i> Tambah Booking
            </button>
        </div>
    </div>

    <div class="mb-venue-info {{ $selectedVenueId === '' ? 'is-empty' : '' }}" id="mbVenueInfo">
        @if($venues->isEmpty())
            Belum ada venue yang dapat dikelola. Booking manual tidak dapat dibuat.
        @elseif($venues->count() === 1)
            Booking dibuat untuk venue: <strong>{{ $venues->first()->name }}</strong>
        @else
            Pilih venue untuk menampilkan lapangan yang tersedia.
        @endif
    </div>

    <div class="mb-slot-wrap">
        <div class="mb-slot-head">
            <div>
                <h4 class="mb-slot-title" id="mbSlotTitle">Ketersediaan Slot Jam</h4>
                <p class="mb-slot-sub">Pilih slot jam yang tersedia untuk booking langsung</p>
            </div>
            <div class="mb-legends" aria-label="Legenda status slot">
                <span class="mb-legend"><span class="mb-dot pick"></span>Dipilih</span>
                <span class="mb-legend"><span class="mb-dot booked"></span>Terbooking</span>
                <span class="mb-legend"><span class="mb-dot blocked"></span>Diblokir</span>
                <span class="mb-legend"><span class="mb-dot avail"></span>Tersedia</span>
                <span class="mb-legend"><span class="mb-dot past"></span>Jam Lewat</span>
            </div>
        </div>

        <div class="mb-slots-grid" id="mbSlotsGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(125px,1fr));gap:10px;">
            <div class="mb-loading">Memuat slot...</div>
        </div>

        <div id="mbSlotError" style="display:none;margin-top:12px;padding:10px 12px;border-radius:10px;background:#fff1f2;border:1px solid #fecdd3;color:#be123c;font-size:12px;font-weight:600;"></div>

        <div class="mb-bottom">
            <div class="mb-summary-pill is-empty" id="mbSummaryPill">
                Silakan pilih jam mulai dan jam selesai
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    var form = document.getElementById('adminBookingCreateForm');
    if (!form) return;

    var slotsUrl = form.getAttribute('data-slots-url');
    var courtsUrlTemplate = form.getAttribute('data-courts-url');
    var venue = document.getElementById('mbVenue');
    var lapangan = document.getElementById('mbLapangan');
    var dateInput = document.getElementById('mbDate');
    var grid = document.getElementById('mbSlotsGrid');
    var title = document.getElementById('mbSlotTitle');
    var summary = document.getElementById('mbSummaryPill');
    var submitBtn = document.getElementById('mbSubmitBtn');
    var startInput = document.getElementById('mbStartTime');
    var endInput = document.getElementById('mbEndTime');
    var hoursInput = document.getElementById('mbHours');
    var errorBox = document.getElementById('mbSlotError');
    var venueInfo = document.getElementById('mbVenueInfo');
    var courtHint = document.getElementById('mbCourtHint');

    var slots = [];
    var selectedStarts = [];
    var pricePerHour = 0;

    function toMinutes(value) {
        var parts = String(value || '').split(':');
        if (parts.length < 2) return 0;
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function fromMinutes(minutes) {
        var normalized = ((minutes % 1440) + 1440) % 1440;
        return String(Math.floor(normalized / 60)).padStart(2, '0') + ':' + String(normalized % 60).padStart(2, '0');
    }

    function rupiah(n) {
        return 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');
    }

    function formatDateLabel(dateStr) {
        if (!dateStr) return '';
        var d = new Date(dateStr + 'T00:00:00');
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).replace('.', '');
    }

    function showError(msg) {
        errorBox.style.display = msg ? 'block' : 'none';
        errorBox.textContent = msg || '';
    }

    function updateVenueInfo(courtCount) {
        if (!venueInfo) return;
        if (!venue || !venue.value) {
            venueInfo.classList.add('is-empty');
            venueInfo.textContent = 'Pilih venue terlebih dahulu untuk melihat lapangan.';
            return;
        }
        var option = venue.options[venue.selectedIndex];
        var name = option ? (option.getAttribute('data-name') || option.textContent) : '';
        venueInfo.classList.remove('is-empty');
        venueInfo.innerHTML = 'Booking dibuat untuk venue: <strong>' + name + '</strong>' +
            (courtCount === 0 ? ' — venue ini belum memiliki lapangan yang dapat dipilih.' : '');
    }

    function setCourtOptions(courts, preferredId) {
        lapangan.innerHTML = '<option value="">-- Pilih Lapangan --</option>';
        courts.forEach(function (court) {
            var option = document.createElement('option');
            option.value = String(court.id);
            option.setAttribute('data-venue-id', String(court.venue_id || (venue ? venue.value : '')));
            option.textContent = court.label || court.nama || ('Lapangan #' + court.id);
            lapangan.appendChild(option);
        });

        var hasPreferred = courts.some(function (court) { return String(court.id) === String(preferredId); });
        lapangan.value = hasPreferred ? String(preferredId) : '';
        lapangan.disabled = courts.length === 0;
        if (courtHint) {
            courtHint.textContent = courts.length
                ? 'Lapangan mengikuti venue yang dipilih.'
                : 'Venue ini belum memiliki lapangan. Pilih venue lain atau hubungi admin venue.';
        }
        updateVenueInfo(courts.length);
    }

    function loadVenueCourts(preferredId) {
        var venueId = venue ? venue.value : '';
        showError('');
        if (!venueId) {
            setCourtOptions([], '');
            slots = [];
            renderSlots();
            refreshState();
            return;
        }

        lapangan.disabled = true;
        lapangan.innerHTML = '<option value="">Memuat lapangan...</option>';
        fetch(courtsUrlTemplate.replace('__VENUE__', encodeURIComponent(venueId)), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json().then(function (json) { return { ok: res.ok, json: json }; }); })
        .then(function (result) {
            if (!result.ok) {
                throw new Error((result.json && result.json.message) || 'Gagal memuat lapangan.');
            }
            var courts = Array.isArray(result.json.courts) ? result.json.courts : [];
            setCourtOptions(courts, preferredId);
            loadSlots();
        })
        .catch(function () {
            setCourtOptions([], '');
            slots = [];
            renderSlots();
            refreshState();
            showError('Gagal memuat daftar lapangan untuk venue ini. Coba refresh halaman.');
        });
    }

    function refreshState() {
        var hasRange = Boolean(startInput.value && endInput.value && Number(hoursInput.value) > 0);
        var ready = Boolean(venue && venue.value && lapangan && lapangan.value && dateInput.value && hasRange);
        submitBtn.disabled = !ready;

        if (!hasRange) {
            summary.className = 'mb-summary-pill is-empty';
            summary.textContent = 'Silakan pilih jam mulai dan jam selesai';
            return;
        }
        var hours = Number(hoursInput.value);
        summary.className = 'mb-summary-pill';
        summary.textContent = 'Dipilih: ' + startInput.value + ' - ' + endInput.value +
            ' (' + hours + ' Jam) • Tarif: ' + rupiah(pricePerHour) + '/jam • Total: ' + rupiah(pricePerHour * hours);
    }

    function syncInputsFromSelection() {
        if (!selectedStarts.length) return;
        var sorted = selectedStarts.slice().sort();
        var start = sorted[0];
        var last = sorted[sorted.length - 1];
        var lastSlot = slots.find(function (s) { return s.start === last; });
        startInput.value = start;
        endInput.value = lastSlot ? lastSlot.end : fromMinutes(toMinutes(start) + sorted.length * 60);
        hoursInput.value = String(sorted.length);
    }

    function syncSelectionFromInputs() {
        var hours = parseInt(hoursInput.value, 10);
        if (!startInput.value || !hours || hours < 1) {
            selectedStarts = [];
            return;
        }
        var start = toMinutes(startInput.value);
        selectedStarts = [];
        for (var i = 0; i < hours; i++) {
            selectedStarts.push(fromMinutes(start + i * 60));
        }
    }

    function recalcHoursFromTimes() {
        if (!startInput.value || !endInput.value) return;
        var start = toMinutes(startInput.value);
        var end = toMinutes(endInput.value);
        if (end <= start) end += 1440;
        var hours = Math.round((end - start) / 60);
        if (hours >= 1 && hours <= 8) hoursInput.value = String(hours);
    }

    function recalcEndFromHours() {
        if (!startInput.value) return;
        var hours = parseInt(hoursInput.value, 10);
        if (!hours || hours < 1) return;
        endInput.value = fromMinutes(toMinutes(startInput.value) + hours * 60);
    }

    function canSelectRange(starts) {
        var sorted = starts.slice().sort();
        for (var i = 0; i < sorted.length; i++) {
            var slot = slots.find(function (s) { return s.start === sorted[i]; });
            if (!slot || slot.is_booked || slot.is_blocked || slot.is_past) return false;
            if (i > 0) {
                var prev = slots.find(function (s) { return s.start === sorted[i - 1]; });
                if (!prev || prev.end !== sorted[i]) return false;
            }
        }
        return true;
    }

    function renderSlots() {
        title.textContent = 'Ketersediaan Slot Jam (' + formatDateLabel(dateInput.value) + ')';
        grid.innerHTML = '';
        if (!slots.length) {
            var empty = document.createElement('div');
            empty.className = 'mb-loading';
            empty.textContent = 'Pilih venue, lapangan, dan tanggal untuk melihat ketersediaan slot.';
            grid.appendChild(empty);
            return;
        }

        slots.forEach(function (slot) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mb-slot-btn';
            btn.dataset.start = slot.start;
            btn.dataset.end = slot.end;

            var time = document.createElement('div');
            time.className = 'mb-slot-time';
            time.textContent = slot.start + ' - ' + slot.end;

            var status = document.createElement('div');
            status.className = 'mb-slot-status';

            var selected = selectedStarts.indexOf(slot.start) !== -1;
            if (slot.is_past) {
                btn.classList.add('is-past');
                btn.disabled = true;
                status.innerHTML = '<i class="fa-regular fa-clock"></i><span>Jam Lewat</span>';
            } else if (slot.is_booked) {
                btn.classList.add('is-booked');
                btn.disabled = true;
                status.innerHTML = '<i class="fa-solid fa-lock"></i><span>Terbooking</span>';
            } else if (slot.is_blocked) {
                btn.classList.add('is-blocked');
                btn.disabled = true;
                status.innerHTML = '<i class="fa-solid fa-ban"></i><span>Diblokir</span>';
            } else if (selected) {
                btn.classList.add('is-selected');
                status.innerHTML = '<span>✓ Dipilih</span>';
            } else {
                btn.classList.add('is-available');
                status.innerHTML = '<span>Tersedia</span>';
            }

            btn.appendChild(time);
            btn.appendChild(status);

            if (!slot.is_past && !slot.is_booked && !slot.is_blocked) {
                btn.addEventListener('click', function () { onSlotClick(slot.start); });
            }

            grid.appendChild(btn);
        });
    }

    function onSlotClick(start) {
        showError('');
        var sorted = selectedStarts.slice().sort();
        var idx = sorted.indexOf(start);

        if (idx !== -1) {
            if (sorted.length === 1) {
                selectedStarts = [];
            } else if (start === sorted[0]) {
                sorted.shift();
                selectedStarts = sorted;
            } else if (start === sorted[sorted.length - 1]) {
                sorted.pop();
                selectedStarts = sorted;
            } else {
                selectedStarts = sorted.filter(function (s) { return s < start; });
            }
        } else {
            if (sorted.length === 0) {
                selectedStarts = [start];
            } else {
                var min = sorted[0];
                var max = sorted[sorted.length - 1];
                var slot = slots.find(function (s) { return s.start === start; });
                var maxSlot = slots.find(function (s) { return s.start === max; });
                var minSlot = slots.find(function (s) { return s.start === min; });
                if (maxSlot && maxSlot.end === start) {
                    var next = sorted.concat([start]).sort();
                    selectedStarts = canSelectRange(next) ? next : [start];
                } else if (slot && minSlot && slot.end === min) {
                    var next2 = [start].concat(sorted).sort();
                    selectedStarts = canSelectRange(next2) ? next2 : [start];
                } else {
                    selectedStarts = [start];
                }
            }
        }

        selectedStarts = selectedStarts.slice().sort();
        if (!canSelectRange(selectedStarts)) {
            selectedStarts = [];
        }

        syncInputsFromSelection();
        renderSlots();
        refreshState();
    }

    function loadSlots() {
        var venueId = venue ? venue.value : '';
        var lapanganId = lapangan ? lapangan.value : '';
        var date = dateInput ? dateInput.value : '';
        showError('');
        if (!venueId || !lapanganId || !date) {
            slots = [];
            renderSlots();
            refreshState();
            return;
        }

        grid.innerHTML = '<div class="mb-loading"><i class="fa-solid fa-spinner fa-spin"></i> Memuat ketersediaan slot...</div>';
        fetch(slotsUrl + '?venue_id=' + encodeURIComponent(venueId) + '&lapangan_id=' + encodeURIComponent(lapanganId) + '&date=' + encodeURIComponent(date), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json().then(function (json) { return { ok: res.ok, json: json }; }); })
        .then(function (result) {
            if (!result.ok) {
                slots = [];
                pricePerHour = 0;
                renderSlots();
                refreshState();
                showError((result.json && (result.json.message || result.json.error)) || 'Gagal memuat slot.');
                return;
            }
            var data = result.json || {};
            slots = Array.isArray(data.slots) ? data.slots : [];
            pricePerHour = Number(data.price_per_hour || 0);
            if (data.is_closed_day) {
                showError('Venue tidak beroperasi pada tanggal ini atau jam operasional belum tersedia.');
            }

            syncSelectionFromInputs();
            renderSlots();
            refreshState();
        })
        .catch(function () {
            slots = [];
            pricePerHour = 0;
            renderSlots();
            refreshState();
            showError('Gagal memuat slot. Coba refresh halaman.');
        });
    }

    if (venue) {
        venue.addEventListener('change', function () {
            startInput.value = '';
            endInput.value = '';
            hoursInput.value = '';
            selectedStarts = [];
            slots = [];
            renderSlots();
            refreshState();
            loadVenueCourts('');
        });
    }

    if (lapangan) {
        lapangan.addEventListener('change', function () {
            startInput.value = '';
            endInput.value = '';
            hoursInput.value = '';
            selectedStarts = [];
            loadSlots();
            refreshState();
        });
    }

    if (dateInput) {
        dateInput.addEventListener('change', function () {
            startInput.value = '';
            endInput.value = '';
            hoursInput.value = '';
            selectedStarts = [];
            loadSlots();
            refreshState();
        });
    }

    [startInput, endInput].forEach(function (input) {
        input.addEventListener('change', function () {
            recalcHoursFromTimes();
            syncSelectionFromInputs();
            renderSlots();
            refreshState();
        });
    });

    hoursInput.addEventListener('change', function () {
        recalcEndFromHours();
        syncSelectionFromInputs();
        renderSlots();
        refreshState();
    });

    syncSelectionFromInputs();
    refreshState();
    if (venue && venue.value) {
        loadVenueCourts(@json(old('lapangan_id')) ? String(@json(old('lapangan_id'))) : '');
    } else {
        setCourtOptions([], '');
        renderSlots();
    }
})();
</script>

{{-- TABEL DATA BOOKING --}}
<div class="data-table mt-16" id="adminBookingTableWrap" data-feed-url="{{ route('admin.bookings.feed') }}" data-latest-id="{{ (int) ($bookings->max('id') ?? 0) }}" data-latest-updated="{{ (int) ($bookings->max(fn($b) => optional($b->updated_at)->timestamp ?? 0) ?? 0) }}">

    <div style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <h3 style="margin:0">Daftar Booking Lapangan</h3>
        <div id="adminBookingLiveStatus" style="font-size:12px;color:#64748b;display:flex;align-items:center;gap:8px">
            <span id="adminBookingLiveDot" style="width:8px;height:8px;border-radius:999px;background:#22c55e;display:inline-block"></span>
            <span id="adminBookingLiveText">Live update aktif</span>
        </div>
    </div>
    <div id="adminBookingToast" style="display:none;margin:0 18px 14px;padding:12px 14px;border-radius:10px;background:#ecfdf5;border:1px solid #bbf7d0;color:#166534;font-weight:700;font-size:13px"></div>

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

                <tr data-booking-row="{{ $booking->id }}" data-booking-status="{{ $booking->status }}" data-payment-status="{{ strtolower((string) ($booking->payment?->status ?? '')) }}" data-booking-updated="{{ optional($booking->updated_at)->timestamp ?? 0 }}">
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

                    <td data-booking-status-cell="{{ $booking->id }}">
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
                                <form method="POST" action="{{ route('admin.payments.verify', $bookingPayment) }}" data-confirm="Pastikan uang tunai sudah diterima. Lanjutkan konfirmasi pembayaran ini?" data-confirm-title="Konfirmasi Pembayaran Cash" data-confirm-variant="success" data-confirm-button="Ya, Konfirmasi">
                                    @csrf
                                    <button class="btn-action-soft btn-soft-emerald" type="submit"><i class="fa-solid fa-money-bill-wave"></i> Konfirmasi Cash</button>
                                </form>
                            @elseif($bookingPayment && $bookingIsPaid)
                                <a class="btn-action-soft btn-soft-slate" href="{{ route('admin.payments.receipt', $bookingPayment) }}" target="_blank" rel="noopener"><i class="fa-solid fa-receipt"></i> Cetak Struk</a>
                            @endif

                            {{-- HAPUS BOOKING --}}
                            <form method="POST"
                                  action="{{ route('admin.bookings.delete', $booking) }}"
                                  data-confirm="Yakin ingin menghapus booking ini? Data booking dan pembayaran terkait akan dihapus." data-confirm-title="Hapus Booking" data-confirm-variant="danger" data-confirm-button="Ya, Hapus">

                                @csrf
                                @method('DELETE')

                                <button class="btn-action-soft btn-soft-rose" type="submit">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>

                            {{-- PERPANJANG BOOKING --}}
                            @if($booking->status === 'Lunas')

                                <button class="btn-action-soft btn-soft-amber"
                                        type="button"
                                        onclick="toggleExtension('extension-{{ $booking->id }}')">
                                    <i class="fa-regular fa-clock"></i> Perpanjang
                                </button>

                            @endif

                        </div>

                        @php
                            $rsRequests = $booking->rescheduleRequests;
                            $pendingReschedule = $rsRequests->first(fn ($r) => $r->status === 'Menunggu');
                        @endphp
                        @if($pendingReschedule)
                            <div class="adm-rs">
                                <div class="adm-rs-head">
                                    <span class="adm-rs-ic"><i class="fa-solid fa-calendar-rotate"></i></span>
                                    <div>
                                        <strong>Pengajuan Reschedule</strong>
                                        <small>Diajukan {{ $pendingReschedule->created_at?->format('d M Y, H:i') ?? '-' }}</small>
                                    </div>
                                    <span class="adm-rs-badge">Menunggu</span>
                                </div>
                                <div class="adm-rs-body">
                                    <div class="adm-rs-flow">
                                        <div class="adm-rs-box">
                                            <span>Jadwal sekarang</span>
                                            <strong>{{ $booking->booking_date?->format('d M Y') }}<br>{{ substr((string) $booking->start_time, 0, 5) }}-{{ substr((string) $booking->end_time, 0, 5) }}</strong>
                                        </div>
                                        <i class="fa-solid fa-arrow-right adm-rs-arrow"></i>
                                        <div class="adm-rs-box new">
                                            <span>Diajukan ke</span>
                                            <strong>{{ $pendingReschedule->requested_date?->format('d M Y') }}<br>{{ substr((string) $pendingReschedule->requested_start_time, 0, 5) }}-{{ substr((string) $pendingReschedule->requested_end_time, 0, 5) }}</strong>
                                        </div>
                                    </div>
                                    @if($pendingReschedule->note)
                                        <div class="adm-rs-note"><b>Catatan user:</b> {{ $pendingReschedule->note }}</div>
                                    @endif
                                    <form method="POST" action="{{ route('admin.booking-reschedules.approve', $pendingReschedule) }}" data-confirm="Setujui reschedule dan pindahkan jadwal booking ke jadwal baru yang diajukan?" data-confirm-title="Setujui Reschedule" data-confirm-variant="success" data-confirm-button="Ya, Setujui">
                                        @csrf
                                        <button class="btn-action-soft btn-soft-emerald" type="submit" style="width:100%;justify-content:center"><i class="fa-solid fa-check" style="margin-right:5px"></i> Setujui Reschedule</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.booking-reschedules.reject', $pendingReschedule) }}" class="adm-rs-reject" data-confirm="Tolak pengajuan reschedule ini? Jadwal booking akan tetap pada jadwal semula." data-confirm-title="Tolak Reschedule" data-confirm-variant="danger" data-confirm-button="Ya, Tolak">
                                        @csrf
                                        <textarea name="admin_note" maxlength="1000" placeholder="Alasan penolakan (opsional)">Slot baru tidak tersedia atau tidak dapat disetujui.</textarea>
                                        <div class="adm-rs-actions">
                                            <button class="btn-action-soft btn-soft-rose" type="submit"><i class="fa-solid fa-xmark" style="margin-right:5px"></i> Tolak</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif

                        @if($rsRequests->whereIn('status', ['Disetujui', 'Ditolak', 'Kedaluwarsa'])->isNotEmpty())
                            <details class="adm-rs-history">
                                <summary><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Reschedule ({{ $rsRequests->whereIn('status', ['Disetujui', 'Ditolak', 'Kedaluwarsa'])->count() }})</summary>
                                <div>
                                    @foreach($rsRequests->whereIn('status', ['Disetujui', 'Ditolak', 'Kedaluwarsa']) as $req)
                                        <div class="adm-rs-hist-item">
                                            <strong>
                                                {{ $req->requested_date?->format('d M Y') }} {{ substr((string) $req->requested_start_time, 0, 5) }}-{{ substr((string) $req->requested_end_time, 0, 5) }}
                                                <span class="tag {{ match($req->status) { 'Disetujui' => 'ok', 'Kedaluwarsa' => 'expired', default => 'no' } }}">{{ $req->status === 'Kedaluwarsa' ? 'KEDALUWARSA' : $req->status }}</span>
                                            </strong>
                                            @if($req->note)Catatan user: {{ $req->note }}<br>@endif
                                            @if($req->admin_note)Balasan admin: {{ $req->admin_note }}@endif
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endif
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
                                                class="btn-action-soft btn-soft-slate"
                                                onclick="toggleExtension('extension-{{ $booking->id }}')">
                                            Batal
                                        </button>

                                        <button type="submit"
                                                class="btn-action-soft btn-soft-emerald"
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
                    if (slot.blocked) { ok = false; lines.push('<div><span style="color:#92400e">●</span> ' + n.start + '–' + n.end + ': diblokir pengelola venue (' + fmt(slot.price) + ')</div>'); }
                    else if (slot.booked) { ok = false; lines.push('<div><span style="color:#991b1b">●</span> ' + n.start + '–' + n.end + ': sudah dibooking (' + fmt(slot.price) + ')</div>'); }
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
                if (form.dataset.asConfirmed === '1') { delete form.dataset.asConfirmed; return; }
                e.preventDefault();
                window.asConfirm({
                    title: 'Proses Perpanjangan',
                    message: 'Proses perpanjangan booking ini? Jadwal booking akan diperpanjang sesuai durasi yang dipilih.',
                    variant: 'success',
                    confirmText: 'Ya, Proses'
                }).then(function (ok) {
                    if (!ok) return;
                    form.dataset.asConfirmed = '1';
                    if (typeof form.requestSubmit === 'function') form.requestSubmit(submitBtn || undefined);
                    else form.submit();
                });
            });
            select?.addEventListener('change', render);
            load();
        });
    });
</script>

<script>
(() => {
    const wrap = document.getElementById('adminBookingTableWrap');
    if (!wrap) return;
    const feedUrl = wrap.dataset.feedUrl;
    if (!feedUrl) return;

    let latestId = Number(wrap.dataset.latestId || 0);
    let latestUpdated = Number(wrap.dataset.latestUpdated || 0);
    let knownIds = new Set(Array.from(wrap.querySelectorAll('[data-booking-row]')).map(el => Number(el.dataset.bookingRow)));
    let timer = null;
    let fetching = false;
    let reloadPending = false;

    const toast = document.getElementById('adminBookingToast');
    const liveText = document.getElementById('adminBookingLiveText');
    const liveDot = document.getElementById('adminBookingLiveDot');

    function setLive(text, color) {
        if (liveText) liveText.textContent = text;
        if (liveDot) liveDot.style.background = color || '#22c55e';
    }

    function showToast(msg) {
        if (!toast) return;
        if (document.querySelector('[data-as-flash]')) return;
        toast.textContent = msg;
        toast.style.display = 'block';
    }

    function isUserBusy() {
        const ae = document.activeElement;
        if (!ae) return false;
        const tag = (ae.tagName || '').toLowerCase();
        if (['input', 'textarea', 'select', 'button'].includes(tag)) return true;
        if (ae.isContentEditable) return true;
        if (document.querySelector('[data-as-confirm-overlay]')) return true; // confirm modal
        return false;
    }

    function statusHtml(status) {
        if (status === 'Lunas') return '<span style="color:#15803d;font-weight:700;">Lunas</span>';
        if (status === 'Menunggu') return '<span style="color:#b45309;font-weight:700;">Menunggu</span>';
        if (status === 'Dibatalkan') return '<span style="color:#dc2626;font-weight:700;">Dibatalkan</span>';
        return '<span>' + String(status || '-') + '</span>';
    }

    function applyUpdates(items) {
        let changed = false;
        items.forEach(item => {
            const row = wrap.querySelector('[data-booking-row="' + item.id + '"]');
            if (!row) return;
            const prevStatus = row.dataset.bookingStatus || '';
            const prevPay = row.dataset.paymentStatus || '';
            if (prevStatus !== String(item.status || '')) {
                row.dataset.bookingStatus = String(item.status || '');
                const cell = row.querySelector('[data-booking-status-cell="' + item.id + '"]');
                if (cell) cell.innerHTML = statusHtml(String(item.status || ''));
                changed = true;
            }
            if (prevPay !== String(item.payment_status || '')) {
                row.dataset.paymentStatus = String(item.payment_status || '');
                changed = true; // payment actions may need refresh for buttons/receipt
            }
        });
        return changed;
    }

    async function poll() {
        if (fetching || reloadPending || document.visibilityState !== 'visible') return;
        fetching = true;
        setLive('Mengecek update...', '#f59e0b');
        try {
            const url = new URL(feedUrl, window.location.origin);
            url.searchParams.set('after_id', String(latestId));
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            const newItems = items.filter(it => !knownIds.has(Number(it.id)));
            const hasNew = Number(data.latest_id || 0) > latestId || newItems.length > 0;
            const statusChanged = applyUpdates(items);

            latestId = Math.max(latestId, Number(data.latest_id || 0));
            latestUpdated = Math.max(latestUpdated, Number(data.latest_updated_at || 0));

            if (hasNew) {
                showToast('Ada booking baru masuk! Memuat data terbaru...');
                setLive('Booking baru terdeteksi', '#16a34a');
                reloadPending = true;
                const tryReload = () => {
                    if (isUserBusy()) {
                        showToast('Ada booking baru masuk! Halaman akan diperbarui otomatis setelah Anda selesai mengisi form.');
                        setTimeout(tryReload, 3000);
                        return;
                    }
                    window.location.reload();
                };
                setTimeout(tryReload, 1200);
                return;
            }

            if (statusChanged) {
                showToast('Ada perubahan status/pembayaran booking. Memuat data terbaru...');
                setLive('Perubahan terdeteksi', '#16a34a');
                reloadPending = true;
                const tryReload = () => {
                    if (isUserBusy()) { setTimeout(tryReload, 3000); return; }
                    window.location.reload();
                };
                setTimeout(tryReload, 1200);
                return;
            }

            setLive('Live update aktif', '#22c55e');
        } catch (e) {
            console.error('Booking feed error:', e);
            setLive('Gagal cek update (akan coba lagi)', '#ef4444');
        } finally {
            fetching = false;
        }
    }

    function start() {
        if (timer) return;
        timer = window.setInterval(poll, 8000);
    }
    function stop() {
        if (!timer) return;
        window.clearInterval(timer);
        timer = null;
    }

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') { poll(); start(); }
        else { stop(); setLive('Live update dijeda (tab tidak aktif)', '#94a3b8'); }
    });

    start();
})();
</script>

@endsection