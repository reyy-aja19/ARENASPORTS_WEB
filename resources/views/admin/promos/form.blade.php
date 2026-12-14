@extends('layouts.admin', ['title' => $title ?? 'Promo', 'heading' => $title ?? 'Promo'])
@section('head')
<style>
.promo-form-page{max-width:1050px;margin:0 auto;display:grid;gap:16px}.promo-form-hero{padding:20px 23px;border-radius:17px;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff}.promo-form-hero h2{margin:0 0 5px;font-size:20px}.promo-form-hero p{margin:0;color:#d1fae5;font-size:13px}.promo-form-card{background:#fff;border:1px solid #e5eee9;border-radius:17px;padding:20px;display:grid;gap:16px}.promo-form-card h3{margin:0;font-size:15px;color:#173e2d;display:flex;align-items:center;gap:8px}.promo-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.promo-form-grid.cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}.promo-form-grid.cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}.promo-form-card .form-group{min-width:0}.promo-form-card .form-group label{display:block;margin-bottom:7px;font-size:12px;font-weight:700;color:#385548}.promo-form-card .input-ui,.promo-form-card .select-ui,.promo-form-card .textarea-ui{width:100%;max-width:100%;box-sizing:border-box}.promo-form-card .textarea-ui{min-height:90px}.promo-form-card .muted{display:block;margin-top:5px;font-size:11px;color:#829087;line-height:1.5}.promo-check-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}.promo-check{display:flex;align-items:center;gap:7px;padding:8px 10px;border:1px solid #dcebe2;border-radius:9px;font-size:12px;color:#2c5a44;background:#fbfdfc;cursor:pointer}.promo-check input{accent-color:#07834f}.promo-court-list{max-height:190px;overflow:auto;border:1px solid #e2ede7;border-radius:11px;padding:8px;display:grid;gap:5px;background:#fbfdfc}.promo-court-list label{display:flex;align-items:center;gap:8px;font-size:12px;padding:6px 8px;border-radius:7px;cursor:pointer}.promo-court-list label:hover{background:#eff8f3}.promo-court-list small{color:#829087}.promo-form-actions{display:flex;gap:9px;flex-wrap:wrap;justify-content:flex-end;padding-top:4px}.promo-submit{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:10px;font-size:13px;font-weight:800;border:1px solid #cfdfd6;background:#fff;color:#2c5a44;cursor:pointer}.promo-submit.primary{background:#07834f;border-color:#07834f;color:#fff}.promo-submit:hover{filter:brightness(.97)}.promo-alert{padding:12px 15px;border-radius:11px;background:#fff8e6;border:1px solid #f4dfae;color:#7a5a12;font-size:12px;line-height:1.6}
@media(max-width:900px){.promo-form-grid.cols-4{grid-template-columns:repeat(2,minmax(0,1fr))}.promo-form-grid.cols-3{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:620px){.promo-form-grid,.promo-form-grid.cols-3,.promo-form-grid.cols-4,.promo-check-grid{grid-template-columns:1fr}.promo-form-card{padding:14px}}
</style>
@endsection
@section('content')
@php
    $selectedVenue = old('venue_id', $promo->venue_id);
    $selectedDays = old('days', $promo->days ?? []);
    $selectedSports = old('sports', $promo->sports ?? []);
    $selectedCourts = collect(old('lapangan_ids', $promo->lapangans->pluck('id')->all()))->map(fn ($id) => (int) $id)->all();
    $selectedVenueIds = collect(old('venue_ids', $promo->venues->pluck('id')->all()))->map(fn ($id) => (int) $id)->all();
    $isGlobal = old('is_global', $promo->is_global ?? false);
@endphp
<div class="promo-form-page">
    <section class="promo-form-hero">
        <h2><i class="fa-solid fa-tags"></i> {{ $title ?? 'Promo' }}</h2>
        <p>Promo dihitung otomatis oleh sistem saat booking. Frontend hanya menampilkan hasil perhitungan.</p>
    </section>

    @if($errors->any())
        <div class="flash flash-error">
            <strong>Periksa kembali data promo:</strong>
            <ul style="margin:8px 0 0 18px;">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form class="promo-form-card" method="POST" action="{{ $action }}" enctype="multipart/form-data">
        @csrf
        @if(($method ?? 'POST') !== 'POST')
            @method($method)
        @endif

        <div class="promo-alert" style="background:#f3fbf7;border-color:#cfe8d9;color:#2f5f46;">
            <i class="fa-solid fa-asterisk" style="font-size:10px;"></i>
            <strong>Wajib diisi:</strong> Nama Promo, Tipe Promo, Nilai, dan Venue (atau venue peserta untuk promo global). Field lain opsional.
        </div>

        <h3><i class="fa-solid fa-circle-info" style="color:#07834f"></i> Informasi Promo</h3>
        <div class="promo-form-grid">
            <div class="form-group">
                <label>Nama Promo <span style="color:#dc2626">*</span></label>
                <input class="input-ui" type="text" name="name" value="{{ old('name', $promo->name) }}" maxlength="150" required placeholder="Contoh: Diskon Weekend Futsal">
            </div>
            <div class="form-group">
                <label>Banner Promo <span style="color:#829087;font-weight:600">(opsional)</span></label>
                <input class="input-ui" type="file" name="banner" accept="image/jpeg,image/png,image/webp">
                <span class="muted">Maksimal 5 MB. Format JPG, PNG, atau WEBP.</span>
            </div>
        </div>
        <div class="form-group">
            <label>Deskripsi</label>
            <textarea class="textarea-ui" name="description" maxlength="2000" placeholder="Jelaskan keunggulan promo ini...">{{ old('description', $promo->description) }}</textarea>
        </div>

        <h3><i class="fa-solid fa-tag" style="color:#07834f"></i> Tipe & Nilai</h3>
        <div class="promo-form-grid cols-3">
            <div class="form-group">
                <label>Tipe Promo <span style="color:#dc2626">*</span></label>
                <select class="select-ui" name="type" id="promo-type" required>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $promo->type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label id="promo-value-label">Nilai <span style="color:#dc2626">*</span></label>
                <input class="input-ui" type="number" name="value" value="{{ old('value', $promo->value) }}" min="0" step="1" required>
                <span class="muted" id="promo-value-hint">Persentase 1-100, nominal dalam rupiah, atau jumlah jam.</span>
            </div>
            <div class="form-group">
                <label>Maksimal Diskon (Rp)</label>
                <input class="input-ui" type="number" name="max_discount" value="{{ old('max_discount', $promo->max_discount) }}" min="0" step="1" placeholder="Kosongkan = tanpa batas">
            </div>
        </div>
        <div class="promo-form-grid cols-3">
            <div class="form-group">
                <label>Minimal Transaksi (Rp)</label>
                <input class="input-ui" type="number" name="min_transaction" value="{{ old('min_transaction', $promo->min_transaction) }}" min="0" step="1" placeholder="Opsional">
            </div>
            <div class="form-group">
                <label>Minimal Durasi (jam)</label>
                <input class="input-ui" type="number" name="min_hours" value="{{ old('min_hours', $promo->min_hours) }}" min="1" max="24" step="1" placeholder="Opsional">
            </div>
            <div class="form-group">
                <label>Prioritas</label>
                <input class="input-ui" type="number" name="priority" value="{{ old('priority', $promo->priority ?? 0) }}" min="0" max="1000" step="1">
            </div>
        </div>

        <h3><i class="fa-solid fa-location-dot" style="color:#07834f"></i> Venue & Lapangan</h3>
        @if(!$isSuperadmin && $venues->isEmpty())
            <div class="promo-alert" style="background:#fff2f2;border-color:#f3cccc;color:#8b1e1e;">
                <i class="fa-solid fa-triangle-exclamation"></i>
                Akun admin ini belum memiliki venue yang terhubung (<code>owner_admin_id</code>). Hubungi superadmin untuk mengaitkan venue ke akun ini.
            </div>
        @endif
        @if($isSuperadmin)
            <label class="promo-check" style="max-width:320px;">
                <input type="checkbox" name="is_global" value="1" id="promo-global" @checked($isGlobal)>
                Jadikan promo global (lintas venue)
            </label>
        @endif
        <div class="promo-form-grid" id="promo-venue-wrap">
            <div class="form-group">
                <label>Venue <span style="color:#dc2626">*</span></label>
                <select class="select-ui" name="venue_id" id="promo-venue">
                    <option value="">Pilih venue</option>
                    @foreach($venues as $venue)
                        <option value="{{ $venue->id }}" @selected((int) $selectedVenue === (int) $venue->id)>{{ $venue->name }}</option>
                    @endforeach
                </select>
                @if($venues->isEmpty())
                    <span class="muted" style="color:#b3261e;">Tidak ada venue tersedia untuk akun ini.</span>
                @endif
            </div>
        </div>
        @if($isSuperadmin)
            <div class="form-group" id="promo-global-venues" style="display:none;">
                <label>Venue Peserta Promo Global <span style="color:#dc2626">*</span></label>
                <div class="promo-court-list">
                    @foreach($venues as $venue)
                        <label><input type="checkbox" name="venue_ids[]" value="{{ $venue->id }}" @checked(in_array((int) $venue->id, $selectedVenueIds, true))> {{ $venue->name }}</label>
                    @endforeach
                </div>
                <span class="muted">Promo global hanya berlaku di venue yang dipilih.</span>
            </div>
        @endif
        <div class="form-group">
            <label>Lapangan (kosongkan = semua lapangan di venue)</label>
            <div class="promo-court-list">
                @foreach($courts as $court)
                    <label data-venue="{{ $court->venue_id }}">
                        <input type="checkbox" name="lapangan_ids[]" value="{{ $court->id }}" @checked(in_array((int) $court->id, $selectedCourts, true))>
                        {{ $court->nama }} <small>({{ $court->jenis }})</small>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="form-group">
            <label>Cabang Olahraga (kosongkan = semua)</label>
            <input class="input-ui" type="text" name="sports[]" value="{{ $selectedSports[0] ?? '' }}" placeholder="Contoh: Futsal">
            <span class="muted">Pisahkan dengan koma jika lebih dari satu, misal: Futsal, Badminton.</span>
        </div>

        <h3><i class="fa-solid fa-calendar-days" style="color:#07834f"></i> Jadwal & Kuota</h3>
        <div class="form-group">
            <label>Hari Berlaku (kosongkan = setiap hari)</label>
            <div class="promo-check-grid">
                @foreach($days as $day)
                    <label class="promo-check"><input type="checkbox" name="days[]" value="{{ $day }}" @checked(in_array($day, (array) $selectedDays, true))> {{ $day }}</label>
                @endforeach
            </div>
        </div>
        <div class="promo-form-grid cols-4">
            <div class="form-group"><label>Jam Mulai</label><input class="input-ui" type="time" name="start_time" value="{{ old('start_time', $promo->start_time ? substr($promo->start_time, 0, 5) : '') }}"></div>
            <div class="form-group"><label>Jam Selesai</label><input class="input-ui" type="time" name="end_time" value="{{ old('end_time', $promo->end_time ? substr($promo->end_time, 0, 5) : '') }}"></div>
            <div class="form-group"><label>Tanggal Mulai</label><input class="input-ui" type="date" name="start_date" value="{{ old('start_date', $promo->start_date?->toDateString()) }}"></div>
            <div class="form-group"><label>Tanggal Berakhir</label><input class="input-ui" type="date" name="end_date" value="{{ old('end_date', $promo->end_date?->toDateString()) }}"></div>
        </div>
        <div class="promo-form-grid cols-3">
            <div class="form-group">
                <label>Kuota Penggunaan</label>
                <input class="input-ui" type="number" name="quota" value="{{ old('quota', $promo->quota) }}" min="1" step="1" placeholder="Kosongkan = tanpa batas">
                <span class="muted">Sudah terpakai: {{ (int) $promo->used_count }} kali.</span>
            </div>
        </div>
        <div class="form-group">
            <label>Syarat & Ketentuan</label>
            <textarea class="textarea-ui" name="terms" maxlength="3000" placeholder="Tuliskan syarat dan ketentuan promo...">{{ old('terms', $promo->terms) }}</textarea>
        </div>

        <h3><i class="fa-solid fa-mobile-screen-button" style="color:#07834f"></i> Tampilan Mobile</h3>
        <div class="form-group">
            <label class="promo-check" style="max-width:420px; align-items:flex-start;">
                <input type="checkbox" name="is_popup" value="1" @checked(old('is_popup', $promo->is_popup)) style="margin-top:2px;">
                <span>
                    <strong style="display:block; color:#173e2d;">Tampilkan sebagai Pop-up di Aplikasi Mobile</strong>
                    <span class="muted" style="margin-top:3px;">Jika aktif, promo ini bisa muncul sebagai banner pop-up di aplikasi ArenaSports selama masih aktif dan dalam periode berlaku.</span>
                </span>
            </label>
        </div>

        <div class="promo-alert">
            <i class="fa-solid fa-circle-info"></i>
            Promo akan dihitung otomatis setelah harga normal. Satu booking hanya dapat menggunakan satu promo dan tidak dapat digabung dengan voucher.
        </div>

        <div class="promo-form-actions">
            <a class="promo-submit" href="{{ route('admin.promos.index') }}"><i class="fa-solid fa-xmark"></i> Batalkan</a>
            <button class="promo-submit" type="submit" name="action" value="draft"><i class="fa-solid fa-floppy-disk"></i> Simpan Draft</button>
            <button class="promo-submit primary" type="submit" name="action" value="publish"><i class="fa-solid fa-rocket"></i> Publikasikan Promo</button>
        </div>
    </form>
</div>
<script>
(function(){
    const type = document.getElementById('promo-type');
    const hint = document.getElementById('promo-value-hint');
    const label = document.getElementById('promo-value-label');
    const hints = {
        percentage: ['Persentase', 'Masukkan angka 1-100, contoh 20 untuk diskon 20%.'],
        nominal: ['Nominal (Rp)', 'Masukkan nominal potongan dalam rupiah, contoh 50000.'],
        free_hour: ['Jumlah Jam Gratis', 'Jumlah jam bonus yang ditambahkan setelah jadwal booking.'],
        special_price: ['Harga Khusus per Jam (Rp)', 'Harga per jam setelah promo, contoh 75000.'],
        package: ['Harga Paket (Rp)', 'Total harga paket untuk durasi minimal.', ],
    };
    function refresh(){
        const conf = hints[type.value] || ['Nilai', ''];
        label.textContent = conf[0];
        hint.textContent = conf[1];
    }
    type && type.addEventListener('change', refresh);
    refresh();

    const global = document.getElementById('promo-global');
    const venueWrap = document.getElementById('promo-venue-wrap');
    const globalWrap = document.getElementById('promo-global-venues');
    function toggleGlobal(){
        if(!global) return;
        const on = global.checked;
        venueWrap.style.display = on ? 'none' : '';
        if(globalWrap) globalWrap.style.display = on ? '' : 'none';
    }
    global && global.addEventListener('change', toggleGlobal);
    toggleGlobal();

    const venue = document.getElementById('promo-venue');
    const courts = document.querySelectorAll('.promo-court-list label[data-venue]');
    function filterCourts(){
        const selected = venue ? venue.value : '';
        courts.forEach(el => {
            const match = !selected || el.dataset.venue === selected;
            el.style.display = match ? '' : 'none';
            if(!match){ const cb = el.querySelector('input'); if(cb) cb.checked = false; }
        });
    }
    venue && venue.addEventListener('change', filterCourts);
    filterCourts();
})();
</script>
@endsection
