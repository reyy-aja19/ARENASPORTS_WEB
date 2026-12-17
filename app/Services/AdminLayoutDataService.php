<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use App\Models\VenueApplication;
use App\Models\VenueWithdrawal;

/**
 * Menyusun data bersama untuk layout admin.
 *
 * Dipakai oleh AdminController dan fallback View Composer agar semua halaman
 * admin (termasuk yang merender view langsung) memakai sumber notifikasi yang
 * sama: tabel notifications milik admin yang login.
 */
class AdminLayoutDataService
{
    public function build(?User $adminUser, bool $isSuperadmin): array
    {
        $courtQuery = Lapangan::query();
        if (! $isSuperadmin) {
            $userId = $adminUser?->id;
            $courtQuery->where(function ($q) use ($userId) {
                $q->where('owner_admin_id', $userId)
                    ->orWhereHas('venue', fn ($v) => $v->where('owner_admin_id', $userId));
            });
        }
        $courtIds = $courtQuery->select('id');

        $pendingReviewCount = Review::whereIn('lapangan_id', $courtIds)
            ->whereNull('reply_message')
            ->count();

        // Hanya pembayaran tunai/cash yang masih menunggu yang benar-benar perlu dikonfirmasi admin.
        // Status lain (Ditolak, Gagal, Kedaluwarsa, atau pending Midtrans) tidak dihitung agar badge
        // tidak "nyangkut" padahal tidak ada tombol Konfirmasi yang bisa diklik.
        $pendingPaymentCount = Payment::whereHas('booking.lapangan', fn ($q) => $q->whereIn('id', $courtIds))
            ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(method)'), ['cash', 'tunai'])
            ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(status)'), ['menunggu', 'pending', 'menunggu pembayaran', 'menunggu konfirmasi'])
            ->count();

        $pendingBookingCount = Booking::whereIn('lapangan_id', $courtIds)
            ->where(function ($q) {
                $q->whereIn('status', ['Menunggu', 'Pending'])
                    ->orWhereHas('payment', fn ($p) => $p->whereRaw("LOWER(status) in ('menunggu','pending','menunggu pembayaran','menunggu konfirmasi','unpaid')"));
            })
            ->count();

        $pendingVenueApplicationsCount = $isSuperadmin
            ? VenueApplication::whereIn('status', ['pending', 'Pending', 'Menunggu', 'menunggu'])->count()
            : 0;

        $pendingWithdrawalsCount = $isSuperadmin
            ? VenueWithdrawal::whereIn('status', ['pending', 'Pending', 'Menunggu', 'menunggu'])->count()
            : 0;

        // Satu-satunya sumber daftar notifikasi: tabel notifications milik admin yang login.
        // Popup memakai 5 terbaru, halaman memakai seluruh data dengan paginasi.
        $notifications = $adminUser
            ? $adminUser->notifications()->latest()->take(5)->get()->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => 'system',
                    'icon' => 'fa-regular fa-bell',
                    'label' => $notification->data['title'] ?? 'Notifikasi Sistem',
                    'meta' => $notification->data['message'] ?? '',
                    'time' => optional($notification->created_at)->format('d M Y, H:i'),
                    'time_human' => optional($notification->created_at)->diffForHumans(),
                    'sort_at' => optional($notification->created_at)?->timestamp ?? 0,
                    'url' => $notification->data['url'] ?? route('admin.dashboard'),
                    'read_at' => $notification->read_at,
                    'is_read' => $notification->read_at !== null,
                ];
            })
            : collect();

        // Ringkasan tindakan operasional ditampilkan terpisah, bukan dicampur ke status baca notifikasi.
        $actionSummary = collect([
            [
                'key' => 'reviews',
                'label' => 'Review belum dibalas',
                'count' => $pendingReviewCount,
                'icon' => 'fa-regular fa-message',
                'url' => route('admin.reviews'),
            ],
            [
                'key' => 'payments',
                'label' => 'Pembayaran belum diverifikasi',
                'count' => $pendingPaymentCount,
                'icon' => 'fa-solid fa-wallet',
                'url' => route('admin.payments'),
            ],
            [
                'key' => 'bookings',
                'label' => 'Booking perlu ditindaklanjuti',
                'count' => $pendingBookingCount,
                'icon' => 'fa-regular fa-calendar-check',
                'url' => route('admin.bookings'),
            ],
        ])->merge($isSuperadmin ? [
            [
                'key' => 'venue_applications',
                'label' => 'Pengajuan venue menunggu',
                'count' => $pendingVenueApplicationsCount,
                'icon' => 'fa-solid fa-store',
                'url' => route('admin.venue-applications'),
            ],
            [
                'key' => 'withdrawals',
                'label' => 'Penarikan menunggu',
                'count' => $pendingWithdrawalsCount,
                'icon' => 'fa-solid fa-money-bill-transfer',
                'url' => route('admin.venue-withdrawals'),
            ],
        ] : [])
            ->filter(fn (array $item) => (int) $item['count'] > 0)
            ->values();

        $unreadDbCount = $adminUser ? $adminUser->unreadNotifications()->count() : 0;

        return [
            'pendingReviewCount' => $pendingReviewCount,
            'pendingPaymentCount' => $pendingPaymentCount,
            'pendingBookingCount' => $pendingBookingCount,
            'pendingVenueApplicationsCount' => $pendingVenueApplicationsCount,
            'pendingWithdrawalsCount' => $pendingWithdrawalsCount,
            'totalNotificationCount' => $unreadDbCount,
            'unreadNotificationCount' => $unreadDbCount,
            'actionSummary' => $actionSummary,
            'notifications' => $notifications,
        ];
    }
}
