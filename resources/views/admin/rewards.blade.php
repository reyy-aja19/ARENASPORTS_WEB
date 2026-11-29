@extends('layouts.admin', ['title' => 'Poin Penukaran', 'heading' => 'Poin & Voucher'])
@section('head')
<style>
.reward-page{display:grid;gap:19px}.reward-hero{padding:23px 25px;border-radius:19px;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}.reward-hero h2{margin:0 0 5px;font-size:21px}.reward-hero p{margin:0;color:#d1fae5;font-size:13px}.reward-kpis{display:flex;gap:9px;flex-wrap:wrap}.reward-kpis span{padding:9px 12px;border-radius:11px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.18);font-size:12px}.reward-section{background:#fff;border:1px solid #e5eee9;border-radius:17px;padding:19px}.reward-section-title{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:15px}.reward-section-title h3{margin:0;color:#173e2d;font-size:16px}.reward-section-title p{margin:4px 0 0;color:#829087;font-size:12px}.reward-create{display:grid;gap:13px}.reward-create .form-group{min-width:0}.reward-create .grid-4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}.reward-create .grid-2-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.reward-create .form-group label{display:block;margin-bottom:7px;font-weight:700;color:#385548;font-size:12px}.reward-create .input-ui,.reward-create .select-ui,.reward-create .textarea-ui{width:100%;max-width:100%;box-sizing:border-box}.reward-create .textarea-ui{min-height:88px}.reward-create .muted{display:block;margin-top:5px;font-size:11px;line-height:1.5}.reward-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}.reward-grid .reward-card{background:#fff;border:1px solid #e4eee8;border-radius:16px;padding:14px;box-shadow:0 5px 18px rgba(15,60,39,.04);min-width:0;display:flex;flex-direction:column;gap:8px}.reward-grid .reward-photo,.reward-grid .reward-banner{width:100%;height:145px;object-fit:cover;border-radius:12px;background:#eaf7ef}.reward-grid .reward-banner{display:grid;place-items:center;color:#087847;font-weight:800;font-size:20px}.reward-name{font-weight:800;font-size:14px;color:#173e2d}.reward-info{font-size:12px;color:#718078;line-height:1.8}.reward-actions{display:flex;justify-content:flex-end;gap:7px;flex-wrap:wrap;margin-top:auto;padding-top:5px}.reward-actions .btn-ui{font-size:11px;padding:7px 10px}.reward-table{overflow-x:auto;border:1px solid #e5eee9;border-radius:14px}.reward-table table{width:100%;min-width:850px;border-collapse:collapse}.reward-table th{background:#f4faf6;color:#567264;font-size:11px;text-transform:uppercase;letter-spacing:.04em}.reward-table td,.reward-table th{padding:12px 13px;border-bottom:1px solid #edf2ef;text-align:left;vertical-align:middle}.reward-table tbody tr:hover{background:#fbfefc}.reward-status{display:inline-flex;padding:6px 9px;border-radius:99px;background:#e8f7ef;color:#087847;font-size:11px;font-weight:700}.reward-status.pending{background:#fff4df;color:#946200}.reward-qr{background:#fff;padding:6px;border:1px solid #e5e7eb;border-radius:9px;display:inline-block;margin-bottom:4px}.reward-empty{padding:27px;text-align:center;color:#829087;background:#f8fbf9;border-radius:12px}
@media(max-width:900px){.reward-create .grid-4{grid-template-columns:repeat(2,minmax(0,1fr))}.reward-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.reward-create .grid-4,.reward-create .grid-2-form,.reward-grid{grid-template-columns:1fr}.reward-section{padding:14px}.reward-hero{padding:19px}.reward-grid .reward-photo,.reward-grid .reward-banner{height:175px}}
</style>
@endsection
@section('content')
@php
    $rewardCount = collect($rewards);
    $redemptionCount = collect($redemptions);
    $activeRewardCount = $rewardCount->where('status', 'Aktif')->count();
    $pendingRedemptionCount = $redemptionCount->where('status', '!=', 'Diverifikasi')->count();
@endphp
<div class="reward-page">
<section class="reward-hero"><div><h2><i class="fa-solid fa-gift"></i> Poin & Voucher</h2><p>Kelola hadiah, kebutuhan poin, venue, dan verifikasi penukaran pengguna.</p></div><div class="reward-kpis"><span><i class="fa-solid fa-ticket"></i> {{ $rewardCount->count() }} reward</span><span><i class="fa-solid fa-circle-check"></i> {{ $activeRewardCount }} aktif</span><span><i class="fa-solid fa-hourglass-half"></i> {{ $pendingRedemptionCount }} menunggu verifikasi</span></div></section>

@php
    $adminId = (int) session('admin_user_id');
    $canManageReward = fn ($reward) => ($isSuperadmin ?? false) || (int) $reward->owner_admin_id === $adminId;
@endphp

@if($errors->any())
    <div class="flash flash-error" style="margin-bottom:14px;">
        <strong>Gagal menyimpan reward:</strong>
        <ul style="margin:8px 0 0 18px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="reward-section"><div class="reward-section-title"><div><h3><i class="fa-solid fa-plus-circle" style="color:#07834f"></i> Tambah Reward Baru</h3><p>Buat voucher atau hadiah yang dapat ditukar menggunakan poin.</p></div></div><form class="compact-form reward-create" action="{{ route('admin.rewards.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="grid-4">
        <div class="form-group">
            <label>Judul Reward</label>
            <input class="input-ui" name="title" value="{{ old('title') }}" required maxlength="255">
        </div>
        <div class="form-group">
            <label>Poin</label>
            <input class="input-ui" type="number" name="points_required" value="{{ old('points_required') }}" required min="0" step="1">
        </div>
        <div class="form-group">
            <label>Badge</label>
            <input class="input-ui" name="badge" value="{{ old('badge') }}" maxlength="50" placeholder="Contoh: voucher">
        </div>
        <div class="form-group">
            <label>Status</label>
            <select class="select-ui" name="status" required>
                <option value="Aktif" @selected(old('status', 'Aktif') === 'Aktif')>Aktif</option>
                <option value="Nonaktif" @selected(old('status') === 'Nonaktif')>Nonaktif</option>
            </select>
        </div>
    </div>
    <div class="grid-2-form">
        <div class="form-group">
            <label>Berlaku di Venue</label>
            <select class="select-ui" name="venue_id">
                <option value="">Global / Semua venue</option>
                @foreach(($venues ?? collect()) as $venue)
                    <option value="{{ $venue->id }}" @selected((string) old('venue_id') === (string) $venue->id)>{{ $venue->name }}</option>
                @endforeach
            </select>
            <small class="muted">Kosongkan jika reward ini berlaku umum. Jika dipilih, user akan melihat reward ini berlaku di venue tersebut.</small>
        </div>
        <div class="form-group">
            <label>Gambar Reward</label>
            <input class="input-ui" type="file" accept="image/png,image/jpeg,image/jpg,image/webp,image/svg+xml" name="image" data-preview="reward-create-preview">
            <small class="muted">Format: JPG, PNG, WEBP, atau SVG (Maks. 5 MB).</small>
        </div>
    </div>
    <div class="form-group">
        <label>Deskripsi</label>
        <textarea class="textarea-ui" name="description" placeholder="Jelaskan manfaat reward, syarat penggunaan, atau cara penukaran.">{{ old('description') }}</textarea>
    </div>
    <div class="form-group preview-shell"><label>Preview Gambar</label><img id="reward-create-preview" class="preview-img" style="display:none; max-height:180px; object-fit:contain;" alt="Preview Reward"></div>
    <div style="display:flex; justify-content:flex-end;"><button class="btn-ui btn-green" type="submit">Tambah Reward</button></div>
</form></section>

<section class="reward-section"><div class="reward-section-title"><div><h3><i class="fa-solid fa-tags" style="color:#07834f"></i> Daftar Reward</h3><p>Daftar hadiah dan pengaturan kepemilikannya.</p></div></div><div class="reward-grid">
    @forelse($rewards as $reward)
        @php $manageable = $canManageReward($reward); @endphp
        <div class="reward-card">
            @if($reward->image && file_exists(public_path($reward->image)))
                <img class="reward-photo" src="{{ asset($reward->image) }}" alt="{{ $reward->title }}">
            @else
                <div class="reward-banner">{{ $reward->badge ?: 'Reward' }}</div>
            @endif
            <div class="reward-name">{{ $reward->title }}</div>
            <div class="reward-info"><strong style="color:#087847">{{ number_format($reward->points_required) }} Poin</strong><br>Status: <span class="reward-status">{{ $reward->status }}</span><br>Berlaku: {{ $reward->venue?->name ?? 'Global / Semua venue' }}<br>Pemilik: {{ $reward->owner?->name ?? 'ArenaSports' }}</div>
            <div class="reward-actions">
                @if($manageable)
                    <a class="btn-ui btn-green" href="{{ route('admin.rewards.edit', $reward) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.rewards.toggle', $reward) }}">@csrf<button class="btn-ui btn-gray" type="submit">Toggle</button></form>
                    <form method="POST" action="{{ route('admin.rewards.delete', $reward) }}" onsubmit="return confirm('Hapus reward ini?')">@csrf @method('DELETE')<button class="btn-ui btn-red" type="submit">Hapus</button></form>
                @else
                    <span class="muted" style="font-size:12px;">Reward milik admin lain</span>
                @endif
            </div>
        </div>
    @empty
        <div class="reward-empty" style="grid-column:1/-1">Belum ada reward yang dibuat.</div>
    @endforelse
</div></section>

<section class="reward-section"><div class="reward-section-title"><div><h3><i class="fa-solid fa-clock-rotate-left" style="color:#07834f"></i> Riwayat Penukaran</h3><p>Pantau kode QR dan verifikasi penggunaan voucher.</p></div><span class="muted" style="font-size:12px">{{ $redemptionCount->count() }} penukaran</span></div><div class="reward-table">
    <table>
        <thead><tr><th>No</th><th>Tanggal</th><th>User</th><th>Hadiah</th><th>Berlaku di</th><th>Kode QR</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse($redemptions as $i => $item)
            @php
                $adminId = (int) session('admin_user_id');
                $canVerify = ($isSuperadmin ?? false) || (int) ($item->owner_admin_id ?? $item->reward?->owner_admin_id) === $adminId;
            @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>
                    {{ optional($item->redeemed_at)->format('d M Y H:i') }}
                    @if($item->verified_at)
                        <div class="muted" style="font-size:11px;">Diverifikasi: {{ $item->verified_at->format('d M Y H:i') }}</div>
                    @endif
                </td>
                <td>{{ $item->user?->name }}</td>
                <td>{{ $item->reward?->title }}</td>
                <td>{{ $item->venue?->name ?? $item->reward?->venue?->name ?? 'Global' }}</td>
                <td>
                    @if($item->qr_code)
                        @php
                            $qrText = "ArenaSports Penukaran Reward\n"
                                . "Hadiah: " . ($item->reward?->title ?? 'Reward') . "\n"
                                . "Kode: " . ($item->qr_code ?? '-') . "\n"
                                . "Berlaku: " . ($item->venue?->name ?? $item->reward?->venue?->name ?? 'Global') . "\n"
                                . "User: " . ($item->user?->name ?? '-');
                        @endphp
                        <div class="reward-qr">
                            <img loading="lazy" width="96" height="96" style="display:block;width:96px;height:96px;image-rendering:pixelated" src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=10&ecc=M&data={{ urlencode($qrText) }}" alt="QR {{ $item->qr_code }}">
                        </div>
                        <div style="font-size:11px;color:#475569;word-break:break-all">{{ $item->qr_code }}</div>
                    @else
                        -
                    @endif
                </td>
                <td><span class="reward-status {{ $item->status === 'Diverifikasi' ? '' : 'pending' }}">{{ $item->status }}</span></td>
                <td>
                    @if($canVerify && $item->status !== 'Diverifikasi')
                        <form method="POST" action="{{ route('admin.redemptions.verify', $item) }}" onsubmit="return confirm('Verifikasi penukaran reward ini?')">
                            @csrf
                            <button class="btn-ui btn-green" type="submit">Verifikasi</button>
                        </form>
                    @elseif($item->status === 'Diverifikasi')
                        <span class="muted" style="font-size:12px;">Sudah diverifikasi</span>
                    @else
                        <span class="muted" style="font-size:12px;">-</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="8"><div class="reward-empty">Belum ada riwayat penukaran.</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div></section>
</div>
@endsection
