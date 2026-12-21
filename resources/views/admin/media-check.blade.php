@extends('layouts.admin', ['title' => 'Cek Cloudinary', 'heading' => 'Cek Cloudinary'])

@section('content')
@php
    $ok = $status['configured'];
@endphp

<div class="data-table" style="padding:20px;margin-bottom:16px;">
    <h3 style="margin:0 0 6px;">Status penyimpanan media</h3>
    <p class="muted" style="margin:0 0 16px;">
        Halaman ini memeriksa apakah aplikasi di server ini benar-benar membaca kredensial
        Cloudinary. Jika tidak aktif, semua foto akan disimpan di disk container dan hilang
        setiap kali deploy.
    </p>

    <div style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
        <div style="padding:14px 18px;border-radius:10px;font-weight:700;
            background:{{ $ok ? '#e7f7ee' : '#fdeaea' }};color:{{ $ok ? '#0b7040' : '#b42318' }};">
            <i class="fa-solid {{ $ok ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
            Cloudinary: {{ $ok ? 'AKTIF' : 'BELUM AKTIF' }}
        </div>

        @if($status['cloud_name'])
            <div style="padding:14px 18px;border-radius:10px;background:#eef4ff;color:#1d3f8f;font-weight:600;">
                Cloud name dipakai: {{ $status['cloud_name'] }}
                @if($status['source'] === 'url')
                    <span style="opacity:.75;font-weight:500;">(dari CLOUDINARY_URL)</span>
                @elseif($status['source'] === 'env')
                    <span style="opacity:.75;font-weight:500;">(dari variabel terpisah)</span>
                @endif
            </div>
        @endif
    </div>

    @if($status['mismatch'])
        <div class="flash flash-error" style="margin-top:0;margin-bottom:16px;">
            <strong>Nama cloud tidak cocok.</strong>
            <code>CLOUDINARY_CLOUD_NAME</code> = <strong>{{ $status['env_cloud_name'] }}</strong>,
            sedangkan cloud name di <code>CLOUDINARY_URL</code> = <strong>{{ $status['url_cloud_name'] }}</strong>.
            Aplikasi akan mencoba keduanya saat upload. Kalau dua-duanya tetap gagal,
            samakan dengan <strong>Cloud name</strong> di dashboard Cloudinary
            (Console → Dashboard → Product Environment).
        </div>
    @endif

    @if(count($status['sets']) > 1)
        <div class="flash flash-success" style="margin-top:0;margin-bottom:16px;">
            Terdeteksi {{ count($status['sets']) }} set kredensial:
            @foreach($status['sets'] as $set)
                <code>{{ $set['source'] === 'url' ? 'CLOUDINARY_URL' : 'variabel terpisah' }} = {{ $set['cloud_name'] }}</code>@if(! $loop->last), @endif
            @endforeach
            — aplikasi mencoba semuanya saat upload.
        </div>
    @endif

    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr>
                <th style="text-align:left;padding:8px;border-bottom:1px solid #e5e7eb;">Variabel</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid #e5e7eb;">Terbaca aplikasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($status['env'] as $name => $present)
                <tr>
                    <td style="padding:8px;border-bottom:1px solid #f1f3f5;"><code>{{ $name }}</code></td>
                    <td style="padding:8px;border-bottom:1px solid #f1f3f5;color:{{ $present ? '#0b7040' : '#b42318' }};font-weight:700;">
                        {{ $present ? 'Ada' : 'Tidak ada / kosong' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if(! $ok && ! empty($status['missing']))
        <div class="flash flash-error" style="margin-top:16px;">
            Yang belum terbaca: {{ implode(', ', $status['missing']) }}.
            Pastikan variabel ditambahkan di <strong>service aplikasi</strong> (bukan service database),
            lalu lakukan <strong>Redeploy</strong>.
        </div>
    @endif
</div>

<div class="data-table" style="padding:20px;">
    <h3 style="margin:0 0 6px;">Uji upload ke Cloudinary</h3>
    <p class="muted" style="margin:0 0 16px;">
        Tombol ini mengunggah gambar uji 1x1 piksel ke Cloudinary, lalu menghapusnya lagi.
        Kalau berhasil, artinya upload foto venue/lapangan akan aman setelah deploy.
    </p>

    <form method="POST" action="{{ route('admin.media-check.test') }}">
        @csrf
        <button class="btn-action-soft btn-soft-emerald" type="submit">
            <i class="fa-solid fa-cloud-arrow-up"></i> Jalankan uji upload
        </button>
    </form>

    @if(is_array($test))
        <div style="margin-top:18px;padding:14px 18px;border-radius:10px;
            background:{{ ! empty($test['ok']) ? '#e7f7ee' : '#fdeaea' }};
            color:{{ ! empty($test['ok']) ? '#0b7040' : '#b42318' }};">
            @if(! empty($test['ok']))
                <strong><i class="fa-solid fa-circle-check"></i> Upload ke Cloudinary berhasil.</strong>
                <div style="margin-top:6px;word-break:break-all;font-size:13px;">{{ $test['url'] ?? '' }}</div>
            @else
                <strong><i class="fa-solid fa-circle-xmark"></i> Upload ke Cloudinary gagal.</strong>
                <div style="margin-top:6px;word-break:break-word;font-size:13px;">{{ $test['error'] ?? 'Tidak diketahui.' }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
