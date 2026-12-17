@extends('layouts.admin', ['title' => 'Profil', 'heading' => 'Profil'])
@section('content')
@php
    $initial = strtoupper(substr($profile->name ?? 'A', 0, 1));
    $fallbackAdminPhoto = "data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22180%22 height=%22180%22 viewBox=%220 0 180 180%22%3E%3Crect width=%22180%22 height=%22180%22 rx=%2236%22 fill=%22%230fa741%22/%3E%3Ctext x=%2250%25%22 y=%2258%25%22 font-size=%2270%22 text-anchor=%22middle%22 fill=%22white%22 font-family=%22Arial%22%3E{$initial}%3C/text%3E%3C/svg%3E";
    $currentPhoto = $profile->profile_photo_url ?? ($profile->profile_photo ? (str_starts_with($profile->profile_photo, 'profiles/') ? asset('storage/'.$profile->profile_photo) : asset($profile->profile_photo)) : $fallbackAdminPhoto);
    $hasCustomPhoto = !empty($profile->profile_photo);
@endphp
<form class="form-card profile-card" method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
    @csrf
    <div class="profile-top">
        <div class="profile-photo preview-shell has-image">
            <img id="admin-photo-preview" src="{{ $currentPhoto }}" alt="{{ $profile->name }}" data-fallback="{{ $fallbackAdminPhoto }}">
        </div>
        <div style="font-size:28px; font-weight:700;">Profil Admin</div>
        <div class="muted" style="margin-top:4px;">Foto admin bisa diganti langsung dari panel ini.</div>
    </div>

    <div class="form-group">
        <label>Foto Admin</label>
        <input class="input-ui" id="admin_profile_photo" name="profile_photo" type="file" accept="image/*" data-preview="admin-photo-preview">
        <input type="hidden" name="remove_profile_photo" id="remove_profile_photo" value="0">
        @if($hasCustomPhoto)
            <div id="adminPhotoRemoveWrap" style="margin-top:10px; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <button type="button" id="adminMarkRemovePhotoBtn" class="btn-ui" style="padding:9px 12px; border:1px solid #f1c7c7; background:#fff5f5; color:#b42318; font-size:12px;">
                    <i class="fa-regular fa-trash-can"></i> Hapus Foto Profil
                </button>
                <button type="button" id="adminUndoRemovePhotoBtn" class="btn-ui" style="display:none; padding:9px 12px; font-size:12px;">
                    <i class="fa-solid fa-rotate-left"></i> Batalkan hapus
                </button>
            </div>
            <div id="adminPhotoRemoveNote" style="display:none; margin-top:10px; padding:10px 12px; border-radius:12px; background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; font-size:12px; line-height:1.6;">
                Foto akan dihapus saat kamu klik <strong>Simpan Profil</strong>. Kamu masih bisa membatalkan sebelum menyimpan.
            </div>
        @endif
    </div>

    <div class="form-group"><label>Nama Lengkap</label><div class="inline-form-icon"><div class="inline-icon"><i class="fa-regular fa-user"></i></div><input class="input-ui" name="name" value="{{ old('name', $profile->name) }}"></div></div>
    <div class="form-group"><label>Email</label><div class="inline-form-icon"><div class="inline-icon"><i class="fa-regular fa-envelope"></i></div><input class="input-ui" name="email" value="{{ old('email', $profile->email) }}"></div></div>
    <div class="form-group"><label>No Handphone</label><div class="inline-form-icon"><div class="inline-icon"><i class="fa-solid fa-phone"></i></div><input class="input-ui" name="phone" value="{{ old('phone', $profile->phone) }}"></div></div>
    <div style="display:flex; justify-content:flex-end;"><button class="btn-ui btn-green" type="submit">Simpan Profil</button></div>
</form>

<script>
(() => {
    const input = document.getElementById('admin_profile_photo');
    const preview = document.getElementById('admin-photo-preview');
    const removeInput = document.getElementById('remove_profile_photo');
    const markRemoveBtn = document.getElementById('adminMarkRemovePhotoBtn');
    const undoRemoveBtn = document.getElementById('adminUndoRemovePhotoBtn');
    const removeNote = document.getElementById('adminPhotoRemoveNote');
    if (!input || !preview || !removeInput) return;

    const fallback = preview.dataset.fallback || preview.getAttribute('src') || '';
    const originalSrc = preview.getAttribute('src') || '';
    const hadOriginal = @json($hasCustomPhoto);

    const setRemoveState = (marked) => {
        removeInput.value = marked ? '1' : '0';
        if (removeNote) removeNote.style.display = marked ? 'block' : 'none';
        if (markRemoveBtn) markRemoveBtn.style.display = marked ? 'none' : 'inline-flex';
        if (undoRemoveBtn) undoRemoveBtn.style.display = marked ? 'inline-flex' : 'none';
        if (marked) {
            if (preview.dataset.objectUrl) {
                URL.revokeObjectURL(preview.dataset.objectUrl);
                delete preview.dataset.objectUrl;
            }
            preview.src = fallback;
        } else if (hadOriginal) {
            preview.src = originalSrc;
        }
    };

    if (markRemoveBtn) {
        markRemoveBtn.addEventListener('click', async () => {
            const ok = await window.asConfirm({
                title: 'Hapus Foto Profil',
                message: 'Hapus foto profil ini? Foto akan dihapus setelah kamu menyimpan profil.',
                variant: 'danger',
                confirmText: 'Ya, Hapus Foto'
            });
            if (!ok) return;
            input.value = '';
            setRemoveState(true);
        });
    }

    if (undoRemoveBtn) {
        undoRemoveBtn.addEventListener('click', () => setRemoveState(false));
    }

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return;
        removeInput.value = '0';
        if (removeNote) removeNote.style.display = 'none';
        if (markRemoveBtn) markRemoveBtn.style.display = 'inline-flex';
        if (undoRemoveBtn) undoRemoveBtn.style.display = 'none';
        // Preview foto baru ditangani oleh handler global layout admin.
    });
})();
</script>
@endsection
