
@extends('layouts.user')

@section('content')

{{-- HEADER HALAMAN --}}
<div class="u-section-head">
    <div>
        <h2>{{ $lapangan->nama }}</h2>
        <p>{{ __('Detail venue sebelum melakukan pemesanan.') }}</p>
    </div>

    <a class="u-btn ghost"
       href="{{ $lapangan->venue ? route('user.venues.show', $lapangan->venue) : route('user.venues') }}">
        {{ __('Kembali ke venue') }}
    </a>
</div>

{{-- PROSES FOTO LAPANGAN --}}
@php
    $courtPhotos = collect($lapangan->gallery_urls);
    $avgRating = $lapangan->reviews_avg_rating ?? $lapangan->rating;
    $priceRules = $lapangan->priceRules->sortByDesc('priority')->values();
@endphp


{{-- KARTU DETAIL DAN BOOKING --}}
<div class="u-cards"
     style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">

    {{-- ========================================= --}}
    {{-- KARTU DETAIL LAPANGAN --}}
    {{-- ========================================= --}}
    <article class="u-card">

        {{-- GALERI FOTO --}}
        <div class="u-card-img u-court-gallery" data-user-slider>

            <div class="u-gallery-track">

                @forelse($courtPhotos as $photo)
                    <img
                        class="u-gallery-slide {{ $loop->first ? 'active' : '' }}"
                        src="{{ $photo }}"
                        alt="{{ $lapangan->nama }} - Foto {{ $loop->iteration }}"
                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                    >
                @empty
                    <div class="u-gallery-empty">
                        <i class="fa-solid fa-futbol"></i>
                        <span>{{ __('Foto lapangan belum tersedia') }}</span>
                    </div>
                @endforelse

            </div>

            {{-- KONTROL SLIDER --}}
            @if($courtPhotos->count() > 1)

                <button
                    type="button"
                    class="u-gallery-arrow prev"
                    data-user-prev
                    aria-label="Foto sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>

                <button
                    type="button"
                    class="u-gallery-arrow next"
                    data-user-next
                    aria-label="Foto berikutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

                {{-- NOMOR FOTO --}}
                <span class="u-gallery-count">
                    <span data-user-current>1</span>
                    / {{ $courtPhotos->count() }}
                </span>

                {{-- DOTS SLIDER --}}
                <div class="u-gallery-dots">
                    @foreach($courtPhotos as $photo)
                        <button
                            type="button"
                            class="{{ $loop->first ? 'active' : '' }}"
                            data-user-dot="{{ $loop->index }}"
                            aria-label="Lihat foto {{ $loop->iteration }}">
                        </button>
                    @endforeach
                </div>

            @endif

        </div>


        {{-- INFORMASI LAPANGAN --}}
        <div class="u-card-body">

            <div class="u-row">
                <span class="u-tag">
                    {{ $lapangan->jenis }}
                </span>

                @if($lapangan->area_type)
                    <span class="u-tag" style="background:#f2f8f4;color:#29523a">{{ $lapangan->area_type }}</span>
                @endif

                <span class="u-meta">
                    ★ {{ $avgRating ? number_format((float) $avgRating, 1) : 'Baru' }}
                </span>
            </div>

            <h3>{{ $lapangan->nama }}</h3>

{{-- INFORMASI VENUE ASAL --}}
<div style="
    background:#f0fdf4;
    border:1px solid #bbf7d0;
    border-radius:10px;
    padding:12px;
    margin:12px 0;
">

    <div style="font-size:12px;color:#64748b;margin-bottom:5px">
        <i class="fa-solid fa-building"></i>
        {{ __('Lapangan ini berada di venue') }}
    </div>

    @if($lapangan->venue)

        <a href="{{ route('user.venues.show', $lapangan->venue) }}"
           style="
                color:#15803d;
                font-weight:700;
                text-decoration:none;
           ">
            {{ $lapangan->venue->name }}
            <i class="fa-solid fa-arrow-up-right-from-square"
               style="font-size:11px"></i>
        </a>

    @else

        <span style="color:#64748b">{{ __('Venue belum tersedia') }}</span>

    @endif

