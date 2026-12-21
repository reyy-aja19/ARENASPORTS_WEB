@extends('layouts.admin', ['title' => 'Detail Venue', 'heading' => 'Detail Venue'])

@section('content')
<div class="dashboard-hero surface dashboard-hero-clean" style="margin-bottom:20px;">
    <div>
        <span class="eyebrow">Manajemen Venue</span>
        <h2>{{ $venue->name }}</h2>
        <p style="margin:5px 0 0;color:#5d7266;font-size:13px;">
            {{ $venue->address ?: 'Alamat belum diisi' }}
            @if($venue->owner) - Owner: {{ $venue->owner->name }} @endif
        </p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('admin.venues.manage.courts', $venue) }}" class="btn-action-soft btn-soft-slate">
            <i class="fa-solid fa-futbol"></i> Detail Lapangan
        </a>
        <form method="POST" action="{{ route('admin.venues.manage.delete', $venue) }}" data-confirm="Hapus venue ini secara permanen? Lapangan di dalamnya juga akan dihapus." data-confirm-title="Hapus Venue Permanen" data-confirm-variant="danger" data-confirm-button="Ya, Hapus Permanen">
            @csrf
            @method('DELETE')
            <button class="btn-action-soft btn-soft-rose" type="submit">
                <i class="fa-solid fa-trash"></i> Hapus Venue
            </button>
        </form>
        <a href="{{ route('admin.venues.manage') }}" class="btn-action-soft btn-soft-slate">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-vector-square"></i></div><div class="label">Total Lapangan</div><div class="value">{{ $courts->count() }}</div></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div><div class="label">Lapangan Aktif</div><div class="value">{{ $courts->filter(fn ($court) => $court->is_bookable)->count() }}</div></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-store"></i></div><div class="label">Status Venue</div><div class="value" style="font-size:18px;">{{ $venue->operational_status ?: ($venue->status ?? '-') }}</div></div>
</div>

<div style="margin-bottom:16px;">
    <h3 style="margin:0;font-size:18px;color:#143e26;"><i class="fa-solid fa-store"></i> Profil Venue</h3>
    <p style="margin:6px 0 0;color:#718078;font-size:13px;">Edit informasi venue langsung dari halaman manajemen venue.</p>
</div>

@include('admin.partials.venue-profile-form', [
    'context' => 'superadmin_manage',
    'updateAction' => route('admin.venues.manage.update', $venue),
    'deleteAction' => route('admin.venues.manage.delete', $venue),
])
@endsection
