@extends('layouts.admin', ['title' => $mode === 'create' ? 'Tambah User' : 'Edit User', 'heading' => $mode === 'create' ? 'Tambah User' : 'Edit User'])

@section('content')
<form class="form-card" action="{{ $mode === 'create' ? route('admin.users.store') : route('admin.users.update', $user) }}" method="POST">
    @csrf
    @if($mode === 'edit')
        @method('PUT')
    @endif

    <div class="grid-2-form">
        <div class="form-group">
            <label>Nama</label>
            <input class="input-ui" name="name" value="{{ old('name', $user->name) }}" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input class="input-ui" type="email" name="email" value="{{ old('email', $user->email) }}" required>
        </div>
        <div class="form-group">
            <label>No HP</label>
            <input class="input-ui" name="phone" value="{{ old('phone', $user->phone) }}">
        </div>
        <div class="form-group">
            <label>Poin</label>
            <input class="input-ui" type="number" min="0" name="points" value="{{ old('points', $user->points ?? 0) }}">
        </div>
        <div class="form-group">
            <label>Role</label>
            @if($mode === 'edit' && $user->role === 'superadmin')
                <input type="hidden" name="role" value="superadmin">
                <input class="input-ui" value="Superadmin" disabled>
                <small class="form-help">Role Superadmin tidak dapat diubah dari menu ini.</small>
            @else
                @php
                    $ownsVenue = $mode === 'edit' && \App\Models\Venue::where('owner_admin_id', $user->id)->exists();
                    $roleOptions = ['user' => 'User', 'venue_admin' => 'Admin Venue'];
                @endphp
                <select class="select-ui" name="role" @if($ownsVenue) disabled @endif>
                    @foreach($roleOptions as $value => $label)
                        <option value="{{ $value }}" {{ old('role', $user->role ?? 'user') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if($ownsVenue)
                    <input type="hidden" name="role" value="venue_admin">
                    <small class="form-help">Role Admin Venue terkunci karena akun ini sudah memiliki venue. Alihkan kepemilikan venue terlebih dahulu untuk mengubah role.</small>
                @elseif($mode === 'create' && old('role', $user->role ?? 'user') === 'venue_admin')
                    <small class="form-help">Admin Venue mengelola venue miliknya. Setelah akun dibuat, kaitkan akun ini ke venue melalui menu Manajemen Venue.</small>
                @else
                    <small class="form-help">Pilih User untuk pengguna umum atau Admin Venue untuk pengelola venue. Superadmin tidak dapat dibuat dari menu ini.</small>
                @endif
            @endif
        </div>
        <div class="form-group">
            <label>Status</label>
            <select class="select-ui" name="status">
                @foreach(['Aktif', 'Nonaktif'] as $status)
                    <option value="{{ $status }}" {{ old('status', $user->status ?? 'Aktif') === $status ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="form-group">
        <label>{{ $mode === 'create' ? 'Password' : 'Password Baru' }}</label>
        <input class="input-ui" type="password" name="password" {{ $mode === 'create' ? 'required' : '' }} placeholder="{{ $mode === 'edit' ? 'Kosongkan jika tidak diubah' : '' }}">
    </div>

    <div class="form-actions-right">
        <a class="btn-action-soft btn-soft-slate" href="{{ route('admin.users') }}">Batal</a>
        <button class="btn-ui btn-green" type="submit">{{ $mode === 'create' ? 'Tambah User' : 'Update User' }}</button>
    </div>
</form>
@endsection
