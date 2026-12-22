@extends('layouts.admin', [
    'title' => 'Profil Venue',
    'heading' => 'Profil Venue'
])

@section('content')
@include('admin.partials.venue-profile-form', [
    'context' => 'venue_admin',
    'updateAction' => route('admin.venue-profile.update'),
    'deleteAction' => route('admin.venue-profile.destroy'),
])

@if($venue)
<div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap">
    <a href="{{ route('user.venues.show', $venue) }}" target="_blank" class="btn-action-soft btn-soft-slate">
        <i class="fa-solid fa-eye"></i> Preview Halaman Venue (Publik)
    </a>
</div>
<style>
    .sb-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:end;}
    @media (max-width:900px){.sb-fields{grid-template-columns:1fr;}}
    .sb-label{display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:#1f2937;}
    .sb-input{width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font-family:inherit;font-size:14px;background:#fff;color:#0f172a;box-sizing:border-box;}
    .sb-input:focus{outline:none;border-color:#059669;box-shadow:0 0 0 3px rgba(5,150,105,.12);}
    .sb-slot-wrap{margin-top:18px;border:1px solid #e2e8f0;border-radius:14px;background:#fcfefd;padding:16px;}
    .sb-slot-head{display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap;margin-bottom:14px;}
    .sb-slot-title{margin:0;font-size:15px;font-weight:800;color:#0f172a;}
    .sb-slot-sub{margin:4px 0 0;font-size:12px;color:#64748b;}
    .sb-legends{display:flex;gap:14px;flex-wrap:wrap;align-items:center;font-size:12px;font-weight:600;color:#475569;}
    .sb-legend{display:inline-flex;align-items:center;gap:7px;}
    .sb-dot{width:10px;height:10px;border-radius:999px;display:inline-block;flex:0 0 auto;}
    .sb-dot.pick{background:#059669;}
    .sb-dot.booked{background:#e11d48;}
    .sb-dot.blocked{background:#d97706;}
    .sb-dot.avail{background:#fff;border:1px solid #cbd5e1;box-sizing:border-box;}
    .sb-dot.past{background:#94a3b8;}
    .sb-slots-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(125px,1fr));gap:10px;}
    .sb-slot-btn{min-height:74px;border-radius:10px;padding:10px 8px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;text-align:center;transition:all .15s ease;font-family:inherit;width:100%;}
    .sb-slot-time{font-size:13px;font-weight:800;line-height:1.2;}
    .sb-slot-status{font-size:11px;font-weight:700;line-height:1.2;display:inline-flex;align-items:center;gap:5px;}
    .sb-slot-btn.is-available{background:#ffffff;border:1px solid #cbd5e1;color:#0f172a;cursor:pointer;}
    .sb-slot-btn.is-available:hover{border-color:#059669;box-shadow:0 0 0 3px rgba(5,150,105,.06);}
    .sb-slot-btn.is-available .sb-slot-status{color:#059669;}
    .sb-slot-btn.is-selected{background:#059669;border:1px solid #059669;color:#ffffff;cursor:pointer;box-shadow:0 8px 18px rgba(5,150,105,.18);}
    .sb-slot-btn.is-selected .sb-slot-status,.sb-slot-btn.is-selected .sb-slot-time{color:#ffffff;}
    .sb-slot-btn.is-booked{background:#fff1f2;border:1px solid #fecdd3;color:#be123c;cursor:not-allowed;}
    .sb-slot-btn.is-blocked{background:#fffbeb;border:1px solid #fde68a;color:#b45309;cursor:not-allowed;}
    .sb-slot-btn.is-past{background:#f1f5f9;border:1px solid #cbd5e1;color:#94a3b8;cursor:not-allowed;}
    .sb-slot-btn:disabled{opacity:1;}
    .sb-loading,.sb-empty{grid-column:1/-1;padding:18px 10px;text-align:center;color:#64748b;font-size:13px;border-radius:10px;background:#f8fafc;border:1px dashed #dbe3ea;}
    .sb-bottom{margin-top:16px;display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;}
    .sb-summary-pill{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:12.5px;font-weight:700;line-height:1.5;}
    .sb-summary-pill.is-empty{background:#f8fafc;border-color:#e2e8f0;color:#64748b;}
    .sb-submit{padding:10px 18px;font-size:13px;}
    .sb-submit:disabled{opacity:.5;cursor:not-allowed;}
    .sb-error{display:none;margin-top:12px;padding:10px 12px;border-radius:10px;background:#fff1f2;border:1px solid #fecdd3;color:#be123c;font-size:12px;font-weight:600;}
</style>
<div style="margin-top:24px;background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:24px;box-shadow:0 8px 24px rgba(15,23,42,.04)">
    <div style="display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:18px">
        <div>
            <h3 style="margin:0 0 6px;font-size:20px;color:#123d2c">Blokir Jadwal</h3>
            <p style="margin:0;color:#6b7280;font-size:14px">Tutup slot tertentu agar tidak bisa dipesan user. Booking aktif/pending tidak boleh diblokir.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.schedule-blocks.store') }}" id="scheduleBlockForm"
          data-slots-url="{{ route('admin.schedule-blocks.slots') }}">
        @csrf
        <input type="hidden" name="venue_id" value="{{ $venue->id }}">
        <input type="hidden" name="start_time" id="sbStartTime" value="{{ old('start_time') }}">
        <input type="hidden" name="end_time" id="sbEndTime" value="{{ old('end_time') }}">

        @if($errors->any())
            <div style="margin-bottom:14px;padding:10px 12px;border-radius:10px;background:#fff1f2;border:1px solid #fecdd3;color:#be123c;font-size:12.5px;font-weight:600">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="sb-fields">
            <div>
                <label for="sbLapangan" class="sb-label">Lapangan (opsional)</label>
                <select name="lapangan_id" id="sbLapangan" class="sb-input">
                    <option value="">Semua lapangan venue</option>
                    @foreach(($courts ?? collect()) as $court)
                        <option value="{{ $court->id }}" @selected((string) old('lapangan_id') === (string) $court->id)>{{ $court->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sbDate" class="sb-label">Tanggal</label>
                <input type="date" name="block_date" id="sbDate" class="sb-input" min="{{ now('Asia/Jakarta')->toDateString() }}" value="{{ old('block_date', now('Asia/Jakarta')->toDateString()) }}" required>
            </div>
            <div>
                <label for="sbReason" class="sb-label">Alasan</label>
                <input type="text" name="reason" id="sbReason" maxlength="255" value="{{ old('reason') }}" placeholder="Contoh: Maintenance lapangan / acara internal" class="sb-input">
            </div>
        </div>

        <div class="sb-slot-wrap">
            <div class="sb-slot-head">
                <div>
                    <h4 class="sb-slot-title" id="sbSlotTitle">Ketersediaan Slot Jam</h4>
                    <p class="sb-slot-sub">Pilih satu atau beberapa slot berurutan yang ingin diblokir.</p>
                </div>
                <div class="sb-legends" aria-label="Legenda status slot">
                    <span class="sb-legend"><span class="sb-dot pick"></span>Dipilih</span>
                    <span class="sb-legend"><span class="sb-dot booked"></span>Terbooking</span>
                    <span class="sb-legend"><span class="sb-dot blocked"></span>Diblokir</span>
                    <span class="sb-legend"><span class="sb-dot avail"></span>Tersedia</span>
                    <span class="sb-legend"><span class="sb-dot past"></span>Jam Lewat</span>
                </div>
            </div>

            <div class="sb-slots-grid" id="sbSlotsGrid">
                <div class="sb-loading">Memuat slot...</div>
            </div>

            <div class="sb-error" id="sbSlotError"></div>

            <div class="sb-bottom">
                <div class="sb-summary-pill is-empty" id="sbSummaryPill">Pilih slot jam yang ingin diblokir</div>
                <button type="submit" id="sbSubmitBtn" class="btn-action-soft btn-soft-amber sb-submit" disabled>
                    <i class="fa-solid fa-ban"></i> Blokir Jadwal
                </button>
            </div>
        </div>
    </form>

    <div style="margin-top:20px;overflow:auto">
        <table style="width:100%;border-collapse:collapse;font-size:14px">
            <thead>
                <tr style="text-align:left;border-bottom:1px solid #e5e7eb;color:#6b7280">
                    <th style="padding:10px 8px">Tanggal</th>
                    <th style="padding:10px 8px">Jam</th>
                    <th style="padding:10px 8px">Lapangan</th>
                    <th style="padding:10px 8px">Alasan</th>
                    <th style="padding:10px 8px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($scheduleBlocks ?? collect()) as $block)
                    <tr style="border-bottom:1px solid #f3f4f6">
                        <td style="padding:10px 8px">{{ optional($block->block_date)->format('d M Y') }}</td>
                        <td style="padding:10px 8px">{{ substr((string)$block->start_time,0,5) }} - {{ substr((string)$block->end_time,0,5) }}</td>
                        <td style="padding:10px 8px">{{ $block->lapangan?->nama ?? 'Semua lapangan' }}</td>
                        <td style="padding:10px 8px">{{ $block->reason ?: '-' }}</td>
                        <td style="padding:10px 8px">
                            <form method="POST" action="{{ route('admin.schedule-blocks.destroy', $block) }}" data-confirm="Hapus blokir jadwal ini? Slot akan kembali tersedia untuk dibooking." data-confirm-title="Hapus Blokir Jadwal" data-confirm-variant="danger" data-confirm-button="Ya, Hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-action-soft btn-soft-rose" style="padding:6px 12px;font-size:12px;"><i class="fa-solid fa-trash"></i> Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding:16px 8px;color:#6b7280">Belum ada jadwal yang diblokir.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('scheduleBlockForm');
    if (!form) return;

    var slotsUrl = form.getAttribute('data-slots-url');
    var venueId = @json((string) $venue->id);
    var lapanganEl = document.getElementById('sbLapangan');
    var dateEl = document.getElementById('sbDate');
    var grid = document.getElementById('sbSlotsGrid');
    var titleEl = document.getElementById('sbSlotTitle');
    var startInput = document.getElementById('sbStartTime');
    var endInput = document.getElementById('sbEndTime');
    var summary = document.getElementById('sbSummaryPill');
    var submitBtn = document.getElementById('sbSubmitBtn');
    var errorBox = document.getElementById('sbSlotError');

    var slots = [];
    var selectedStarts = [];
    var loading = false;
    var requestSeq = 0;
    var initialSelectionApplied = false;
    var pendingInitialRange = (startInput.value && endInput.value)
        ? { start: startInput.value, end: endInput.value }
        : null;

    function toMinutes(value) {
        var parts = String(value || '').split(':');
        if (parts.length < 2) return 0;
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function fromMinutes(minutes) {
        var normalized = ((minutes % 1440) + 1440) % 1440;
        return String(Math.floor(normalized / 60)).padStart(2, '0') + ':' + String(normalized % 60).padStart(2, '0');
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

    function selectedCourtLabel() {
        if (!lapanganEl) return 'Semua lapangan';
        var option = lapanganEl.options[lapanganEl.selectedIndex];
        return option && option.value ? option.textContent.trim() : 'Semua lapangan';
    }

    function slotByStart(start) {
        return slots.find(function (s) { return s.start === start; });
    }

    function isSlotSelectable(slot) {
        return Boolean(slot) && !slot.is_past && !slot.is_booked && !slot.is_blocked;
    }

    function canSelectRange(starts) {
        var sorted = starts.slice().sort();
        for (var i = 0; i < sorted.length; i++) {
            var slot = slotByStart(sorted[i]);
            if (!isSlotSelectable(slot)) return false;
            if (i > 0) {
                var prev = slotByStart(sorted[i - 1]);
                if (!prev || prev.end !== sorted[i]) return false;
            }
        }
        return true;
    }

    function syncInputsFromSelection() {
        if (!selectedStarts.length) {
            startInput.value = '';
            endInput.value = '';
            return;
        }
        var sorted = selectedStarts.slice().sort();
        var start = sorted[0];
        var lastSlot = slotByStart(sorted[sorted.length - 1]);
        startInput.value = start;
        endInput.value = lastSlot ? lastSlot.end : fromMinutes(toMinutes(start) + sorted.length * 60);
    }

    function refreshState() {
        var count = selectedStarts.length;
        var ready = !loading && count > 0 && Boolean(dateEl.value);
        submitBtn.disabled = !ready;

        if (!count) {
            summary.className = 'sb-summary-pill is-empty';
            summary.textContent = 'Pilih slot jam yang ingin diblokir';
            return;
        }

        var sorted = selectedStarts.slice().sort();
        var start = sorted[0];
        var lastSlot = slotByStart(sorted[sorted.length - 1]);
        var end = lastSlot ? lastSlot.end : startInput.value;
        summary.className = 'sb-summary-pill';
        summary.textContent = 'Dipilih: ' + start + ' - ' + end + ' (' + count + ' jam) • ' + selectedCourtLabel();
    }

    function renderSlots() {
        titleEl.textContent = 'Ketersediaan Slot Jam (' + formatDateLabel(dateEl.value) + ')';
        grid.innerHTML = '';

        if (loading) {
            grid.innerHTML = '<div class="sb-loading">Memuat slot...</div>';
            return;
        }

        if (!slots.length) {
            grid.innerHTML = '<div class="sb-empty">Tidak ada slot untuk tanggal ini. Silakan pilih tanggal lain.</div>';
            return;
        }

        slots.forEach(function (slot) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sb-slot-btn';
            btn.dataset.start = slot.start;
            btn.dataset.end = slot.end;

            var time = document.createElement('div');
            time.className = 'sb-slot-time';
            time.textContent = slot.start + ' - ' + slot.end;

            var status = document.createElement('div');
            status.className = 'sb-slot-status';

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
                var slot = slotByStart(start);
                var maxSlot = slotByStart(max);
                var minSlot = slotByStart(min);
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

    function applyPendingInitialRange() {
        if (initialSelectionApplied || !pendingInitialRange) return;
        initialSelectionApplied = true;
        var range = pendingInitialRange;
        pendingInitialRange = null;

        var picked = slots.filter(function (slot) {
            if (!isSlotSelectable(slot)) return false;
            if (!slot.start || slot.start < range.start) return false;
            if (range.end === '00:00') return true;
            return slot.end <= range.end;
        }).map(function (slot) { return slot.start; });

        if (picked.length && canSelectRange(picked)) {
            selectedStarts = picked.slice().sort();
        }
        syncInputsFromSelection();
    }

    function fetchSlots() {
        var seq = ++requestSeq;
        var date = dateEl ? dateEl.value : '';
        if (!date) {
            slots = [];
            selectedStarts = [];
            loading = false;
            syncInputsFromSelection();
            renderSlots();
            refreshState();
            return;
        }

        loading = true;
        showError('');
        selectedStarts = [];
        slots = [];
        syncInputsFromSelection();
        renderSlots();
        refreshState();

        var params = new URLSearchParams();
        params.set('block_date', date);
        if (venueId) params.set('venue_id', venueId);
        if (lapanganEl && lapanganEl.value) params.set('lapangan_id', lapanganEl.value);

        fetch(slotsUrl + '?' + params.toString(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) {
            return res.json().then(function (json) { return { ok: res.ok, json: json }; });
        })
        .then(function (result) {
            if (seq !== requestSeq) return;
            loading = false;
            if (!result.ok) {
                throw new Error((result.json && result.json.message) || 'Gagal memuat slot jadwal.');
            }
            if (result.json.is_closed_day) {
                slots = [];
                renderSlots();
                grid.innerHTML = '<div class="sb-empty">Venue tidak beroperasi pada tanggal ini. Silakan pilih tanggal lain.</div>';
                refreshState();
                return;
            }
            slots = Array.isArray(result.json.slots) ? result.json.slots : [];
            applyPendingInitialRange();
            renderSlots();
            refreshState();
        })
        .catch(function (err) {
            if (seq !== requestSeq) return;
            loading = false;
            slots = [];
            selectedStarts = [];
            syncInputsFromSelection();
            renderSlots();
            showError((err && err.message) || 'Gagal memuat slot jadwal. Coba muat ulang halaman.');
            refreshState();
        });
    }

    if (lapanganEl) {
        lapanganEl.addEventListener('change', function () {
            initialSelectionApplied = true;
            pendingInitialRange = null;
            fetchSlots();
        });
    }

    if (dateEl) {
        dateEl.addEventListener('change', function () {
            initialSelectionApplied = true;
            pendingInitialRange = null;
            fetchSlots();
        });
    }

    form.addEventListener('submit', function (event) {
        if (!selectedStarts.length || !startInput.value || !endInput.value) {
            event.preventDefault();
            showError('Pilih minimal satu slot jam yang tersedia untuk diblokir.');
        }
    });

    if (dateEl && dateEl.value) {
        fetchSlots();
    } else {
        renderSlots();
        refreshState();
    }
})();
</script>
@endif
@endsection
