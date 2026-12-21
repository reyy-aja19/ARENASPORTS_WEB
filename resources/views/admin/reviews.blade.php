@extends('layouts.admin', ['title' => 'Review Komentar', 'heading' => 'Review Komentar'])

@section('head')
<style>
/* Semua style di-scope agar tidak bentrok dengan admin-ui.css */
.review-manager{display:flex;flex-direction:column;gap:18px;min-width:0}
.review-manager *{box-sizing:border-box}
.rm-hero{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:22px 24px;border-radius:18px;background:linear-gradient(115deg,#075f3d,#0c8957);color:#fff}
.rm-hero-copy{min-width:0}.rm-hero h2{margin:0 0 5px;font-size:21px;line-height:1.3;color:#fff}.rm-hero p{margin:0;color:#d9f5e5;font-size:13px;line-height:1.5}
.rm-stats{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end}.rm-stat{display:flex;align-items:center;gap:7px;padding:9px 12px;border-radius:11px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.2);font-size:12px;font-weight:700;white-space:nowrap}
.rm-list{display:flex;flex-direction:column;gap:13px;min-width:0}
.rm-card{width:100%;min-width:0;padding:18px 20px;background:#fff;border:1px solid #e1ebe5;border-radius:16px;box-shadow:0 4px 14px rgba(16,55,36,.045);display:flex;flex-direction:column;gap:14px}
.rm-card-top{display:flex;align-items:flex-start;gap:12px;min-width:0}
.rm-avatar{width:44px;height:44px;flex:0 0 44px;display:flex;align-items:center;justify-content:center;border-radius:13px;background:#e7f6ed;color:#087847;font-size:17px;font-weight:800}
.rm-identity{flex:1;min-width:0}.rm-user{font-size:14px;font-weight:800;color:#173e2d;line-height:1.4;overflow-wrap:anywhere}.rm-court{margin-top:3px;font-size:12px;color:#718078;line-height:1.45;overflow-wrap:anywhere}
.rm-rating{display:flex;align-items:center;gap:8px;margin-top:6px}.rm-stars{color:#e5a008;font-size:15px;letter-spacing:1px;white-space:nowrap}.rm-rating-text{font-size:11px;color:#819087}
.rm-state{flex:0 0 auto;display:inline-flex;align-items:center;gap:5px;padding:7px 10px;border-radius:999px;background:#e8f7ef;color:#087847;font-size:11px;font-weight:800;white-space:nowrap}.rm-state.is-hidden{background:#fff1e8;color:#b45309}
.rm-message{width:100%;padding:14px 16px;border-radius:12px;background:#f6faf7;border:1px solid #edf3ef;color:#344b40;font-size:13px;line-height:1.7;white-space:pre-wrap;overflow-wrap:anywhere;word-break:break-word}
.rm-reply{padding:12px 15px;border-left:3px solid #0b8b55;border-radius:0 11px 11px 0;background:#eff9f2;color:#315743;font-size:12px;line-height:1.65;overflow-wrap:anywhere}.rm-reply-label{display:block;margin-bottom:3px;font-weight:800;color:#087847}
.rm-reply-form{display:flex;align-items:stretch;gap:9px;width:100%;min-width:0;margin:0}.rm-reply-form input{flex:1 1 auto;width:100%;min-width:0;height:42px}.rm-reply-form button{flex:0 0 auto;min-height:42px;white-space:nowrap}
.rm-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;padding-top:12px;border-top:1px solid #edf2ef}.rm-actions form{margin:0}.rm-actions button{min-height:36px;white-space:nowrap}
.rm-empty{padding:42px 18px;text-align:center;border:1px dashed #cbded2;border-radius:16px;background:#fff;color:#718078}.rm-empty i{display:block;margin-bottom:10px;font-size:28px;color:#91b5a0}.rm-empty strong{display:block;margin-bottom:4px;color:#315743}
@media(max-width:760px){.rm-hero{align-items:flex-start;flex-direction:column;padding:19px}.rm-stats{justify-content:flex-start}.rm-card{padding:15px}.rm-reply-form{flex-direction:column}.rm-reply-form button{width:100%}}
@media(max-width:430px){.rm-card-top{gap:9px}.rm-avatar{width:39px;height:39px;flex-basis:39px}.rm-state{font-size:10px;padding:6px 8px}.rm-actions{justify-content:stretch}.rm-actions form{flex:1 1 auto}.rm-actions button{width:100%}.rm-stat{font-size:11px;padding:8px 9px}}
</style>
@endsection

@section('content')
@php
    $reviewRows = collect($reviews);
    $visibleReviews = $reviewRows->where('is_visible', true)->count();
@endphp

<div class="review-manager">
    <div class="rm-stats" style="justify-content:flex-start;">
        <span class="rm-stat" style="background:#fff;border:1px solid #e5eee9;color:#173e2d;"><i class="fa-solid fa-comments" style="color:#07834f"></i> {{ $reviewRows->count() }} Ulasan</span>
        <span class="rm-stat" style="background:#fff;border:1px solid #e5eee9;color:#173e2d;"><i class="fa-solid fa-eye" style="color:#07834f"></i> {{ $visibleReviews }} Ditampilkan</span>
        <span class="rm-stat" style="background:#fff;border:1px solid #e5eee9;color:#173e2d;"><i class="fa-solid fa-eye-slash" style="color:#b45309"></i> {{ $reviewRows->count() - $visibleReviews }} Disembunyikan</span>
    </div>

    <section class="rm-list">
        @forelse($reviewRows as $review)
            <article class="rm-card">
                <div class="rm-card-top">
                    <div class="rm-avatar">{{ strtoupper(substr($review->user?->name ?? 'U', 0, 1)) }}</div>
                    <div class="rm-identity">
                        <div class="rm-user">{{ $review->user?->name ?? 'Pengguna' }}</div>
                        <div class="rm-court"><i class="fa-solid fa-location-dot"></i> {{ $review->lapangan?->nama ?? 'Lapangan' }}</div>
                        <div class="rm-rating">
                            <span class="rm-stars" aria-label="Rating {{ (int) $review->rating }} dari 5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-{{ $i <= (int) $review->rating ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
                                @endfor
                            </span>
                            <span class="rm-rating-text">{{ (int) $review->rating }}/5</span>
                        </div>
                    </div>
                    <span class="rm-state {{ $review->is_visible ? '' : 'is-hidden' }}">
                        <i class="fa-solid {{ $review->is_visible ? 'fa-eye' : 'fa-eye-slash' }}"></i>
                        {{ $review->is_visible ? 'Ditampilkan' : 'Disembunyikan' }}
                    </span>
                </div>

                <div class="rm-message">{{ $review->message }}</div>

                @if($review->reply_message)
                    <div class="rm-reply">
                        <span class="rm-reply-label"><i class="fa-solid fa-reply"></i> Balasan Admin</span>
                        {{ $review->reply_message }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.reviews.reply', $review) }}" class="rm-reply-form">
                    @csrf
                    <input class="input-ui" name="reply_message" placeholder="Tulis balasan untuk ulasan ini..." required>
                    <button class="btn-action-soft btn-soft-emerald" type="submit"><i class="fa-solid fa-paper-plane"></i> Kirim Balasan</button>
                </form>

                <div class="rm-actions">
                    <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                        @csrf
                        <button class="btn-action-soft btn-soft-slate" type="submit"><i class="fa-solid {{ $review->is_visible ? 'fa-eye-slash' : 'fa-eye' }}"></i> {{ $review->is_visible ? 'Sembunyikan' : 'Tampilkan' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.reviews.delete', $review) }}" data-confirm="Hapus review ini? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Review" data-confirm-variant="danger" data-confirm-button="Ya, Hapus">
                        @csrf
                        @method('DELETE')
                        <button class="btn-action-soft btn-soft-rose" type="submit"><i class="fa-solid fa-trash"></i> Hapus Review</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rm-empty">
                <i class="fa-regular fa-comment-dots"></i>
                <strong>Belum ada review</strong>
                <span>Ulasan dari pengguna akan muncul di sini.</span>
            </div>
        @endforelse
    </section>
</div>
@endsection