</div>

<p class="u-meta">
    <i class="fa-solid fa-location-dot"></i>
    {{ $lapangan->display_location }}
</p>

            <p>
                {{ $lapangan->deskripsi ?: __('Belum ada deskripsi untuk lapangan ini.') }}
            </p>

            @if($lapangan->court_facilities_list)
                <p><strong>{{ __('Fasilitas lapangan') }}</strong></p>
                <p>{{ implode(', ', $lapangan->court_facilities_list) }}</p>
            @endif

            @if($lapangan->floor_type)
                <p class="u-meta"><i class="fa-solid fa-layer-group"></i> {{ __('Jenis lantai') }}: {{ $lapangan->floor_type }}</p>
            @endif

            <p class="u-meta">
                <i class="fa-solid fa-store"></i>
                {{ __('Status operasional') }}:
                <strong style="color:{{ $lapangan->is_bookable ? '#087747' : '#94600b' }}">{{ $lapangan->operational_status ?: 'Beroperasi' }}</strong>
            </p>

            @if($lapangan->is_under_maintenance && $lapangan->maintenance_note)
                <p class="u-meta" style="color:#94600b"><i class="fa-solid fa-triangle-exclamation"></i> {{ $lapangan->maintenance_note }}</p>
            @endif

            @if($priceRules->count())
                <div style="margin-top:12px;padding:12px;border:1px solid #e2eee6;border-radius:12px;background:#f7fbf8">
                    <strong style="display:block;font-size:13px;color:#164b31;margin-bottom:8px"><i class="fa-solid fa-clock"></i> {{ __('Aturan harga') }}</strong>
                    <div style="display:flex;flex-direction:column;gap:6px">
                        @foreach($priceRules as $rule)
                            <div style="display:flex;justify-content:space-between;gap:10px;font-size:12px;color:#4a6055">
                                <span>
                                    {{ $rule->label ?: ucfirst($rule->day_type) }}
                                    · {{ substr((string) $rule->start_time, 0, 5) }}–{{ substr((string) $rule->end_time, 0, 5) }}
                                    @if($rule->day_type === 'custom' && $rule->days)
                                        · {{ implode(', ', $rule->days) }}
                                    @endif
                                </span>
                                <strong>Rp {{ number_format((int) $rule->price, 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="u-price">
                Rp {{ number_format($lapangan->min_price, 0, ',', '.') }}
                <span class="u-meta">/ jam</span>
            </div>

        </div>

    </article>


    {{-- ========================================= --}}
    {{-- KARTU FORM BOOKING --}}
    {{-- ========================================= --}}
    <article class="u-card">

        <div class="u-card-body">

            <h3>{{ __('Booking lapangan') }}</h3>

            <p class="u-meta">
                {{ __('Pilih tanggal, waktu mulai, durasi, dan metode pembayaran. Jadwal akan diperiksa sebelum booking dibuat.') }}
            </p>

            @if(!$lapangan->is_bookable)
                <div style="padding:12px;border-radius:10px;background:#fff8e9;border:1px solid #f4e0b8;color:#855b16;font-size:13px;margin-bottom:12px">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    {{ __('Lapangan ini sedang') }} {{ strtolower($lapangan->operational_status ?: 'tidak aktif') }} {{ __('dan belum dapat dipesan.') }}
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('user.booking.store', $lapangan) }}"
                class="u-form">

                @csrf

                {{-- TANGGAL BOOKING --}}
                <div class="u-field full">
                    <label>{{ __('Tanggal bermain') }}</label>
                    <input
                        id="booking-date"
                        type="date"
                        name="booking_date"
                        min="{{ now()->toDateString() }}"
                        value="{{ old('booking_date', $bookingDraft['booking_date'] ?? now()->addDay()->toDateString()) }}"
                        required
                    >
                    <small style="color:#64748b">Harga per jam dapat berbeda di weekday/weekend sesuai aturan harga venue.</small>
                </div>

                {{-- PILIH JAM MANUAL --}}
                <div class="u-field full">
                    <label>{{ __('Pilih jam (bisa pilih lebih dari satu, tidak harus berurutan)') }}</label>
                    <div id="availability-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:8px"></div>
                    <small style="display:flex;gap:14px;margin-top:8px;flex-wrap:wrap">
                        <span><i style="color:#16a34a">●</i> {{ __('Tersedia') }}</span>
                        <span><i style="color:#15803d">●</i> {{ __('Dipilih') }}</span>
                        <span><i style="color:#dc2626">●</i> {{ __('Sudah dipesan') }}</span>
                        <span><i style="color:#9ca3af">●</i> {{ __('Waktu berlalu') }}</span>
                    </small>
                </div>

                <div class="u-field full" id="booking-summary" style="padding:14px;border:1px solid #dcece1;border-radius:12px;background:#f8fbf9">
                    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:6px">
                        <strong style="color:#143e26">Ringkasan Booking</strong>
                        <span id="booking-slot-count" style="font-size:12px;color:#64748b">0 jam dipilih</span>
                    </div>
                    <div id="booking-selected-times" style="font-size:13px;color:#42584c;line-height:1.6">Belum ada jam dipilih.</div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding-top:10px;border-top:1px dashed #d4e6dc">
                        <span style="font-size:13px;color:#64748b">Total harga</span>
                        <strong id="booking-total-price" style="font-size:20px;color:#0f5132">Rp 0</strong>
                    </div>
                    <small id="booking-end-display" style="display:block;margin-top:8px;color:#64748b">Pilih satu atau lebih jam yang tersedia.</small>
                </div>

                <div id="selected-slots-inputs"></div>

                {{-- METODE PEMBAYARAN --}}
                <div class="u-field full">
                    <label>{{ __('Metode pembayaran') }}</label>
                    <select name="payment_method" required>
                        <option value="Midtrans" @selected(old('payment_method', $bookingDraft['payment_method'] ?? 'Midtrans') === 'Midtrans')>
                            {{ __('Pembayaran Online melalui Midtrans') }}
                        </option>
                        <option value="Cash" @selected(old('payment_method') === 'Cash')>
                            {{ __('Cash / Bayar di Tempat') }}
                        </option>
                    </select>
                    <small>
                        Midtrans diproses secara online. Cash dibayar langsung
                        di venue dan baru dinyatakan lunas setelah Admin Venue
                        mengonfirmasi penerimaan uang.
                    </small>
                </div>

                {{-- TOMBOL BOOKING --}}
                <button
                    type="submit"
                    class="u-btn"
                    id="booking-submit-btn"
                    style="grid-column:1/-1"
                    @disabled(!$lapangan->is_bookable)>
                    {{ __('Booking & Bayar Sekarang') }}
                </button>

            </form>

        </div>

    </article>

</div>

{{-- ========================================= --}}
{{-- ULASAN & KOMENTAR PENGGUNA --}}
{{-- ========================================= --}}
@php
    $reviews = $lapangan->reviews ?? collect();
    $avgRating = $reviews->count() > 0 ? round($reviews->avg('rating'), 1) : round((float) ($lapangan->reviews_avg_rating ?? $lapangan->rating ?? 0), 1);
@endphp

<div class="u-card" style="margin-top:28px; padding:24px 28px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:20px; border-bottom:1px solid #e5ede7; padding-bottom:16px;">
        <div>
            <h3 style="margin:0 0 6px; font-size:20px; color:#143e26; display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-comments" style="color:#168653;"></i>
                {{ __('Ulasan & Penilaian Pemain') }}
            </h3>
            <p style="margin:0; color:#62796e; font-size:13px;">
                Pengalaman nyata dari para pemain yang pernah menyewa {{ $lapangan->nama }}.
            </p>
        </div>

        <div style="display:flex; align-items:center; gap:12px; background:#f0faf3; border:1px solid #cce8d5; border-radius:14px; padding:10px 18px;">
            <div style="font-size:28px; font-weight:850; color:#14532d; line-height:1;">
                ★ {{ number_format($avgRating, 1) }}
            </div>
            <div style="font-size:12px; color:#476554;">
                <div style="color:#f59e0b; font-size:13px;">
                    @for($s = 1; $s <= 5; $s++)
                        <i class="fa-{{ $s <= round($avgRating) ? 'solid' : 'regular' }} fa-star"></i>
                    @endfor
                </div>
                <span>Berdasarkan {{ $reviews->count() }} ulasan</span>
            </div>
        </div>
    </div>

    @forelse($reviews as $rev)
        <div style="padding:16px 0; border-bottom:1px solid #f1f5f2; display:flex; gap:16px; align-items:flex-start;">
            <div style="width:44px; height:44px; border-radius:50%; background:#168653; color:#fff; display:grid; place-items:center; font-weight:750; font-size:16px; flex-shrink:0;">
                {{ strtoupper(substr($rev->user?->name ?? 'P', 0, 1)) }}
            </div>

            <div style="flex:1; min-width:0;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:4px;">
                    <strong style="color:#163e28; font-size:14px;">{{ $rev->user?->name ?? 'Pemain ArenaSports' }}</strong>
                    <small style="color:#8ca295; font-size:11px;">
                        <i class="fa-regular fa-clock"></i> {{ $rev->created_at?->diffForHumans() ?? '-' }}
                    </small>
                </div>

                <div style="color:#f59e0b; font-size:12px; margin-bottom:6px;">
                    @for($i = 1; $i <= 5; $i++)
                        <i class="fa-{{ $i <= (int)$rev->rating ? 'solid' : 'regular' }} fa-star"></i>
                    @endfor
                    <span style="color:#506a5a; font-weight:700; margin-left:6px; font-size:11px;">({{ $rev->rating }}/5)</span>
                </div>

                <p style="margin:0 0 8px; color:#364e41; font-size:13px; line-height:1.6;">
                    {{ $rev->message }}
                </p>

                @if($rev->reply_message)
                    <div style="background:#f4faf6; border-left:3px solid #168653; padding:10px 14px; border-radius:8px; margin-top:8px;">
                        <strong style="color:#166534; font-size:12px; display:block; margin-bottom:3px;">
                            <i class="fa-solid fa-reply"></i> Tanggapan Pengelola Venue:
                        </strong>
                        <p style="margin:0; font-size:12px; color:#476554; line-height:1.5;">
                            {{ $rev->reply_message }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div style="text-align:center; padding:35px 20px; color:#789283;">
            <i class="fa-regular fa-comment-dots" style="font-size:36px; color:#a3b8ac; margin-bottom:10px; display:inline-block;"></i>
            <p style="font-size:14px; font-weight:600; margin:0 0 4px; color:#395043;">Belum ada ulasan untuk lapangan ini.</p>
            <small style="font-size:12px;">Jadilah yang pertama memberikan penilaian setelah selesai bermain!</small>
        </div>
    @endforelse
</div>

{{-- ========================================= --}}
{{-- JAVASCRIPT --}}
{{-- ========================================= --}}
@push('scripts')

<script>


// ========================================
// 1. JAVASCRIPT KETERSEDIAAN JADWAL BOOKING
// ========================================

(() => {
    const dateInput = document.getElementById('booking-date');
    const grid = document.getElementById('availability-grid');
    const endDisplay = document.getElementById('booking-end-display');
    const selectedTimesEl = document.getElementById('booking-selected-times');
    const totalPriceEl = document.getElementById('booking-total-price');
    const slotCountEl = document.getElementById('booking-slot-count');
    const hiddenInputs = document.getElementById('selected-slots-inputs');
    const submitButton = document.getElementById('booking-submit-btn');
    const url = @json(route('user.courts.availability', $lapangan));
    const today = @json(now()->toDateString());

    if (!dateInput || !grid) return;

    let slots = [];
    let selected = new Set();
    let loading = false;

    function toMinutes(time) {
        if (!time) return 0;
        const [h, m] = String(time).substring(0, 5).split(':').map(Number);
        return (h * 60) + (m || 0);
    }

    function formatRupiah(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(value || 0)));
    }

    function isPastSlot(startTime) {
        if (dateInput.value !== today) return false;
        const now = new Date();
        const nowMin = now.getHours() * 60 + now.getMinutes();
        return toMinutes(startTime) <= nowMin;
    }

    function updateSummary() {
        const selectedSlots = slots.filter(s => selected.has(s.start_time)).sort((a,b) => a.start_time.localeCompare(b.start_time));
        hiddenInputs.innerHTML = '';
        selectedSlots.forEach(s => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_slots[]';
            input.value = s.start_time;
            hiddenInputs.appendChild(input);
        });

        const total = selectedSlots.reduce((sum, s) => sum + Number(s.price || 0), 0);
        totalPriceEl.textContent = formatRupiah(total);
        slotCountEl.textContent = selectedSlots.length + ' jam dipilih';

        if (selectedSlots.length === 0) {
            selectedTimesEl.textContent = 'Belum ada jam dipilih.';
            endDisplay.textContent = 'Pilih satu atau lebih jam yang tersedia.';
            endDisplay.style.color = '#64748b';
        } else {
            selectedTimesEl.textContent = selectedSlots.map(s => `${s.start_time}–${s.end_time} (${formatRupiah(s.price)})`).join(', ');
            endDisplay.textContent = 'Total ' + selectedSlots.length + ' jam. Kamu bisa memilih jam yang tidak berurutan.';
            endDisplay.style.color = '#15803d';
        }

        if (submitButton) submitButton.disabled = loading || selectedSlots.length === 0;
    }

    function render() {
        grid.innerHTML = '';
        if (!Array.isArray(slots) || slots.length === 0) {
            grid.innerHTML = '<small style="color:#64748b">Tidak ada slot tersedia untuk tanggal ini.</small>';
            updateSummary();
            return;
        }

        slots.forEach(slot => {
            const booked = !!slot.booked;
            const past = isPastSlot(slot.start_time);
            const isSelected = selected.has(slot.start_time);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.disabled = booked || past || loading;
            btn.style.cssText = 'padding:10px 8px;border:1px solid #d1d5db;border-radius:10px;background:#fff;text-align:left;cursor:pointer;font:inherit;transition:all .15s ease;';

            let border = '#16a34a', bg = '#dcfce7', color = '#166534', label = 'Tersedia';
            if (booked) { border = '#dc2626'; bg = '#fee2e2'; color = '#991b1b'; label = 'Dipesan'; }
            else if (past) { border = '#d1d5db'; bg = '#f3f4f6'; color = '#9ca3af'; label = 'Lewat'; }
            else if (isSelected) { border = '#15803d'; bg = '#bbf7d0'; color = '#14532d'; label = 'Dipilih'; }

            btn.style.borderColor = border;
            btn.style.background = bg;
            btn.style.color = color;
            btn.style.cursor = btn.disabled ? 'not-allowed' : 'pointer';
            btn.innerHTML = `<div style="font-weight:800;font-size:13px">${slot.start_time}</div><div style="font-size:11px;opacity:.9">${formatRupiah(slot.price)}</div><div style="font-size:10px;font-weight:700;margin-top:2px">${label}</div>`;

            if (!btn.disabled) {
                btn.addEventListener('click', () => {
                    if (selected.has(slot.start_time)) selected.delete(slot.start_time);
                    else selected.add(slot.start_time);
                    render();
                    updateSummary();
                });
            }

            grid.appendChild(btn);
        });

        updateSummary();
    }

    async function load() {
        loading = true;
        selected.clear();
        if (submitButton) submitButton.disabled = true;
        grid.innerHTML = '<small>Memuat jadwal...</small>';
        endDisplay.textContent = 'Memuat ketersediaan dan harga...';
        endDisplay.style.color = '#64748b';

        try {
            const response = await fetch(url + '?date=' + encodeURIComponent(dateInput.value), {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Gagal mengambil jadwal.');
            const data = await response.json();

            slots = Array.isArray(data.slots) ? data.slots : [];
            loading = false;

            if (data.is_operating_day === false) {
                grid.innerHTML = '<small style="color:#dc2626">Venue tidak beroperasi pada tanggal ini.</small>';
                if (submitButton) submitButton.disabled = true;
                endDisplay.textContent = 'Pilih tanggal lain.';
                endDisplay.style.color = '#dc2626';
                updateSummary();
                return;
            }

            render();
        } catch (error) {
            loading = false;
            slots = [];
            grid.innerHTML = '<small style="color:#dc2626">Jadwal gagal dimuat. Silakan ubah tanggal atau muat ulang halaman.</small>';
            endDisplay.textContent = 'Booking tidak dapat dilakukan karena jadwal gagal dimuat.';
            endDisplay.style.color = '#dc2626';
            if (submitButton) submitButton.disabled = true;
            updateSummary();
        }
    }

    dateInput.addEventListener('change', load);
    load();
})();



// ========================================
// 2. JAVASCRIPT SLIDER FOTO LAPANGAN
// ========================================

document.querySelectorAll('[data-user-slider]').forEach((slider) => {

    const slides = [
        ...slider.querySelectorAll('.u-gallery-slide')
    ];

    const dots = [
        ...slider.querySelectorAll('[data-user-dot]')
    ];

    const current = slider.querySelector('[data-user-current]');

    const prev = slider.querySelector('[data-user-prev]');

    const next = slider.querySelector('[data-user-next]');

    // Tidak menjalankan slider jika foto hanya satu
    if (slides.length <= 1) {
        return;
    }

    let index = 0;

    let autoSlide;


    // Menampilkan foto berdasarkan index
    function showSlide(position) {

        index = (position + slides.length) % slides.length;

        slides.forEach((slide, i) => {

            slide.classList.toggle('active', i === index);

        });

        dots.forEach((dot, i) => {

            dot.classList.toggle('active', i === index);

        });

        if (current) {

            current.textContent = index + 1;

        }

    }


    // Slider otomatis setiap 4 detik
    function startAutoSlide() {

        clearInterval(autoSlide);

        autoSlide = setInterval(() => {

            showSlide(index + 1);

        }, 4000);

    }


    // Mengulang timer otomatis
    function resetAutoSlide() {

        startAutoSlide();

    }


    // Tombol foto sebelumnya
    prev?.addEventListener('click', () => {

        showSlide(index - 1);

        resetAutoSlide();

    });


    // Tombol foto berikutnya
    next?.addEventListener('click', () => {

        showSlide(index + 1);

        resetAutoSlide();

    });


    // Tombol dots
    dots.forEach((dot, i) => {

        dot.addEventListener('click', () => {

            showSlide(i);

            resetAutoSlide();

        });

    });


    // Berhenti otomatis ketika mouse berada di galeri
    slider.addEventListener('mouseenter', () => {

        clearInterval(autoSlide);

    });


    // Jalankan kembali ketika mouse keluar
    slider.addEventListener('mouseleave', startAutoSlide);


    // Tampilkan foto pertama
    showSlide(0);

    // Jalankan autoplay
    startAutoSlide();

});

</script>

@endpush

@endsection
