@php
    $isEdit = isset($court) && $court;
    $requestedVenueId = request()->integer('venue_id');
    $selectedVenueId = old('venue_id', $isEdit ? $court->venue_id : ($requestedVenueId ?: (($venues ?? collect())->first()?->id)));
    $selectedOwner = old('owner_admin_id', $isEdit ? $court->owner_admin_id : null);
    $selectedStatus = old('operational_status', $isEdit ? ($court->operational_status ?: 'Beroperasi') : 'Beroperasi');
    $useVenueLocation = old('use_venue_location', $isEdit ? (bool) $court->use_venue_location : true);
    $selectedArea = old('area_type', $isEdit ? $court->area_type : '');
    $floorType = old('floor_type', $isEdit ? $court->floor_type : '');
    $courtFacilities = old('court_facilities', $isEdit ? ($court->court_facilities ?? []) : []);
    if (!is_array($courtFacilities)) { $courtFacilities = []; }
    $galleryPaths = $isEdit
        ? array_merge([$court->foto], is_array($court->foto_gallery) ? $court->foto_gallery : [])
        : [];
    $gallery = collect($galleryPaths)
        ->filter(fn ($path) => is_string($path) && trim($path) !== '')
        ->unique()
        ->values();
    $selectedCover = $isEdit ? old('cover_photo', $court->foto) : old('cover_photo');
    $removedGallery = old('remove_gallery', []);
    if (!is_array($removedGallery)) {
        $removedGallery = [];
    }
    $priceRules = $isEdit ? $court->priceRules : collect();
    $oldDayTypes = old('price_day_types');
    $oldLabels = old('price_labels');
    $oldStarts = old('price_start_times');
    $oldEnds = old('price_end_times');
    $returnTo = old('return_to', request('return_to'));
    $oldPrices = old('price_prices');
    $oldDays = old('price_days');
    $defaultCourtFacilities = ['Lampu penerangan','Net / jaring','Papan skor','Kursi penonton','Kotak P3K','Pendingin ruangan','Kipas angin'];
@endphp
@if($returnTo)
    <input type="hidden" name="return_to" value="{{ $returnTo }}">
@endif

