@extends('layouts.admin', ['title' => 'Edit Reward', 'heading' => 'Edit Reward'])


@section('head')
<style>
.reward-edit-wrap{max-width:1050px;margin:0 auto}.reward-edit-hero{padding:20px 23px;border-radius:17px;background:linear-gradient(120deg,#075f3d,#0d8a59);color:#fff;margin-bottom:17px}.reward-edit-hero h2{margin:0 0 5px;font-size:20px}.reward-edit-hero p{margin:0;color:#d1fae5;font-size:13px}.reward-edit-form{background:#fff;border:1px solid #e5eee9;border-radius:17px;padding:20px;display:grid;gap:15px}.reward-edit-form .grid-2-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.reward-edit-form .form-group{min-width:0}.reward-edit-form .form-group label{display:block;margin-bottom:7px;font-size:12px;font-weight:700;color:#385548}.reward-edit-form .input-ui,.reward-edit-form .select-ui,.reward-edit-form .textarea-ui{width:100%;max-width:100%;box-sizing:border-box}.reward-edit-form .preview-shell{padding:14px;border:1px dashed #cbded2;border-radius:13px;background:#f8fbf9}.reward-edit-form .preview-img{max-width:100%;border-radius:10px}.reward-edit-form .form-actions-right{display:flex;justify-content:flex-end;gap:9px;flex-wrap:wrap;padding-top:5px}
@media(max-width:600px){.reward-edit-form{padding:14px}.reward-edit-form .grid-2-form{grid-template-columns:1fr}.reward-edit-hero{padding:18px}}
</style>
</div>
@endsection

@section('content')
<div class="reward-edit-wrap"><div class="reward-edit-hero"><h2><i class="fa-solid fa-pen-to-square"></i> Edit Reward</h2><p>Perbarui informasi voucher, poin yang dibutuhkan, dan cakupan venue.</p></div>
@if($errors->any())
    <div class="flash flash-error" style="margin-bottom:14px;">
        <strong>Gagal memperbarui reward:</strong>
        <ul style="margin:8px 0 0 18px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form class="reward-edit-form" action="{{ route('admin.rewards.update', $reward) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="grid-2-form">
        <div class="form-group">
            <label>Judul Reward</label>
            <input class="input-ui" name="title" value="{{ old('title', $reward->title) }}" required>
        </div>
        <div class="form-group">
            <label>Poin</label>
            <input class="input-ui" type="number" name="points_required" value="{{ old('points_required', $reward->points_required) }}" required>
        </div>
        <div class="form-group">
            <label>Badge</label>
            <input class="input-ui" name="badge" value="{{ old('badge', $reward->badge) }}">
        </div>
        <div class="form-group">
            <label>Status</label>
            <select class="select-ui" name="status">
                @foreach(['Aktif', 'Nonaktif'] as $status)
                    <option value="{{ $status }}" {{ old('status', $reward->status) === $status ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="grid-column:1 / -1;">
            <label>Berlaku di Venue</label>
            <select class="select-ui" name="venue_id">
                <option value="">Global / Semua venue</option>
                @foreach(($venues ?? collect()) as $venue)
                    <option value="{{ $venue->id }}" @selected((string) old('venue_id', $reward->venue_id) === (string) $venue->id)>{{ $venue->name }}</option>
                @endforeach
            </select>
            <small class="muted">Pilih venue jika reward ini hanya dapat diverifikasi/digunakan di venue tertentu.</small>
        </div>
    </div>

    <div class="form-group">
        <label>Deskripsi</label>
        <textarea class="textarea-ui" name="description">{{ old('description', $reward->description) }}</textarea>
    </div>

    <div class="form-group preview-shell {{ $reward->image ? 'has-image' : '' }}">
        <label>Foto Saat Ini</label>
        @if($reward->image && file_exists(public_path($reward->image)))
            <img id="reward-preview-image" class="preview-img" style="max-height:180px; object-fit:contain;" src="{{ asset($reward->image) }}" alt="{{ $reward->title }}">
        @else
            <div id="reward-preview-placeholder" class="reward-banner">{{ $reward->badge ?: 'Reward' }}</div>
            <img id="reward-preview-image" class="preview-img" style="display:none; max-height:180px; object-fit:contain;" alt="Preview Reward">
        @endif
    </div>

    <div class="form-group">
        <label>Ganti Foto Reward</label>
        <input class="input-ui" type="file" accept="image/png,image/jpeg,image/jpg,image/webp,image/svg+xml" name="image" data-preview="reward-preview-image">
        <small class="muted">Format: JPG, PNG, WEBP, atau SVG (Maks. 5 MB). Biarkan kosong jika tidak ingin mengubah foto.</small>
    </div>

    <div class="form-actions-right">
        <a class="btn-ui btn-gray" href="{{ route('admin.rewards') }}">Batal</a>
        <button class="btn-ui btn-green" type="submit">Update Reward</button>
    </div>
</form>
</div>
@endsection
