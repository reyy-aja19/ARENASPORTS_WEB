<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\BookingRescheduleRequest;
use App\Models\Event;
use App\Models\Lapangan;
use App\Models\OpenMatch;
use App\Models\OpenMatchParticipant;
use App\Models\Payment;
use App\Models\Redemption;
use App\Models\Review;
use App\Models\Reward;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueWithdrawal;
use App\Notifications\ArenaUserNotification;
use App\Services\MediaStorage;
use App\Services\VenueDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    private function adminUser(Request $request): ?User
    {
        return User::find($request->session()->get('admin_user_id'));
    }

    private function publicUpload(Request $request, string $field, string $folder): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        return app(MediaStorage::class)->storeLegacy($request->file($field), $folder);
    }

    private function publicUploadMultiple(Request $request, string $field, string $folder): array
    {
        if (! $request->hasFile($field)) {
            return [];
        }

        $paths = [];
        foreach ((array) $request->file($field) as $file) {
            if (! $file) {
                continue;
            }

            $stored = app(MediaStorage::class)->storeLegacy($file, $folder);

            if ($stored) {
                $paths[] = $stored;
            }
        }

        return $paths;
    }

    private function normalizeFacilities(?array $facilities): array
    {
        return collect($facilities ?? [])
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn ($value) => trim($value))
            ->unique()
            ->values()
            ->all();
    }

    private function deletePublicUpload(?string $path): void
    {
        if (! $path) {
            return;
        }

        app(MediaStorage::class)->delete($path);
    }

    private function isSuperadmin(Request $request): bool
    {
        return $request->session()->get('admin_role') === 'superadmin';
    }

    private function ownedCourtsQuery(Request $request)
    {
        $query = Lapangan::query();
        if (! $this->isSuperadmin($request)) {
            $userId = $request->session()->get('admin_user_id');
            $query->where(function ($q) use ($userId) {
                $q->where('owner_admin_id', $userId)
                  ->orWhereHas('venue', fn ($v) => $v->where('owner_admin_id', $userId));
            });
        }
        return $query;
    }

    /**
     * Venue yang boleh dipilih pada form booking manual.
     * SUPERADMIN melihat seluruh venue aktif; ADMIN dibatasi pada venue yang
     * dimiliki atau venue yang memiliki lapangan milik ADMIN tersebut.
     */
    private function managedVenuesQuery(Request $request)
    {
        $query = Venue::query()
            ->where('status', 'Aktif')
            ->where(function ($q) {
                $q->where('operational_status', 'Beroperasi')
                    ->orWhereNull('operational_status');
            });

        if ($this->isSuperadmin($request)) {
            return $query;
        }

        $adminId = (int) $request->session()->get('admin_user_id');

        return $query->where(function ($q) use ($adminId) {
            $q->where('owner_admin_id', $adminId)
                ->orWhereHas('lapangans', fn ($lapangan) => $lapangan->where('owner_admin_id', $adminId));
        });
    }

    /**
     * Lapangan yang dapat dipakai pada booking manual, mengikuti hak venue
     * di atas agar pilihan venue dan lapangan tidak bisa di-mainipulasi.
     */
    private function accessibleCourtsQuery(Request $request, ?int $venueId = null)
    {
        $query = Lapangan::query();

        if (! $this->isSuperadmin($request)) {
            $adminId = (int) $request->session()->get('admin_user_id');
            $managedVenueIds = $this->managedVenuesQuery($request)->select('id');
            $query->where(function ($q) use ($adminId, $managedVenueIds) {
                $q->where('owner_admin_id', $adminId)
                    ->orWhereIn('venue_id', $managedVenueIds);
            });
        }

        if ($venueId !== null) {
            $query->where('venue_id', $venueId);
        }

        return $query;
    }

    private function ensureCourtAccess(Request $request, ?Lapangan $lapangan): void
    {
        abort_if(!$lapangan, 404, 'Lapangan tidak ditemukan.');

        $lapangan->loadMissing('venue');
        $isOwner = (int) $lapangan->owner_admin_id === (int) $request->session()->get('admin_user_id')
            || (int) ($lapangan->venue?->owner_admin_id ?? 0) === (int) $request->session()->get('admin_user_id');
        abort_unless($this->isSuperadmin($request) || $isOwner, 403);
    }

    private function ensureBookingAccess(Request $request, Booking $booking): void
    {
        $booking->loadMissing('lapangan.venue');
        $isOwner = (int) ($booking->lapangan?->owner_admin_id ?? 0) === (int) $request->session()->get('admin_user_id')
            || (int) ($booking->lapangan?->venue?->owner_admin_id ?? 0) === (int) $request->session()->get('admin_user_id');
        abort_unless($this->isSuperadmin($request) || $isOwner, 403);
    }

    /**
     * Halaman diagnosa penyimpanan media (Cloudinary vs disk lokal).
     */
    public function mediaCheck(Request $request): View
    {
        $media = app(MediaStorage::class);

        return view('admin.media-check', $this->layoutData($request, [
            'status' => $media->configStatus(),
            'test' => session('media_test'),
        ]));
    }

    /**
     * Jalankan uji upload nyata ke Cloudinary.
     */
    public function mediaCheckTest(Request $request): RedirectResponse
    {
        $result = app(MediaStorage::class)->testUpload();

        return redirect()
            ->route('admin.media-check')
            ->with('media_test', $result);
    }

    private function layoutData(Request $request, array $extra = []): array
    {
        $adminUser = $this->adminUser($request);

        $layout = app(\App\Services\AdminLayoutDataService::class)
            ->build($adminUser, $this->isSuperadmin($request));

        return array_merge(['adminUser' => $adminUser], $layout, $extra);
    }

    public function apiNotifications(Request $request)
    {
        // Jika endpoint dibuka langsung di browser (bukan AJAX/fetch), arahkan ke halaman notifikasi.
        if (! $request->expectsJson() && ! $request->ajax()) {
            return redirect()->route('admin.notifications');
        }

        $data = $this->layoutData($request);
        return response()->json([
            'totalCount' => $data['totalNotificationCount'],
            'unreadCount' => $data['unreadNotificationCount'],
            'summary' => $data['actionSummary'],
            'pendingReviews' => $data['pendingReviewCount'],
            'pendingPayments' => $data['pendingPaymentCount'],
            'notifications' => $data['notifications'],
        ]);
    }

    public function notifications(Request $request): View
    {
        $adminUser = $this->adminUser($request);
        abort_unless($adminUser, 403);

        $items = $adminUser->notifications()->latest()->paginate(15);

        return view('admin.notifications', $this->layoutData($request, compact('items')));
    }

    public function notificationRead(Request $request, string $notification): RedirectResponse
    {
        $adminUser = $this->adminUser($request);
        abort_unless($adminUser, 403);

        $item = $adminUser->notifications()->where('id', $notification)->firstOrFail();
        $item->markAsRead();

        $url = $this->safeNotificationUrl($item->data['url'] ?? null);

        return redirect()->to($url);
    }

    private function safeNotificationUrl(mixed $url): string
    {
        $fallback = route('admin.notifications');

        if (! is_string($url) || trim($url) === '') {
            return $fallback;
        }

        $url = trim($url);

        // Izinkan URL internal aplikasi (relative atau same-origin).
        $appUrl = rtrim(url('/'), '/');
        $isRelative = str_starts_with($url, '/');
        $isSameOrigin = str_starts_with($url, $appUrl);

        if (! $isRelative && ! $isSameOrigin) {
            return $fallback;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $path = '/' . ltrim($path, '/');

        // Lepas base path aplikasi (mis. /ARENASPORTS_WEB/public) agar mapping path akurat.
        $basePath = parse_url($appUrl, PHP_URL_PATH) ?: '';
        $basePath = '/' . trim($basePath, '/');
        if ($basePath !== '/' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
            $path = '/' . ltrim($path, '/');
        }

        // Notifikasi lama area user jangan diarahkan ke halaman user dari admin.
        $userToAdmin = [
            '/user/pemesanan' => route('admin.bookings'),
            '/user/pembayaran' => route('admin.payments'),
            '/user/notifikasi' => route('admin.notifications'),
            '/user/dashboard' => route('admin.dashboard'),
            '/user/home' => route('admin.dashboard'),
        ];

        foreach ($userToAdmin as $from => $to) {
            if ($path === $from || str_starts_with($path, $from . '/')) {
                return $to;
            }
        }

        // Mapping path lama/umum ke route admin yang pasti ada.
        $adminMap = [
            '/admin/notification' => route('admin.notifications'),
            '/admin/notifications' => route('admin.notifications'),
            '/admin/pembayaran' => route('admin.payments'),
            '/admin/pemesanan' => route('admin.bookings'),
            '/admin/reviews' => route('admin.reviews'),
            '/admin/ulasan' => route('admin.reviews'),
            '/admin/venue-applications' => route('admin.venue-applications'),
            '/admin/venue-finance' => route('admin.venue-finance'),
            '/admin/control-center' => route('admin.dashboard'),
            '/profile' => route('admin.profile'),
            '/user/profil' => route('admin.profile'),
            '/user/profile' => route('admin.profile'),
        ];

        foreach ($adminMap as $from => $to) {
            if ($path === $from || str_starts_with($path, $from . '/')) {
                return $to;
            }
        }

        // URL public internal (promo, storage, dll.) aman untuk dibuka.
        if (str_starts_with($path, '/promo') || str_starts_with($path, '/storage/') || $path === '/') {
            return $url;
        }

        // Untuk path admin lain, pastikan cocok dengan route yang terdaftar.
        if (str_starts_with($path, '/admin')) {
            try {
                $routes = app('router')->getRoutes();
                $request = \Illuminate\Http\Request::create($path, 'GET');
                $routes->match($request);
                return $url;
            } catch (\Throwable $e) {
                return route('admin.dashboard');
            }
        }

        // Fallback aman.
        return $fallback;
    }

    public function notificationMarkRead(Request $request, string $notification): RedirectResponse
    {
        $adminUser = $this->adminUser($request);
        abort_unless($adminUser, 403);

        $item = $adminUser->notifications()->where('id', $notification)->firstOrFail();
        if ($item->read_at === null) {
            $item->markAsRead();
        }

        return back()->with('success', 'Notifikasi berhasil ditandai sudah dibaca.');
    }

    public function notificationsReadAll(Request $request): RedirectResponse
    {
        $adminUser = $this->adminUser($request);
        abort_unless($adminUser, 403);

        $adminUser->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi sudah ditandai dibaca.');
    }

    public function notificationDelete(Request $request, string $notification): RedirectResponse
    {
        $adminUser = $this->adminUser($request);
        abort_unless($adminUser, 403);

        $adminUser->notifications()->where('id', $notification)->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }

    public function notificationsClear(Request $request): RedirectResponse
    {
        $adminUser = $this->adminUser($request);
        abort_unless($adminUser, 403);

        $deleted = $adminUser->notifications()->delete();

        return redirect()
            ->route('admin.notifications')
            ->with('success', $deleted > 0 ? 'Semua notifikasi berhasil dibersihkan.' : 'Tidak ada notifikasi untuk dibersihkan.');
    }

    public function dashboard(Request $request): View
    {
        $isSuper = $this->isSuperadmin($request);
        $commissionPercent = max(0, min(100, (float) config('arenasports.venue_commission_percent', 10)));
        $paidStatuses = ['Lunas', 'settlement', 'capture', 'success', 'paid'];

        $courtIds = $this->ownedCourtsQuery($request)->select('id');
        $ownerId = (int) $request->session()->get('admin_user_id');

        $months = collect(range(5, 0))->map(fn ($offset) => now()->subMonths($offset)->format('Y-m'))->values()->all();
        $chartLabels = array_map(fn ($ym) => \Carbon\Carbon::createFromFormat('Y-m', $ym)->translatedFormat('M Y'), $months);

        if ($isSuper) {
            $allBookings = Booking::query();
            $allPaidPayments = Payment::whereIn('status', $paidStatuses)
                ->whereHas('booking.lapangan', fn ($q) => $q->whereNotNull('venue_id'));
            $pendingVenueApps = class_exists(\App\Models\VenueApplication::class)
                ? \App\Models\VenueApplication::whereIn('status', ['pending', 'revision'])->count()
                : 0;
            $pendingPayments = Payment::where(function ($q) use ($paidStatuses) {
                $q->where('status', 'Menunggu')
                    ->orWhereNotIn('status', array_merge($paidStatuses, ['Gagal', 'Expired', 'Dibatalkan', 'Ditolak']));
            })->count();

            $gross = (int) (clone $allPaidPayments)->sum('amount');
            $platformCommission = (int) floor($gross * $commissionPercent / 100);

            $stats = [
                ['label' => 'Total User', 'value' => User::where('role', 'user')->count(), 'icon' => 'fa-users'],
                ['label' => 'Total Venue', 'value' => Venue::count(), 'icon' => 'fa-store'],
                ['label' => 'Total Lapangan', 'value' => Lapangan::count(), 'icon' => 'fa-vector-square'],
                ['label' => 'Venue Menunggu Verifikasi', 'value' => $pendingVenueApps, 'icon' => 'fa-file-signature'],
                ['label' => 'Total Booking', 'value' => (clone $allBookings)->count(), 'icon' => 'fa-calendar-check'],
                ['label' => 'Pendapatan Platform (Komisi '.$commissionPercent.'%)', 'value' => 'Rp ' . number_format($platformCommission, 0, ',', '.'), 'icon' => 'fa-coins'],
                ['label' => 'Menunggu Konfirmasi Pembayaran', 'value' => $pendingPayments, 'icon' => 'fa-wallet'],
            ];

            $bookingPerMonth = Booking::all()
                ->groupBy(fn ($b) => $b->booking_date ? \Carbon\Carbon::parse($b->booking_date)->format('Y-m') : null)
                ->map(fn ($items) => $items->count());
            $revenuePerMonth = Payment::whereIn('status', $paidStatuses)
                ->whereNotNull('paid_at')
                ->get()
                ->groupBy(fn ($p) => $p->paid_at?->format('Y-m'))
                ->map(fn ($items) => (int) floor($items->sum('amount') * $commissionPercent / 100));
            $grossPerMonth = Payment::whereIn('status', $paidStatuses)
                ->whereNotNull('paid_at')
                ->get()
                ->groupBy(fn ($p) => $p->paid_at?->format('Y-m'))
                ->map(fn ($items) => (int) $items->sum('amount'));

            $bookingStatus = [
                'Menunggu' => Booking::where('status', 'Menunggu')->count(),
                'Lunas' => Booking::whereIn('status', ['Lunas', 'DP'])->count(),
                'Selesai' => Booking::where('status', 'Selesai')->count(),
                'Dibatalkan' => Booking::where('status', 'Dibatalkan')->count(),
            ];
        } else {
            $venueCount = Venue::where('owner_admin_id', $ownerId)->count();
            $ownedBookings = Booking::whereIn('lapangan_id', $courtIds);
            $ownedPayments = Payment::whereIn('booking_id', (clone $ownedBookings)->select('id'));
            $pendingPayments = (clone $ownedPayments)
                ->where(function ($q) use ($paidStatuses) {
                    $q->where('status', 'Menunggu')
                        ->orWhereNotIn('status', array_merge($paidStatuses, ['Gagal', 'Expired', 'Dibatalkan', 'Ditolak']));
                })->count();
            $paidOwnedPayments = (clone $ownedPayments)->whereIn('payments.status', $paidStatuses);
            $grossVenuePaid = (int) (clone $paidOwnedPayments)->sum('payments.amount');
            $platformSubsidyVenue = 0;
            if (\Illuminate\Support\Facades\Schema::hasColumn('bookings', 'platform_discount_amount')) {
                $platformSubsidyVenue = (int) (clone $paidOwnedPayments)
                    ->whereNull('payments.booking_extension_id')
                    ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
                    ->sum('bookings.platform_discount_amount');
            }
            $grossVenue = $grossVenuePaid + $platformSubsidyVenue;
            $netVenue = (int) floor($grossVenue * (100 - $commissionPercent) / 100);

            $stats = [
                ['label' => 'Total Venue Sendiri', 'value' => $venueCount, 'icon' => 'fa-store'],
                ['label' => 'Total Lapangan Sendiri', 'value' => (clone $this->ownedCourtsQuery($request))->count(), 'icon' => 'fa-vector-square'],
                ['label' => 'Total Booking Venue Sendiri', 'value' => (clone $ownedBookings)->count(), 'icon' => 'fa-calendar-check'],
                ['label' => 'Menunggu Konfirmasi Pembayaran', 'value' => $pendingPayments, 'icon' => 'fa-wallet'],
                ['label' => 'Pendapatan Kotor', 'value' => 'Rp ' . number_format($grossVenue, 0, ',', '.'), 'icon' => 'fa-money-bill-trend-up'],
                ['label' => 'Pendapatan Bersih (setelah komisi '.$commissionPercent.'%)', 'value' => 'Rp ' . number_format($netVenue, 0, ',', '.'), 'icon' => 'fa-sack-dollar'],
            ];

            $bookingPerMonth = (clone $ownedBookings)->get()
                ->groupBy(fn ($b) => $b->booking_date ? \Carbon\Carbon::parse($b->booking_date)->format('Y-m') : null)
                ->map(fn ($items) => $items->count());
            $grossPerMonth = (clone $ownedPayments)->whereIn('status', $paidStatuses)->whereNotNull('paid_at')->get()
                ->groupBy(fn ($p) => $p->paid_at?->format('Y-m'))
                ->map(fn ($items) => (int) $items->sum('amount'));
            $revenuePerMonth = $grossPerMonth->map(fn ($v) => (int) floor($v * (100 - $commissionPercent) / 100));

            $bookingStatus = [
                'Menunggu' => (clone $ownedBookings)->where('status', 'Menunggu')->count(),
                'Lunas' => (clone $ownedBookings)->whereIn('status', ['Lunas', 'DP'])->count(),
                'Selesai' => (clone $ownedBookings)->where('status', 'Selesai')->count(),
                'Dibatalkan' => (clone $ownedBookings)->where('status', 'Dibatalkan')->count(),
            ];
        }

        // Riwayat pendapatan Admin Venue dibatasi berdasarkan pemilik venue di query backend.
        $incomeFilters = $request->validate([
            'income_from' => ['nullable', 'date'],
            'income_to' => ['nullable', 'date', 'after_or_equal:income_from'],
            'income_method' => ['nullable', 'in:all,Cash,Midtrans'],
        ]);
        $incomeQuery = Payment::query()
            ->with(['user', 'booking.lapangan.venue'])
            ->whereIn('status', $paidStatuses)
            ->whereNotNull('paid_at')
            ->whereHas('booking.lapangan.venue', function ($venueQuery) use ($ownerId) {
                $venueQuery->where('owner_admin_id', $ownerId);
            });
        if (!empty($incomeFilters['income_from'])) {
            $incomeQuery->whereDate('paid_at', '>=', $incomeFilters['income_from']);
        }
        if (!empty($incomeFilters['income_to'])) {
            $incomeQuery->whereDate('paid_at', '<=', $incomeFilters['income_to']);
        }
        if (($incomeFilters['income_method'] ?? 'all') !== 'all') {
            $incomeQuery->where('method', $incomeFilters['income_method']);
        }
        $incomeTotal = (int) (clone $incomeQuery)->sum('amount');
        $incomeCount = (clone $incomeQuery)->count();
        $incomeCashCount = (clone $incomeQuery)->where('method', 'Cash')->count();
        $incomeMidtransCount = (clone $incomeQuery)->where('method', 'Midtrans')->count();
        $incomeHistory = $incomeQuery->orderByDesc('paid_at')->paginate(10)->withQueryString();

        return view('admin.dashboard', $this->layoutData($request, [
            'stats' => $stats,
            'isSuper' => $isSuper,
            'isVenueAdmin' => ! $isSuper,
            'chartLabels' => $chartLabels,
            'chartBookings' => array_map(fn ($m) => (int) ($bookingPerMonth[$m] ?? 0), $months),
            'chartRevenue' => array_map(fn ($m) => (int) ($revenuePerMonth[$m] ?? 0), $months),
            'chartGross' => array_map(fn ($m) => (int) ($grossPerMonth[$m] ?? 0), $months),
            'bookingStatusLabels' => array_keys($bookingStatus),
            'bookingStatusValues' => array_values($bookingStatus),
            'incomeHistory' => $incomeHistory,
            'incomeTotal' => $incomeTotal,
            'incomeCount' => $incomeCount,
            'incomeCashCount' => $incomeCashCount,
            'incomeMidtransCount' => $incomeMidtransCount,
            'incomeFilters' => $incomeFilters,
        ]));
    }

    public function users(Request $request): View
    {
        $users = User::withCount('bookings')->orderByRaw("CASE role WHEN 'superadmin' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END")->orderByDesc('id')->get();
        return view('admin.users', $this->layoutData($request, compact('users')));
    }

    public function userCreate(Request $request): View
    {
        return view('admin.user-form', $this->layoutData($request, [
            'mode' => 'create',
            'user' => new User(['role' => 'user', 'status' => 'Aktif']),
        ]));
    }

    public function userStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'points' => ['nullable', 'integer', 'min:0'],
            'role' => ['required', 'in:user,venue_admin'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $data['password'] = bcrypt($data['password']);
        $initialPoints = (int) ($data['points'] ?? 0);
        unset($data['points']);

        $createdUser = User::create($data);
        app(\App\Services\PointService::class)->setTotalPoints($createdUser, $initialPoints);

        return redirect()->route('admin.users')->with('success', 'User berhasil ditambahkan.');
    }

    public function userEdit(Request $request, User $user): View
    {
        return view('admin.user-form', $this->layoutData($request, [
            'mode' => 'edit',
            'user' => $user,
        ]));
    }

    public function userUpdate(Request $request, User $user): RedirectResponse
    {
        if ($user->role === 'superadmin' && (int) $user->id === (int) $request->session()->get('admin_user_id')) {
            return back()->with('error', 'Role akun Superadmin yang sedang digunakan tidak dapat diubah dari menu ini.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'points' => ['nullable', 'integer', 'min:0'],
            'role' => $user->role === 'superadmin' ? ['nullable'] : ['required', 'in:user,venue_admin'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);
        // Akun Superadmin yang sudah ada tetap aman: role-nya tidak dapat diubah dari menu ini.
        if ($user->role === 'superadmin') {
            $data['role'] = 'superadmin';
        }
        if ($user->role === 'venue_admin' && $data['role'] !== 'venue_admin' && Venue::where('owner_admin_id', $user->id)->exists()) {
            return back()->withInput()->with('error', 'Role Admin Venue tidak dapat diubah sebelum kepemilikan venue dialihkan.');
        }

        if (!empty($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }
        $pointsProvided = array_key_exists('points', $data)
            && $data['points'] !== null
            && $data['points'] !== '';
        $targetPoints = $pointsProvided ? (int) $data['points'] : null;
        unset($data['points']);

        $previousRole = (string) $user->role;
        $previousStatus = (string) $user->status;

        $user->update($data);

        $roleChanged = $previousRole !== (string) $user->role;
        $statusChanged = $previousStatus !== (string) $user->status;
        $shouldRevokeMobileTokens = (string) $user->role !== 'user' || (string) $user->status !== 'Aktif';

        if (($roleChanged || $statusChanged) && $shouldRevokeMobileTokens) {
            \App\Models\ApiToken::where('user_id', $user->id)->delete();
        }

        if ($roleChanged || $statusChanged) {
            \App\Services\AuditLogService::record(
                (int) $request->session()->get('admin_user_id'),
                (string) $request->session()->get('admin_role'),
                'user.updated',
                \App\Models\User::class,
                $user->id,
                [
                    'role_from' => $previousRole,
                    'role_to' => (string) $user->role,
                    'status_from' => $previousStatus,
                    'status_to' => (string) $user->status,
                ]
            );
        }

        if ($pointsProvided) {
            app(\App\Services\PointService::class)->setTotalPoints($user->fresh(), $targetPoints);
        }

        return redirect()->route('admin.users')->with('success', 'User berhasil diperbarui.');
    }

    public function userToggle(User $user): RedirectResponse
    {
        if ($user->id === request()->session()->get('admin_user_id') || $user->role === 'superadmin') {
            return back()->with('error', 'Status akun superadmin tidak dapat diubah dari menu ini.');
        }
        $user->update(['status' => $user->status === 'Aktif' ? 'Nonaktif' : 'Aktif']);

        if ($user->status !== 'Aktif' || $user->role !== 'user') {
            \App\Models\ApiToken::where('user_id', $user->id)->delete();
        }

        return back()->with('success', 'Status user berhasil diperbarui.');
    }

    public function userDelete(User $user): RedirectResponse
    {
        if (in_array($user->role, ['admin', 'superadmin', 'venue_admin'], true) || $user->id === request()->session()->get('admin_user_id')) {
            return back()->with('error', 'Akun administrator atau akun yang sedang digunakan tidak dapat dihapus.');
        }

        \App\Models\ApiToken::where('user_id', $user->id)->delete();
        $user->delete();

        return back()->with('success', 'User berhasil dihapus.');
    }

    public function venuesManage(Request $request): View
    {
        abort_unless($this->isSuperadmin($request), 403);

        $venues = Venue::with(['owner', 'lapangans'])
            ->withCount('lapangans')
            ->latest()
            ->get();

        return view('admin.venues-manage', $this->layoutData($request, compact('venues')));
    }

    public function venueManageShow(Request $request, Venue $venue): View
    {
        abort_unless($this->isSuperadmin($request), 403);

        $venue->load(['owner', 'lapangans' => fn ($q) => $q->latest()]);
        $courts = $venue->lapangans;

        return view('admin.venue-manage-show', $this->layoutData($request, compact('venue', 'courts')));
    }

    public function venueManageCourts(Request $request, Venue $venue): View
    {
        abort_unless($this->isSuperadmin($request), 403);

        $venue->load(['owner', 'lapangans' => fn ($q) => $q->latest()]);
        $courts = $venue->lapangans;

        return view('admin.venue-manage-courts', $this->layoutData($request, compact('venue', 'courts')));
    }

    public function venueManageUpdate(Request $request, Venue $venue): RedirectResponse
    {
        abort_unless($this->isSuperadmin($request), 403);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'address' => 'required|string|max:1000',
            'contact_phone' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:3000',
            'google_maps_url' => 'nullable|url|max:500',
            'operating_hours' => 'nullable|string|max:150',
            'opening_time' => 'nullable|date_format:H:i',
            'closing_time' => 'nullable|date_format:H:i',
            'operating_days' => 'nullable|array',
            'operating_days.*' => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'operational_status' => 'required|in:Beroperasi,Tutup Sementara,Tutup Permanen',
            'sports' => 'required|array|min:1',
            'sports.*' => 'required|string|max:50',
            'entity_type' => 'nullable|in:Badan Usaha,Perorangan',
            'company_name' => 'nullable|string|max:180',
            'business_type' => 'nullable|string|max:80',
            'nib' => 'nullable|string|max:100',
            'company_address' => 'nullable|string|max:1000',
            'company_phone' => 'nullable|string|max:30',
            'company_description' => 'nullable|string|max:3000',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'gallery_files' => 'nullable|array|max:20',
            'gallery_files.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_gallery' => 'nullable|array',
            'remove_gallery.*' => 'string|max:500',
            'cover_photo' => 'nullable|string|max:500',
        ]);

        $removeGallery = collect($request->input('remove_gallery', []))
            ->filter(fn ($item) => is_string($item) && trim($item) !== '')
            ->map(fn ($item) => ltrim(str_replace('\\', '/', trim($item)), '/'))
            ->values();

        $gallery = collect(is_array($venue->gallery) ? $venue->gallery : [])
            ->filter(fn ($item) => is_string($item) && trim($item) !== '')
            ->map(fn ($item) => ltrim(str_replace('\\', '/', trim($item)), '/'))
            ->reject(fn ($item) => $removeGallery->contains($item))
            ->values();

        if (!empty($data['photo'])) {
            $newPhoto = \App\Services\MediaStorage::storeUploadedFile(
                $request->file('photo'),
                'venues',
                $venue->photo
            );
            if ($newPhoto) {
                $data['photo'] = $newPhoto;
                $gallery = $gallery->reject(fn ($item) => $item === $newPhoto)->prepend($newPhoto)->values();
            } else {
                unset($data['photo']);
            }
        }

        $newGallery = [];
        foreach ($request->file('gallery_files', []) as $file) {
            $stored = \App\Services\MediaStorage::storeUploadedFile($file, 'venues');
            if ($stored) {
                $newGallery[] = $stored;
            }
        }
        if (!empty($newGallery)) {
            $gallery = $gallery->merge($newGallery)->values();
        }

        $coverPhoto = ltrim(str_replace('\\', '/', trim((string) $request->input('cover_photo', ''))), '/');
        if ($coverPhoto !== '' && $gallery->contains($coverPhoto)) {
            $data['photo'] = $coverPhoto;
            $gallery = $gallery->reject(fn ($item) => $item === $coverPhoto)->prepend($coverPhoto)->values();
        } elseif (!empty($data['photo']) && is_string($data['photo'])) {
            $gallery = $gallery->reject(fn ($item) => $item === $data['photo'])->prepend($data['photo'])->values();
        } elseif ($gallery->isNotEmpty()) {
            $data['photo'] = $gallery->first();
        } else {
            $data['photo'] = null;
        }

        if ($removeGallery->isNotEmpty()) {
            foreach ($removeGallery as $removedPath) {
                if ($removedPath !== ($data['photo'] ?? null) && !$gallery->contains($removedPath)) {
                    \App\Services\MediaStorage::delete($removedPath);
                }
            }
        }

        unset($data['gallery_files'], $data['remove_gallery'], $data['cover_photo'], $data['photo_file']);
        $data['gallery'] = array_values(array_unique($gallery->all()));

        if (!empty($data['opening_time']) && !empty($data['closing_time'])) {
            $data['operating_hours'] = $data['opening_time'] . ' â€” ' . $data['closing_time'];
        }

        $venue->update($data);

        $message = 'Profil venue berhasil diperbarui.';
        if (\App\Services\MediaStorage::$lastError) {
            $message .= ' Catatan: foto disimpan di server lokal, bukan Cloudinary â€” '
                . \App\Services\MediaStorage::$lastError
                . ' Buka menu "Cek Cloudinary" untuk melihat detail.';
        }

        return redirect()
            ->route('admin.venues.manage.show', $venue)
            ->with('success', $message);
    }

    public function venueDelete(Request $request, Venue $venue): RedirectResponse
    {
        abort_unless($this->isSuperadmin($request), 403);

        try {
            app(VenueDeletionService::class)->delete($venue);
        } catch (ValidationException $e) {
            return back()->with(
                'error',
                collect($e->errors())->flatten()->first() ?: 'Venue tidak dapat dihapus.'
            );
        }

        return redirect()
            ->route('admin.venues.manage')
            ->with('success', 'Venue berhasil dihapus.');
    }

    public function courts(Request $request): View
    {
        $courts = $this->ownedCourtsQuery($request)->latest()->get();
        return view('admin.courts', $this->layoutData($request, compact('courts')));
    }

    public function courtCreate(Request $request): View
    {
        $venues = $this->isSuperadmin($request)
            ? Venue::with('owner')->orderBy('name')->get()
            : Venue::where('owner_admin_id', $request->session()->get('admin_user_id'))->orderBy('name')->get();

        return view('lapangan.create', $this->layoutData($request, [
            'venueAdmins' => User::whereIn('role', ['admin', 'venue_admin'])->where('status', 'Aktif')->orderBy('name')->get(),
            'venues' => $venues,
            'isSuperadmin' => $this->isSuperadmin($request),
        ]));
    }

    public function courtStore(Request $request): RedirectResponse
    {
        $data = $this->validateCourtPayload($request);
        $venue = $this->resolveCourtVenue($request, $request->integer('venue_id') ?: null);

        if ($this->isSuperadmin($request) && !$venue) {
            return back()->withInput()->withErrors(['venue_id' => 'Pilih venue untuk lapangan ini.']);
        }

        $data = $this->applyCourtRelations($request, $data, $venue);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->publicUpload($request, 'foto', 'courts');
        }

        $data['foto_gallery'] = $this->publicUploadMultiple($request, 'foto_gallery', 'courts');
        $data['court_facilities'] = $this->normalizeFacilities($request->input('court_facilities', []));
        $data['rating'] = 0;
        $data['status'] = $data['operational_status'] === 'Beroperasi'
            ? 'Tersedia'
            : $data['operational_status'];

        foreach ([
            'price_labels', 'price_day_types', 'price_days',
            'price_start_times', 'price_end_times', 'price_prices',
            'remove_gallery', 'cover_photo',
        ] as $key) {
            unset($data[$key]);
        }

        $court = Lapangan::create($data);
        $this->syncCourtPriceRules($court, $request);

        $returnTo = $request->input('return_to');
        $venueManageId = in_array($returnTo, ['venue_manage', 'venue_manage_courts'], true) ? ($venue?->id ?? $court->venue_id) : null;
        if ($venueManageId && $this->isSuperadmin($request)) {
            $route = $returnTo === 'venue_manage_courts' ? 'admin.venues.manage.courts' : 'admin.venues.manage.show';
            return redirect()->route($route, $venueManageId)->with('success', 'Lapangan berhasil ditambahkan.');
        }

        return redirect()->route('admin.courts')->with('success', 'Lapangan berhasil ditambahkan.');
    }

    public function courtEdit(Request $request, Lapangan $lapangan): View
    {
        $this->ensureCourtAccess($request, $lapangan);

        $venues = $this->isSuperadmin($request)
            ? Venue::with('owner')->orderBy('name')->get()
            : Venue::where('owner_admin_id', $request->session()->get('admin_user_id'))->orderBy('name')->get();

        $lapangan->load(['priceRules', 'venue']);

        return view('lapangan.edit', $this->layoutData($request, [
            'court' => $lapangan,
            'venueAdmins' => User::whereIn('role', ['admin', 'venue_admin'])->where('status', 'Aktif')->orderBy('name')->get(),
            'venues' => $venues,
            'isSuperadmin' => $this->isSuperadmin($request),
        ]));
    }

    public function courtUpdate(Request $request, Lapangan $lapangan): RedirectResponse
    {
        $this->ensureCourtAccess($request, $lapangan);

        $data = $this->validateCourtPayload($request);
        $venue = $this->resolveCourtVenue($request, $request->integer('venue_id') ?: $lapangan->venue_id);

        if ($this->isSuperadmin($request) && !$venue) {
            return back()->withInput()->withErrors(['venue_id' => 'Pilih venue untuk lapangan ini.']);
        }

        $data = $this->applyCourtRelations($request, $data, $venue);

        $normalizeGalleryPath = static function ($path): ?string {
            if (!is_string($path)) {
                return null;
            }

            $path = ltrim(str_replace('\\', '/', trim($path)), '/');

            return $path === '' ? null : $path;
        };

        $currentCover = $normalizeGalleryPath($lapangan->foto);
        $gallery = collect(array_merge(
                [$lapangan->foto],
                is_array($lapangan->foto_gallery) ? $lapangan->foto_gallery : []
            ))
            ->map($normalizeGalleryPath)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $removeGallery = collect($request->input('remove_gallery', []) ?: [])
            ->map($normalizeGalleryPath)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $gallery = array_values(array_filter(
            $gallery,
            fn ($path) => !in_array($path, $removeGallery, true)
        ));

        $coverPhoto = $normalizeGalleryPath($request->input('cover_photo'));
        if ($coverPhoto !== null && !in_array($coverPhoto, $gallery, true)) {
            $coverPhoto = null;
        }

        if ($request->hasFile('foto')) {
            $uploadedCover = $this->publicUpload($request, 'foto', 'courts');
            if ($uploadedCover) {
                $coverPhoto = $normalizeGalleryPath($uploadedCover);
            }
        }

        $newGallery = collect($this->publicUploadMultiple($request, 'foto_gallery', 'courts'))
            ->map($normalizeGalleryPath)
            ->filter()
            ->values()
            ->all();

        $gallery = array_values(array_unique(array_merge($gallery, $newGallery)));

        if ($coverPhoto === null) {
            if ($currentCover !== null && !in_array($currentCover, $removeGallery, true)) {
                $coverPhoto = $currentCover;
            } elseif ($gallery !== []) {
                $coverPhoto = $gallery[0];
            }
        }

        if ($coverPhoto !== null) {
            $gallery = array_values(array_filter($gallery, fn ($path) => $path !== $coverPhoto));
        }

        $data['foto'] = $coverPhoto;
        $data['foto_gallery'] = $gallery;

        foreach ($removeGallery as $removedPath) {
            if ($removedPath !== $coverPhoto && !in_array($removedPath, $gallery, true)) {
                $this->deletePublicUpload($removedPath);
            }
        }
        $data['court_facilities'] = $this->normalizeFacilities($request->input('court_facilities', []));
        $data['status'] = $data['operational_status'] === 'Beroperasi'
            ? 'Tersedia'
            : $data['operational_status'];

        foreach ([
            'price_labels', 'price_day_types', 'price_days',
            'price_start_times', 'price_end_times', 'price_prices',
            'remove_gallery', 'cover_photo',
        ] as $key) {
            unset($data[$key]);
        }

        $lapangan->update($data);
        $this->syncCourtPriceRules($lapangan, $request);

        $returnTo = $request->input('return_to');
        $venueManageId = in_array($returnTo, ['venue_manage', 'venue_manage_courts'], true) ? ($venue?->id ?? $lapangan->venue_id) : null;
        if ($venueManageId && $this->isSuperadmin($request)) {
            $route = $returnTo === 'venue_manage_courts' ? 'admin.venues.manage.courts' : 'admin.venues.manage.show';
            return redirect()->route($route, $venueManageId)->with('success', 'Lapangan berhasil diperbarui.');
        }

        return redirect()->route('admin.courts')->with('success', 'Lapangan berhasil diperbarui.');
    }

    private function validateCourtPayload(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:Futsal,Badminton'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'harga' => ['required', 'numeric', 'min:0'],
            'operational_status' => ['required', 'in:Beroperasi,Perawatan,Perbaikan,Tidak Aktif'],
            'maintenance_note' => ['nullable', 'string', 'max:1000'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
            'use_venue_location' => ['nullable', 'boolean'],
            'area_type' => ['nullable', 'in:Indoor,Outdoor'],
            'floor_type' => ['nullable', 'string', 'max:80'],
            'court_facilities' => ['nullable', 'array', 'max:30'],
            'court_facilities.*' => ['nullable', 'string', 'max:80'],
            'foto' => ['nullable', 'image', 'max:4096'],
            'foto_gallery' => ['nullable', 'array', 'max:20'],
            'foto_gallery.*' => ['image', 'max:4096'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string', 'max:500'],
            'cover_photo' => ['nullable', 'string', 'max:500'],
            'owner_admin_id' => ['nullable', 'exists:users,id'],
            'venue_id' => ['nullable', 'exists:venues,id'],
            'price_labels' => ['nullable', 'array'],
            'price_labels.*' => ['nullable', 'string', 'max:80'],
            'price_day_types' => ['nullable', 'array'],
            'price_day_types.*' => ['nullable', 'in:weekday,weekend,custom'],
            'price_days' => ['nullable', 'array'],
            'price_days.*' => ['nullable', 'array'],
            'price_days.*.*' => ['nullable', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
            'price_start_times' => ['nullable', 'array'],
            'price_start_times.*' => ['nullable', 'date_format:H:i'],
            'price_end_times' => ['nullable', 'array'],
            'price_end_times.*' => ['nullable', 'date_format:H:i'],
            'price_prices' => ['nullable', 'array'],
            'price_prices.*' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function resolveCourtVenue(Request $request, ?int $venueId): ?Venue
    {
        if ($venueId) {
            $query = Venue::query();

            if (!$this->isSuperadmin($request)) {
                $query->where('owner_admin_id', $request->session()->get('admin_user_id'));
            }

            return $query->findOrFail($venueId);
        }

        if ($request->session()->get('admin_role') === 'venue_admin') {
            return Venue::where('owner_admin_id', $request->session()->get('admin_user_id'))->first();
        }

        return null;
    }

    private function applyCourtRelations(Request $request, array $data, ?Venue $venue): array
    {
        $useVenueLocation = $request->boolean('use_venue_location');

        if (!$venue) {
            $useVenueLocation = false;
        }

        if ($useVenueLocation && $venue) {
            $data['lokasi'] = $venue->address ?: ($venue->name ?? '');
            $data['latitude'] = $venue->latitude;
            $data['longitude'] = $venue->longitude;
            $data['use_venue_location'] = true;
        } else {
            $data['use_venue_location'] = false;

            if (blank($data['lokasi'] ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'lokasi' => 'Alamat lapangan wajib diisi jika memakai lokasi khusus.',
                ]);
            }
        }

        if ($this->isSuperadmin($request)) {
            $data['owner_admin_id'] = $request->input('owner_admin_id')
                ?: $venue?->owner_admin_id;
        } else {
            $data['owner_admin_id'] = $request->session()->get('admin_user_id');
        }

        $data['venue_id'] = $venue?->id;

        if (!in_array($data['operational_status'], ['Perawatan', 'Perbaikan'], true)) {
            $data['maintenance_note'] = null;
        }

        return $data;
    }

    private function syncCourtPriceRules(Lapangan $lapangan, Request $request): void
    {
        $lapangan->priceRules()->delete();

        $prices = $request->input('price_prices', []) ?: [];
        $starts = $request->input('price_start_times', []) ?: [];
        $ends = $request->input('price_end_times', []) ?: [];
        $labels = $request->input('price_labels', []) ?: [];
        $dayTypes = $request->input('price_day_types', []) ?: [];
        $days = $request->input('price_days', []) ?: [];

        foreach ($prices as $index => $price) {
            if ($price === null || $price === '') {
                continue;
            }

            $start = $starts[$index] ?? null;
            $end = $ends[$index] ?? null;

            if (!$start || !$end) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'price_start_times' => 'Jam mulai dan jam selesai aturan harga wajib diisi.',
                ]);
            }

            $dayType = $dayTypes[$index] ?? 'weekday';
            $ruleDays = array_values(array_filter($days[$index] ?? []));

            if ($dayType === 'custom' && $ruleDays === []) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'price_days' => 'Pilih hari untuk aturan harga khusus.',
                ]);
            }

            $lapangan->priceRules()->create([
                'label' => trim((string) ($labels[$index] ?? '')) ?: null,
                'day_type' => $dayType,
                'days' => $dayType === 'custom' ? $ruleDays : null,
                'start_time' => $start,
                'end_time' => $end,
                'price' => (int) $price,
                'priority' => (int) $index,
            ]);
        }
    }

    public function courtDelete(Request $request, Lapangan $lapangan): RedirectResponse
    {
        $this->ensureCourtAccess($request, $lapangan);
        $returnTo = $request->input('return_to');
        $venueManageId = in_array($returnTo, ['venue_manage', 'venue_manage_courts'], true) ? $lapangan->venue_id : null;
        $this->deletePublicUpload($lapangan->foto);
        foreach (($lapangan->foto_gallery ?? []) as $galleryPath) {
            $this->deletePublicUpload($galleryPath);
        }
        $lapangan->delete();

        if ($venueManageId && $this->isSuperadmin($request)) {
            $route = $returnTo === 'venue_manage_courts' ? 'admin.venues.manage.courts' : 'admin.venues.manage.show';
            return redirect()->route($route, $venueManageId)->with('success', 'Lapangan berhasil dihapus.');
        }

        return back()->with('success', 'Lapangan berhasil dihapus.');
    }

    public function bookings(Request $request): View
    {
        $accessibleCourts = $this->accessibleCourtsQuery($request);
        $bookingIds = Booking::whereIn('lapangan_id', (clone $accessibleCourts)->select('id'))->pluck('id')->all();
        if (!empty($bookingIds)) {
            \App\Models\BookingRescheduleRequest::syncPendingConflicts($bookingIds);
        }

        $bookings = Booking::with(['user', 'lapangan.venue', 'payment', 'extensions.payment', 'slots', 'rescheduleRequests' => fn ($q) => $q->latest()])->whereIn('lapangan_id', (clone $accessibleCourts)->select('id'))->latest()->get();
        $users = User::where('role', 'user')->where('status', 'Aktif')->orderBy('name')->get();
        $venues = $this->managedVenuesQuery($request)->orderBy('name')->get();
        $courts = (clone $accessibleCourts)->with('venue')->orderBy('nama')->get();
        return view('admin.bookings', $this->layoutData($request, compact('bookings', 'users', 'venues', 'courts')));
    }

    public function bookingsFeed(Request $request)
    {
        $bookings = Booking::with(['payment:id,booking_id,status,method'])
            ->whereIn('lapangan_id', $this->accessibleCourtsQuery($request)->select('id'))
            ->latest('updated_at')
            ->get(['id', 'status', 'updated_at', 'payment_method', 'lapangan_id', 'user_id', 'booking_date']);

        $latestId = (int) ($bookings->max('id') ?? 0);
        $latestUpdated = (int) ($bookings->max(fn ($b) => optional($b->updated_at)->timestamp ?? 0) ?? 0);

        return response()->json([
            'latest_id' => $latestId,
            'latest_updated_at' => $latestUpdated,
            'count' => $bookings->count(),
            'items' => $bookings->map(fn ($b) => [
                'id' => $b->id,
                'status' => $b->status,
                'payment_status' => strtolower((string) ($b->payment?->status ?? '')),
                'payment_method' => strtolower((string) ($b->payment?->method ?? $b->payment_method ?? '')),
                'updated_at' => optional($b->updated_at)->timestamp ?? 0,
            ])->values(),
        ]);
    }

    public function bookingVenueCourts(Request $request, Venue $venue)
    {
        $managedVenue = $this->managedVenuesQuery($request)->findOrFail($venue->id);
        $courts = $this->accessibleCourtsQuery($request, (int) $managedVenue->id)
            ->orderBy('nama')
            ->get(['id', 'nama', 'venue_id', 'harga', 'status', 'operational_status']);

        return response()->json([
            'ok' => true,
            'venue_id' => $managedVenue->id,
            'venue_name' => $managedVenue->name,
            'courts' => $courts->map(fn ($court) => [
                'id' => $court->id,
                'venue_id' => (int) $court->venue_id,
                'nama' => $court->nama,
                'harga' => (int) $court->harga,
                'label' => $court->nama ?: ('Lapangan #' . $court->id),
            ])->values(),
        ]);
    }

    public function bookingAvailableSlots(Request $request)
    {
        $data = $request->validate([
            'venue_id' => ['nullable', 'exists:venues,id'],
            'lapangan_id' => ['required', 'exists:lapangan,id'],
            'date' => ['required', 'date'],
        ]);

        $courtsQuery = $this->accessibleCourtsQuery($request);
        if (!empty($data['venue_id'])) {
            $managedVenue = $this->managedVenuesQuery($request)->findOrFail($data['venue_id']);
            $courtsQuery->where('venue_id', $managedVenue->id);
        }
        $court = $courtsQuery->with('venue')->findOrFail($data['lapangan_id']);
        $venue = $court->venue;
        $tz = 'Asia/Jakarta';
        $nowWib = \Carbon\Carbon::now($tz);
        $date = $data['date'];
        $pricing = app(\App\Services\CourtPricingService::class);

        $isClosedDay = !$pricing->isOperatingDay($venue, $date);
        $open = $venue?->opening_time ? substr((string) $venue->opening_time, 0, 5) : null;
        $close = $venue?->closing_time ? substr((string) $venue->closing_time, 0, 5) : null;

        $slots = [];
        $pricePerHour = (int) ($court->harga ?? $court->min_price ?? 0);

        if (!$isClosedDay && $open && $close) {
            $openMinutes = ((int) substr($open, 0, 2) * 60) + (int) substr($open, 3, 2);
            $closeMinutes = ((int) substr($close, 0, 2) * 60) + (int) substr($close, 3, 2);
            if ($closeMinutes <= $openMinutes) {
                $closeMinutes += 24 * 60; // overnight / 24h
            }

            $bookings = Booking::with('slots:id,booking_id,start_time,end_time')
                ->where('lapangan_id', $court->id)
                ->whereDate('booking_date', $date)
                ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
                ->get(['id', 'start_time', 'end_time']);

            $pendingExtensions = BookingExtension::where('status', 'Menunggu')
                ->whereHas('booking', fn ($q) => $q->where('lapangan_id', $court->id)->whereDate('booking_date', $date)->whereIn('status', ['Menunggu', 'DP', 'Lunas']))
                ->get(['id', 'booking_id', 'previous_end_time', 'new_end_time']);

            $scheduleBlocks = collect();
            if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
                $venueId = $court->venue_id;
                $scheduleBlocks = \App\Models\VenueScheduleBlock::whereDate('block_date', $date)
                    ->where(function ($q) use ($court, $venueId) {
                        $q->where('lapangan_id', $court->id);
                        if ($venueId) {
                            $q->orWhere(function ($vq) use ($venueId) {
                                $vq->where('venue_id', $venueId)->whereNull('lapangan_id');
                            });
                        }
                    })
                    ->get(['start_time', 'end_time']);
            }

            for ($m = $openMinutes; $m + 60 <= $closeMinutes; $m += 60) {
                $start = sprintf('%02d:%02d', intdiv($m % (24 * 60), 60), $m % 60);
                $endM = $m + 60;
                $end = sprintf('%02d:%02d', intdiv($endM % (24 * 60), 60), $endM % 60);
                $endCmp = $end === '00:00' ? '24:00' : $end;

                $isBooked = false;
                foreach ($bookings as $existingBooking) {
                    $existingSlots = $existingBooking->slots && $existingBooking->slots->isNotEmpty()
                        ? $existingBooking->slots->map(fn ($es) => ['start_time' => substr((string) $es->start_time, 0, 5), 'end_time' => substr((string) $es->end_time, 0, 5)])->all()
                        : [['start_time' => substr((string) $existingBooking->start_time, 0, 5), 'end_time' => substr((string) $existingBooking->end_time, 0, 5)]];
                    foreach ($existingSlots as $es) {
                        $esStart = $es['start_time'];
                        $esEnd = $es['end_time'] === '00:00' ? '24:00' : $es['end_time'];
                        if ($esStart < $endCmp && $esEnd > $start) {
                            $isBooked = true;
                            break 2;
                        }
                    }
                }

                if (!$isBooked) {
                    foreach ($pendingExtensions as $ext) {
                        $extStart = substr((string) $ext->previous_end_time, 0, 5);
                        $extEnd = substr((string) $ext->new_end_time, 0, 5);
                        $extEnd = $extEnd === '00:00' ? '24:00' : $extEnd;
                        if ($extStart < $endCmp && $extEnd > $start) {
                            $isBooked = true;
                            break;
                        }
                    }
                }

                $isBlocked = false;
                foreach ($scheduleBlocks as $block) {
                    $blockStart = substr((string) $block->start_time, 0, 5);
                    $blockEnd = substr((string) $block->end_time, 0, 5);
                    $blockEnd = $blockEnd === '00:00' ? '24:00' : $blockEnd;
                    if ($blockStart < $endCmp && $blockEnd > $start) {
                        $isBlocked = true;
                        break;
                    }
                }

                $slotStartWib = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $start, $tz);
                $isPast = $date < $nowWib->toDateString() || ($date === $nowWib->toDateString() && $slotStartWib->lessThanOrEqualTo($nowWib));

                $slots[] = [
                    'start' => $start,
                    'end' => $end,
                    'label' => $start . ' - ' . $end,
                    'is_booked' => $isBooked,
                    'is_blocked' => $isBlocked,
                    'is_past' => $isPast,
                    'available' => !$isBooked && !$isBlocked && !$isPast,
                ];
            }
        }

        return response()->json([
            'ok' => true,
            'field_id' => $court->id,
            'date' => $date,
            'open_time' => $open,
            'close_time' => $close,
            'is_closed_day' => $isClosedDay || !$open || !$close,
            'price_per_hour' => $pricePerHour,
            'slots' => $slots,
        ]);
    }

    public function bookingStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'venue_id' => ['required', 'exists:venues,id'],
            'user_id' => ['required', 'exists:users,id'],
            'lapangan_id' => ['required', 'exists:lapangan,id'],
            'payment_method' => ['required', 'in:Cash,Transfer Manual'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'hours' => ['required', 'integer', 'min:1', 'max:8'],
            'payment_status' => ['required', 'in:Menunggu,Lunas'],
        ]);

        $venue = $this->managedVenuesQuery($request)->find($data['venue_id']);
        if (!$venue) {
            return back()->withInput()->withErrors(['venue_id' => 'Venue di luar hak akses Anda.']);
        }

        $bookingUser = User::whereKey($data['user_id'])->where('role', 'user')->where('status', 'Aktif')->first();
        if (!$bookingUser) {
            return back()->withInput()->withErrors(['user_id' => 'User tidak valid atau tidak aktif.']);
        }

        $court = $this->accessibleCourtsQuery($request, (int) $venue->id)->with('venue')->find($data['lapangan_id']);
        if (!$court || (int) $court->venue_id !== (int) $venue->id) {
            return back()->withInput()->withErrors(['lapangan_id' => 'Lapangan tidak tersedia untuk venue yang dipilih.']);
        }
        $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
        if ($data['booking_date'] < $nowWib->toDateString()) {
            return back()->withInput()->withErrors(['booking_date' => 'Tanggal booking tidak boleh lewat.']);
        }
        if ($data['booking_date'] === $nowWib->toDateString() && strtotime($data['start_time']) <= strtotime($nowWib->format('H:i'))) {
            return back()->withInput()->withErrors(['start_time' => 'Untuk booking hari ini (WIB), jam mulai harus masih akan datang.']);
        }
        $start = strtotime($data['start_time']);
        $end = strtotime($data['end_time']);
        if ($end <= $start) {
            return back()->withInput()->withErrors(['end_time' => 'Jam selesai harus lebih akhir dari jam mulai.']);
        }
        if (($end - $start) !== ((int) $data['hours'] * 3600)) {
            return back()->withInput()->withErrors(['hours' => 'Durasi harus sesuai dengan selisih jam mulai dan jam selesai.']);
        }

        $pricing = app(\App\Services\CourtPricingService::class);
        if (!$pricing->isOperatingDay($court->venue, $data['booking_date'])) {
            return back()->withInput()->withErrors(['booking_date' => 'Venue tidak beroperasi pada tanggal tersebut.']);
        }
        if (!$pricing->withinOperatingHours($court->venue, $data['start_time'], (int) $data['hours'])) {
            return back()->withInput()->withErrors(['start_time' => 'Jam booking berada di luar jam operasional venue.']);
        }

        $slotItems = [];
        $cursor = strtotime($data['start_time']);
        for ($i = 0; $i < (int) $data['hours']; $i++) {
            $s = date('H:i', $cursor + ($i * 3600));
            $e = date('H:i', $cursor + (($i + 1) * 3600));
            $slotItems[] = ['start_time' => $s, 'end_time' => $e];
        }

        $bookings = Booking::with('slots:id,booking_id,start_time,end_time')
            ->where('lapangan_id', $court->id)
            ->whereDate('booking_date', $data['booking_date'])
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->get(['id', 'start_time', 'end_time']);
        foreach ($slotItems as $slot) {
            foreach ($bookings as $existingBooking) {
                $existingSlots = $existingBooking->slots && $existingBooking->slots->isNotEmpty()
                    ? $existingBooking->slots->map(fn ($es) => ['start_time' => substr((string) $es->start_time, 0, 5), 'end_time' => substr((string) $es->end_time, 0, 5)])->all()
                    : [['start_time' => substr((string) $existingBooking->start_time, 0, 5), 'end_time' => substr((string) $existingBooking->end_time, 0, 5)]];
                foreach ($existingSlots as $es) {
                    if ($es['start_time'] < $slot['end_time'] && $es['end_time'] > $slot['start_time']) {
                        return back()->withInput()->withErrors(['start_time' => 'Jadwal bentrok. Jam ' . $slot['start_time'] . ' sudah dibooking.']);
                    }
                }
            }
            $pendingExt = BookingExtension::where('status', 'Menunggu')
                ->where('previous_end_time', '<', $slot['end_time'])
                ->where('new_end_time', '>', $slot['start_time'])
                ->whereHas('booking', fn ($q) => $q->where('lapangan_id', $court->id)->whereDate('booking_date', $data['booking_date'])->whereIn('status', ['Menunggu', 'DP', 'Lunas']))
                ->exists();
            if ($pendingExt) {
                return back()->withInput()->withErrors(['start_time' => 'Jam ' . $slot['start_time'] . ' sedang menunggu pembayaran perpanjangan.']);
            }
        }

        $quote = $pricing->quote($court, $data['booking_date'], $data['start_time'], (int) $data['hours']);
        $totalPrice = (int) ($quote['total'] ?? 0);
        $isPaid = $data['payment_status'] === 'Lunas';

        $booking = DB::transaction(function () use ($data, $court, $totalPrice, $isPaid, $slotItems, $quote) {
            $booking = Booking::create([
                'user_id' => $data['user_id'],
                'lapangan_id' => $court->id,
                'payment_method' => $data['payment_method'],
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'hours' => (int) $data['hours'],
                'total_price' => $totalPrice,
                'status' => $isPaid ? 'Lunas' : 'Menunggu',
            ]);

            $quoteItems = is_array($quote['items'] ?? null) ? array_values($quote['items']) : [];
            $createdSlots = 0;

            foreach ($quoteItems as $index => $item) {
                $startTime = $item['start_time'] ?? $item['start'] ?? ($slotItems[$index]['start_time'] ?? null);
                $endTime = $item['end_time'] ?? $item['end'] ?? ($slotItems[$index]['end_time'] ?? null);

                if (!$startTime || !$endTime) {
                    continue;
                }

                \App\Models\BookingSlot::create([
                    'booking_id' => $booking->id,
                    'slot_date'  => $data['booking_date'],
                    'start_time' => substr((string) $startTime, 0, 5),
                    'end_time'   => substr((string) $endTime, 0, 5),
                    'price'      => (int) ($item['price'] ?? 0),
                ]);
                $createdSlots++;
            }

            // Fallback aman: jika item quote kosong/tidak valid, pecah dari slotItems request.
            if ($createdSlots === 0) {
                $fallbackCount = max(1, count($slotItems));
                $basePrice = (int) floor($totalPrice / $fallbackCount);
                $remainder = $totalPrice - ($basePrice * $fallbackCount);

                foreach ($slotItems as $i => $slot) {
                    \App\Models\BookingSlot::create([
                        'booking_id' => $booking->id,
                        'slot_date'  => $data['booking_date'],
                        'start_time' => substr((string) $slot['start_time'], 0, 5),
                        'end_time'   => substr((string) $slot['end_time'], 0, 5),
                        'price'      => $basePrice + ($i === count($slotItems) - 1 ? $remainder : 0),
                    ]);
                }
            }

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'method' => $data['payment_method'],
                'amount' => $totalPrice,
                'status' => $isPaid ? 'Lunas' : 'Menunggu',
                'paid_at' => $isPaid ? now() : null,
                'transaction_id' => $isPaid ? 'MANUAL-' . strtoupper(\Illuminate\Support\Str::random(8)) : null,
            ]);

            if ($isPaid) {
                $user = User::whereKey($booking->user_id)->lockForUpdate()->first();
                if ($user) {
                    $venueId = $court->venue_id ? (int) $court->venue_id : null;
                    app(\App\Services\PointService::class)->awardBookingPoints($user, $venueId);
                }
                $payment->reward_points_awarded = true;
                $payment->save();
            }

            return $booking;
        });

        $booking->loadMissing('user', 'lapangan');
        if ($booking->user) {
            try {
                $booking->user->notify(new ArenaUserNotification(
                    $booking->status === 'Lunas' ? 'Booking Manual Berhasil' : 'Booking Manual Dibuat',
                    'Booking #' . $booking->id . ' untuk ' . ($booking->lapangan?->nama ?? 'lapangan') . ' pada ' . optional($booking->booking_date)->format('d M Y') . ' ' . substr((string) $booking->start_time, 0, 5) . '-' . substr((string) $booking->end_time, 0, 5) . ' telah dibuat oleh admin.' . ($booking->status === 'Lunas' ? ' Status pembayaran: Lunas.' : ''),
                    route('user.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => $booking->status === 'Lunas' ? 'booking_confirmed' : 'booking_created']
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        try {
            \App\Models\BookingRescheduleRequest::autoRejectConflictingReschedules(
                (int) $booking->lapangan_id,
                (string) $booking->booking_date?->toDateString(),
                substr((string) $booking->start_time, 0, 5),
                substr((string) $booking->end_time, 0, 5),
                (int) $booking->id
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Booking manual berhasil ditambahkan.');
    }

    private function hasPendingExtensionOverlap(int $lapanganId, string $bookingDate, string $startTime, string $endTime): bool
    {
        return \App\Models\BookingExtension::where('status', 'Menunggu')
            ->where('previous_end_time', '<', $endTime)
            ->where('new_end_time', '>', $startTime)
            ->whereHas('booking', function ($query) use ($lapanganId, $bookingDate) {
                $query->where('lapangan_id', $lapanganId)
                    ->whereDate('booking_date', $bookingDate)
                    ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
            })
            ->exists();
    }

    private function rescheduleSlotConflict(int $lapanganId, string $bookingDate, array $slotItems, int $excludeBookingId): ?string
    {
        $bookingsQuery = Booking::with([
                'slots:id,booking_id,start_time,end_time',
                'payment:id,booking_id,status,method,expired_at,created_at',
            ])
            ->where('lapangan_id', $lapanganId)
            ->whereDate('booking_date', $bookingDate)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->where('id', '!=', $excludeBookingId);

        $bookings = $bookingsQuery->get(['id', 'start_time', 'end_time', 'status']);
        $expiry = app(\App\Services\BookingExpiryService::class);
        $bookings = $bookings->filter(fn ($booking) => $expiry->isPendingBookingStillValid($booking))->values();

        $lapangan = Lapangan::select('id', 'venue_id')->find($lapanganId);

        foreach ($slotItems as $slot) {
            $start = $slot['start_time'];
            $end = $slot['end_time'];

            if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
                $blocked = \App\Models\VenueScheduleBlock::whereDate('block_date', $bookingDate)
                    ->where(function ($q) use ($lapanganId, $lapangan) {
                        $q->where('lapangan_id', $lapanganId);
                        if ($lapangan?->venue_id) {
                            $q->orWhere(function ($vq) use ($lapangan) {
                                $vq->where('venue_id', $lapangan->venue_id)->whereNull('lapangan_id');
                            });
                        }
                    })
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->exists();
                if ($blocked) {
                    return 'Jam ' . $start . ' tidak tersedia karena jadwal diblokir pengelola venue.';
                }
            }

            foreach ($bookings as $existingBooking) {
                $existingSlots = $existingBooking->slots && $existingBooking->slots->isNotEmpty()
                    ? $existingBooking->slots->map(fn ($s) => [
                        'start_time' => substr((string) $s->start_time, 0, 5),
                        'end_time' => substr((string) $s->end_time, 0, 5),
                    ])->all()
                    : [[
                        'start_time' => substr((string) $existingBooking->start_time, 0, 5),
                        'end_time' => substr((string) $existingBooking->end_time, 0, 5),
                    ]];

                foreach ($existingSlots as $es) {
                    if ($es['start_time'] < $end && $es['end_time'] > $start) {
                        return 'Jam ' . $start . ' sudah dipesan. Silakan pilih jam lain.';
                    }
                }
            }

            if ($this->hasPendingExtensionOverlap($lapanganId, $bookingDate, $start, $end)) {
                return 'Jam ' . $start . ' sedang menunggu pembayaran perpanjangan. Pilih jam lain.';
            }
        }

        return null;
    }

    public function bookingRescheduleApprove(Request $request, BookingRescheduleRequest $reschedule): RedirectResponse
    {
        $reschedule->loadMissing('booking.lapangan.venue', 'user');
        $booking = $reschedule->booking;
        abort_unless($booking, 404);
        $this->ensureBookingAccess($request, $booking);

        // Pastikan status pending yang sudah terlewat tidak disetujui, walaupun halaman belum di-refresh.
        BookingRescheduleRequest::expireOverduePending([$booking->id]);
        $reschedule->refresh();

        if ($reschedule->status !== 'Menunggu') {
            $msg = $reschedule->status === 'Kedaluwarsa'
                ? 'Permintaan reschedule tidak dapat disetujui karena jadwal booking awal sudah dimulai atau terlewat.'
                : 'Pengajuan reschedule ini sudah diproses.';
            return back()->with('error', $msg);
        }

        try {
            DB::transaction(function () use ($reschedule, $booking, $request) {
                $lockedRequest = BookingRescheduleRequest::whereKey($reschedule->id)->lockForUpdate()->firstOrFail();
                if ($lockedRequest->status !== 'Menunggu') {
                    $msg = $lockedRequest->status === 'Kedaluwarsa'
                        ? 'Permintaan reschedule tidak dapat disetujui karena jadwal booking awal sudah dimulai atau terlewat.'
                        : 'Pengajuan reschedule ini sudah diproses.';
                    throw new \RuntimeException($msg);
                }

                $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                $lockedBooking->loadMissing(['lapangan.venue', 'slots', 'user']);

                if (! $lockedBooking->is_paid || strtolower((string) $lockedBooking->effective_status) !== 'lunas') {
                    throw new \RuntimeException('Reschedule hanya bisa disetujui untuk booking yang sudah Lunas.');
                }

                $oldStart = \Carbon\Carbon::parse($lockedBooking->booking_date?->toDateString() . ' ' . substr((string) $lockedBooking->start_time, 0, 5), 'Asia/Jakarta');
                if (\Carbon\Carbon::now('Asia/Jakarta')->greaterThanOrEqualTo($oldStart)) {
                    // Tandai kedaluwarsa (riwayat tetap ada) agar tombol tidak lagi muncul setelah refresh.
                    BookingRescheduleRequest::whereKey($lockedRequest->id)
                        ->where('status', 'Menunggu')
                        ->update([
                            'status' => 'Kedaluwarsa',
                            'admin_note' => $lockedRequest->admin_note ?: 'Kedaluwarsa otomatis karena jadwal booking awal sudah dimulai atau terlewat.',
                            'processed_at' => \Carbon\Carbon::now('Asia/Jakarta'),
                        ]);
                    throw new \RuntimeException('Permintaan reschedule tidak dapat disetujui karena jadwal booking awal sudah dimulai atau terlewat.');
                }

                $newDate = $lockedRequest->requested_date->toDateString();
                $newStart = substr((string) $lockedRequest->requested_start_time, 0, 5);
                $newEnd = substr((string) $lockedRequest->requested_end_time, 0, 5);
                $startTs = strtotime($newStart);
                $endTs = strtotime($newEnd);

                if ($endTs <= $startTs) {
                    throw new \RuntimeException('Jam selesai reschedule harus lebih akhir dari jam mulai.');
                }

                $hours = max(1, (int) $lockedBooking->hours);
                if (($endTs - $startTs) !== $hours * 3600) {
                    throw new \RuntimeException('Durasi reschedule harus sama dengan durasi booking awal.');
                }

                $nowWib = \Carbon\Carbon::now('Asia/Jakarta'); if ($newDate < $nowWib->toDateString() || ($newDate === $nowWib->toDateString() && $startTs <= strtotime($nowWib->format('H:i')))) {
                    throw new \RuntimeException('Tanggal dan jam tujuan reschedule sudah lewat. Silakan pilih waktu yang akan datang.');
                }

                $lapangan = $lockedBooking->lapangan;
                $pricing = app(\App\Services\CourtPricingService::class);
                if (! $pricing->isOperatingDay($lapangan?->venue, $newDate)) {
                    throw new \RuntimeException('Venue tidak beroperasi pada tanggal reschedule.');
                }
                if (! $pricing->withinOperatingHours($lapangan?->venue, $newStart, $hours)) {
                    throw new \RuntimeException('Jam reschedule berada di luar jam operasional venue.');
                }

                $slotItems = [];
                for ($i = 0; $i < $hours; $i++) {
                    $slotItems[] = [
                        'start_time' => date('H:i', $startTs + ($i * 3600)),
                        'end_time' => date('H:i', $startTs + (($i + 1) * 3600)),
                    ];
                }

                $conflict = $this->rescheduleSlotConflict((int) $lockedBooking->lapangan_id, $newDate, $slotItems, (int) $lockedBooking->id);
                if ($conflict) {
                    throw new \RuntimeException('__RS_CONFLICT__' . $conflict);
                }

                $quote = $pricing->quote($lapangan, $newDate, $newStart, $hours);
                $quotedPrices = collect($quote['items'] ?? [])->map(fn ($item) => (int) ($item['price'] ?? 0))->values();
                $targetTotal = (int) $lockedBooking->total_price;

                if ($quotedPrices->count() !== count($slotItems) || $quotedPrices->isEmpty()) {
                    $base = (int) floor($targetTotal / max(1, count($slotItems)));
                    $quotedPrices = collect($slotItems)->map(fn () => $base)->values();
                }

                // Tanpa biaya tambahan: pastikan total harga slot tetap sama dengan total booking.
                $sum = (int) $quotedPrices->sum();
                if ($quotedPrices->isNotEmpty()) {
                    $lastIndex = $quotedPrices->count() - 1;
                    $quotedPrices[$lastIndex] = (int) $quotedPrices[$lastIndex] + ($targetTotal - $sum);
                }

                $lockedBooking->update([
                    'booking_date' => $newDate,
                    'start_time' => $newStart,
                    'end_time' => $newEnd,
                ]);

                $lockedBooking->slots()->delete();
                foreach ($slotItems as $index => $slot) {
                    $price = max(0, (int) ($quotedPrices[$index] ?? 0));
                    \App\Models\BookingSlot::create([
                        'booking_id' => $lockedBooking->id,
                        'slot_date' => $newDate,
                        'start_time' => $slot['start_time'],
                        'end_time' => $slot['end_time'],
                        'price' => $price,
                    ]);
                }

                OpenMatch::where('booking_id', $lockedBooking->id)
                    ->whereIn('status', ['Open', 'Penuh'])
                    ->update([
                        'tanggal' => $newDate,
                        'start_time' => $newStart,
                        'end_time' => $newEnd,
                    ]);

                $lockedRequest->update([
                    'status' => 'Disetujui',
                    'processed_by_admin_id' => $request->session()->get('admin_user_id'),
                    'processed_at' => now(),
                ]);

                try {
                    $lockedBooking->user?->notify(new ArenaUserNotification(
                        'Reschedule Booking Disetujui',
                        'Booking #' . $lockedBooking->id . ' (' . ($lapangan?->nama ?? 'Lapangan') . ') di-reschedule ke ' . \Carbon\Carbon::parse($newDate)->format('d M Y') . ' ' . $newStart . '-' . $newEnd . '.',
                        route('user.bookings', [], false),
                        'booking',
                        false,
                        ['reference_id' => (string) $lockedBooking->id, 'booking_id' => (string) $lockedBooking->id, 'action' => 'booking_rescheduled']
                    ));
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        } catch (\RuntimeException $e) {
            $msg = $e->getMessage();
            if (str_starts_with($msg, '__RS_CONFLICT__')) {
                $reason = trim(substr($msg, strlen('__RS_CONFLICT__')));
                try {
                    $reschedule->refresh();
                    if ($reschedule->status === 'Menunggu') {
                        $reschedule->update([
                            'status' => 'Ditolak',
                            'admin_note' => 'Ditolak otomatis karena slot jadwal tujuan sudah dibooking pengguna lain. ' . $reason,
                            'processed_by_admin_id' => $request->session()->get('admin_user_id'),
                            'processed_at' => \Carbon\Carbon::now('Asia/Jakarta'),
                        ]);
                        try {
                            $reschedule->user?->notify(new ArenaUserNotification(
                                'Reschedule Booking Ditolak',
                                'Pengajuan reschedule booking #' . $booking->id . ' ditolak otomatis karena slot tujuan sudah dibooking pengguna lain.',
                                route('user.bookings', [], false),
                                'booking',
                                false,
                                ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'booking_reschedule_rejected']
                            ));
                        } catch (\Throwable $ne) { report($ne); }
                    }
                } catch (\Throwable $ue) { report($ue); }
                return back()->with('error', 'Jadwal yang kamu pilih sudah dipesan pengguna lain. Silakan pilih waktu yang tersedia. ' . $reason);
            }
            return back()->with('error', $msg);
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal menyetujui reschedule. Silakan coba lagi.');
        }

        try {
            $booking->refresh();
            \App\Models\BookingRescheduleRequest::autoRejectConflictingReschedules(
                (int) $booking->lapangan_id,
                (string) $booking->booking_date?->toDateString(),
                substr((string) $booking->start_time, 0, 5),
                substr((string) $booking->end_time, 0, 5),
                (int) $booking->id
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Reschedule booking berhasil disetujui dan jadwal diperbarui.');
    }

    public function bookingRescheduleReject(Request $request, BookingRescheduleRequest $reschedule): RedirectResponse
    {
        $reschedule->loadMissing('booking.lapangan.venue', 'user');
        $booking = $reschedule->booking;
        abort_unless($booking, 404);
        $this->ensureBookingAccess($request, $booking);

        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        BookingRescheduleRequest::expireOverduePending([$booking->id]);
        $reschedule->refresh();

        $updated = false;
        DB::transaction(function () use ($reschedule, $request, $data, &$updated) {
            $locked = BookingRescheduleRequest::whereKey($reschedule->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'Menunggu') {
                return;
            }

            $locked->update([
                'status' => 'Ditolak',
                'admin_note' => $data['admin_note'] ?? null,
                'processed_by_admin_id' => $request->session()->get('admin_user_id'),
                'processed_at' => now(),
            ]);
            $reschedule->forceFill($locked->only(['status', 'admin_note', 'processed_by_admin_id', 'processed_at']));
            $updated = true;
        });

        if (! $updated) {
            $msg = $reschedule->status === 'Kedaluwarsa'
                ? 'Pengajuan reschedule ini sudah kedaluwarsa karena jadwal booking awal sudah dimulai atau terlewat.'
                : 'Pengajuan reschedule ini sudah diproses.';
            return back()->with('error', $msg);
        }

        try {
            $reschedule->user?->notify(new ArenaUserNotification(
                'Reschedule Booking Ditolak',
                'Pengajuan reschedule booking #' . $booking->id . ' ditolak.' . (! empty($data['admin_note']) ? ' Catatan: ' . $data['admin_note'] : ''),
                route('user.bookings', [], false),
                'booking',
                false,
                ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'booking_reschedule_rejected']
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Pengajuan reschedule telah ditolak.');
    }

    public function bookingToggle(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureBookingAccess($request, $booking);
        return back()->with('error', 'Status lunas tidak dapat diubah manual. Pembayaran hanya dikonfirmasi otomatis oleh notifikasi Midtrans yang valid.');
    }

    public function bookingDelete(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureBookingAccess($request, $booking);
        try {
            DB::transaction(function () use ($booking) {
                $booking->payments()->delete();
                $booking->extensions()->delete();
                $booking->slots()->delete();
                $booking->delete();
            });
            return back()->with('success', 'Booking berhasil dihapus.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Booking tidak dapat dihapus karena masih terhubung dengan data lain.');
        }
    }

    /** Workspace for Open Match and Event controls. */
    public function openMatches(Request $request): View
    {
        $courtIds = $this->ownedCourtsQuery($request)->select('id');
        $filter = $request->query('filter', 'aktif');

        $adminId = (int) $request->session()->get('admin_user_id');
        $baseQuery = OpenMatch::with(['booking.user', 'booking.lapangan.venue', 'directLapangan.venue', 'directVenue', 'participants', 'creatorAdmin']);
        if (!$this->isSuperadmin($request)) {
            $baseQuery->where(function ($q) use ($courtIds, $adminId) {
                $q->whereHas('booking.lapangan', fn ($b) => $b->whereIn('id', $courtIds))
                  ->orWhereIn('lapangan_id', $courtIds)
                  ->orWhere('created_by_admin_id', $adminId);
            });
        }

        $allMatches = (clone $baseQuery)->latest('tanggal')->latest('start_time')->get();
        $isFinished = fn ($match) => $match->status === 'Selesai' || $match->has_ended;
        $isCancelled = fn ($match) => $match->status === 'Dibatalkan';

        $counts = [
            'aktif' => $allMatches->filter(fn ($m) => ! $isCancelled($m) && ! $isFinished($m))->count(),
            'selesai' => $allMatches->filter(fn ($m) => ! $isCancelled($m) && $isFinished($m))->count(),
            'dibatalkan' => $allMatches->filter(fn ($m) => $isCancelled($m))->count(),
            'semua' => $allMatches->count(),
        ];

        if (! in_array($filter, ['aktif', 'selesai', 'dibatalkan', 'semua'], true)) {
            $filter = 'aktif';
        }

        $matches = match ($filter) {
            'selesai' => $allMatches->filter(fn ($m) => ! $isCancelled($m) && $isFinished($m))->values(),
            'dibatalkan' => $allMatches->filter(fn ($m) => $isCancelled($m))->values(),
            'semua' => $allMatches->values(),
            default => $allMatches->filter(fn ($m) => ! $isCancelled($m) && ! $isFinished($m))->values(),
        };

        $venueFilter = $request->integer('venue_id');
        $courtFilter = $request->integer('lapangan_id');

        $courts = $this->ownedCourtsQuery($request)->with('venue')->orderBy('nama')->get();
        $venues = $courts->pluck('venue')->filter()->unique('id')->sortBy('name')->values();

        $bookingsQuery = Booking::with(['user', 'lapangan.venue', 'slots'])
            ->whereIn('lapangan_id', $courtIds)
            ->whereIn('status', ['Lunas', 'DP']);
        if ($venueFilter) {
            $bookingsQuery->whereHas('lapangan', fn ($q) => $q->where('venue_id', $venueFilter));
        }
        if ($courtFilter) {
            $bookingsQuery->where('lapangan_id', $courtFilter);
        }
        $bookings = $bookingsQuery->latest()->get();

        return view('admin.open-matches', $this->layoutData($request, compact(
            'matches', 'bookings', 'filter', 'counts', 'venues', 'courts', 'venueFilter', 'courtFilter'
        )));
    }

    public function openMatchStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'venue_id' => ['nullable', 'exists:venues,id'],
            'lapangan_id' => ['nullable', 'exists:lapangan,id'],
            'title' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'string', 'max:100'],
            'registration_type' => ['nullable', 'in:Individu,Kelompok'],
            'tanggal' => ['required', 'date'],
            'start_time' => ['nullable'],
            'end_time' => ['nullable'],
            'jumlah_pemain' => ['required', 'integer', 'min:1', 'max:99'],
            'jumlah_bergabung' => ['nullable', 'integer', 'min:0', 'max:99'],
            'biaya_per_pemain' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'level' => ['nullable', 'string', 'max:50'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'in:Open,Penuh,Selesai,Dibatalkan'],
            'cover_image_source' => ['nullable', 'in:default,upload'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        if (!empty($data['booking_id'])) {
            $booking = Booking::with(['slots', 'lapangan.venue'])->findOrFail($data['booking_id']);
            $this->ensureBookingAccess($request, $booking);
            $data['tanggal'] = $booking->booking_date?->toDateString() ?? $data['tanggal'];
            $data['start_time'] = substr((string) $booking->start_time, 0, 5);
            $data['end_time'] = substr((string) $booking->end_time, 0, 5);
            $data['lapangan_id'] = $booking->lapangan_id;
            $data['venue_id'] = $booking->lapangan?->venue_id;
        } else {
            $lapangan = $this->ownedCourtsQuery($request)->with('venue')->find($data['lapangan_id'] ?? null);
            if (!$lapangan) {
                return back()->withInput()->withErrors(['lapangan_id' => 'Pilih booking atau pilih lapangan yang Anda kelola agar lokasi open match terdaftar.']);
            }
            $data['lapangan_id'] = $lapangan->id;
            $data['venue_id'] = $lapangan->venue_id ?: ($data['venue_id'] ?? null);
        }

        $data['jumlah_bergabung'] = $data['jumlah_bergabung'] ?? 0;
        $data['registration_type'] = $data['registration_type'] ?? 'Individu';
        $data['created_by_admin_id'] = $request->session()->get('admin_user_id');

        $coverSource = $data['cover_image_source'] ?? 'default';
        if ($coverSource === 'upload' && $request->hasFile('cover_image')) {
            $data['cover_image'] = app(MediaStorage::class)->store($request->file('cover_image'), 'open-matches/covers');
        } else {
            $lapangan = !empty($data['lapangan_id']) ? \App\Models\Lapangan::find($data['lapangan_id']) : null;
            $data['cover_image'] = $lapangan?->foto;
        }
        unset($data['cover_image_source']);

        $match = OpenMatch::create($data);

        if (! empty($data['booking_id'])) {
            $hostId = Booking::find($data['booking_id'])?->user_id;

            if ($hostId) {
                OpenMatchParticipant::insertOrIgnore([
                    'open_match_id' => $match->id,
                    'user_id' => $hostId,
                    'role' => 'Host',
                    'member_count' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Notifikasi ke host/pemilik booking saja (jangan broadcast ke semua user).
        $hostUser = !empty($hostId) ? User::find($hostId) : null;
        if ($hostUser) {
            try {
                $hostUser->notify(new ArenaUserNotification(
                    'Open Match Berhasil Dibuat',
                    'Open Match "' . $match->title . '" berhasil dibuat.',
                    route('user.openmatches', [], false),
                    'open_match',
                    false,
                    ['reference_id' => (string) $match->id, 'open_match_id' => (string) $match->id, 'action' => 'open_match_created']
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Open match berhasil ditambahkan.');
    }

    public function openMatchUpdate(Request $request, OpenMatch $openMatch): RedirectResponse
    {
        $data = $request->validate([
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'venue_id' => ['nullable', 'exists:venues,id'],
            'lapangan_id' => ['nullable', 'exists:lapangan,id'],
            'title' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'string', 'max:100'],
            'registration_type' => ['nullable', 'in:Individu,Kelompok'],
            'tanggal' => ['required', 'date'],
            'start_time' => ['nullable'],
            'end_time' => ['nullable'],
            'jumlah_pemain' => ['required', 'integer', 'min:1', 'max:99'],
            'jumlah_bergabung' => ['nullable', 'integer', 'min:0', 'max:99'],
            'biaya_per_pemain' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'level' => ['nullable', 'string', 'max:50'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'in:Open,Penuh,Selesai,Dibatalkan'],
            'cover_image_source' => ['nullable', 'in:keep,default,upload'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $this->ensureOpenMatchAccess($request, $openMatch);

        $wasCancelled = $openMatch->status === 'Dibatalkan';
        if (!empty($data['booking_id'])) {
            $booking = Booking::with(['slots', 'lapangan.venue'])->findOrFail($data['booking_id']);
            $this->ensureBookingAccess($request, $booking);
            $data['tanggal'] = $booking->booking_date?->toDateString() ?? $data['tanggal'];
            $data['start_time'] = substr((string) $booking->start_time, 0, 5);
            $data['end_time'] = substr((string) $booking->end_time, 0, 5);
            $data['lapangan_id'] = $booking->lapangan_id;
            $data['venue_id'] = $booking->lapangan?->venue_id;
        } elseif (!empty($data['lapangan_id'])) {
            $lapangan = $this->ownedCourtsQuery($request)->with('venue')->find($data['lapangan_id']);
            if (!$lapangan) {
                return back()->withInput()->withErrors(['lapangan_id' => 'Pilih booking atau pilih lapangan yang Anda kelola agar lokasi open match terdaftar.']);
            }
            $data['lapangan_id'] = $lapangan->id;
            $data['venue_id'] = $lapangan->venue_id ?: ($data['venue_id'] ?? null);
        } else {
            // Form admin edit tidak selalu mengirim relasi; pertahankan relasi existing.
            $data['booking_id'] = $openMatch->booking_id;
            $data['lapangan_id'] = $openMatch->lapangan_id;
            $data['venue_id'] = $openMatch->venue_id;
        }

        $data['jumlah_bergabung'] = $data['jumlah_bergabung'] ?? 0;
        $data['registration_type'] = $data['registration_type'] ?? $openMatch->registration_type ?? 'Individu';

        $coverSource = $data['cover_image_source'] ?? 'keep';
        if ($coverSource === 'upload' && $request->hasFile('cover_image')) {
            $data['cover_image'] = app(MediaStorage::class)->store($request->file('cover_image'), 'open-matches/covers');
        } elseif ($coverSource === 'default') {
            $lapangan = !empty($data['lapangan_id']) ? \App\Models\Lapangan::find($data['lapangan_id']) : null;
            $data['cover_image'] = $lapangan?->foto;
        } else {
            unset($data['cover_image']);
        }
        unset($data['cover_image_source']);

        $openMatch->update($data);
        if (!$wasCancelled && $openMatch->status === 'Dibatalkan') {
            $openMatch->loadMissing('booking.user');
            $openMatch->booking?->user?->notify(new ArenaUserNotification(
                'Open Match Dibatalkan',
                'Open Match ' . $openMatch->title . ' telah dibatalkan oleh pengelola.',
                route('user.openmatches', [], false),
                'open_match',
                false,
                ['reference_id' => (string) $openMatch->id, 'open_match_id' => (string) $openMatch->id, 'action' => 'open_match_cancelled']
            ));
        }

        return back()->with('success', 'Open match berhasil diperbarui.');
    }

    private function ensureOpenMatchAccess(Request $request, OpenMatch $openMatch): void
    {
        if ($this->isSuperadmin($request)) return;
        $adminId = (int) $request->session()->get('admin_user_id');
        $openMatch->loadMissing(['booking.lapangan.venue', 'directLapangan.venue']);
        $ownerId = (int) (
            $openMatch->booking?->lapangan?->owner_admin_id
            ?? $openMatch->directLapangan?->owner_admin_id
            ?? $openMatch->booking?->lapangan?->venue?->owner_admin_id
            ?? $openMatch->directLapangan?->venue?->owner_admin_id
            ?? 0
        );
        $isCreator = (int) ($openMatch->created_by_admin_id ?? 0) === $adminId;
        abort_unless($ownerId === $adminId || $isCreator, 403);
    }

    public function openMatchToggle(Request $request, OpenMatch $openMatch): RedirectResponse
    {
        $this->ensureOpenMatchAccess($request, $openMatch);
        $next = match ($openMatch->status) {
            'Open' => 'Penuh',
            'Penuh' => 'Selesai',
            'Selesai' => 'Open',
            default => 'Open',
        };

        $openMatch->update(['status' => $next]);

        try {
            $openMatch->loadMissing(['booking.user', 'participants']);
            $recipients = collect([$openMatch->booking?->user])
                ->merge($openMatch->participants)
                ->filter()
                ->unique('id');
            foreach ($recipients as $recipient) {
                $recipient->notify(new ArenaUserNotification(
                    'Status Open Match Berubah',
                    'Status open match "' . $openMatch->title . '" sekarang: ' . $next . '.',
                    route('user.openmatches', [], false),
                    'open_match',
                    false,
                    ['reference_id' => (string) $openMatch->id, 'open_match_id' => (string) $openMatch->id, 'action' => 'open_match_status_changed', 'status' => $next]
                ));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Status open match berhasil diperbarui.');
    }

    public function openMatchCancel(Request $request, OpenMatch $openMatch): RedirectResponse
    {
        $this->ensureOpenMatchAccess($request, $openMatch);

        if ($openMatch->status === 'Dibatalkan') {
            return back()->with('success', 'Open match sudah dibatalkan.');
        }

        if ($openMatch->has_ended) {
            return back()->withErrors(['match' => 'Open match yang sudah selesai tidak dapat dibatalkan.']);
        }

        $openMatch->update(['status' => 'Dibatalkan']);

        try {
            $openMatch->loadMissing(['booking.user', 'participants']);
            $recipients = collect([$openMatch->booking?->user])
                ->merge($openMatch->participants)
                ->filter()
                ->unique('id');
            foreach ($recipients as $recipient) {
                $recipient->notify(new ArenaUserNotification(
                    'Open Match Dibatalkan',
                    'Open match "' . $openMatch->title . '" telah dibatalkan oleh pengelola.',
                    route('user.openmatches', [], false),
                    'open_match',
                    false,
                    ['reference_id' => (string) $openMatch->id, 'open_match_id' => (string) $openMatch->id, 'action' => 'open_match_cancelled', 'status' => 'Dibatalkan']
                ));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Open match berhasil dibatalkan.');
    }

    public function openMatchDelete(Request $request, OpenMatch $openMatch): RedirectResponse
    {
        $this->ensureOpenMatchAccess($request, $openMatch);
        $openMatch->loadMissing('booking.user');
        $openMatch->booking?->user?->notify(new ArenaUserNotification(
            'Open Match Dibatalkan',
            'Open Match ' . $openMatch->title . ' telah dihapus oleh pengelola.',
            route('user.openmatches', [], false),
            'open_match',
            false,
            ['reference_id' => (string) $openMatch->id, 'open_match_id' => (string) $openMatch->id, 'action' => 'open_match_deleted']
        ));
        $openMatch->delete();
        return back()->with('success', 'Open match berhasil dihapus.');
    }

    public function reviews(Request $request): View
    {
        $reviews = Review::with(['user', 'lapangan'])->whereIn('lapangan_id', $this->ownedCourtsQuery($request)->select('id'))->latest()->get();
        return view('admin.reviews', $this->layoutData($request, compact('reviews')));
    }

    public function reviewReply(Request $request, Review $review): RedirectResponse
    {
        $review->loadMissing(['lapangan.venue', 'user']);
        $this->ensureCourtAccess($request, $review->lapangan);
        $data = $request->validate(['reply_message' => ['required', 'string', 'max:1000']]);
        $review->update($data);

        if ($review->user) {
            try {
                $review->user->notify(new ArenaUserNotification(
                    'Ulasan Anda Dibalas Pengelola',
                    'Pengelola venue membalas ulasan Anda untuk lapangan ' . ($review->lapangan?->nama ?? 'Lapangan') . ': "' . \Illuminate\Support\Str::limit($data['reply_message'], 60) . '"',
                    route('user.dashboard', [], false),
                    'review',
                    false,
                    ['reference_id' => (string) $review->id, 'review_id' => (string) $review->id, 'action' => 'review_replied']
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Balasan review berhasil disimpan.');
    }

    public function reviewToggle(Request $request, Review $review): RedirectResponse
    {
        $this->ensureCourtAccess($request, $review->lapangan);
        $review->update(['is_visible' => !$review->is_visible]);
        return back()->with('success', 'Status review berhasil diperbarui.');
    }

    public function reviewDelete(Request $request, Review $review): RedirectResponse
    {
        $this->ensureCourtAccess($request, $review->lapangan);
        $review->delete();
        return back()->with('success', 'Review berhasil dihapus.');
    }

    private function ensureRewardAccess(Request $request, Reward $reward): void
    {
        if ($this->isSuperadmin($request)) {
            return;
        }

        abort_unless((int) $reward->owner_admin_id === (int) $request->session()->get('admin_user_id'), 403);
    }

    private function rewardVenues(Request $request)
    {
        if ($this->isSuperadmin($request)) {
            return Venue::orderBy('name')->get();
        }

        return Venue::where('owner_admin_id', $request->session()->get('admin_user_id'))->orderBy('name')->get();
    }

    public function rewards(Request $request): View
    {
        $isSuperadmin = $this->isSuperadmin($request);
        $adminId = (int) $request->session()->get('admin_user_id');

        $rewardsQuery = Reward::with(['owner', 'venue'])->latest();
        $redemptionsQuery = Redemption::with(['reward.venue', 'reward.owner', 'user', 'venue', 'owner'])->latest();

        if (! $isSuperadmin) {
            $rewardsQuery->where(function ($q) use ($adminId) {
                $q->where('owner_admin_id', $adminId)->orWhereNull('owner_admin_id');
            });
            $redemptionsQuery->where(function ($q) use ($adminId) {
                $q->where('owner_admin_id', $adminId)
                    ->orWhereHas('reward', fn ($reward) => $reward->where('owner_admin_id', $adminId));
            });
        }

        $rewards = $rewardsQuery->get();
        $redemptions = $redemptionsQuery->get();
        $venues = $this->rewardVenues($request);

        return view('admin.rewards', $this->layoutData($request, compact('rewards', 'redemptions', 'venues', 'isSuperadmin')));
    }

    public function rewardStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:physical,discount_voucher,playtime_voucher'],
            'points_required' => ['required', 'integer', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'discount_percent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'free_hours' => ['nullable', 'integer', 'min:1', 'max:24'],
            'valid_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'badge' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],
        ], [
            'title.required' => 'Judul reward wajib diisi.',
            'type.required' => 'Jenis reward wajib dipilih.',
            'points_required.required' => 'Poin reward wajib diisi.',
            'points_required.integer' => 'Poin reward harus berupa angka bulat.',
            'status.in' => 'Status reward harus Aktif atau Nonaktif.',
            'image.image' => 'File reward harus berupa gambar valid.',
            'image.mimes' => 'Format gambar reward harus JPG, JPEG, PNG, WEBP, atau SVG.',
            'image.max' => 'Ukuran gambar reward maksimal 5 MB.',
        ]);

        $isSuperadmin = $this->isSuperadmin($request);
        $adminId = (int) $request->session()->get('admin_user_id');
        $venueId = $data['venue_id'] ?? null;

        $venue = null;
        if ($venueId) {
            $venue = Venue::find($venueId);
            abort_unless($venue && ($isSuperadmin || (int) $venue->owner_admin_id === $adminId), 403, 'Anda tidak memiliki akses ke venue yang dipilih.');
        } elseif (! $isSuperadmin) {
            return back()->withInput()->withErrors([
                'venue_id' => 'Admin venue wajib memilih venue untuk reward yang dikelola. Reward global hanya dapat dibuat oleh ARENASPORTS.',
            ]);
        }

        if ($data['type'] === 'discount_voucher' && empty($data['discount_percent'])) {
            return back()->withInput()->withErrors(['discount_percent' => 'Persentase diskon wajib diisi untuk voucher diskon.']);
        }
        if ($data['type'] === 'playtime_voucher' && empty($data['free_hours'])) {
            return back()->withInput()->withErrors(['free_hours' => 'Jumlah jam gratis wajib diisi untuk voucher jam bermain.']);
        }
        if ($data['type'] === 'physical') {
            $data['discount_percent'] = null;
            $data['free_hours'] = null;
        }
        if ($data['type'] === 'discount_voucher') {
            $data['free_hours'] = null;
        }
        if ($data['type'] === 'playtime_voucher') {
            $data['discount_percent'] = null;
        }

        if (! $venueId) {
            // Reward global selalu dikelola ARENASPORTS, bukan akun admin tertentu.
            $data['owner_admin_id'] = null;
        } elseif ($isSuperadmin) {
            $data['owner_admin_id'] = $venue?->owner_admin_id;
        } else {
            $data['owner_admin_id'] = $adminId;
        }
        $data['venue_id'] = $venueId ?: null;
        $data['stock'] = ($data['stock'] ?? '') === '' ? null : $data['stock'];
        $data['valid_days'] = ($data['valid_days'] ?? '') === '' ? null : $data['valid_days'];

        if ($request->hasFile('image')) {
            $data['image'] = $this->publicUpload($request, 'image', 'rewards');
        }

        Reward::create($data);

        return back()->with('success', 'Reward berhasil ditambahkan.');
    }

    public function rewardEdit(Request $request, Reward $reward): View
    {
        $this->ensureRewardAccess($request, $reward);
        $venues = $this->rewardVenues($request);
        $isSuperadmin = $this->isSuperadmin($request);
        return view('admin.reward-edit', $this->layoutData($request, compact('reward', 'venues', 'isSuperadmin')));
    }

    public function rewardUpdate(Request $request, Reward $reward): RedirectResponse
    {
        $this->ensureRewardAccess($request, $reward);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:physical,discount_voucher,playtime_voucher'],
            'points_required' => ['required', 'integer', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'discount_percent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'free_hours' => ['nullable', 'integer', 'min:1', 'max:24'],
            'valid_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'badge' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],
        ]);

        $isSuperadmin = $this->isSuperadmin($request);
        $adminId = (int) $request->session()->get('admin_user_id');
        $venueId = $data['venue_id'] ?? null;

        $venue = null;
        if ($venueId) {
            $venue = Venue::find($venueId);
            abort_unless($venue && ($isSuperadmin || (int) $venue->owner_admin_id === $adminId), 403, 'Anda tidak memiliki akses ke venue yang dipilih.');
        } elseif (! $isSuperadmin) {
            return back()->withInput()->withErrors([
                'venue_id' => 'Admin venue wajib memilih venue untuk reward yang dikelola. Reward global hanya dapat dibuat oleh ARENASPORTS.',
            ]);
        }

        if ($data['type'] === 'discount_voucher' && empty($data['discount_percent'])) {
            return back()->withInput()->withErrors(['discount_percent' => 'Persentase diskon wajib diisi untuk voucher diskon.']);
        }
        if ($data['type'] === 'playtime_voucher' && empty($data['free_hours'])) {
            return back()->withInput()->withErrors(['free_hours' => 'Jumlah jam gratis wajib diisi untuk voucher jam bermain.']);
        }
        if ($data['type'] === 'physical') {
            $data['discount_percent'] = null;
            $data['free_hours'] = null;
        }
        if ($data['type'] === 'discount_voucher') {
            $data['free_hours'] = null;
        }
        if ($data['type'] === 'playtime_voucher') {
            $data['discount_percent'] = null;
        }

        $data['venue_id'] = $venueId ?: null;
        $data['stock'] = ($data['stock'] ?? '') === '' ? null : $data['stock'];
        $data['valid_days'] = ($data['valid_days'] ?? '') === '' ? null : $data['valid_days'];
        if (! $venueId) {
            $data['owner_admin_id'] = null;
        } elseif ($isSuperadmin) {
            $data['owner_admin_id'] = $venue?->owner_admin_id;
        } else {
            $data['owner_admin_id'] = $adminId;
        }

        if ($request->hasFile('image')) {
            $this->deletePublicUpload($reward->image);
            $data['image'] = $this->publicUpload($request, 'image', 'rewards');
        }

        $reward->update($data);

        return redirect()->route('admin.rewards')->with('success', 'Reward berhasil diperbarui.');
    }

    public function rewardToggle(Request $request, Reward $reward): RedirectResponse
    {
        $this->ensureRewardAccess($request, $reward);
        $reward->update(['status' => $reward->status === 'Aktif' ? 'Nonaktif' : 'Aktif']);
        return back()->with('success', 'Status reward berhasil diperbarui.');
    }

    public function rewardDelete(Request $request, Reward $reward): RedirectResponse
    {
        $this->ensureRewardAccess($request, $reward);
        $this->deletePublicUpload($reward->image);
        $reward->delete();
        return back()->with('success', 'Reward berhasil dihapus.');
    }

    public function redemptionVerify(Request $request, Redemption $redemption): RedirectResponse
    {
        $redemption->loadMissing('reward', 'user');
        $isSuperadmin = $this->isSuperadmin($request);
        $adminId = (int) $request->session()->get('admin_user_id');
        $ownerId = $redemption->owner_admin_id ?? $redemption->reward?->owner_admin_id;
        abort_unless($isSuperadmin || ($ownerId && (int) $ownerId === $adminId), 403);

        if (in_array($redemption->status, ['Terverifikasi', 'Diverifikasi', 'Terpakai'], true)) {
            return back()->with('error', 'Penukaran ini sudah diverifikasi/digunakan sebelumnya.');
        }

        if (in_array($redemption->status, ['Ditolak', 'Kedaluwarsa'], true) || $redemption->isExpired()) {
            return back()->with('error', 'Penukaran ini tidak dapat diverifikasi karena sudah ditolak/kedaluwarsa.');
        }

        $redemption->update([
            'status' => 'Terverifikasi',
            'verified_at' => now(),
            'verified_by' => $adminId,
        ]);

        if ($redemption->user) {
            $redemption->user->notify(new ArenaUserNotification(
                'Reward Diverifikasi',
                'Reward ' . ($redemption->reward?->title ?? 'Reward') . ' telah diverifikasi oleh venue/admin.',
                route('user.rewards', [], false),
                'reward',
                false,
                ['reference_id' => (string) $redemption->id, 'redemption_id' => (string) $redemption->id, 'action' => 'reward_verified']
            ));
        }

        return back()->with('success', 'Penukaran reward berhasil diverifikasi.');
    }

    public function redemptionReject(Request $request, Redemption $redemption): RedirectResponse
    {
        $redemption->loadMissing('reward', 'user');
        $isSuperadmin = $this->isSuperadmin($request);
        $adminId = (int) $request->session()->get('admin_user_id');
        $ownerId = $redemption->owner_admin_id ?? $redemption->reward?->owner_admin_id;
        abort_unless($isSuperadmin || ($ownerId && (int) $ownerId === $adminId), 403);

        if (in_array($redemption->status, ['Terverifikasi', 'Diverifikasi', 'Terpakai'], true)) {
            return back()->with('error', 'Penukaran yang sudah diverifikasi/dipakai tidak bisa ditolak.');
        }
        if (($redemption->status ?? '') === 'Ditolak') {
            return back()->with('error', 'Penukaran ini sudah ditolak.');
        }

        $redemption->update([
            'status' => 'Ditolak',
            'verified_at' => now(),
            'verified_by' => $adminId,
        ]);

        if ($redemption->user) {
            $redemption->user->notify(new ArenaUserNotification(
                'Penukaran Reward Ditolak',
                'Penukaran reward ' . ($redemption->reward?->title ?? 'Reward') . ' ditolak oleh admin/venue. Hubungi pengelola untuk info lebih lanjut.',
                route('user.rewards', [], false),
                'reward',
                false,
                ['reference_id' => (string) $redemption->id, 'redemption_id' => (string) $redemption->id, 'action' => 'reward_rejected']
            ));
        }

        return back()->with('success', 'Penukaran reward ditolak.');
    }

    public function payments(Request $request): View
    {
        $ownedCourtIds = $this->ownedCourtsQuery($request)->select('id');

        // Proses kedaluwarsa memakai aturan backend yang sama (expired_at / TTL),
        // bukan lagi batas 5 menit yang bertentangan dengan countdown user.
        try {
            app(\App\Services\BookingExpiryService::class)->expirePendingPayments();
        } catch (\Throwable $e) {
            Log::warning('Gagal memproses kedaluwarsa pembayaran dari halaman admin.', [
                'message' => $e->getMessage(),
            ]);
        }

        // Sinkronkan pembayaran Midtrans yang masih pending dan sudah mendekati batas
        // agar status terbaru dari Midtrans ikut terbaca sebelum ditampilkan.
        $staleMidtransPayments = Payment::with(['booking', 'extension'])
            ->whereHas('booking.lapangan', fn ($q) => $q->whereIn('id', $ownedCourtIds))
            ->whereRaw('LOWER(method) = ?', ['midtrans'])
            ->whereIn(DB::raw('LOWER(status)'), ['menunggu', 'pending', 'menunggu pembayaran'])
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('expired_at')
                        ->where('expired_at', '<=', now()->addMinutes(2));
                })->orWhere(function ($q2) {
                    $q2->whereNull('expired_at')
                        ->where('created_at', '<=', now()->subMinutes(8));
                });
            })
            ->latest()
            ->limit(20)
            ->get();

        foreach ($staleMidtransPayments as $stalePayment) {
            try {
                app(\App\Http\Controllers\MidtransController::class)->syncForAdmin($stalePayment);
            } catch (\Throwable $e) {
                Log::warning('Gagal sinkronisasi otomatis pembayaran Midtrans.', [
                    'payment_id' => $stalePayment->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }


        $methodFilter = strtolower(trim((string) $request->query('method', '')));
        $statusFilter = strtolower(trim((string) $request->query('status', '')));
        $search = trim((string) $request->query('q', ''));

        $paymentsQuery = Payment::with(['user', 'booking.lapangan.venue', 'extension'])
            ->whereHas('booking.lapangan', fn ($q) => $q->whereIn('id', $ownedCourtIds))
            ->latest();

        if (in_array($methodFilter, ['midtrans', 'tunai', 'cash', 'voucher', 'gratis'], true)) {
            $methodValues = $methodFilter === 'tunai' ? ['tunai', 'cash'] : [$methodFilter];
            $paymentsQuery->whereIn(DB::raw('LOWER(method)'), $methodValues);
        }

        if ($statusFilter !== '') {
            $statusMap = [
                'menunggu' => ['menunggu', 'pending', 'menunggu pembayaran'],
                'menunggu-konfirmasi' => ['menunggu konfirmasi', 'belum diverifikasi', 'belum di verifikasi'],
                'belum-verifikasi' => ['menunggu konfirmasi', 'belum diverifikasi', 'belum di verifikasi'],
                'lunas' => ['lunas', 'settlement', 'capture', 'success', 'paid', 'selesai', 'gratis'],
                'gagal' => ['gagal', 'failed', 'deny', 'cancel', 'ditolak', 'dibatalkan', 'kedaluwarsa', 'expired'],
            ];
            $statusValues = $statusMap[$statusFilter] ?? null;
            if ($statusValues) {
                $paymentsQuery->whereIn(DB::raw('LOWER(status)'), $statusValues);
            }
        }

        if ($search !== '') {
            $paymentsQuery->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhere('booking_id', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhere('midtrans_order_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $payments = $paymentsQuery->get();
        $filters = [
            'method' => $methodFilter,
            'status' => $statusFilter,
            'q' => $search,
        ];

        return view('admin.payments', $this->layoutData($request, compact('payments', 'filters')));
    }

    /** Tampilkan satu struk untuk satu transaksi pembayaran Cash yang sudah lunas. */
    public function paymentReceipt(Request $request, Payment $payment): View
    {
        $payment->load(['user', 'booking.user', 'booking.lapangan.venue', 'booking.slots', 'extension']);
        abort_unless($payment->booking, 404);
        $this->ensureBookingAccess($request, $payment->booking);

        abort_unless(in_array(strtolower((string) $payment->status), [
            'lunas', 'settlement', 'capture', 'success', 'paid', 'gratis'
        ], true), 403, 'Struk hanya tersedia setelah pembayaran lunas/gratis.');

        return view('admin.payment-receipt', compact('payment'));
    }

    public function paymentVerify(Request $request, Payment $payment): RedirectResponse
    {
        $payment->loadMissing('booking.lapangan');
        abort_unless($payment->booking, 404);
        $this->ensureBookingAccess($request, $payment->booking);

        $method = strtolower((string) $payment->method);
        if (!in_array($method, ['cash', 'tunai'], true)) {
            return back()->with(
                'error',
                'Pembayaran online tidak dapat dikonfirmasi secara manual. Status Midtrans diperbarui melalui notifikasi resmi.'
            );
        }

        if (in_array(strtolower((string) $payment->status), [
            'gagal', 'failed', 'deny', 'cancel', 'expire', 'expired'
        ], true)) {
            return back()->with('error', 'Pembayaran tunai yang sudah gagal tidak dapat dikonfirmasi.');
        }

        $isExtension = !empty($payment->booking_extension_id);

        $result = DB::transaction(function () use ($payment, $isExtension, $request): array {
            $lockedPayment = Payment::whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $booking = Booking::whereKey($lockedPayment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            $method = strtolower((string) $lockedPayment->method);
            if (!in_array($method, ['cash', 'tunai'], true)) {
                throw new \RuntimeException('Metode pembayaran bukan tunai.');
            }

            $isAlreadyPaid = in_array(strtolower((string) $lockedPayment->status), [
                'lunas', 'settlement', 'capture', 'success', 'paid'
            ], true);

            if ($isExtension) {
                $extension = BookingExtension::whereKey($lockedPayment->booking_extension_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($isAlreadyPaid && $extension->status === 'Lunas' && $extension->processed_at) {
                    return ['changed' => false, 'type' => 'extension'];
                }

                if ($extension->status !== 'Menunggu' && !($isAlreadyPaid && $extension->status === 'Lunas')) {
                    throw new \RuntimeException('Status perpanjangan tidak lagi menunggu konfirmasi.');
                }

                if ($booking->status !== 'Lunas') {
                    throw new \RuntimeException('Booking awal harus berstatus Lunas sebelum perpanjangan dikonfirmasi.');
                }

                $prevEnd = substr((string) $extension->previous_end_time, 0, 5);
                $bookingEnd = substr((string) $booking->end_time, 0, 5);
                if ($bookingEnd !== $prevEnd) {
                    throw new \RuntimeException('Waktu akhir booking sudah berubah. Perpanjangan ini perlu diperiksa ulang.');
                }

                $bookingEndAt = \Carbon\Carbon::parse(
                    $booking->booking_date?->toDateString() . ' ' . $bookingEnd
                );
                if (now()->greaterThanOrEqualTo($bookingEndAt)) {
                    throw new \RuntimeException('Perpanjangan tidak dapat dikonfirmasi karena waktu booking sudah selesai.');
                }

                $bookingDate = $booking->booking_date?->toDateString();
                $slotItems = [];
                $cursor = strtotime(substr((string) $extension->previous_end_time, 0, 5));
                $endTs = strtotime(substr((string) $extension->new_end_time, 0, 5));
                while ($cursor < $endTs) {
                    $s = date('H:i', $cursor);
                    $e = date('H:i', $cursor + 3600);
                    $slotItems[] = ['start_time' => $s, 'end_time' => $e];
                    $cursor += 3600;
                }

                $conflict = $this->extensionSlotConflict((int) $booking->lapangan_id, $bookingDate, $slotItems, (int) $booking->id, (int) $extension->id);
                if ($conflict) {
                    throw new \RuntimeException($conflict);
                }

                $booking->loadMissing(['slots', 'lapangan.venue', 'user']);
                $pricing = app(\App\Services\CourtPricingService::class);

                if ($booking->slots->isEmpty()) {
                    $origCursor = strtotime(substr((string) $booking->start_time, 0, 5));
                    $origEndTs = strtotime(substr((string) $extension->previous_end_time, 0, 5));
                    while ($origCursor < $origEndTs) {
                        $s = date('H:i', $origCursor);
                        $e = date('H:i', $origCursor + 3600);
                        $slotPrice = (int) ($pricing->quote($booking->lapangan, $bookingDate, $s, 1)['items'][0]['price'] ?? 0);
                        \App\Models\BookingSlot::create([
                            'booking_id' => $booking->id,
                            'slot_date'  => $bookingDate,
                            'start_time' => $s,
                            'end_time'   => $e,
                            'price'      => $slotPrice,
                        ]);
                        $origCursor += 3600;
                    }
                }

                $extHours = max(1, (int) $extension->hours);
                $remainingAmount = (int) $extension->amount;
                foreach ($slotItems as $i => $slot) {
                    $slotPrice = ($i === $extHours - 1)
                        ? $remainingAmount
                        : (int) floor(((int) $extension->amount) / $extHours);
                    $remainingAmount -= $slotPrice;
                    \App\Models\BookingSlot::create([
                        'booking_id' => $booking->id,
                        'slot_date'  => $bookingDate,
                        'start_time' => $slot['start_time'],
                        'end_time'   => $slot['end_time'],
                        'price'      => max(0, $slotPrice),
                    ]);
                }

                $booking->end_time = $extension->new_end_time;
                $booking->hours = (int) $booking->hours + (int) $extension->hours;
                $booking->total_price = (float) $booking->total_price + (float) $extension->amount;
                $booking->save();

                $extension->status = 'Lunas';
                $extension->processed_at = now();
                $extension->admin_user_id = $extension->admin_user_id ?: $request->session()->get('admin_user_id');
                $extension->save();

                $lockedPayment->status = 'Lunas';
                $lockedPayment->paid_at = $lockedPayment->paid_at ?? now();
                $lockedPayment->transaction_id = $lockedPayment->transaction_id
                    ?: 'CASH-EXT-' . str_pad((string) $lockedPayment->id, 8, '0', STR_PAD_LEFT);

                if (!$lockedPayment->reward_points_awarded && (float) $extension->amount > 0 && $booking->user) {
                    $lockedUser = User::whereKey($booking->user_id)->lockForUpdate()->first();
                    if ($lockedUser) {
                        $booking->loadMissing('lapangan');
                        $venueId = $booking->lapangan?->venue_id ? (int) $booking->lapangan->venue_id : null;
                        app(\App\Services\PointService::class)->awardBookingPoints($lockedUser, $venueId);
                    }
                    $lockedPayment->reward_points_awarded = true;
                }
                $lockedPayment->save();

                $booking->user?->notify(new ArenaUserNotification(
                    'Perpanjangan Booking Dikonfirmasi',
                    'Pembayaran tunai perpanjangan booking #' . $booking->id . ' telah dikonfirmasi. Jam selesai sekarang ' . $extension->new_end_time . '.',
                    route('user.bookings', [], false),
                    'booking_extension',
                    true,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'extension_id' => (string) $extension->id, 'action' => 'extension_approved']
                ));

                return ['changed' => true, 'type' => 'extension'];
            }

            $booking->loadMissing('user', 'lapangan');
            if (!$lockedPayment->reward_points_awarded && $booking->user) {
                $lockedUser = User::whereKey($booking->user_id)->lockForUpdate()->firstOrFail();
                $venueId = $booking->lapangan?->venue_id ? (int) $booking->lapangan->venue_id : null;
                app(\App\Services\PointService::class)->awardBookingPoints($lockedUser, $venueId);
                $lockedPayment->reward_points_awarded = true;
                $lockedPayment->save();
            }

            if ($isAlreadyPaid) {
                return ['changed' => false, 'type' => 'booking'];
            }

            $lockedPayment->status = 'Lunas';
            $lockedPayment->paid_at = now();
            $lockedPayment->transaction_id = $lockedPayment->transaction_id
                ?: 'CASH-' . str_pad((string) $lockedPayment->id, 8, '0', STR_PAD_LEFT);
            $lockedPayment->save();

            $booking->status = 'Lunas';
            $booking->save();
            $booking->user?->notify(new ArenaUserNotification(
                'Pembayaran Berhasil',
                'Pembayaran tunai untuk booking #' . $booking->id . ' telah dikonfirmasi oleh Admin Venue.',
                route('user.bookings', [], false),
                'payment',
                true,
                ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'payment_id' => (string) $lockedPayment->id, 'action' => 'payment_confirmed']
            ));

            return ['changed' => true, 'type' => 'booking'];
        }, 3);

        $msg = ($result['type'] ?? '') === 'extension'
            ? 'Pembayaran tunai perpanjangan berhasil dikonfirmasi dan jam booking telah diperbarui.'
            : 'Pembayaran tunai berhasil dikonfirmasi. Booking sekarang berstatus Lunas.';

        return back()->with('success', $msg);
    }

    public function paymentReject(Request $request, Payment $payment): RedirectResponse
    {
        $payment->loadMissing('booking.lapangan', 'booking.user', 'extension');
        abort_unless($payment->booking, 404);
        $this->ensureBookingAccess($request, $payment->booking);

        $method = strtolower((string) $payment->method);
        if (!in_array($method, ['cash', 'tunai'], true)) {
            return back()->with('error', 'Pembayaran online tidak dapat ditolak secara manual dari panel ini.');
        }

        $isPaid = in_array(strtolower((string) $payment->status), [
            'lunas', 'settlement', 'capture', 'success', 'paid', 'gratis'
        ], true);
        if ($isPaid) {
            return back()->with('error', 'Pembayaran yang sudah lunas tidak dapat ditolak.');
        }

        $isExtension = !empty($payment->booking_extension_id);

        DB::transaction(function () use ($payment, $isExtension, $request): void {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $booking = Booking::whereKey($lockedPayment->booking_id)->lockForUpdate()->firstOrFail();

            $method = strtolower((string) $lockedPayment->method);
            if (!in_array($method, ['cash', 'tunai'], true)) {
                throw new \RuntimeException('Metode pembayaran bukan tunai.');
            }

            $status = strtolower((string) $lockedPayment->status);
            if (in_array($status, ['lunas', 'settlement', 'capture', 'success', 'paid', 'gratis'], true)) {
                throw new \RuntimeException('Pembayaran sudah lunas.');
            }

            $lockedPayment->status = 'Ditolak';
            $lockedPayment->paid_at = null;
            $lockedPayment->save();

            if ($isExtension) {
                $extension = BookingExtension::whereKey($lockedPayment->booking_extension_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array($extension->status, ['Ditolak', 'Dibatalkan', 'Lunas'], true)) {
                    $extension->status = 'Ditolak';
                    $extension->processed_at = now();
                    $extension->admin_user_id = $extension->admin_user_id ?: $request->session()->get('admin_user_id');
                    $note = trim((string) $extension->note);
                    $extension->note = $note !== ''
                        ? $note . ' Pengajuan ditolak admin venue (pembayaran tunai tidak dikonfirmasi).'
                        : 'Pengajuan ditolak admin venue (pembayaran tunai tidak dikonfirmasi).';
                    $extension->save();
                }

                try {
                    app(\App\Services\BookingExpiryService::class)->restoreVoucherForExtension((int) $extension->id);
                } catch (\Throwable $e) {
                    report($e);
                }

                $booking->user?->notify(new ArenaUserNotification(
                    'Pengajuan Perpanjangan Ditolak',
                    'Pengajuan perpanjangan booking #' . $booking->id . ' ditolak oleh admin venue. Jadwal booking tidak berubah.',
                    route('user.bookings', [], false),
                    'booking_extension',
                    true,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'extension_id' => (string) $extension->id, 'action' => 'extension_rejected']
                ));
            } else {
                $booking->status = 'Ditolak';
                $booking->save();

                try {
                    app(\App\Services\PromoService::class)->releaseForBooking($booking);
                } catch (\Throwable $e) {
                    report($e);
                }
                try {
                    app(\App\Services\BookingExpiryService::class)->restoreVoucherForBooking((int) $booking->id);
                } catch (\Throwable $e) {
                    report($e);
                }
                try {
                    \App\Models\BookingSlot::where('booking_id', $booking->id)->delete();
                } catch (\Throwable $e) {
                    report($e);
                }

                $booking->user?->notify(new ArenaUserNotification(
                    'Pembayaran Tunai Ditolak',
                    'Pengajuan/pembayaran tunai untuk booking #' . $booking->id . ' ditolak oleh admin venue.',
                    route('user.bookings', [], false),
                    'payment',
                    true,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'payment_id' => (string) $lockedPayment->id, 'action' => 'payment_rejected']
                ));
            }
        }, 3);

        \App\Services\AuditLogService::record(
            (int) $request->session()->get('admin_user_id'),
            (string) $request->session()->get('admin_role'),
            $isExtension ? 'extension_payment.rejected' : 'booking_payment.rejected',
            \App\Models\Payment::class,
            $payment->id,
            ['booking_id' => $payment->booking_id, 'extension_id' => $payment->booking_extension_id]
        );

        return back()->with(
            'success',
            $isExtension
                ? 'Pengajuan perpanjangan booking ditolak. Jadwal booking tetap tidak berubah.'
                : 'Pembayaran tunai booking ditolak.'
        );
    }

    public function paymentSync(Request $request, Payment $payment): RedirectResponse
    {
        $payment->loadMissing('booking.lapangan');
        abort_unless($payment->booking, 404);
        $this->ensureBookingAccess($request, $payment->booking);

        if (in_array(strtolower((string) $payment->method), ['cash', 'tunai'], true)) {
            return back()->with('error', 'Pembayaran tunai tidak perlu disinkronkan dari Midtrans.');
        }

        try {
            app(\App\Http\Controllers\MidtransController::class)->syncForAdmin($payment);
            $payment->refresh();

            $isPaid = in_array(strtolower((string) $payment->status), ['lunas', 'settlement', 'capture', 'success', 'paid'], true);

            return back()->with(
                $isPaid ? 'success' : 'error',
                $isPaid
                    ? 'Status Midtrans berhasil disinkronkan. Pembayaran sudah Lunas.'
                    : 'Status Midtrans diperiksa: ' . $payment->status . '. Jika pengguna sudah bayar DANA/QRIS, tunggu beberapa saat lalu cek lagi.'
            );
        } catch (\Throwable $e) {
            Log::warning('Admin payment sync failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal mengecek status Midtrans. Coba lagi beberapa saat.');
        }
    }

    public function reports(Request $request): View
    {
        $query = $this->reportQuery($request);

        $reportCount = (clone $query)->count();
        $reportTotal = (float) (clone $query)->sum('amount');
        $paidCount = (clone $query)->where('status', 'Lunas')->count();
        $pendingCount = (clone $query)->where(function ($q) {
            $q->where('status', 'Menunggu')->orWhere('status', 'Pending');
        })->count();
        $reports = $query->paginate(20)->withQueryString();

        $from = $request->query('from');
        $to = $request->query('to');
        $type = $request->query('type', 'Semua Transaksi');
        $method = $request->query('method', 'Semua Metode');

        return view('admin.reports', $this->layoutData($request, [
            'reports' => $reports,
            'reportCount' => $reportCount,
            'reportTotal' => $reportTotal,
            'paidCount' => $paidCount,
            'pendingCount' => $pendingCount,
            'filters' => compact('from', 'to', 'type', 'method'),
        ]));
    }

    private function reportQuery(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $type = $request->query('type', 'Semua Transaksi');
        $method = $request->query('method', 'Semua Metode');

        $query = Payment::with(['user', 'booking.lapangan.venue', 'extension'])
            ->whereHas('booking.lapangan', fn ($q) => $q->whereIn('id', $this->ownedCourtsQuery($request)->select('id')))
            ->latest();

        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }
        if ($type === 'Lunas') {
            $query->where('status', 'Lunas');
        }
        if ($type === 'Menunggu') {
            $query->where('status', 'Menunggu');
        }
        if (in_array($method, ['Cash', 'Midtrans'], true)) {
            $query->where('method', $method);
        }

        return $query;
    }

    private function reportTransactionId(Payment $payment): string
    {
        return (string) ($payment->transaction_id ?: ($payment->midtrans_order_id ?: 'PAY-' . $payment->id));
    }

    private function reportBookingTime(Payment $payment): string
    {
        $booking = $payment->booking;
        if (! $booking) {
            return '-';
        }

        $start = trim((string) ($booking->start_time ?? ''));
        $end = trim((string) ($booking->end_time ?? ''));
        if ($start === '' && $end === '') {
            return '-';
        }

        return substr($start, 0, 5) . ($end !== '' ? ' - ' . substr($end, 0, 5) : '');
    }

    private function reportType(Payment $payment): string
    {
        return $payment->booking_extension_id ? 'Perpanjangan' : 'Booking';
    }

    private function exportCell($value): string
    {
        $value = (string) ($value ?? '');
        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $value);
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? $value;

        return trim($value);
    }

    private function csvText($value): string
    {
        $value = $this->exportCell($value);
        if ($value === '' || $value === '-') {
            return '-';
        }

        // Prefix apostrophe agar Excel membaca sebagai teks (hindari #### / scientific notation).
        return "'" . $value;
    }

    public function exportReportsCsv(Request $request)
    {
        $reports = $this->reportQuery($request)->get();
        $admin = $this->adminUser($request);
        $from = $request->query('from');
        $to = $request->query('to');
        $type = $request->query('type', 'Semua Transaksi');
        $method = $request->query('method', 'Semua Metode');
        $period = ($from || $to)
            ? (($from ?: 'Awal') . ' s/d ' . ($to ?: 'Sekarang'))
            : 'Semua periode';
        $filename = 'laporan-transaksi-arenasports-' . now()->format('Ymd-His') . '.csv';

        $totalAmount = (int) $reports->sum('amount');
        $paidCount = $reports->filter(fn ($p) => in_array(strtolower((string) $p->status), ['lunas', 'paid', 'settlement', 'capture', 'success', 'selesai'], true))->count();
        $pendingCount = $reports->filter(fn ($p) => in_array(strtolower((string) $p->status), ['menunggu', 'pending', 'menunggu konfirmasi', 'menunggu pembayaran'], true))->count();

        return response()->streamDownload(function () use ($reports, $period, $type, $method, $admin, $totalAmount, $paidCount, $pendingCount) {
            $handle = fopen('php://output', 'w');
            // BOM + separator hint agar Excel (locale Indonesia) langsung memisah kolom dengan benar.
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fwrite($handle, "sep=;\n");

            $put = function (array $row) use ($handle): void {
                $sanitized = array_map(function ($value) {
                    if (is_int($value) || is_float($value)) {
                        return $value;
                    }
                    return $this->exportCell($value);
                }, $row);
                fputcsv($handle, $sanitized, ';');
            };

            $put(['LAPORAN TRANSAKSI ARENASPORTS']);
            $put(['Periode', $period]);
            $put(['Filter Status', $type ?: 'Semua Transaksi']);
            $put(['Filter Metode', $method ?: 'Semua Metode']);
            $put(['Dicetak Pada', now()->format('d/m/Y H:i')]);
            $put(['Dicetak Oleh', ($admin->name ?? 'Admin') . (($admin->email ?? null) ? ' (' . $admin->email . ')' : '')]);
            $put([]);
            $put(['RINGKASAN']);
            $put(['Total Data', $reports->count()]);
            $put(['Total Nominal (Rp)', $totalAmount]);
            $put(['Transaksi Lunas/Berhasil', $paidCount]);
            $put(['Transaksi Menunggu', $pendingCount]);
            $put([]);

            $put([
                'No',
                'ID Transaksi',
                'Tipe',
                'Tanggal Transaksi',
                'Tanggal Pembayaran',
                'Nama Pemesan',
                'Email',
                'No. HP',
                'Venue',
                'Lapangan',
                'Tanggal Booking',
                'Jam Booking',
                'Metode',
                'Jumlah (Rp)',
                'Status',
            ]);

            $no = 1;
            foreach ($reports as $report) {
                $put([
                    $no++,
                    $this->csvText($this->reportTransactionId($report)),
                    $this->exportCell($this->reportType($report)),
                    $this->csvText(optional($report->created_at)->format('d/m/Y H:i') ?? '-'),
                    $this->csvText(optional($report->paid_at)->format('d/m/Y H:i') ?? '-'),
                    $this->exportCell($report->user?->name ?? '-'),
                    $this->exportCell($report->user?->email ?? '-'),
                    $this->csvText($report->user?->phone ?? '-'),
                    $this->exportCell($report->booking?->lapangan?->venue?->name ?? '-'),
                    $this->exportCell($report->booking?->lapangan?->nama ?? '-'),
                    $this->csvText(optional($report->booking?->booking_date)->format('d/m/Y') ?? '-'),
                    $this->csvText($this->reportBookingTime($report)),
                    $this->exportCell($report->method ?? '-'),
                    (int) $report->amount,
                    $this->exportCell($report->status ?? '-'),
                ]);
            }

            $put([]);
            $put(['', '', '', '', '', '', '', '', '', '', '', '', 'TOTAL', $totalAmount, '']);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportReportsExcel(Request $request)
    {
        $reports = $this->reportQuery($request)->get();
        $admin = $this->adminUser($request);
        $from = $request->query('from');
        $to = $request->query('to');
        $type = $request->query('type', 'Semua Transaksi');
        $method = $request->query('method', 'Semua Metode');
        $period = ($from || $to)
            ? (($from ?: 'Awal') . ' s/d ' . ($to ?: 'Sekarang'))
            : 'Semua periode';
        $filename = 'laporan-transaksi-arenasports-' . now()->format('Ymd-His') . '.xls';

        $totalAmount = (int) $reports->sum('amount');
        $paidCount = $reports->filter(fn ($p) => in_array(strtolower((string) $p->status), ['lunas', 'paid', 'settlement', 'capture', 'success', 'selesai'], true))->count();
        $pendingCount = $reports->filter(fn ($p) => in_array(strtolower((string) $p->status), ['menunggu', 'pending', 'menunggu konfirmasi', 'menunggu pembayaran'], true))->count();

        $html = "\xEF\xBB\xBF" . '<html><head><meta charset="UTF-8"><style>
            body{font-family:Arial,sans-serif;font-size:12px;color:#1f2937}
            h2{margin:0 0 4px;color:#0b6f3a;font-size:20px}
            .subtitle{margin:0 0 14px;color:#5b6b62;font-size:12px}
            .meta-table{border-collapse:collapse;margin-bottom:14px}
            .meta-table td{padding:4px 10px 4px 0;border:none;font-size:12px;vertical-align:top}
            .meta-label{color:#5b6b62;font-weight:bold;white-space:nowrap}
            .summary{border-collapse:collapse;margin:0 0 14px}
            .summary td{padding:8px 14px;border:1px solid #d7e7dc;background:#f7fbf8}
            .summary .label{color:#5b6b62;font-size:11px}
            .summary .value{font-size:14px;font-weight:bold;color:#0f5132}
            table.data{border-collapse:collapse;width:100%;margin-top:8px}
            table.data th{background:#0f8a4b;color:#fff;font-weight:bold;text-align:left;padding:9px 8px;border:1px solid #9fd0b3;white-space:nowrap}
            table.data td{padding:7px 8px;border:1px solid #d7e7dc;vertical-align:top}
            table.data tr:nth-child(even) td{background:#f6fcf8}
            .total td{background:#e8f8ed!important;font-weight:bold}
            .status-lunas{color:#166534;font-weight:bold}
            .status-pending{color:#92400e;font-weight:bold}
            .status-fail{color:#b91c1c;font-weight:bold}
        </style></head><body>';

        $html .= '<h2>Laporan Transaksi ArenaSports</h2>';
        $html .= '<p class="subtitle">Ringkasan transaksi booking dan perpanjangan lapangan.</p>';
        $html .= '<table class="meta-table">';
        $html .= '<tr><td class="meta-label">Periode</td><td>: ' . e($period) . '</td></tr>';
        $html .= '<tr><td class="meta-label">Filter Status</td><td>: ' . e($type ?: 'Semua Transaksi') . '</td></tr>';
        $html .= '<tr><td class="meta-label">Filter Metode</td><td>: ' . e($method ?: 'Semua Metode') . '</td></tr>';
        $html .= '<tr><td class="meta-label">Dicetak Pada</td><td>: ' . e(now()->format('d/m/Y H:i')) . '</td></tr>';
        $html .= '<tr><td class="meta-label">Dicetak Oleh</td><td>: ' . e(($admin->name ?? 'Admin') . (($admin->email ?? null) ? ' (' . $admin->email . ')' : '')) . '</td></tr>';
        $html .= '</table>';

        $html .= '<table class="summary"><tr>';
        $html .= '<td><div class="label">Total Data</div><div class="value">' . number_format($reports->count(), 0, ',', '.') . '</div></td>';
        $html .= '<td><div class="label">Total Nominal</div><div class="value">Rp ' . number_format($totalAmount, 0, ',', '.') . '</div></td>';
        $html .= '<td><div class="label">Lunas/Berhasil</div><div class="value">' . number_format($paidCount, 0, ',', '.') . '</div></td>';
        $html .= '<td><div class="label">Menunggu</div><div class="value">' . number_format($pendingCount, 0, ',', '.') . '</div></td>';
        $html .= '</tr></table>';

        $html .= '<table class="data"><thead><tr>';
        foreach ([
            'No', 'ID Transaksi', 'Tipe', 'Tanggal Transaksi', 'Tanggal Pembayaran',
            'Nama Pemesan', 'Email', 'No. HP', 'Venue', 'Lapangan',
            'Tanggal Booking', 'Jam Booking', 'Metode', 'Jumlah (Rp)', 'Status',
        ] as $header) {
            $html .= '<th>' . e($header) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        $no = 1;
        foreach ($reports as $report) {
            $amount = (int) $report->amount;
            $status = $this->exportCell($report->status ?? '-');
            $statusLower = strtolower($status);
            $statusClass = in_array($statusLower, ['lunas', 'paid', 'settlement', 'capture', 'success', 'selesai'], true)
                ? 'status-lunas'
                : (in_array($statusLower, ['menunggu', 'pending', 'menunggu konfirmasi', 'menunggu pembayaran'], true) ? 'status-pending' : 'status-fail');
            $html .= '<tr>';
            $html .= '<td style="mso-number-format:\'0\';text-align:center">' . $no++ . '</td>';
            $html .= '<td style="mso-number-format:\'\@\';">' . e($this->exportCell($this->reportTransactionId($report))) . '</td>';
            $html .= '<td>' . e($this->exportCell($this->reportType($report))) . '</td>';
            $html .= '<td style="mso-number-format:\'\@\';">' . e(optional($report->created_at)->format('d/m/Y H:i') ?? '-') . '</td>';
            $html .= '<td style="mso-number-format:\'\@\';">' . e(optional($report->paid_at)->format('d/m/Y H:i') ?? '-') . '</td>';
            $html .= '<td>' . e($this->exportCell($report->user?->name ?? '-')) . '</td>';
            $html .= '<td>' . e($this->exportCell($report->user?->email ?? '-')) . '</td>';
            $html .= '<td style="mso-number-format:\'\@\';">' . e($this->exportCell($report->user?->phone ?? '-')) . '</td>';
            $html .= '<td>' . e($this->exportCell($report->booking?->lapangan?->venue?->name ?? '-')) . '</td>';
            $html .= '<td>' . e($this->exportCell($report->booking?->lapangan?->nama ?? '-')) . '</td>';
            $html .= '<td style="mso-number-format:\'\@\';">' . e(optional($report->booking?->booking_date)->format('d/m/Y') ?? '-') . '</td>';
            $html .= '<td style="mso-number-format:\'\@\';">' . e($this->exportCell($this->reportBookingTime($report))) . '</td>';
            $html .= '<td>' . e($this->exportCell($report->method ?? '-')) . '</td>';
            $html .= '<td style="mso-number-format:\'#\,##0\';text-align:right">' . $amount . '</td>';
            $html .= '<td class="' . $statusClass . '">' . e($status) . '</td>';
            $html .= '</tr>';
        }

        $html .= '<tr class="total"><td colspan="13" style="text-align:right">TOTAL NOMINAL</td>'
            . '<td style="mso-number-format:\'#\,##0\';text-align:right">' . $totalAmount . '</td><td></td></tr>';
        $html .= '</tbody></table></body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'public',
        ]);
    }

    public function profile(Request $request): View
    {
        $profile = $this->adminUser($request);
        return view('admin.profile', $this->layoutData($request, compact('profile')));
    }

    public function profileUpdate(Request $request): RedirectResponse
    {
        $admin = $this->adminUser($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $admin->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'profile_photo' => ['nullable', 'image', 'max:4096'],
            'remove_profile_photo' => ['nullable', 'boolean'],
        ]);

        $removePhoto = $request->boolean('remove_profile_photo');

        if ($removePhoto && $admin->profile_photo) {
            $this->deletePublicUpload($admin->profile_photo);
            $data['profile_photo'] = null;
        }

        if ($request->hasFile('profile_photo')) {
            $this->deletePublicUpload($admin->profile_photo);
            $data['profile_photo'] = $this->publicUpload($request, 'profile_photo', 'profiles');
        }

        unset($data['remove_profile_photo']);

        $admin->update($data);
        return back()->with('success', 'Profil admin berhasil diperbarui.');
    }

    private function extensionSlotConflict(int $lapanganId, string $bookingDate, array $slotItems, int $excludeBookingId, ?int $excludeExtensionId = null): ?string
    {
        $bookings = Booking::with('slots:id,booking_id,start_time,end_time')
            ->where('lapangan_id', $lapanganId)
            ->whereDate('booking_date', $bookingDate)
            ->where('id', '!=', $excludeBookingId)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->get(['id', 'start_time', 'end_time']);

        foreach ($slotItems as $slot) {
            foreach ($bookings as $existingBooking) {
                $existingSlots = $existingBooking->slots && $existingBooking->slots->isNotEmpty()
                    ? $existingBooking->slots->map(fn ($s) => [
                        'start_time' => substr((string) $s->start_time, 0, 5),
                        'end_time' => substr((string) $s->end_time, 0, 5),
                    ])->all()
                    : [[
                        'start_time' => substr((string) $existingBooking->start_time, 0, 5),
                        'end_time' => substr((string) $existingBooking->end_time, 0, 5),
                    ]];

                foreach ($existingSlots as $es) {
                    if ($es['start_time'] < $slot['end_time'] && $es['end_time'] > $slot['start_time']) {
                        return 'Jadwal perpanjangan bentrok. Jam ' . $slot['start_time'] . ' sudah dibooking.';
                    }
                }
            }

            $pendingQuery = BookingExtension::where('status', 'Menunggu')
                ->where('previous_end_time', '<', $slot['end_time'])
                ->where('new_end_time', '>', $slot['start_time'])
                ->whereHas('booking', function ($query) use ($lapanganId, $bookingDate, $excludeBookingId) {
                    $query->where('lapangan_id', $lapanganId)
                        ->whereDate('booking_date', $bookingDate)
                        ->where('id', '!=', $excludeBookingId)
                        ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
                });
            if ($excludeExtensionId) {
                $pendingQuery->where('id', '!=', $excludeExtensionId);
            }
            if ($pendingQuery->exists()) {
                return 'Jam ' . $slot['start_time'] . ' sedang menunggu pembayaran perpanjangan lain.';
            }
        }

        return null;
    }

    public function bookingExtensionManual(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureBookingAccess($request, $booking);

        if ($booking->status !== 'Lunas') {
            return back()->with('error', 'Perpanjangan manual hanya bisa dilakukan untuk booking yang sudah Lunas.');
        }

        $hasPendingExtension = BookingExtension::where('booking_id', $booking->id)
            ->where('status', 'Menunggu')
            ->exists();
        if ($hasPendingExtension) {
            return back()->with('error', 'Masih ada pengajuan perpanjangan yang menunggu pembayaran/konfirmasi untuk booking ini. Selesaikan atau batalkan dulu sebelum perpanjang manual.');
        }

        $data = $request->validate([
            'hours'        => ['required', 'integer', 'min:1', 'max:8'],
            'payment_type' => ['required', 'in:Tunai,Gratis'],
            'reason'       => ['nullable', 'required_if:payment_type,Gratis', 'string', 'max:1000'],
            'note'         => ['nullable', 'string', 'max:1000'],
        ], [
            'reason.required_if' => 'Alasan wajib diisi jika perpanjangan gratis.',
        ]);

        $previousEnd = substr((string) $booking->end_time, 0, 5);
        $prevMin = ((int) substr($previousEnd, 0, 2)) * 60 + (int) substr($previousEnd, 3, 2);
        $newMinRaw = $prevMin + ((int) $data['hours'] * 60);

        $bookingDate = $booking->booking_date->toDateString();
        $lapangan = $booking->lapangan()->with('venue')->firstOrFail();

        $venueClose = $lapangan->venue?->closing_time ? substr((string) $lapangan->venue->closing_time, 0, 5) : null;
        $venueOpen = $lapangan->venue?->opening_time ? substr((string) $lapangan->venue->opening_time, 0, 5) : null;
        $closeMin = $venueClose ? ((int) substr($venueClose, 0, 2)) * 60 + (int) substr($venueClose, 3, 2) : 0;
        $openMin = $venueOpen ? ((int) substr($venueOpen, 0, 2)) * 60 + (int) substr($venueOpen, 3, 2) : 0;

        // 00:00 = akhir hari (24:00). close lintas hari (mis. 01:00 saat buka 08:00) valid.
        $isCrossDayClose = $venueClose !== null && ($closeMin <= $openMin) && $closeMin > 0;
        $allowedMax = $closeMin === 0 ? (24 * 60) : ($isCrossDayClose ? (24 * 60 + $closeMin) : (24 * 60));
        if ($newMinRaw > $allowedMax) {
            return back()->withInput()->with('error', 'Perpanjangan melewati jam operasional venue.');
        }

        $newEnd = sprintf('%02d:%02d', intdiv($newMinRaw % (24 * 60), 60), $newMinRaw % 60);
        $pricing = app(\App\Services\CourtPricingService::class);

        if (!$pricing->isOperatingDay($lapangan->venue, $bookingDate)) {
            return back()->withInput()->with('error', 'Venue tidak beroperasi pada tanggal booking tersebut.');
        }
        if (!$pricing->withinOperatingHours($lapangan->venue, $previousEnd, (int) $data['hours'])) {
            return back()->withInput()->with('error', 'Perpanjangan melewati jam operasional venue.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
            $blocked = \App\Models\VenueScheduleBlock::whereDate('block_date', $bookingDate)
                ->where(function ($q) use ($booking, $lapangan) {
                    $q->where('lapangan_id', $booking->lapangan_id);
                    if ($lapangan->venue_id) {
                        $q->orWhere(function ($vq) use ($lapangan) {
                            $vq->where('venue_id', $lapangan->venue_id)->whereNull('lapangan_id');
                        });
                    }
                })
                ->where('start_time', '<', $newEnd)
                ->where('end_time', '>', $previousEnd)
                ->exists();
            if ($blocked) {
                return back()->withInput()->with('error', 'Perpanjangan bentrok dengan jadwal yang diblokir pengelola venue.');
            }
        }

        $slotItems = [];
        $cursor = strtotime($previousEnd);
        for ($i = 0; $i < (int) $data['hours']; $i++) {
            $s = date('H:i', $cursor + ($i * 3600));
            $e = date('H:i', $cursor + (($i + 1) * 3600));
            $slotItems[] = ['start_time' => $s, 'end_time' => $e];
        }

        $bookings = Booking::with('slots:id,booking_id,start_time,end_time')
            ->where('lapangan_id', $booking->lapangan_id)
            ->whereDate('booking_date', $bookingDate)
            ->where('id', '!=', $booking->id)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->get(['id', 'start_time', 'end_time']);

        foreach ($slotItems as $slot) {
            foreach ($bookings as $existingBooking) {
                $existingSlots = $existingBooking->slots && $existingBooking->slots->isNotEmpty()
                    ? $existingBooking->slots->map(fn ($s) => ['start_time' => substr((string) $s->start_time, 0, 5), 'end_time' => substr((string) $s->end_time, 0, 5)])->all()
                    : [['start_time' => substr((string) $existingBooking->start_time, 0, 5), 'end_time' => substr((string) $existingBooking->end_time, 0, 5)]];
                foreach ($existingSlots as $es) {
                    if ($es['start_time'] < $slot['end_time'] && $es['end_time'] > $slot['start_time']) {
                        return back()->withInput()->with('error', 'Jadwal perpanjangan bentrok. Jam ' . $slot['start_time'] . ' sudah dibooking.');
                    }
                }
            }
            $pendingOverlap = BookingExtension::where('status', 'Menunggu')
                ->where('previous_end_time', '<', $slot['end_time'])
                ->where('new_end_time', '>', $slot['start_time'])
                ->whereHas('booking', function ($query) use ($booking, $bookingDate) {
                    $query->where('lapangan_id', $booking->lapangan_id)
                        ->whereDate('booking_date', $bookingDate)
                        ->where('id', '!=', $booking->id)
                        ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
                })->exists();
            if ($pendingOverlap) {
                return back()->withInput()->with('error', 'Jam ' . $slot['start_time'] . ' sedang menunggu pembayaran perpanjangan lain.');
            }
        }

        $extensionTotal = (int) $pricing->quote($lapangan, $bookingDate, $previousEnd, (int) $data['hours'])['total'];
        $isFree = $data['payment_type'] === 'Gratis';
        $amount = $isFree ? 0 : $extensionTotal;
        $reason = trim((string) ($data['reason'] ?? ''));
        $note = trim((string) ($data['note'] ?? ''));

        try {
            DB::transaction(function () use ($booking, $data, $previousEnd, $newEnd, $amount, $request, $slotItems, $bookingDate, $pricing, $lapangan, $isFree, $reason, $note) {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            Lapangan::whereKey($lockedBooking->lapangan_id)->lockForUpdate()->first();
            $booking = $lockedBooking;
            $adminId = $request->session()->get('admin_user_id');

            if (strtolower((string) $lockedBooking->status) !== 'lunas') {
                throw new \RuntimeException('Perpanjangan manual hanya bisa dilakukan untuk booking yang sudah Lunas.');
            }

            $bookingEndAt = \Carbon\Carbon::parse($lockedBooking->booking_date?->toDateString() . ' ' . substr((string) $lockedBooking->end_time, 0, 5));
            if (now()->greaterThanOrEqualTo($bookingEndAt)) {
                throw new \RuntimeException('Perpanjangan tidak bisa dilakukan karena waktu booking sudah selesai.');
            }

            $hasPendingExtension = BookingExtension::where('booking_id', $lockedBooking->id)
                ->where('status', 'Menunggu')
                ->lockForUpdate()
                ->exists();
            if ($hasPendingExtension) {
                throw new \RuntimeException('Masih ada pengajuan perpanjangan yang menunggu pembayaran/konfirmasi untuk booking ini.');
            }

            $conflict = $this->extensionSlotConflict((int) $lockedBooking->lapangan_id, $bookingDate, $slotItems, (int) $lockedBooking->id);
            if ($conflict) {
                throw new \RuntimeException($conflict);
            }

            $baseNote = $note !== '' ? $note : ($isFree ? 'Perpanjangan gratis oleh admin.' : 'Perpanjangan tunai manual oleh admin (menunggu konfirmasi pembayaran).');
            if ($isFree && $reason !== '') {
                $baseNote .= ' Alasan gratis: ' . $reason;
            }

            $extension = BookingExtension::create([
                'booking_id'       => $booking->id,
                'user_id'          => $booking->user_id,
                'admin_user_id'    => $adminId,
                'hours'            => (int) $data['hours'],
                'previous_end_time'=> $previousEnd,
                'new_end_time'     => $newEnd,
                'amount'           => $amount,
                'payment_method'   => $data['payment_type'],
                'status'           => $isFree ? 'Lunas' : 'Menunggu',
                'note'             => $baseNote,
                'processed_at'     => $isFree ? now() : null,
            ]);

            if (!$isFree) {
                // Tunai: jangan langsung lunas/aktif. Admin harus konfirmasi setelah uang diterima.
                Payment::create([
                    'booking_id'           => $booking->id,
                    'booking_extension_id' => $extension->id,
                    'user_id'              => $booking->user_id,
                    'method'               => 'Tunai',
                    'amount'               => $amount,
                    'status'               => 'Menunggu Konfirmasi',
                ]);

                $userForNotif = User::find($booking->user_id);
                if ($userForNotif) {
                    $userForNotif->notify(new ArenaUserNotification(
                        'Perpanjangan Menunggu Konfirmasi Tunai',
                        'Perpanjangan booking #' . $booking->id . ' selama ' . $data['hours'] . ' jam dibuat admin dan menunggu konfirmasi pembayaran tunai.',
                        route('user.bookings', [], false)
                    ));
                }
                return;
            }

            // Gratis: admin menyetujui langsung, simpan audit (admin + alasan).
            $booking->loadMissing('slots');
            if ($booking->slots->isEmpty()) {
                $origCursor = strtotime(substr((string) $booking->start_time, 0, 5));
                $origEndTs = strtotime($previousEnd);
                while ($origCursor < $origEndTs) {
                    $s = date('H:i', $origCursor);
                    $e = date('H:i', $origCursor + 3600);
                    $slotPrice = (int) ($pricing->quote($lapangan, $bookingDate, $s, 1)['items'][0]['price'] ?? 0);
                    \App\Models\BookingSlot::create([
                        'booking_id' => $booking->id,
                        'slot_date'  => $bookingDate,
                        'start_time' => $s,
                        'end_time'   => $e,
                        'price'      => $slotPrice,
                    ]);
                    $origCursor += 3600;
                }
            }

            foreach ($slotItems as $slot) {
                \App\Models\BookingSlot::create([
                    'booking_id' => $booking->id,
                    'slot_date'  => $bookingDate,
                    'start_time' => $slot['start_time'],
                    'end_time'   => $slot['end_time'],
                    'price'      => 0,
                ]);
            }

            Payment::create([
                'booking_id'           => $booking->id,
                'booking_extension_id' => $extension->id,
                'user_id'              => $booking->user_id,
                'method'               => 'Gratis',
                'amount'               => 0,
                'status'               => 'Gratis',
                'paid_at'              => now(),
                'transaction_id'       => 'FREE-EXT-' . str_pad((string) $extension->id, 8, '0', STR_PAD_LEFT),
                'reward_points_awarded'=> true,
            ]);

            $booking->end_time = $newEnd;
            $booking->hours = (int) $booking->hours + (int) $data['hours'];
            $booking->save();

            $userForNotif = User::find($booking->user_id);
            if ($userForNotif) {
                $userForNotif->notify(new ArenaUserNotification(
                    'Perpanjangan Booking Disetujui (Gratis)',
                    'Booking #' . $booking->id . ' diperpanjang ' . $data['hours'] . ' jam hingga ' . $newEnd . '. Alasan: ' . ($reason !== '' ? $reason : '-'),
                    route('user.bookings', [], false)
                ));
            }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($isFree) {
            return back()->with('success', 'Perpanjangan gratis berhasil diproses. Jam selesai diperbarui ke ' . $newEnd . '.');
        }

        return back()->with('success', 'Permintaan perpanjangan tunai dibuat. Status menunggu konfirmasi. Konfirmasi setelah uang diterima agar jam aktif.');
    }

    public function logoutConfirm(Request $request): View
    {
        return view('admin.logout-confirm', $this->layoutData($request));
    }

    public function logoutSuccess(Request $request): View
    {
        return view('admin.logout-success', $this->layoutData($request));
    }
}

