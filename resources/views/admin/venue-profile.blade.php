@extends('layouts.admin', [
    'title' => 'Profil Venue',
    'heading' => 'Profil Venue'
])

@section('content')
@include('admin.partials.venue-profile-form', [
    'context' => 'venue_admin',
    'updateAction' => route('admin.venue-profile.update'),
    'deleteAction' => route('admin.venue-profile.destroy'),
])

@if($venue)
<div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap">
    <a href="{{ route('user.venues.show', $venue) }}" target="_blank" style="display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;border:1px solid #d1e7db;background:#f3fbf7;color:#166534;font-weight:700;text-decoration:none">
        <i class="fa-solid fa-eye"></i> Preview Halaman Venue (Publik)
    </a>
</div>
<div style="margin-top:24px;background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:24px;box-shadow:0 8px 24px rgba(15,23,42,.04)">
    <div style="display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:18px">
        <div>
            <h3 style="margin:0 0 6px;font-size:20px;color:#123d2c">Blokir Jadwal</h3>
            <p style="margin:0;color:#6b7280;font-size:14px">Tutup slot tertentu agar tidak bisa dipesan user. Booking aktif/pending tidak boleh diblokir.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.schedule-blocks.store') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end">
        @csrf
        <div>
            <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px">Lapangan (opsional)</label>
            <select name="lapangan_id" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px">
                <option value="">Semua lapangan venue</option>
                @foreach(($courts ?? collect()) as $court)
                    <option value="{{ $court->id }}">{{ $court->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px">Tanggal</label>
            <input type="date" name="block_date" min="{{ now()->toDateString() }}" required style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px">
        </div>
        <div>
            <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px">Jam Mulai</label>
            <input type="time" name="start_time" required style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px">
        </div>
        <div>
            <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px">Jam Selesai</label>
            <input type="time" name="end_time" required style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px">
        </div>
        <div style="grid-column:1/-1">
            <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px">Alasan</label>
            <input type="text" name="reason" maxlength="255" placeholder="Contoh: Maintenance lapangan / acara internal" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px">
        </div>
        <div>
            <button type="submit" style="padding:11px 16px;border:0;border-radius:10px;background:#166534;color:#fff;font-weight:700;cursor:pointer">Blokir Jadwal</button>
        </div>
    </form>

    <div style="margin-top:20px;overflow:auto">
        <table style="width:100%;border-collapse:collapse;font-size:14px">
            <thead>
                <tr style="text-align:left;border-bottom:1px solid #e5e7eb;color:#6b7280">
                    <th style="padding:10px 8px">Tanggal</th>
                    <th style="padding:10px 8px">Jam</th>
                    <th style="padding:10px 8px">Lapangan</th>
                    <th style="padding:10px 8px">Alasan</th>
                    <th style="padding:10px 8px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($scheduleBlocks ?? collect()) as $block)
                    <tr style="border-bottom:1px solid #f3f4f6">
                        <td style="padding:10px 8px">{{ optional($block->block_date)->format('d M Y') }}</td>
                        <td style="padding:10px 8px">{{ substr((string)$block->start_time,0,5) }} - {{ substr((string)$block->end_time,0,5) }}</td>
                        <td style="padding:10px 8px">{{ $block->lapangan?->nama ?? 'Semua lapangan' }}</td>
                        <td style="padding:10px 8px">{{ $block->reason ?: '-' }}</td>
                        <td style="padding:10px 8px">
                            <form method="POST" action="{{ route('admin.schedule-blocks.destroy', $block) }}" data-confirm="Hapus blokir jadwal ini? Slot akan kembali tersedia untuk dibooking." data-confirm-title="Hapus Blokir Jadwal" data-confirm-variant="danger" data-confirm-button="Ya, Hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="padding:8px 12px;border:1px solid #fecaca;background:#fff;color:#dc2626;border-radius:8px;cursor:pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding:16px 8px;color:#6b7280">Belum ada jadwal yang diblokir.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
