@extends('layouts.admin', ['title' => 'Manajemen Open Match', 'heading' => 'Manajemen Open Match'])

@section('content')
<div class="openmatch-admin-shell">
    <div class="surface" style="padding:18px 20px;margin-bottom:18px;border-radius:16px;background:linear-gradient(115deg,#effaf1,#ffffff);border:1px solid #d9efdf; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <strong><i class="fa-solid fa-people-group"></i> Manajemen Open Match Komunitas</strong>
            <p style="margin:7px 0 0;color:#52645a">
                Kelola pertandingan terbuka untuk mempertemukan pemain dan tim komunitas. Untuk mengadakan turnamen/event resmi venue berhadiah, gunakan menu <strong>Manajemen Event</strong>.
            </p>
        </div>
        <a href="{{ route('admin.events.create') }}" class="btn-ui btn-green" style="background:#0e623a; text-decoration:none;">
            <i class="fa-solid fa-trophy"></i> Buat Event Resmi Venue
        </a>
    </div>
    <div class="openmatch-mobile-head">
        <div>
            <h2>Manajemen Open Match</h2>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('admin.events.index') }}" class="btn-ui btn-gray" style="text-decoration:none;"><i class="fa-solid fa-trophy"></i> Event Resmi</a>
            <button type="button" class="btn-ui btn-green" onclick="document.getElementById('openMatchForm').scrollIntoView({behavior:'smooth'})"><i class="fa-solid fa-plus"></i> Buat Open Match</button>
        </div>
    </div>

    <div class="openmatch-filter-row">
        <div class="mini-search"><i class="fa-solid fa-magnifying-glass"></i><input data-local-filter type="text" placeholder="Cari match"></div>
        <select class="mini-select" data-local-filter-select="jenis"><option value="">Semua cabang</option><option>Futsal</option><option>Badminton</option><option>Basket</option><option>Voli</option></select>
        <select class="mini-select" data-local-filter-select="status"><option value="">Semua status</option><option>Mencari Pemain</option><option>Hampir Penuh</option><option>Berlangsung</option><option>Penuh</option><option>Selesai</option><option>Dibatalkan</option></select>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 4px;">
        @php
            $tabs = [
                'aktif' => 'Aktif',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
                'semua' => 'Semua',
            ];
        @endphp
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.openmatches', ['filter' => $key]) }}"
               class="btn-ui {{ ($filter ?? 'aktif') === $key ? 'btn-green' : 'btn-gray' }}"
               style="text-decoration:none;padding:8px 14px;font-size:12px;">
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>
    @if(($filter ?? 'aktif') === 'aktif')
        <p style="margin:0 0 12px;color:#64748b;font-size:12px;">Menampilkan open match aktif. Match selesai/dibatalkan disembunyikan agar daftar tetap rapi, tetapi masih bisa dibuka lewat tab Arsip.</p>
    @endif

    <form method="GET" action="{{ route('admin.openmatches') }}" class="surface compact-form" style="margin-bottom:12px;padding:14px">
        <input type="hidden" name="filter" value="{{ $filter ?? 'aktif' }}">
        <div class="grid-4" style="align-items:end">
            <div class="form-group" style="margin:0">
                <label>Filter Venue</label>
                <select class="select-ui" name="venue_id" onchange="this.form.submit()">
                    <option value="">Semua venue yang dikelola</option>
                    @foreach(($venues ?? collect()) as $venue)
                        <option value="{{ $venue->id }}" {{ (int) ($venueFilter ?? 0) === (int) $venue->id ? 'selected' : '' }}>{{ $venue->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label>Filter Lapangan</label>
                <select class="select-ui" name="lapangan_id" onchange="this.form.submit()">
                    <option value="">Semua lapangan</option>
                    @foreach(($courts ?? collect()) as $court)
                        @if(empty($venueFilter) || (int) $court->venue_id === (int) $venueFilter)
                            <option value="{{ $court->id }}" {{ (int) ($courtFilter ?? 0) === (int) $court->id ? 'selected' : '' }}>{{ $court->nama }}{{ $court->venue ? ' - ' . $court->venue->name : '' }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label>&nbsp;</label>
                <a href="{{ route('admin.openmatches', ['filter' => $filter ?? 'aktif']) }}" class="btn-ui btn-gray" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none">Reset Filter</a>
            </div>
        </div>
        <small style="color:#64748b;display:block;margin-top:8px">Filter ini membantu memilih booking sesuai venue/lapangan yang Anda kelola.</small>
    </form>

    <form id="openMatchForm" class="surface compact-form openmatch-form-mobile" action="{{ route('admin.openmatches.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <h3>Buat Open Match Komunitas</h3>
        <div class="openmatch-form-section">Detail Pertandingan</div>
        <div class="grid-4">
            <div class="form-group"><label>Judul Match</label><input class="input-ui" name="title" placeholder="Contoh: Cari lawan futsal" required></div>
            <div class="form-group"><label>Cabang Olahraga</label><select class="select-ui" name="jenis" required><option>Futsal</option><option>Badminton</option><option>Basket</option><option>Voli</option></select></div>
            <div class="form-group"><label>Jenis Pendaftaran</label><select class="select-ui" name="registration_type" required><option value="Individu">Individu (1 orang = 1 slot)</option><option value="Kelompok">Kelompok (1 kelompok = 1 slot)</option></select></div>
            <div class="form-group"><label>Status</label><select class="select-ui" name="status" required><option value="Open">Mencari Pemain</option><option value="Penuh">Penuh</option><option value="Selesai">Selesai</option><option value="Dibatalkan">Dibatalkan</option></select></div>
        </div>
        <div class="grid-4">
            <div class="form-group"><label>Tanggal</label><input class="input-ui" type="date" name="tanggal" value="{{ now()->format('Y-m-d') }}" required></div>
            <div class="form-group"><label>Jam Mulai</label><input class="input-ui" type="time" name="start_time" value="19:00"></div>
            <div class="form-group"><label>Jam Selesai</label><input class="input-ui" type="time" name="end_time" value="20:00"></div>
            <div class="form-group"><label>Kapasitas Slot</label><input class="input-ui" type="number" name="jumlah_pemain" value="5" min="1" max="99" required></div>
        </div>
        <div class="grid-4">
            <div class="form-group"><label>Slot Terisi</label><input class="input-ui" type="number" name="jumlah_bergabung" value="0" min="0" max="99"></div>
            <div class="form-group"><label>Biaya / Slot</label><input class="input-ui" type="number" name="biaya_per_pemain" min="0" max="10000000" placeholder="0 = gratis"></div>
            <div class="form-group"><label>Level</label><select class="select-ui" name="level"><option value="">Umum</option><option>Santai</option><option>Pemula</option><option>Menengah</option><option>Mahir</option><option>Kompetitif</option></select></div>
            <div class="form-group" style="grid-column:span 2;">
                <label>Booking Lapangan Terkait (Opsional)</label>
                <select class="select-ui" name="booking_id" id="openMatchBookingId">
                    <option value="">Tanpa booking terkait</option>
                    @foreach($bookings as $booking)
                        @php
                            $slotLabel = $booking->slots && $booking->slots->count()
                                ? $booking->slots->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->implode(', ')
                                : substr((string)$booking->start_time,0,5).'-'.substr((string)$booking->end_time,0,5);
                        @endphp
                        <option value="{{ $booking->id }}"
                            data-tanggal="{{ $booking->booking_date?->format('Y-m-d') }}"
                            data-start="{{ substr((string)$booking->start_time,0,5) }}"
                            data-end="{{ substr((string)$booking->end_time,0,5) }}"
                            data-lapangan="{{ $booking->lapangan?->nama }}"
                            data-host="{{ $booking->user?->name }}"
                            data-venue="{{ $booking->lapangan?->venue?->name }}">
                            #{{ $booking->id }} - {{ $booking->lapangan?->venue?->name ? $booking->lapangan?->venue?->name . ' / ' : '' }}{{ $booking->lapangan?->nama }} - {{ $booking->user?->name }} - {{ optional($booking->booking_date)->format('d M Y') }} ({{ $slotLabel }})
                        </option>
                    @endforeach
                </select>
                <small style="color:#64748b;display:block;margin-top:6px;line-height:1.6">Pilih booking (direkomendasikan) agar host/lokasi otomatis. Jika tanpa booking, isi Lapangan di bawah.</small>
                <div id="openMatchBookingInfo" style="margin-top:8px;font-size:12px;color:#166534;display:none"></div>
            </div>
            <div class="form-group" style="grid-column:span 2;">
                <label>Lapangan (jika tanpa booking)</label>
                <select class="select-ui" name="lapangan_id" id="openMatchLapanganId">
                    <option value="">— Pilih lapangan —</option>
                    @foreach(($courts ?? collect()) as $court)
                        <option value="{{ $court->id }}" {{ (int) old('lapangan_id') === (int) $court->id ? 'selected' : '' }}>{{ $court->venue?->name ? $court->venue->name . ' / ' : '' }}{{ $court->nama }}</option>
                    @endforeach
                </select>
                <small style="color:#64748b;display:block;margin-top:6px;line-height:1.6">Wajib dipilih jika tidak menggunakan booking terkait.</small>
            </div>
        </div>
        <div class="form-group">
            <label>Foto Card Open Match</label>
            <div style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap">
                <div id="adminOmPreview" style="width:140px;height:96px;border-radius:12px;border:1px dashed #cfe0d6;background:#f7fbf9;display:grid;place-items:center;overflow:hidden;color:#7a8a82;font-size:12px;text-align:center;padding:8px">Preview foto</div>
                <div style="flex:1;min-width:220px">
                    <select class="select-ui" name="cover_image_source" id="adminOmCoverSource" style="margin-bottom:8px">
                        <option value="default">Gunakan foto lapangan (default)</option>
                        <option value="upload">Upload foto sendiri</option>
                    </select>
                    <input class="input-ui" type="file" name="cover_image" id="adminOmCoverInput" accept="image/jpeg,image/png,image/webp">
                    <small style="color:#64748b;display:block;margin-top:6px;line-height:1.6">JPG/JPEG/PNG/WebP, maks 3MB. Jika tidak upload, sistem pakai foto lapangan/venue.</small>
                </div>
            </div>
        </div>
        <div class="grid-4">
            <div class="form-group" style="grid-column:span 2"><label>WhatsApp Host (opsional)</label><input class="input-ui" name="contact_phone" value="{{ old('contact_phone') }}" placeholder="Contoh: 628123456789"></div>
        </div>
        <div class="form-group"><label>Deskripsi Tambahan</label><textarea class="textarea-ui" name="deskripsi" placeholder="Ketikkan detail lawan, level, aturan main, atau kebutuhan tambahan."></textarea></div>
        <div style="display:flex; justify-content:flex-end;"><button class="btn-ui btn-green"><i class="fa-solid fa-paper-plane"></i> Publikasikan Open Match</button></div>
    </form>

    <div class="openmatch-grid mobile-inspired mt-16">
        @forelse($matches as $match)
            @php
                $percent = $match->jumlah_pemain > 0 ? min(100, round(($match->jumlah_bergabung / $match->jumlah_pemain) * 100)) : 0;
                $statusClass = $match->status_tone;
                $statusLabels = ['Open' => 'Mencari Pemain', 'Penuh' => 'Penuh', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan'];
            @endphp
            <div class="openmatch-card mobile-match-card" data-search-item data-jenis="{{ $match->jenis }}" data-status="{{ $match->display_status }}">
                @if($match->cover_image_url)
                    <div style="width:100%;aspect-ratio:16/9;border-radius:12px;overflow:hidden;margin-bottom:12px;border:1px solid #e5ece8;background:#f3f7f5">
                        <img src="{{ $match->cover_image_url }}" alt="{{ $match->title }}" style="width:100%;height:100%;object-fit:cover;display:block">
                    </div>
                @else
                    <div class="match-avatar"><i class="fa-solid fa-people-group"></i></div>
                @endif
                <div class="openmatch-card-head">
                    <div>
                        <h3>{{ $match->title }}</h3>
                        <span class="openmatch-sport">{{ $match->jenis }} · {{ $match->registration_type_label }}</span>
                    </div>
                    <span class="openmatch-status status-{{ $statusClass }}">{{ $match->display_status }}</span>
                </div>
                <div class="openmatch-meta mobile-meta">
                    <span><i class="fa-regular fa-calendar"></i> {{ optional($match->tanggal)->format('d/m/Y') }}</span>
                    <span><i class="fa-regular fa-clock"></i> {{ $match->start_time ?? '-' }} - {{ $match->end_time ?? '-' }}</span>
                    <span><i class="fa-solid fa-location-dot"></i> {{ $match->resolved_lapangan?->nama ?? 'Belum terkait lapangan' }}{{ $match->venue?->name ? ' — ' . $match->venue->name : '' }}</span>
                </div>
                <div class="openmatch-progress">
                    <div class="openmatch-progress-text"><strong>{{ $match->jumlah_bergabung }}/{{ $match->jumlah_pemain }}</strong><span>slot {{ $match->capacity_label }}</span></div>
                    <div class="progress-track"><span style="width: {{ $percent }}%"></span></div>
                </div>
                @if($match->participants->isNotEmpty())
                    <div class="openmatch-desc"><strong>Peserta:</strong>
                        {{ $match->participants->map(fn($p) => ($p->pivot?->role === 'Host' ? 'Host: ' : 'Lawan: ') . $p->name . ($p->pivot?->team_name ? ' ('.$p->pivot->team_name.')' : ''))->implode(' · ') }}
                    </div>
                @endif
                @if($match->deskripsi)<div class="openmatch-desc">{{ $match->deskripsi }}</div>@endif
                <details class="openmatch-edit"><summary>Edit</summary>
                    <form action="{{ route('admin.openmatches.update', $match) }}" method="POST" class="openmatch-inline-form" enctype="multipart/form-data">@csrf @method('PUT')
                        <div class="grid-4">
                            <div class="form-group"><label>Judul</label><input class="input-ui" name="title" value="{{ $match->title }}" required></div>
                            <div class="form-group"><label>Jenis</label><select class="select-ui" name="jenis">@foreach(['Futsal','Badminton','Basket','Voli'] as $jenis)<option value="{{ $jenis }}" {{ $match->jenis === $jenis ? 'selected' : '' }}>{{ $jenis }}</option>@endforeach</select></div>
                            <div class="form-group"><label>Jenis Pendaftaran</label><select class="select-ui" name="registration_type">@foreach(['Individu','Kelompok'] as $rt)<option value="{{ $rt }}" {{ $match->registration_type === $rt ? 'selected' : '' }}>{{ $rt }}</option>@endforeach</select></div>
                            <div class="form-group"><label>Status</label><select class="select-ui" name="status">@foreach($statusLabels as $value => $label)<option value="{{ $value }}" {{ $match->status === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
                        </div>
                        <div class="grid-4">
                            <div class="form-group"><label>Tanggal</label><input class="input-ui" type="date" name="tanggal" value="{{ optional($match->tanggal)->format('Y-m-d') }}" required></div>
                            <div class="form-group"><label>Mulai</label><input class="input-ui" type="time" name="start_time" value="{{ $match->start_time }}"></div>
                            <div class="form-group"><label>Selesai</label><input class="input-ui" type="time" name="end_time" value="{{ $match->end_time }}"></div>
                            <div class="form-group"><label>Kapasitas Slot</label><input class="input-ui" type="number" name="jumlah_pemain" min="1" max="99" value="{{ $match->jumlah_pemain }}" required></div>
                        </div>
                        <div class="grid-4">
                            <div class="form-group"><label>Slot Terisi</label><input class="input-ui" type="number" name="jumlah_bergabung" min="0" max="99" value="{{ $match->jumlah_bergabung }}"></div>
                            <div class="form-group"><label>Biaya/Slot</label><input class="input-ui" type="number" name="biaya_per_pemain" min="0" max="10000000" value="{{ $match->biaya_per_pemain }}"></div>
                            <div class="form-group"><label>Level</label><input class="input-ui" name="level" maxlength="50" value="{{ $match->level }}"></div>
                            <div class="form-group" style="grid-column:span 2;"><label>Booking Lapangan Terkait (Opsional)</label><select class="select-ui" name="booking_id"><option value="">Tanpa booking terkait</option>@foreach($bookings as $booking)@php $slotLabel = $booking->slots && $booking->slots->count() ? $booking->slots->pluck('start_time')->map(fn($t)=>substr((string)$t,0,5))->implode(', ') : substr((string)$booking->start_time,0,5).'-'.substr((string)$booking->end_time,0,5); @endphp<option value="{{ $booking->id }}" {{ $match->booking_id == $booking->id ? 'selected' : '' }}>#{{ $booking->id }} - {{ $booking->lapangan?->venue?->name ? $booking->lapangan?->venue?->name . ' / ' : '' }}{{ $booking->lapangan?->nama }} - {{ $booking->user?->name }} - {{ optional($booking->booking_date)->format('d M Y') }} ({{ $slotLabel }})</option>@endforeach</select><small style="color:#64748b;display:block;margin-top:4px">Host otomatis dari pemilik booking jika dipilih.</small></div>
                            <div class="form-group" style="grid-column:span 2;"><label>Lapangan (jika tanpa booking)</label><select class="select-ui" name="lapangan_id"><option value="">— Pilih lapangan —</option>@foreach(($courts ?? collect()) as $court)<option value="{{ $court->id }}" {{ (int) ($match->lapangan_id ?? $match->booking?->lapangan_id) === (int) $court->id ? 'selected' : '' }}>{{ $court->venue?->name ? $court->venue->name . ' / ' : '' }}{{ $court->nama }}</option>@endforeach</select></div>
                        </div>
                        <div class="form-group" style="grid-column:span 2;">
                            <label>Foto Card</label>
                            @if($match->cover_image_url)
                                <div style="margin-bottom:8px"><img src="{{ $match->cover_image_url }}" alt="Cover" style="width:140px;height:90px;object-fit:cover;border-radius:10px;border:1px solid #dbe7e1"></div>
                            @endif
                            <select class="select-ui" name="cover_image_source" style="margin-bottom:8px">
                                <option value="keep">Pertahankan foto saat ini</option>
                                <option value="default">Gunakan foto lapangan (default)</option>
                                <option value="upload">Upload foto baru</option>
                            </select>
                            <input class="input-ui" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp">
                            <small style="color:#64748b;display:block;margin-top:6px">JPG/JPEG/PNG/WebP, maks 3MB.</small>
                        </div>
                        <div class="form-group" style="grid-column:span 2"><label>WhatsApp Host</label><input class="input-ui" name="contact_phone" value="{{ $match->contact_phone }}" placeholder="628..."></div>
                        <div class="form-group" style="grid-column:1/-1"><label>Deskripsi</label><textarea class="textarea-ui" name="deskripsi">{{ $match->deskripsi }}</textarea></div>
                        <div class="btn-row wrap"><button class="btn-ui btn-green" type="submit">Simpan</button></div>
                    </form>
                </details>
                <div class="btn-row wrap openmatch-actions">
                    <a href="{{ route('user.openmatches.chat', $match) }}" class="btn-ui btn-green" target="_blank" style="text-decoration:none;"><i class="fa-solid fa-comments"></i> Obrolan</a>
                    <form method="POST" action="{{ route('admin.openmatches.toggle', $match) }}">@csrf<button class="btn-ui btn-gray" type="submit">Ubah Status</button></form>
                    <form method="POST" action="{{ route('admin.openmatches.delete', $match) }}" onsubmit="return confirm('Hapus open match ini?')">@csrf @method('DELETE')<button class="btn-ui btn-red" type="submit">Hapus</button></form>
                </div>
            </div>
        @empty
            <div class="center-box">Belum ada data open match.</div>
        @endforelse
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('openMatchBookingId');
    const info = document.getElementById('openMatchBookingInfo');
    if (!select) return;
    const form = select.closest('form');
    const tanggal = form?.querySelector('input[name="tanggal"]');
    const start = form?.querySelector('input[name="start_time"]');
    const end = form?.querySelector('input[name="end_time"]');
    function sync() {
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) {
            if (info) { info.style.display = 'none'; info.textContent = ''; }
            [tanggal,start,end].forEach(el => { if (el) el.readOnly = false; });
            return;
        }
        if (tanggal && opt.dataset.tanggal) tanggal.value = opt.dataset.tanggal;
        if (start && opt.dataset.start) start.value = opt.dataset.start;
        if (end && opt.dataset.end) end.value = opt.dataset.end;
        [tanggal,start,end].forEach(el => { if (el) el.readOnly = true; });
        if (info) {
            info.style.display = 'block';
            info.innerHTML = '<i class="fa-solid fa-link"></i> Terhubung ke booking: <strong>' + (opt.dataset.lapangan || '-') + '</strong> · Host: <strong>' + (opt.dataset.host || '-') + '</strong>. Tanggal/jam mengikuti booking.';
        }
    }
    select.addEventListener('change', sync);
    sync();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('adminOmCoverInput');
    const preview = document.getElementById('adminOmPreview');
    if (input && preview) {
        input.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview" style="width:100%;height:100%;object-fit:cover">';
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endsection
