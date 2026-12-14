@extends('layouts.admin', [
    'title' => $event->exists ? 'Edit Event Olahraga' : 'Buat Event Olahraga Baru',
    'heading' => $event->exists ? 'Edit Event Olahraga' : 'Buat Event Olahraga Baru'
])

@section('content')
<div class="panel-card" style="padding:26px; max-width:900px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #edf2ee;">
        <div>
            <h3 style="margin:0; font-size:18px; color:#143e26;">
                <i class="fa-solid fa-trophy"></i> {{ $event->exists ? 'Edit Data Event' : 'Formulir Publikasi Event Olahraga' }}
            </h3>
            <p style="margin:4px 0 0; color:#718078; font-size:13px;">
                Event resmi yang dipublikasikan akan terlihat oleh seluruh pengguna di aplikasi dan menu Open Match.
            </p>
        </div>
        <a href="{{ route('admin.events.index') }}" class="btn-ui btn-gray" style="padding:8px 14px; font-size:12px;">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>

    <form method="POST" action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}" enctype="multipart/form-data">
        @csrf
        @if($event->exists)
            @method('PUT')
        @endif

        <style>
            .ef-section{border:1px solid #e3ece6;border-radius:14px;padding:18px;margin-bottom:16px;background:#fbfdfc}
            .ef-section h4{margin:0 0 4px;font-size:14px;color:#143e26;display:flex;align-items:center;gap:8px}
            .ef-section h4 i{color:#168653}
            .ef-section p{margin:0 0 14px;color:#718078;font-size:12px}
            .ef-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
            .ef-grid .full{grid-column:1/-1}
            .ef-label{font-weight:700;color:#274333;margin-bottom:6px;display:block;font-size:13px}
            .ef-help{color:#718078;margin-top:5px;display:block;font-size:11px;line-height:1.5}
            @media(max-width:720px){.ef-grid{grid-template-columns:1fr}}
        </style>

        <div class="ef-section">
            <h4><i class="fa-solid fa-circle-info"></i> Informasi Dasar</h4>
            <p>Identitas utama event yang akan dilihat peserta.</p>
            <div class="ef-grid">
                <div class="form-group full">
                    <label class="ef-label">Nama Event / Turnamen <span style="color:#dc2626;">*</span></label>
                    <input class="input-ui" name="title" required maxlength="255" value="{{ old('title', $event->title) }}" placeholder="Contoh: ArenaSports Futsal Championship 2026">
                </div>
                <div class="form-group">
                    <label class="ef-label">Cabang Olahraga <span style="color:#dc2626;">*</span></label>
                    <select class="select-ui" name="jenis" required>
                        @foreach(['Futsal', 'Badminton', 'Basket', 'Voli', 'Tenis', 'Sepak Bola', 'Lainnya'] as $cbg)
                            <option value="{{ $cbg }}" @selected(old('jenis', $event->jenis) === $cbg)>{{ $cbg }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="ef-label">Jenis Pendaftaran <span style="color:#dc2626;">*</span></label>
                    <select class="select-ui" name="registration_type" id="registrationType" required>
                        <option value="Tim" @selected(old('registration_type', $event->registration_type) === 'Tim')>Tim / Kelompok</option>
                        <option value="Individu" @selected(old('registration_type', $event->registration_type) === 'Individu')>Individu</option>
                    </select>
                    <small class="ef-help">Menentukan apakah kuota dihitung per tim atau per peserta individu.</small>
                </div>
                <div class="form-group">
                    <label class="ef-label">Status Event <span style="color:#dc2626;">*</span></label>
                    <select class="select-ui" name="status" required>
                        <option value="Publikasi" @selected(old('status', $event->status) === 'Publikasi')>Publikasi (Dibuka untuk pendaftaran)</option>
                        <option value="Draft" @selected(old('status', $event->status) === 'Draft')>Draft (Segera Dibuka)</option>
                        <option value="Dibatalkan" @selected(old('status', $event->status) === 'Dibatalkan')>Dibatalkan</option>
                    </select>
                </div>
                <div class="form-group full">
                    <label class="ef-label" style="display:flex; align-items:flex-start; gap:10px; cursor:pointer;">
                        <input type="checkbox" name="is_popup" value="1" @checked(old('is_popup', $event->is_popup)) style="margin-top:3px; width:16px; height:16px; accent-color:#168653;">
                        <span>
                            <span style="display:block; font-weight:700; color:#143e26;">Tampilkan sebagai Pop-up di Aplikasi Mobile</span>
                            <small class="ef-help" style="margin-top:4px;">Jika aktif, event ini bisa muncul sebagai banner pop-up di aplikasi ArenaSports selama status publikasi aktif dan masih dalam periode berlaku.</small>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <div class="ef-section">
            <h4><i class="fa-regular fa-calendar"></i> Jadwal & Lokasi</h4>
            <p>Pastikan jadwal dan lokasi jelas agar peserta mudah datang.</p>
            <div class="ef-grid">
                <div class="form-group">
                    <label class="ef-label">Tanggal Pelaksanaan <span style="color:#dc2626;">*</span></label>
                    <input class="input-ui" type="date" name="tanggal" required min="{{ now()->toDateString() }}" value="{{ old('tanggal', $event->tanggal?->format('Y-m-d') ?: now()->toDateString()) }}">
                </div>
                <div class="form-group">
                    <label class="ef-label">Batas Pendaftaran</label>
                    <input class="input-ui" type="date" name="registration_deadline" min="{{ now()->toDateString() }}" value="{{ old('registration_deadline', $event->registration_deadline?->format('Y-m-d')) }}">
                    <small class="ef-help">Kosongkan jika pendaftaran dibuka sampai hari acara.</small>
                </div>
                <div class="form-group">
                    <label class="ef-label">Jam Mulai (Opsional)</label>
                    <input class="input-ui" type="time" name="start_time" value="{{ old('start_time', $event->start_time ? substr($event->start_time, 0, 5) : '08:00') }}">
                </div>
                <div class="form-group">
                    <label class="ef-label">Jam Selesai (Opsional)</label>
                    <input class="input-ui" type="time" name="end_time" value="{{ old('end_time', $event->end_time ? substr($event->end_time, 0, 5) : '18:00') }}">
                </div>
                <div class="form-group">
                    <label class="ef-label">Venue Terkait (untuk peta)</label>
                    <select class="select-ui" name="venue_id">
                        <option value="">— Tidak dikaitkan —</option>
                        @foreach(($venues ?? collect()) as $v)
                            <option value="{{ $v->id }}" @selected((string) old('venue_id', $event->venue_id) === (string) $v->id)>
                                {{ $v->name }}
                            </option>
                        @endforeach
                    </select>
                    <small class="ef-help">Pilih venue agar peta/lokasi tampil otomatis di halaman user.</small>
                </div>
                <div class="form-group full">
                    <label class="ef-label">Lokasi Pelaksanaan <span style="color:#dc2626;">*</span></label>
                    @if(isset($venues) && $venues->isNotEmpty())
                        <input class="input-ui" name="lokasi" required value="{{ old('lokasi', $event->lokasi ?: $venues->first()->name) }}" list="venueList" placeholder="Nama tempat olahraga / alamat lengkap">
                        <datalist id="venueList">
                            @foreach($venues as $v)
                                <option value="{{ $v->name }} - {{ $v->address }}"></option>
                            @endforeach
                        </datalist>
                        <small class="ef-help">Pilih venue Anda dari daftar atau ketikkan alamat lengkap.</small>
                    @else
                        <input class="input-ui" name="lokasi" required value="{{ old('lokasi', $event->lokasi) }}" placeholder="Nama tempat olahraga / alamat lengkap venue">
                    @endif
                </div>
            </div>
        </div>

        <div class="ef-section">
            <h4><i class="fa-solid fa-users"></i> Kuota, Biaya & Pembayaran</h4>
            <p>Informasi ini ditampilkan jelas di halaman detail event agar peserta paham sebelum mendaftar.</p>
            <div class="ef-grid">
                <div class="form-group">
                    <label id="quotaLabel" class="ef-label">Kuota Tim <span style="color:#dc2626;">*</span></label>
                    <input class="input-ui" type="number" name="kuota" min="1" max="10000" required value="{{ old('kuota', $event->kuota ?? 20) }}" placeholder="Jumlah maksimal">
                    <small class="ef-help">Jumlah maksimum tim/peserta yang bisa mendaftar.</small>
                </div>
                <div class="form-group">
                    <label id="feeLabel" class="ef-label">Biaya Registrasi per Tim</label>
                    <input class="input-ui" type="number" name="registration_fee" min="0" max="999999999" value="{{ old('registration_fee', $event->registration_fee ?? 0) }}" placeholder="0 = gratis">
                    <small id="feeHelp" class="ef-help">Isi 0 jika event gratis. Pembayaran dikonfirmasi ke penyelenggara via WhatsApp setelah pendaftaran.</small>
                </div>
                <div class="form-group full">
                    <label class="ef-label">WhatsApp Penyelenggara</label>
                    <input class="input-ui" name="contact_phone" maxlength="30" value="{{ old('contact_phone', $event->contact_phone) }}" placeholder="08xxxxxxxxxx">
                    <small class="ef-help">Nomor ini digunakan untuk konfirmasi pendaftaran, teknis, dan pembayaran.</small>
                </div>
            </div>
        </div>

        <div class="ef-section">
            <h4><i class="fa-solid fa-image"></i> Poster / Foto Event</h4>
            <p>Poster akan tampil di card event. Anda bisa upload poster sendiri, pakai foto venue, ganti, atau hapus poster.</p>
            <div class="ef-grid">
                <div class="form-group full">
                    <label class="ef-label">Sumber poster</label>
                    <div style="display:flex;gap:16px;flex-wrap:wrap">
                        <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600"><input type="radio" name="cover_image_source" value="default" {{ old('cover_image_source', 'default') === 'default' ? 'checked' : '' }}> Pakai foto venue/default</label>
                        <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600"><input type="radio" name="cover_image_source" value="upload" {{ old('cover_image_source') === 'upload' ? 'checked' : '' }}> Upload / ganti poster sendiri</label>
                        @if($event->exists)
                            <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#b42318"><input type="radio" name="cover_image_source" value="remove" {{ old('cover_image_source') === 'remove' ? 'checked' : '' }}> Hapus poster</label>
                        @endif
                    </div>
                </div>
                <div class="form-group" id="eventCoverDefaultWrap">
                    <label class="ef-label">Pilih foto default venue</label>
                    <select class="select-ui" name="cover_image_default" id="cover_image_default">
                        <option value="">-- Otomatis dari venue terpilih --</option>
                        @foreach(($venues ?? collect()) as $v)
                            @php $vPhoto = $v->image_url ?? \App\Support\Media::url($v->cover_image ?: $v->photo); @endphp
                            @if($vPhoto)
                                <option value="{{ $vPhoto }}" data-venue-id="{{ $v->id }}" @selected(old('cover_image_default', $event->cover_image) === $vPhoto)>{{ $v->name }}</option>
                            @endif
                        @endforeach
                    </select>
                    <small class="ef-help">Jika kosong, sistem pakai foto venue yang dipilih.</small>
                </div>
                <div class="form-group" id="eventCoverUploadWrap" style="display:none">
                    <label class="ef-label">Upload poster event</label>
                    <input class="input-ui" type="file" name="cover_image" id="eventCoverInput" accept="image/png,image/jpeg,image/webp,.jpg,.jpeg,.png,.webp">
                    <small class="ef-help">JPG/JPEG/PNG/WebP, maksimal 2MB.</small>
                    <div id="eventCoverPreview" style="margin-top:10px;display:none">
                        <img id="eventCoverPreviewImg" src="" alt="Preview poster" style="width:100%;max-width:320px;aspect-ratio:16/9;object-fit:cover;border-radius:12px;border:1px solid #e3ece6">
                    </div>
                </div>
                @if($event->cover_image_url)
                    <div class="form-group full">
                        <label class="ef-label">Poster saat ini</label>
                        <img src="{{ $event->cover_image_url }}" alt="Poster event" style="width:100%;max-width:320px;aspect-ratio:16/9;object-fit:cover;border-radius:12px;border:1px solid #e3ece6">
                    </div>
                @endif
            </div>
        </div>

        <div class="ef-section">
            <h4><i class="fa-solid fa-trophy"></i> Hadiah & Detail Event</h4>
            <p>Tampilkan daya tarik event seperti prize pool, aturan, dan informasi penting lainnya.</p>
            <div class="ef-grid">
                <div class="form-group full">
                    <label class="ef-label">Hadiah / Prize Pool</label>
                    <input class="input-ui" name="prize" maxlength="255" value="{{ old('prize', $event->prize) }}" placeholder="Contoh: Juara 1 Rp 5.000.000, Juara 2 Rp 3.000.000, Juara 3 Rp 1.500.000 + trofi">
                    <small class="ef-help">Tulis jelas agar peserta langsung tahu benefit mengikuti event.</small>
                </div>
                <div class="form-group full">
                    <label class="ef-label">Deskripsi, Syarat & Ketentuan</label>
                    <textarea class="textarea-ui" name="deskripsi" rows="6" placeholder="Contoh:&#10;- Sistem gugur / grup&#10;- Setiap tim maksimal 10 pemain&#10;- Wajib membawa jersey&#10;- Technical meeting H-1&#10;- Biaya registrasi termasuk wasit">{{ old('deskripsi', $event->deskripsi) }}</textarea>
                    <small class="ef-help">Sertakan aturan main, syarat tim/peserta, perlengkapan, dan info teknis penting.</small>
                </div>
            </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:12px; padding-top:16px; border-top:1px solid #edf2ee;">
            <a href="{{ route('admin.events.index') }}" class="btn-ui btn-gray">Batal</a>
            <button class="btn-ui btn-green" type="submit">
                <i class="fa-solid fa-floppy-disk"></i> {{ $event->exists ? 'Simpan Perubahan Event' : 'Publikasikan Event' }}
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('registrationType');
    const quotaLabel = document.getElementById('quotaLabel');
    const feeLabel = document.getElementById('feeLabel');
    const feeHelp = document.getElementById('feeHelp');

    function syncEventType() {
        const isIndividual = typeSelect && typeSelect.value === 'Individu';
        if (quotaLabel) quotaLabel.innerHTML = (isIndividual ? 'Kuota Peserta' : 'Kuota Tim') + ' <span style="color:#dc2626;">*</span>';
        if (feeLabel) feeLabel.textContent = isIndividual ? 'Biaya Registrasi per Peserta' : 'Biaya Registrasi per Tim';
        if (feeHelp) feeHelp.textContent = isIndividual ? 'Isi 0 jika event gratis untuk peserta. ' : 'Isi 0 jika event gratis. Pembayaran dikonfirmasi ke penyelenggara via WhatsApp setelah pendaftaran.';
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', syncEventType);
        syncEventType();
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const radios = Array.from(document.querySelectorAll('input[name="cover_image_source"]'));
    const defaultWrap = document.getElementById('eventCoverDefaultWrap');
    const uploadWrap = document.getElementById('eventCoverUploadWrap');
    const input = document.getElementById('eventCoverInput');
    const preview = document.getElementById('eventCoverPreview');
    const previewImg = document.getElementById('eventCoverPreviewImg');

    function sync() {
        const checked = radios.find(r => r.checked);
        const val = checked ? checked.value : 'default';
        if (defaultWrap) defaultWrap.style.display = val === 'default' ? '' : 'none';
        if (uploadWrap) uploadWrap.style.display = val === 'upload' ? '' : 'none';
    }

    radios.forEach(r => r.addEventListener('change', sync));
    sync();

    if (input && preview && previewImg) {
        input.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) { preview.style.display = 'none'; return; }
            const reader = new FileReader();
            reader.onload = function (e) {
                previewImg.src = e.target.result;
                preview.style.display = '';
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endsection