<style>
    .court-form-section{margin:22px 0 6px;padding-top:18px;border-top:1px dashed #e2ebe5}
    .court-form-section h3{margin:0 0 4px;font-size:16px;color:#164b31;font-weight:800;display:flex;align-items:center;gap:8px}
    .court-form-section p{margin:0 0 12px;color:#7b8b81;font-size:12.5px}
    .price-rule-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:10px;padding:12px;border:1px solid #e2eee6;border-radius:12px;background:#f7fbf8;margin-bottom:10px;align-items:end}
    .price-rule-row label{font-size:11px;font-weight:700;color:#4a6055;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.02em}
    .price-rule-row input,.price-rule-row select{width:100%;padding:9px;border:1px solid #d5e3da;border-radius:8px;background:#fff;font-size:13px}
    .price-days-picker{grid-column:1/-1;display:none;flex-wrap:wrap;gap:8px}
    .price-days-picker.show{display:flex}
    .price-days-picker label{display:inline-flex;align-items:center;gap:5px;padding:6px 9px;border:1px solid #d7e6dd;border-radius:8px;background:#fff;font-size:11.5px;text-transform:none;letter-spacing:0;cursor:pointer}
    .price-days-picker input{width:auto}
    .price-rule-remove{background:#fff2f2;border:1px solid #f3c9c9;color:#b23b3b;border-radius:8px;padding:9px;cursor:pointer;font-size:12px;font-weight:700}
    .court-gallery-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;margin-top:12px}
    .court-gallery-card{position:relative;border:2px solid #e2eee6;border-radius:14px;overflow:hidden;background:#fff;box-shadow:0 4px 14px rgba(15,23,42,.05);transition:border-color .18s ease,box-shadow .18s ease}
    .court-gallery-card.is-cover{border-color:#059669;box-shadow:0 0 0 3px rgba(16,185,129,.12),0 8px 18px rgba(15,23,42,.06)}
    .court-gallery-thumb{position:relative;height:150px;background:#eef4f1;overflow:hidden}
    .court-gallery-thumb img{width:100%;height:100%;object-fit:cover;display:block;transition:filter .18s ease}
    .court-gallery-missing{width:100%;height:100%;display:flex;align-items:center;justify-content:center;gap:8px;background:#eef4f1;color:#6b7f75;font-size:13px}
    .court-gallery-cover-badge{position:absolute;top:10px;left:10px;display:inline-flex}
    .court-gallery-cover-badge span{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:rgba(255,255,255,.96);color:#059669;font-size:11px;font-weight:800;box-shadow:0 4px 10px rgba(15,23,42,.10)}
    .court-gallery-delete-overlay{position:absolute;inset:0;background:rgba(255,255,255,.62);backdrop-filter:blur(1px);align-items:center;justify-content:center}
    .court-gallery-delete-overlay span{display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border-radius:999px;background:#fff1f2;color:#e11d48;font-size:12px;font-weight:800;border:1px solid #fecdd3;box-shadow:0 6px 14px rgba(15,23,42,.08)}
    .court-gallery-actions{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;background:#fff}
    .court-cover-btn{flex:1;min-width:0;display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:6px 10px;border-radius:999px;font-size:12px;font-weight:800;cursor:pointer;background:#fff;color:#475569;border:1px solid #cbd5e1;transition:all .18s ease}
    .court-cover-btn.is-active{background:#059669;color:#fff;border-color:#059669}
    .court-delete-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:6px 10px;border-radius:10px;font-size:12px;font-weight:800;cursor:pointer;background:#fff1f2;color:#e11d48;border:1px solid #fecdd3;white-space:nowrap;transition:all .18s ease}
    .court-delete-btn.is-active{background:#e11d48;color:#fff;border-color:#e11d48}
    .court-gallery-empty{padding:22px;border:1px dashed #b9d9c2;border-radius:14px;background:#f3fbf5;text-align:center;color:#748279;margin-top:10px}
    .court-gallery-empty i{font-size:28px;color:#168b50}
    .court-upload-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;align-items:stretch;margin-top:16px}
    .court-upload-col{display:flex;flex-direction:column;min-width:0}
    .court-dropzone{flex:1;min-height:195px;padding:20px 16px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;border:2px dashed #34d399;background:#ecfdf5;border-radius:12px;text-align:center;cursor:pointer;transition:all .2s ease}
    .court-dropzone.is-dragover{background:#d1fae5;border-color:#059669}
    .court-dropzone .dropzone-icon{width:52px;height:52px;border-radius:14px;background:#d1fae5;color:#059669;display:grid;place-items:center;font-size:20px}
    .court-dropzone strong{display:block;font-weight:800;color:#065f46;font-size:14px}
    .court-dropzone small{display:block;margin-top:4px;font-size:12px;color:#6b7280}
    .court-dropzone .dropzone-cta{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:8px;background:#059669;color:#fff;font-size:13px;font-weight:600}
    .court-upload-file{font-size:12px;color:#047857;font-weight:700;word-break:break-word}
    .court-upload-preview{display:none;max-height:120px;width:auto;max-width:100%;border-radius:10px;border:1px solid #d1fae5;object-fit:cover}
    .court-upload-preview-list{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}
    .court-upload-preview-list img{width:54px;height:54px;object-fit:cover;border-radius:8px;border:1px solid #a7f3d0}
    .facility-checks{display:flex;flex-wrap:wrap;gap:8px}
    .facility-checks label{display:inline-flex;align-items:center;gap:6px;padding:8px 11px;border:1px solid #d7e6dd;border-radius:9px;background:#fff;font-size:12.5px;cursor:pointer}
</style>

{{-- ================= LOKASI & VENUE ================= --}}
<div class="court-form-section">
    <h3><i class="fa-solid fa-location-dot"></i> Venue &amp; Lokasi</h3>
    <p>Lapangan otomatis mengikuti lokasi venue kecuali kamu mengaktifkan lokasi khusus.</p>
</div>

<div class="grid-2">
    @if(($venues ?? collect())->count() > 1 || ($isSuperadmin ?? false))
        <div class="form-group">
            <label>Venue</label>
            <select class="select-ui" name="venue_id" required>
                <option value="">Pilih venue</option>
                @foreach($venues as $venue)
                    <option value="{{ $venue->id }}" @selected($selectedVenueId == $venue->id)>{{ $venue->name }}</option>
                @endforeach
            </select>
            <small>Pilih venue tempat lapangan ini berada.</small>
        </div>
    @else
        <input type="hidden" name="venue_id" value="{{ $selectedVenueId }}">
        <div class="form-group">
            <label>Venue</label>
            <input class="input-ui" value="{{ ($venues ?? collect())->first()?->name ?? 'Belum ada venue' }}" readonly>
            <small>Lapangan akan terhubung ke venue ini.</small>
        </div>
    @endif

    @if($isSuperadmin ?? false)
        <div class="form-group">
            <label>Pemilik Admin Venue (opsional)</label>
            <select class="select-ui" name="owner_admin_id">
                <option value="">Belum ditugaskan</option>
                @foreach(($venueAdmins ?? []) as $venueAdmin)
                    <option value="{{ $venueAdmin->id }}" @selected($selectedOwner == $venueAdmin->id)>{{ $venueAdmin->name }} ({{ $venueAdmin->email }})</option>
                @endforeach
            </select>
            <small>Kosongkan jika venue dikelola langsung superadmin.</small>
        </div>
    @endif
</div>

<label class="facility-checks" style="margin-bottom:12px">
    <input type="checkbox" name="use_venue_location" value="1" id="use-venue-location" @checked($useVenueLocation)>
    Gunakan lokasi venue untuk lapangan ini
</label>

<div class="grid-2" id="custom-location-fields" style="{{ $useVenueLocation ? 'display:none' : '' }}">
    <div class="form-group">
        <label>Alamat / Lokasi Khusus</label>
        <input class="input-ui" name="lokasi" id="lokasi-input" value="{{ old('lokasi', $isEdit ? $court->lokasi : '') }}" placeholder="Contoh: Gedung B lantai 2">
    </div>
    <div class="form-group">
        <label>Latitude</label>
        <input class="input-ui" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $isEdit ? $court->latitude : '') }}" placeholder="-6.3270">
    </div>
    <div class="form-group">
        <label>Longitude</label>
        <input class="input-ui" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $isEdit ? $court->longitude : '') }}" placeholder="108.3200">
    </div>
</div>

{{-- ================= IDENTITAS LAPANGAN ================= --}}
<div class="court-form-section">
    <h3><i class="fa-solid fa-vector-square"></i> Identitas Lapangan</h3>
    <p>Rating tidak diinput manual — nilai rating dihitung otomatis dari review pengguna.</p>
</div>

<div class="grid-2">
    <div class="form-group">
        <label>Nama Lapangan</label>
        <input class="input-ui" name="nama" value="{{ old('nama', $isEdit ? $court->nama : '') }}" placeholder="Contoh: Lapangan Futsal A">
    </div>
    <div class="form-group">
        <label>Jenis Olahraga</label>
        <select class="select-ui" name="jenis">
            @foreach(['Futsal','Badminton'] as $jenis)
                <option value="{{ $jenis }}" @selected(old('jenis', $isEdit ? $court->jenis : 'Futsal') === $jenis)>{{ $jenis }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label>Area</label>
        <select class="select-ui" name="area_type">
            <option value="">Pilih area</option>
            <option value="Indoor" @selected($selectedArea === 'Indoor')>Indoor</option>
            <option value="Outdoor" @selected($selectedArea === 'Outdoor')>Outdoor</option>
        </select>
    </div>
    <div class="form-group">
        <label>Jenis Lantai</label>
        <input class="input-ui" name="floor_type" value="{{ $floorType }}" placeholder="Contoh: Karpet sintetis, parket, vinyl">
    </div>
    <div class="form-group">
        <label>Harga Dasar per Jam</label>
        <input class="input-ui" name="harga" type="number" min="0" value="{{ old('harga', $isEdit ? $court->harga : '') }}" placeholder="150000">
        <small>Dipakai jika tidak ada aturan harga waktu khusus.</small>
    </div>
    <div class="form-group">
        <label>Status Operasional</label>
        <select class="select-ui" name="operational_status" id="operational-status">
            @foreach(['Beroperasi','Perawatan','Perbaikan','Tidak Aktif'] as $status)
                <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <small>Terpisah dari ketersediaan jadwal booking.</small>
    </div>
</div>

<div class="form-group" id="maintenance-note-wrap" style="{{ in_array($selectedStatus, ['Perawatan','Perbaikan','Maintenance'], true) ? '' : 'display:none' }}">
    <label>Informasi Perawatan / Perbaikan</label>
    <textarea class="textarea-ui" name="maintenance_note" rows="3" placeholder="Contoh: Rumput sintetis sedang diperbaiki.">{{ old('maintenance_note', $isEdit ? $court->maintenance_note : '') }}</textarea>
</div>

<div class="form-group">
    <label>Deskripsi</label>
    <textarea class="textarea-ui" name="deskripsi" rows="3" placeholder="Deskripsi singkat lapangan">{{ old('deskripsi', $isEdit ? $court->deskripsi : '') }}</textarea>
</div>

{{-- ================= FASILITAS LAPANGAN ================= --}}
<div class="court-form-section">
    <h3><i class="fa-solid fa-list-check"></i> Fasilitas Lapangan</h3>
    <p>Fasilitas khusus lapangan, berbeda dengan fasilitas umum venue.</p>
</div>

<div class="form-group">
    <div class="facility-checks">
        @foreach($defaultCourtFacilities as $facility)
            <label>
                <input type="checkbox" name="court_facilities[]" value="{{ $facility }}" @checked(in_array($facility, $courtFacilities, true))>
                {{ $facility }}
            </label>
        @endforeach
    </div>
    <input class="input-ui" name="court_facilities[]" style="margin-top:10px" placeholder="Tambah fasilitas lain (tekan Enter untuk menambah lagi)" value="">
    <small>Kamu juga bisa mengetik fasilitas tambahan pada kolom di atas.</small>
</div>

{{-- ================= HARGA BERBASIS WAKTU ================= --}}
<div class="court-form-section">
    <h3><i class="fa-solid fa-clock"></i> Aturan Harga Berbasis Waktu</h3>
    <p>Opsional. Contoh: weekday siang lebih murah, weekend dan malam lebih mahal. Jika kosong, harga dasar dipakai.</p>
</div>

<div id="price-rules">
    @if($oldPrices !== null)
        @foreach($oldPrices as $i => $price)
            <div class="price-rule-row">
                <div><label>Label</label><input name="price_labels[]" value="{{ $oldLabels[$i] ?? '' }}" placeholder="Weekday Siang"></div>
                <div>
                    <label>Tipe Hari</label>
                    <select name="price_day_types[]" class="price-day-type">
                        <option value="weekday" @selected(($oldDayTypes[$i] ?? 'weekday') === 'weekday')>Weekday</option>
                        <option value="weekend" @selected(($oldDayTypes[$i] ?? '') === 'weekend')>Weekend</option>
                        <option value="custom" @selected(($oldDayTypes[$i] ?? '') === 'custom')>Hari tertentu</option>
                    </select>
                </div>
                <div><label>Mulai</label><input type="time" name="price_start_times[]" value="{{ $oldStarts[$i] ?? '' }}"></div>
                <div><label>Selesai</label><input type="time" name="price_end_times[]" value="{{ $oldEnds[$i] ?? '' }}"></div>
                <div><label>Harga / jam</label><input type="number" name="price_prices[]" value="{{ $price }}" min="0"></div>
                <div><button type="button" class="price-rule-remove" onclick="this.closest('.price-rule-row').remove()">Hapus</button></div>
                <div class="price-days-picker {{ ($oldDayTypes[$i] ?? '') === 'custom' ? 'show' : '' }}">
                    @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)
                        <label><input type="checkbox" name="price_days[{{ $i }}][]" value="{{ $day }}" @checked(in_array($day, $oldDays[$i] ?? [], true))> {{ $day }}</label>
                    @endforeach
                </div>
            </div>
        @endforeach
    @elseif($isEdit && $priceRules->count())
        @foreach($priceRules as $i => $rule)
            <div class="price-rule-row">
                <div><label>Label</label><input name="price_labels[]" value="{{ $rule->label }}" placeholder="Weekday Siang"></div>
                <div>
                    <label>Tipe Hari</label>
                    <select name="price_day_types[]" class="price-day-type">
                        <option value="weekday" @selected($rule->day_type === 'weekday')>Weekday</option>
                        <option value="weekend" @selected($rule->day_type === 'weekend')>Weekend</option>
                        <option value="custom" @selected($rule->day_type === 'custom')>Hari tertentu</option>
                    </select>
                </div>
                <div><label>Mulai</label><input type="time" name="price_start_times[]" value="{{ substr((string) $rule->start_time, 0, 5) }}"></div>
                <div><label>Selesai</label><input type="time" name="price_end_times[]" value="{{ substr((string) $rule->end_time, 0, 5) }}"></div>
                <div><label>Harga / jam</label><input type="number" name="price_prices[]" value="{{ (int) $rule->price }}" min="0"></div>
                <div><button type="button" class="price-rule-remove" onclick="this.closest('.price-rule-row').remove()">Hapus</button></div>
                <div class="price-days-picker {{ $rule->day_type === 'custom' ? 'show' : '' }}">
                    @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)
                        <label><input type="checkbox" name="price_days[{{ $i }}][]" value="{{ $day }}" @checked(in_array($day, $rule->days ?? [], true))> {{ $day }}</label>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif
</div>

<button type="button" class="btn-ui btn-gray" id="add-price-rule" style="margin-bottom:8px">
    <i class="fa-solid fa-plus"></i> Tambah Aturan Harga
</button>

{{-- ================= FOTO ================= --}}
<div class="court-form-section">
    <h3><i class="fa-solid fa-images"></i> Galeri Foto Lapangan</h3>
    <p>Foto utama menjadi cover. Foto tambahan bisa menampilkan berbagai sudut lapangan.</p>
</div>

@if($isEdit && $gallery->count())
    <div class="court-gallery-grid" id="courtGalleryManager">
        @foreach($gallery as $path)
            @php
                $isCover = (string) $selectedCover === (string) $path;
                $isCurrentCover = (string) $court->foto === (string) $path;
                $isRemoved = in_array($path, $removedGallery, true);
                $url = \App\Support\Media::url($path);
            @endphp
            <div class="court-gallery-card {{ $isCover ? 'is-cover' : '' }}" data-gallery-card @if($isCurrentCover) data-current-cover="1" @endif>
                <div class="court-gallery-thumb">
                    @if($url)
                        <img src="{{ $url }}" alt="Foto {{ $court->nama }}" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div class="court-gallery-missing" style="display:none"><i class="fa-solid fa-image"></i> Foto tidak tersedia</div>
                    @else
                        <div class="court-gallery-missing"><i class="fa-solid fa-image"></i> Foto tidak tersedia</div>
                    @endif

                    <div class="court-gallery-cover-badge" data-cover-badge style="{{ $isCover ? '' : 'display:none;' }}">
                        <span><i class="fa-solid fa-circle-check"></i> Cover Utama</span>
                    </div>

                    <div class="court-gallery-delete-overlay" data-delete-overlay style="display:{{ $isRemoved ? 'flex' : 'none' }};">
                        <span><i class="fa-solid fa-trash"></i> Akan Dihapus</span>
                    </div>
                </div>

                <div class="court-gallery-actions">
                    <input type="radio" name="cover_photo" value="{{ $path }}" @checked($isCover) class="sr-only" style="position:absolute;opacity:0;pointer-events:none;width:1px;height:1px;">
                    <input type="checkbox" name="remove_gallery[]" value="{{ $path }}" @checked($isRemoved) class="sr-only" style="position:absolute;opacity:0;pointer-events:none;width:1px;height:1px;" data-remove-photo>

                    <button type="button" data-set-cover class="court-cover-btn {{ $isCover ? 'is-active' : '' }}">
                        <span data-cover-btn-icon>{{ $isCover ? '✓' : '☆' }}</span>
                        <span data-cover-btn-text>{{ $isCover ? 'Cover Aktif' : 'Jadikan Cover' }}</span>
                    </button>

                    <button type="button" data-toggle-delete class="court-delete-btn {{ $isRemoved ? 'is-active' : '' }}">
                        <i class="fa-solid fa-trash-can" data-delete-icon></i>
                        <span data-delete-text>{{ $isRemoved ? 'Batal Hapus' : 'Hapus' }}</span>
                    </button>
                </div>
            </div>
        @endforeach
    </div>
@elseif($isEdit)
    <div class="court-gallery-empty">
        <i class="fa-solid fa-image"></i>
        <p style="margin:8px 0 0;">Belum ada foto lapangan. Unggah foto utama atau beberapa sudut lapangan di bawah.</p>
    </div>
@endif

<div class="court-upload-grid">
    <div class="court-upload-col">
        <label for="foto" style="margin-bottom:8px;">Foto Utama / Cover Baru</label>
        <label for="foto" id="courtCoverDropzone" class="court-dropzone">
            <div class="dropzone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
            <div>
                <strong>Seret &amp; lepas foto cover, atau klik untuk memilih</strong>
                <small>JPG, PNG, WEBP (maksimal 4 MB)</small>
            </div>
            <span class="dropzone-cta"><i class="fa-solid fa-file-image"></i> Pilih File</span>
            <div id="courtCoverFileName" class="court-upload-file">Belum ada file dipilih</div>
            <img id="courtCoverPreview" class="court-upload-preview" alt="Preview cover lapangan">
        </label>
        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only" style="position:absolute;opacity:0;width:1px;height:1px;pointer-events:none;">
        <small style="color:#7b8b81;font-size:12px;">Foto baru akan langsung menjadi cover utama.</small>
        @error('foto')
            <small style="color:#b23b3b;font-size:12px;font-weight:700;">{{ $message }}</small>
        @enderror
    </div>

    <div class="court-upload-col">
        <label for="foto_gallery" style="margin-bottom:8px;">Foto Galeri Tambahan</label>
        <label for="foto_gallery" id="courtGalleryDropzone" class="court-dropzone">
            <div class="dropzone-icon"><i class="fa-solid fa-images"></i></div>
            <div>
                <strong>Seret &amp; lepas foto galeri, atau klik untuk memilih</strong>
                <small>Bisa pilih beberapa foto sekaligus (sudut lapangan, fasilitas)</small>
            </div>
            <span class="dropzone-cta"><i class="fa-solid fa-file-image"></i> Pilih File</span>
            <div id="courtGalleryFileName" class="court-upload-file">Belum ada file dipilih</div>
            <div id="courtGalleryPreviewList" class="court-upload-preview-list"></div>
        </label>
        <input type="file" id="foto_gallery" name="foto_gallery[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" style="position:absolute;opacity:0;width:1px;height:1px;pointer-events:none;">
        <small style="color:#7b8b81;font-size:12px;">Maksimal 20 foto tambahan.</small>
        @error('foto_gallery')
            <small style="color:#b23b3b;font-size:12px;font-weight:700;">{{ $message }}</small>
        @enderror
        @error('foto_gallery.*')
            <small style="color:#b23b3b;font-size:12px;font-weight:700;">{{ $message }}</small>
        @enderror
    </div>
</div>

<div style="display:flex; gap:10px; justify-content:flex-end;margin-top:18px">
    <a class="btn-ui btn-gray" href="{{ in_array(($returnTo ?? null), ['venue_manage', 'venue_manage_courts'], true) && !empty($selectedVenueId) ? route(($returnTo === 'venue_manage_courts') ? 'admin.venues.manage.courts' : 'admin.venues.manage.show', $selectedVenueId) : route('admin.courts') }}">Batal</a>
    <button class="btn-ui btn-green" type="submit">Simpan Lapangan</button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const useVenue = document.getElementById('use-venue-location');
    const customFields = document.getElementById('custom-location-fields');
    const customInputs = customFields ? customFields.querySelectorAll('input') : [];

    function toggleLocation() {
        if (!useVenue || !customFields) return;
        const useVenueLocation = useVenue.checked;
        customFields.style.display = useVenueLocation ? 'none' : '';
        customInputs.forEach(function (input) {
            input.disabled = useVenueLocation;
        });
    }

    if (useVenue) {
        useVenue.addEventListener('change', toggleLocation);
        toggleLocation();
    }

    const status = document.getElementById('operational-status');
    const noteWrap = document.getElementById('maintenance-note-wrap');

    function toggleMaintenance() {
        if (!status || !noteWrap) return;
        noteWrap.style.display = ['Perawatan', 'Perbaikan', 'Maintenance'].includes(status.value) ? '' : 'none';
    }

    if (status) {
        status.addEventListener('change', toggleMaintenance);
        toggleMaintenance();
    }

    const rules = document.getElementById('price-rules');
    const addBtn = document.getElementById('add-price-rule');

    function bindRow(row) {
        const dayType = row.querySelector('.price-day-type');
        const picker = row.querySelector('.price-days-picker');

        if (!dayType || !picker) return;

        const update = function () {
            picker.classList.toggle('show', dayType.value === 'custom');
        };

        dayType.addEventListener('change', update);
        update();
    }

    rules?.querySelectorAll('.price-rule-row').forEach(bindRow);

    if (addBtn && rules) {
        addBtn.addEventListener('click', function () {
            const index = rules.querySelectorAll('.price-rule-row').length;
            const row = document.createElement('div');
            row.className = 'price-rule-row';
            row.innerHTML = `
                <div><label>Label</label><input name="price_labels[]" placeholder="Weekend Malam"></div>
                <div>
                    <label>Tipe Hari</label>
                    <select name="price_day_types[]" class="price-day-type">
                        <option value="weekday">Weekday</option>
                        <option value="weekend">Weekend</option>
                        <option value="custom">Hari tertentu</option>
                    </select>
                </div>
                <div><label>Mulai</label><input type="time" name="price_start_times[]"></div>
                <div><label>Selesai</label><input type="time" name="price_end_times[]"></div>
                <div><label>Harga / jam</label><input type="number" name="price_prices[]" min="0"></div>
                <div><button type="button" class="price-rule-remove">Hapus</button></div>
                <div class="price-days-picker">
                    ${['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'].map(day => `<label><input type="checkbox" name="price_days[${index}][]" value="${day}"> ${day}</label>`).join('')}
                </div>
            `;
            rules.appendChild(row);
            bindRow(row);
            row.querySelector('.price-rule-remove').addEventListener('click', function () {
                row.remove();
            });
        });
    }

    // ===== Galeri foto lapangan =====
    function courtGalleryCards() {
        return Array.prototype.slice.call(document.querySelectorAll('[data-gallery-card]'));
    }

    function isCourtCardMarkedForDelete(card) {
        const checkbox = card.querySelector('[data-remove-photo]');
        return !!(checkbox && checkbox.checked);
    }

    function ensureCourtCoverSelection() {
        const cards = courtGalleryCards();
        if (!cards.length) return;

        const hasSelected = cards.some(function (card) {
            const radio = card.querySelector('input[type="radio"][name="cover_photo"]');
            return !!(radio && radio.checked);
        });
        if (hasSelected) return;

        const preferred = cards.find(function (card) {
            return card.hasAttribute('data-current-cover') && !isCourtCardMarkedForDelete(card);
        }) || cards.find(function (card) {
            return !isCourtCardMarkedForDelete(card);
        });

        if (preferred) {
            const radio = preferred.querySelector('input[type="radio"][name="cover_photo"]');
            if (radio) radio.checked = true;
        }
    }

    function syncCourtCoverCards() {
        courtGalleryCards().forEach(function (card) {
            const radio = card.querySelector('input[type="radio"][name="cover_photo"]');
            const badge = card.querySelector('[data-cover-badge]');
            const button = card.querySelector('[data-set-cover]');
            const icon = card.querySelector('[data-cover-btn-icon]');
            const text = card.querySelector('[data-cover-btn-text]');
            const active = !!(radio && radio.checked);

            card.classList.toggle('is-cover', active);
            if (badge) badge.style.display = active ? 'inline-flex' : 'none';
            if (button) button.classList.toggle('is-active', active);
            if (icon) icon.textContent = active ? '✓' : '☆';
            if (text) text.textContent = active ? 'Cover Aktif' : 'Jadikan Cover';
        });
    }

    function syncCourtDeleteState(card) {
        const checkbox = card.querySelector('[data-remove-photo]');
        const button = card.querySelector('[data-toggle-delete]');
        const text = card.querySelector('[data-delete-text]');
        const icon = card.querySelector('[data-delete-icon]');
        const overlay = card.querySelector('[data-delete-overlay]');
        const img = card.querySelector('.court-gallery-thumb img');
        const radio = card.querySelector('input[type="radio"][name="cover_photo"]');
        const marked = !!(checkbox && checkbox.checked);

        if (overlay) overlay.style.display = marked ? 'flex' : 'none';
        if (img) img.style.filter = marked ? 'grayscale(0.8) brightness(0.92)' : '';
        if (button) button.classList.toggle('is-active', marked);
        if (text) text.textContent = marked ? 'Batal Hapus' : 'Hapus';
        if (icon) icon.className = marked ? 'fa-solid fa-rotate-left' : 'fa-solid fa-trash-can';

        if (marked && radio && radio.checked) {
            radio.checked = false;
        }

        ensureCourtCoverSelection();
    }

    document.addEventListener('click', function (event) {
        const coverButton = event.target.closest('[data-set-cover]');
        if (coverButton) {
            event.preventDefault();
            const card = coverButton.closest('[data-gallery-card]');
            if (!card) return;

            const radio = card.querySelector('input[type="radio"][name="cover_photo"]');
            if (!radio) return;

            const checkbox = card.querySelector('[data-remove-photo]');
            if (checkbox && checkbox.checked) {
                checkbox.checked = false;
                syncCourtDeleteState(card);
            }

            courtGalleryCards().forEach(function (item) {
                const itemRadio = item.querySelector('input[type="radio"][name="cover_photo"]');
                if (itemRadio) itemRadio.checked = (item === card);
            });
            syncCourtCoverCards();
            return;
        }

        const deleteButton = event.target.closest('[data-toggle-delete]');
        if (deleteButton) {
            event.preventDefault();
            const card = deleteButton.closest('[data-gallery-card]');
            if (!card) return;

            const checkbox = card.querySelector('[data-remove-photo]');
            if (!checkbox) return;

            checkbox.checked = !checkbox.checked;
            syncCourtDeleteState(card);
            syncCourtCoverCards();
        }
    });

    courtGalleryCards().forEach(function (card) {
        syncCourtDeleteState(card);
    });
    syncCourtCoverCards();

    function bindCourtDropzone(zoneId, inputId, nameId, multiple) {
        const zone = document.getElementById(zoneId);
        const input = document.getElementById(inputId);
        const nameEl = document.getElementById(nameId);
        if (!zone || !input) return;

        function renderUploadState() {
            const files = Array.prototype.slice.call(input.files || []);

            if (nameEl) {
                if (!files.length) {
                    nameEl.textContent = 'Belum ada file dipilih';
                } else if (files.length === 1) {
                    nameEl.textContent = files[0].name;
                } else {
                    nameEl.textContent = files.length + ' file dipilih: ' + files.slice(0, 2).map(function (file) {
                        return file.name;
                    }).join(', ') + (files.length > 2 ? '...' : '');
                }
            }

            if (!multiple) {
                const preview = document.getElementById('courtCoverPreview');
                if (preview) {
                    if (files[0]) {
                        preview.src = URL.createObjectURL(files[0]);
                        preview.style.display = 'block';
                    } else {
                        preview.removeAttribute('src');
                        preview.style.display = 'none';
                    }
                }
                return;
            }

            const list = document.getElementById('courtGalleryPreviewList');
            if (list) {
                list.innerHTML = '';
                files.slice(0, 6).forEach(function (file) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    list.appendChild(img);
                });
                if (files.length > 6) {
                    const more = document.createElement('span');
                    more.className = 'court-upload-file';
                    more.textContent = '+' + (files.length - 6);
                    list.appendChild(more);
                }
            }
        }

        input.addEventListener('change', renderUploadState);

        ['dragenter', 'dragover'].forEach(function (eventName) {
            zone.addEventListener(eventName, function (event) {
                event.preventDefault();
                zone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (eventName) {
            zone.addEventListener(eventName, function (event) {
                event.preventDefault();
                zone.classList.remove('is-dragover');
            });
        });

        zone.addEventListener('drop', function (event) {
            const dropped = event.dataTransfer && event.dataTransfer.files;
            if (!dropped || !dropped.length) return;

            const transfer = new DataTransfer();
            Array.prototype.slice.call(dropped).forEach(function (file) {
                transfer.items.add(file);
            });
            input.files = transfer.files;
            renderUploadState();
        });

        renderUploadState();
    }

    bindCourtDropzone('courtCoverDropzone', 'foto', 'courtCoverFileName', false);
    bindCourtDropzone('courtGalleryDropzone', 'foto_gallery', 'courtGalleryFileName', true);
});
</script>
