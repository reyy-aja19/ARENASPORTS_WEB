<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ChatbotSettingsController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\UserNotificationController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\VenueGeocodingController;
use App\Http\Middleware\AuthenticateWebOrApiToken;
use App\Http\Middleware\CekLogin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| HALAMAN UMUM
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    $promoService = app(\App\Services\PromoService::class);
    $promos = $promoService->publicActiveQuery()->take(6)->get()->unique('id')->values();

    foreach ($promos as $promo) {
        $promoService->recordStat($promo, 'impressions');
    }

    $cities = \App\Models\Venue::query()
        ->where('status', 'Aktif')
        ->whereNotNull('city')
        ->where('city', '!=', '')
        ->distinct()
        ->orderBy('city')
        ->pluck('city')
        ->values();

    $sports = \App\Models\Lapangan::query()
        ->whereNotNull('jenis')
        ->where('jenis', '!=', '')
        ->distinct()
        ->orderBy('jenis')
        ->pluck('jenis')
        ->values();

    // Navigasi sadar-sesi: admin diarahkan ke dashboard admin, user ke beranda user.
    $sessionUser = null;
    if (session()->get('admin_logged_in') && session()->get('admin_user_id')) {
        $sessionUser = \App\Models\User::find(session()->get('admin_user_id'));
    }

    $dashboardUrl = null;
    if ($sessionUser) {
        $isAdminRole = in_array($sessionUser->role, ['admin', 'superadmin', 'venue_admin'], true);
        $dashboardUrl = $isAdminRole
            ? route('admin.dashboard')
            : route('user.home');
    }

    $promoService = app(\App\Services\PromoService::class);
    $recommendedVenues = $promoService->recommendedVenues(3);
    $featuredPromoSummaries = $promoService->promoSummariesForVenues($recommendedVenues->pluck('id')->all());

    return view('welcome', compact('promos', 'cities', 'sports', 'sessionUser', 'dashboardUrl', 'recommendedVenues', 'featuredPromoSummaries'));
})->name('welcome');

Route::view('/tentang', 'about')
    ->name('about');

Route::view('/syarat-ketentuan', 'terms')
    ->name('terms');

Route::view('/kebijakan-privasi', 'privacy')
    ->name('privacy');

Route::get('/kontak', [ContactController::class, 'show'])
    ->name('contact.page');
Route::post('/kontak', [ContactController::class, 'send'])
    ->middleware('throttle:5,1')
    ->name('contact.send');

Route::get('/lang/{locale}', function (string $locale) {
    if (! in_array($locale, ['id', 'en'], true)) {
        abort(404);
    }
    session(['locale' => $locale]);
    return redirect()->back();
})->name('lang.switch');

Route::get('/api/venue-geocoding/search', [VenueGeocodingController::class, 'search'])
    ->middleware([AuthenticateWebOrApiToken::class, 'throttle:30,1'])
    ->name('venue-geocoding.search');

Route::get('/dashboard', function () {
    if (!session('admin_logged_in') || !session('admin_user_id')) {
        return redirect()->route('login');
    }

    if (session('admin_role') === 'user') {
        return redirect()->route('user.home');
    }

    return redirect()->route('admin.dashboard');
})->name('dashboard');

/*
|--------------------------------------------------------------------------
| LOGIN, REGISTER, GOOGLE LOGIN, LOGOUT
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.submit');

Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])
    ->name('auth.google.redirect');

Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])
    ->name('auth.google.callback');

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register.submit');

// Lupa password
Route::get('/forgot-password', [PasswordResetController::class, 'create'])
    ->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'store'])
    ->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])
    ->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'update'])
    ->name('password.update');

// Login dan pendaftaran menggunakan OTP WhatsApp
Route::get('/login/whatsapp', [AuthController::class, 'showPhoneLogin'])
    ->name('phone.login');

Route::post('/login/whatsapp', [AuthController::class, 'sendPhoneLoginOtp'])
    ->name('phone.login.send');

Route::get('/register/whatsapp', [AuthController::class, 'showPhoneRegister'])
    ->name('phone.register');

Route::post('/register/whatsapp', [AuthController::class, 'sendPhoneRegisterOtp'])
    ->name('phone.register.send');

Route::get('/verify-whatsapp-otp', [AuthController::class, 'showPhoneVerify'])
    ->name('phone.verify.form');

Route::post('/verify-whatsapp-otp', [AuthController::class, 'verifyPhoneOtp'])
    ->name('phone.verify');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout.perform');

/*
|--------------------------------------------------------------------------
| LOGOUT SUCCESS
|--------------------------------------------------------------------------
*/

Route::get('/logout-success', [AdminController::class, 'logoutSuccess'])
    ->name('logout.success');

/*
|--------------------------------------------------------------------------
| MIDTRANS NOTIFICATION
|--------------------------------------------------------------------------
*/

Route::post('/payments/midtrans/notification', [
    MidtransController::class,
    'notification'
])->name('midtrans.notification');

Route::get('/payments/midtrans/finish', [
    MidtransController::class,
    'finishRedirect'
])->name('midtrans.finish');

// Serve venue photos directly from the public storage disk. This avoids relying
// on the public/storage symlink, which can be missing or unstable on Windows/XAMPP.
Route::get('/venue-photo/{path}', function (string $path) {
    $path = str_replace('\\', '/', $path);
    $path = ltrim($path, '/');

    // Only serve files inside the venues directory; reject traversal and other paths.
    if (!str_starts_with($path, 'venues/') || str_contains($path, '..')) {
        abort(404);
    }

    $disk = Storage::disk('public');
    if (!$disk->exists($path)) {
        abort(404);
    }

    return $disk->response($path, null, [
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->where('path', '.*')->name('venue.photo');

/*
|--------------------------------------------------------------------------
| ROUTE PUBLIK MARKETPLACE
|--------------------------------------------------------------------------
*/

Route::prefix('user')->name('user.')->group(function () {

    Route::get('/venue', [MarketplaceController::class, 'venues'])
        ->name('venues');

    Route::get('/venue/{venue}', [MarketplaceController::class, 'venueDetail'])
        ->whereNumber('venue')
        ->name('venues.show');

    Route::get('/lapangan', [UserController::class, 'courts'])
        ->name('courts');

    Route::get('/lapangan/{lapangan}/availability', [
        MarketplaceController::class,
        'availability'
    ])->name('courts.availability');

    Route::get('/open-match/create', [UserController::class, 'createOpenMatch'])
        ->name('openmatches.create');

    Route::get('/open-match', [UserController::class, 'openMatches'])
        ->name('openmatches');

    Route::get('/open-match/{openMatch}', [UserController::class, 'openMatchDetail'])
        ->whereNumber('openMatch')
        ->name('openmatches.detail');

    Route::get('/events', [UserController::class, 'events'])
        ->name('events');

    Route::get('/event/{event}', [UserController::class, 'eventDetail'])
        ->whereNumber('event')
        ->name('events.detail');
});

Route::get('/lapangan/{lapangan}', [
    UserController::class,
    'courtDetail'
])->name('courts.detail');

/*
|--------------------------------------------------------------------------
| PROMO VENUE (PUBLIK)
|--------------------------------------------------------------------------
*/

Route::get('/promo/{promo}', [
    MarketplaceController::class,
    'promoShow'
])->whereNumber('promo')->name('promo.show');

Route::get('/promos', [
    MarketplaceController::class,
    'promosIndex'
])->name('promos.index');

Route::get('/lapangan/{lapangan}/promo-quote', [
    MarketplaceController::class,
    'promoQuote'
])->whereNumber('lapangan')->name('courts.promo-quote');

/*
|--------------------------------------------------------------------------
| ROUTE USER TERLOGIN
|--------------------------------------------------------------------------
*/

Route::middleware([CekLogin::class, 'role:user'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | NOTIFIKASI
        |--------------------------------------------------------------------------
        */

        Route::get('/notifikasi', [
            UserNotificationController::class,
            'index'
        ])->name('notifications');

        Route::post('/notifikasi/{notification}/read', [
            UserNotificationController::class,
            'read'
        ])->name('notifications.read');

        Route::post('/notifikasi/{notification}/mark-read', [
            UserNotificationController::class,
            'markRead'
        ])->name('notifications.mark-read');

        Route::post('/notifikasi/read-all', [
            UserNotificationController::class,
            'readAll'
        ])->name('notifications.read-all');

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD USER
        |--------------------------------------------------------------------------
        */

        Route::get('/', [UserController::class, 'home'])
            ->name('home');
        Route::delete('/notifikasi/clear', [
            UserNotificationController::class,
            'clear'
        ])->name('notifications.clear');
        Route::delete('/notifikasi/{notification}', [
            UserNotificationController::class,
            'delete'
        ])->name('notifications.delete');

        /*
        |--------------------------------------------------------------------------
        | BOOKING LAPANGAN
        |--------------------------------------------------------------------------
        */

        Route::post('/lapangan/{lapangan}/booking', [
            UserController::class,
            'bookingStore'
        ])->name('booking.store');

        Route::get('/booking', [UserController::class, 'bookings'])
            ->name('bookings');

        Route::post('/booking/{booking}/batalkan', [
            UserController::class,
            'bookingCancel'
        ])->name('bookings.cancel');

        Route::post('/booking/{booking}/reschedule', [
            UserController::class,
            'bookingRescheduleStore'
        ])->name('bookings.reschedule');

        Route::get('/booking/{booking}/tiket', [
            UserController::class,
            'bookingTicket'
        ])->name('bookings.ticket');

        Route::post('/booking/{booking}/review', [
            UserController::class,
            'reviewStore'
        ])->name('reviews.store');

        /*
        |--------------------------------------------------------------------------
        | PERPANJANGAN BOOKING USER
        |--------------------------------------------------------------------------
        */

        Route::post('/booking/{booking}/perpanjang', [
            UserController::class,
            'bookingExtensionStore'
        ])->name('booking-extensions.store');

        Route::get('/perpanjangan/{extension}/midtrans', [
            MidtransController::class,
            'extensionCheckout'
        ])->name('booking-extensions.midtrans');

        /*
        |--------------------------------------------------------------------------
        | MIDTRANS BOOKING AWAL
        |--------------------------------------------------------------------------
        */

        Route::get('/booking/{booking}/midtrans', [
            MidtransController::class,
            'checkout'
        ])->name('midtrans.start');

        Route::post('/booking/{booking}/midtrans', [
            MidtransController::class,
            'checkout'
        ])->name('midtrans.checkout');

        /*
        |--------------------------------------------------------------------------
        | PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        Route::get('/pembayaran', function () {
            return redirect()->route('user.bookings');
        })->name('payments');

        Route::get('/booking/pembayaran/{payment}/struk', [
            UserController::class,
            'paymentReceipt'
        ])->name('bookings.receipt');

        Route::get('/pembayaran/{payment}/status', [
            MidtransController::class,
            'paymentStatus'
        ])->name('payments.status');

        Route::get('/pembayaran/{payment}/status-json', [
            MidtransController::class,
            'paymentStatusJson'
        ])->name('payments.status-json');

        Route::get('/pembayaran/{payment}/bayar', [
            MidtransController::class,
            'paymentPage'
        ])->name('payments.pay');

        Route::get('/pembayaran/{payment}/berhasil', [
            MidtransController::class,
            'paymentSuccess'
        ])->name('payments.success');

        Route::post('/pembayaran/{payment}/bukti', [
            UserController::class,
            'paymentProof'
        ])->name('payments.proof');

        /*
        |--------------------------------------------------------------------------
        | OPEN MATCH
        |--------------------------------------------------------------------------
        */

        Route::post('/open-match', [
            UserController::class,
            'openMatchStore'
        ])->name('openmatches.store');

        Route::post('/open-match/{openMatch}/join', [
            UserController::class,
            'joinMatch'
        ])->name('openmatches.join');

        Route::delete('/open-match/{openMatch}/join', [
            UserController::class,
            'leaveMatch'
        ])->name('openmatches.leave');

        Route::delete('/open-match/{openMatch}', [
            UserController::class,
            'cancelMatch'
        ])->name('openmatches.cancel');

        Route::put('/open-match/{openMatch}', [
            UserController::class,
            'openMatchUpdate'
        ])->name('openmatches.update');

        Route::get('/open-match/{openMatch}/chat', [
            UserController::class,
            'openMatchChat'
        ])->name('openmatches.chat');

        Route::get('/open-match/{openMatch}/chat/messages', [
            UserController::class,
            'openMatchChatMessages'
        ])->name('openmatches.chat.messages');

        Route::post('/open-match/{openMatch}/chat', [
            UserController::class,
            'openMatchChatSend'
        ])->name('openmatches.chat.send');

        /*
        |--------------------------------------------------------------------------
        | EVENT & TURNAMEN RESMI
        |--------------------------------------------------------------------------
        */

        Route::post('/event/{event}/daftar', [
            UserController::class,
            'eventRegister'
        ])->name('events.register');

        Route::delete('/event/{event}/daftar', [
            UserController::class,
            'cancelEventRegistration'
        ])->name('events.cancel');

        /*
        |--------------------------------------------------------------------------
        | TUKAR POIN
        |--------------------------------------------------------------------------
        */

        Route::get('/tukar-poin', [UserController::class, 'rewards'])
            ->name('rewards');
        Route::get('/reward-saya', [UserController::class, 'rewardWallet'])
            ->name('rewards.wallet');

        Route::post('/tukar-poin/{reward}', [
            UserController::class,
            'redeem'
        ])->name('rewards.redeem');

        /*
        |--------------------------------------------------------------------------
        | PROFIL USER
        |--------------------------------------------------------------------------
        */

        Route::get('/profil', [UserController::class, 'profile'])
            ->name('profile');

        Route::put('/profil', [
            UserController::class,
            'profileUpdate'
        ])->name('profile.update');

        Route::put('/profil/password', [
            UserController::class,
            'passwordUpdate'
        ])->name('profile.password');

        Route::get('/api/notifications', [
            UserNotificationController::class,
            'apiNotifications'
        ])->name('api.notifications');
    });

/*
|--------------------------------------------------------------------------
| PENGAJUAN VENUE
|--------------------------------------------------------------------------
*/

Route::middleware([CekLogin::class, 'role:user'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {

        Route::get('/venue/apply', [
            MarketplaceController::class,
            'applicationForm'
        ])->name('venue-application');

        Route::post('/venue/apply', [
            MarketplaceController::class,
            'applicationStore'
        ])->name('venue-application.store');
    });

/*
|--------------------------------------------------------------------------
| ROUTE ADMIN DAN ADMIN VENUE
|--------------------------------------------------------------------------
*/

Route::middleware([CekLogin::class, 'role:superadmin,admin,venue_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [AdminController::class, 'dashboard'])
            ->name('dashboard');

        // Notifikasi Admin dan Superadmin
        Route::get('/notifikasi', [AdminController::class, 'notifications'])
            ->name('notifications');
        Route::post('/notifikasi/{notification}/read', [AdminController::class, 'notificationRead'])
            ->name('notifications.read');
        Route::post('/notifikasi/{notification}/mark-read', [AdminController::class, 'notificationMarkRead'])
            ->name('notifications.mark-read');
        Route::post('/notifikasi/read-all', [AdminController::class, 'notificationsReadAll'])
            ->name('notifications.read-all');
        Route::delete('/notifikasi/clear', [AdminController::class, 'notificationsClear'])
            ->name('notifications.clear');
        Route::delete('/notifikasi/{notification}', [AdminController::class, 'notificationDelete'])
            ->name('notifications.delete');
        Route::get('/api/notifications', [AdminController::class, 'apiNotifications'])
            ->name('api.notifications');

        /*
        |--------------------------------------------------------------------------
        | PROFIL DAN KEUANGAN VENUE
        |--------------------------------------------------------------------------
        */

        Route::get('/venue-register', [
            MarketplaceController::class,
            'applicationForm'
        ])->name('venue-register');

        Route::post('/venue-register', [
            MarketplaceController::class,
            'applicationStore'
        ])->name('venue-register.store');

        Route::get('/venue-finance', [
            MarketplaceController::class,
            'finance'
        ])->name('venue-finance');

        Route::middleware('role:venue_admin')->group(function () {
            Route::get('/venue-profile', [
                MarketplaceController::class,
                'venueProfile'
            ])->name('venue-profile');

            Route::put('/venue-profile', [
                MarketplaceController::class,
                'venueProfileUpdate'
            ])->name('venue-profile.update');

            Route::delete('/venue-profile', [
                MarketplaceController::class,
                'venueDestroy'
            ])->name('venue-profile.destroy');

            Route::post('/venue-profile/activate', [
                MarketplaceController::class,
                'venueActivate'
            ])->name('venue-profile.activate');

            Route::get('/schedule-blocks/slots', [
                MarketplaceController::class,
                'scheduleBlockSlots'
            ])->name('schedule-blocks.slots');

            Route::post('/schedule-blocks', [
                MarketplaceController::class,
                'storeScheduleBlock'
            ])->name('schedule-blocks.store');

            Route::delete('/schedule-blocks/{block}', [
                MarketplaceController::class,
                'destroyScheduleBlock'
            ])->name('schedule-blocks.destroy');
        });

        Route::get('/media-check', [AdminController::class, 'mediaCheck'])
            ->name('media-check');

        Route::post('/media-check', [AdminController::class, 'mediaCheckTest'])
            ->name('media-check.test');

        Route::post('/venue-finance/withdraw', [
            MarketplaceController::class,
            'requestWithdrawal'
        ])->name('venue-finance.withdraw');

        /*
        |--------------------------------------------------------------------------
        | KHUSUS SUPERADMIN
        |--------------------------------------------------------------------------
        */

        // Rewards - dapat diakses superadmin dan venue admin
        Route::get('/rewards', [AdminController::class, 'rewards'])
            ->name('rewards');

        Route::post('/rewards', [AdminController::class, 'rewardStore'])
            ->name('rewards.store');

        Route::get('/rewards/{reward}/edit', [
            AdminController::class,
            'rewardEdit'
        ])->name('rewards.edit');

        Route::put('/rewards/{reward}', [
            AdminController::class,
            'rewardUpdate'
        ])->name('rewards.update');

        Route::post('/rewards/{reward}/toggle', [
            AdminController::class,
            'rewardToggle'
        ])->name('rewards.toggle');

        Route::delete('/rewards/{reward}', [
            AdminController::class,
            'rewardDelete'
        ])->name('rewards.delete');

        Route::post('/redemptions/{redemption}/verify', [AdminController::class, 'redemptionVerify'])->name('redemptions.verify');
        Route::post('/redemptions/{redemption}/reject', [AdminController::class, 'redemptionReject'])->name('redemptions.reject');

        /*
        |--------------------------------------------------------------------------
        | MANAJEMEN PROMO VENUE
        |--------------------------------------------------------------------------
        */

        Route::get('/promos/statistics', [PromoController::class, 'statistics'])
            ->name('promos.statistics');

        Route::get('/promos', [PromoController::class, 'index'])
            ->name('promos.index');

        Route::get('/promos/create', [PromoController::class, 'create'])
            ->name('promos.create');

        Route::post('/promos', [PromoController::class, 'store'])
            ->name('promos.store');

        Route::get('/promos/{promo}', [PromoController::class, 'show'])
            ->whereNumber('promo')
            ->name('promos.show');

        Route::get('/promos/{promo}/edit', [PromoController::class, 'edit'])
            ->whereNumber('promo')
            ->name('promos.edit');

        Route::put('/promos/{promo}', [PromoController::class, 'update'])
            ->whereNumber('promo')
            ->name('promos.update');

        Route::post('/promos/{promo}/publish', [PromoController::class, 'publish'])
            ->whereNumber('promo')
            ->name('promos.publish');

        Route::post('/promos/{promo}/activate', [PromoController::class, 'activate'])
            ->whereNumber('promo')
            ->name('promos.activate');

        Route::post('/promos/{promo}/deactivate', [PromoController::class, 'deactivate'])
            ->whereNumber('promo')
            ->name('promos.deactivate');

        Route::delete('/promos/{promo}', [PromoController::class, 'destroy'])
            ->whereNumber('promo')
            ->name('promos.destroy');

        Route::middleware('role:superadmin')->group(function () {

            Route::post('/broadcast-notifications', [\App\Http\Controllers\Api\AdminBroadcastController::class, 'store'])
                ->name('broadcast.store');

            // Pengajuan venue
            Route::get('/venue-applications', [
                MarketplaceController::class,
                'applications'
            ])->name('venue-applications');

            Route::get('/venue-applications/{application}/documents/{document}', [
                MarketplaceController::class,
                'applicationDocument'
            ])->name('venue-applications.documents.download');

            Route::get('/venue-applications/{application}/documents/{document}/preview', [
                MarketplaceController::class,
                'applicationDocumentPreview'
            ])->name('venue-applications.documents.preview');

            // Fallback: browser yang reload / switch desktop-mobile mode bisa melakukan GET ke URL aksi.
            Route::get('/venue-applications/{application}/approve', fn () => redirect()->route('admin.venue-applications'));
            Route::get('/venue-applications/{application}/revision', fn () => redirect()->route('admin.venue-applications'));
            Route::get('/venue-applications/{application}/reject', fn () => redirect()->route('admin.venue-applications'));

            Route::post('/venue-applications/{application}/approve', [
                MarketplaceController::class,
                'approveApplication'
            ])->name('venue-applications.approve');

            Route::post('/venue-applications/{application}/revision', [
                MarketplaceController::class,
                'requestRevision'
            ])->name('venue-applications.revision');

            Route::post('/venue-applications/{application}/reject', [
                MarketplaceController::class,
                'rejectApplication'
            ])->name('venue-applications.reject');

            // Penarikan dana
            Route::get('/venue-withdrawals', [
                MarketplaceController::class,
                'withdrawals'
            ])->name('venue-withdrawals');

            Route::post('/venue-withdrawals/{withdrawal}/process', [
                MarketplaceController::class,
                'processWithdrawal'
            ])->name('venue-withdrawals.process');

            // Manajemen venue (superadmin)
            Route::get('/venues-manage', [AdminController::class, 'venuesManage'])
                ->name('venues.manage');
            Route::get('/venues-manage/{venue}', [AdminController::class, 'venueManageShow'])
                ->name('venues.manage.show');
            Route::get('/venues-manage/{venue}/courts', [AdminController::class, 'venueManageCourts'])
                ->name('venues.manage.courts');
            Route::put('/venues-manage/{venue}', [AdminController::class, 'venueManageUpdate'])
                ->name('venues.manage.update');
            Route::delete('/venues-manage/{venue}', [AdminController::class, 'venueDelete'])
                ->name('venues.manage.delete');

            // Chatbot
            Route::get('/chatbot-settings', [
                ChatbotSettingsController::class,
                'edit'
            ])->name('chatbot.edit');

            Route::put('/chatbot-settings', [
                ChatbotSettingsController::class,
                'update'
            ])->name('chatbot.update');

            // Manajemen user
            Route::get('/users', [AdminController::class, 'users'])
                ->name('users');

            Route::get('/users/create', [
                AdminController::class,
                'userCreate'
            ])->name('users.create');

            Route::post('/users', [
                AdminController::class,
                'userStore'
            ])->name('users.store');

            Route::get('/users/{user}/edit', [
                AdminController::class,
                'userEdit'
            ])->name('users.edit');

            Route::put('/users/{user}', [
                AdminController::class,
                'userUpdate'
            ])->name('users.update');

            Route::post('/users/{user}/toggle', [
                AdminController::class,
                'userToggle'
            ])->name('users.toggle');

            Route::delete('/users/{user}', [
                AdminController::class,
                'userDelete'
            ])->name('users.delete');
        });

        /*
        |--------------------------------------------------------------------------
        | OPEN MATCH & EVENT RESMI (SUPERADMIN & VENUE ADMIN)
        |--------------------------------------------------------------------------
        */

        Route::resource('/events', EventController::class)
            ->except(['show'])
            ->names('events');

        Route::get('/events/{event}/pendaftar', [
            EventController::class,
            'registrations'
        ])->name('events.registrations');

        Route::post('/events/{event}/pendaftar/{registration}/status', [
            EventController::class,
            'updateRegistrationStatus'
        ])->name('events.registrations.status');

        Route::get('/open-match', [
            AdminController::class,
            'openMatches'
        ])->name('openmatches');

        Route::post('/open-match', [
            AdminController::class,
            'openMatchStore'
        ])->name('openmatches.store');

        Route::put('/open-match/{openMatch}', [
            AdminController::class,
            'openMatchUpdate'
        ])->name('openmatches.update');

        Route::post('/open-match/{openMatch}/toggle', [
            AdminController::class,
            'openMatchToggle'
        ])->name('openmatches.toggle');

        Route::post('/open-match/{openMatch}/cancel', [
            AdminController::class,
            'openMatchCancel'
        ])->name('openmatches.cancel');

        Route::delete('/open-match/{openMatch}', [
            AdminController::class,
            'openMatchDelete'
        ])->name('openmatches.delete');

        /*
        |--------------------------------------------------------------------------
        | MANAJEMEN LAPANGAN
        |--------------------------------------------------------------------------
        */

        Route::get('/lapangan', [AdminController::class, 'courts'])
            ->name('courts');

        Route::get('/lapangan/create', [
            AdminController::class,
            'courtCreate'
        ])->name('courts.create');

        Route::post('/lapangan', [
            AdminController::class,
            'courtStore'
        ])->name('courts.store');

        Route::get('/lapangan/{lapangan}/edit', [
            AdminController::class,
            'courtEdit'
        ])->name('courts.edit');

        Route::put('/lapangan/{lapangan}', [
            AdminController::class,
            'courtUpdate'
        ])->name('courts.update');

        Route::delete('/lapangan/{lapangan}', [
            AdminController::class,
            'courtDelete'
        ])->name('courts.delete');

        /*
        |--------------------------------------------------------------------------
        | MANAJEMEN BOOKING
        |--------------------------------------------------------------------------
        */

        Route::get('/booking', [AdminController::class, 'bookings'])
            ->name('bookings');

        Route::get('/booking/feed', [AdminController::class, 'bookingsFeed'])
            ->name('bookings.feed');

        Route::get('/booking/available-slots', [AdminController::class, 'bookingAvailableSlots'])
            ->name('bookings.available-slots');

        Route::get('/booking/venues/{venue}/courts', [AdminController::class, 'bookingVenueCourts'])
            ->name('bookings.venue-courts');

        Route::post('/booking', [AdminController::class, 'bookingStore'])
            ->name('bookings.store');

        Route::post('/booking/{booking}/toggle', [
            AdminController::class,
            'bookingToggle'
        ])->name('bookings.toggle');

        Route::delete('/booking/{booking}', [
            AdminController::class,
            'bookingDelete'
        ])->name('bookings.delete');

        Route::post('/booking-reschedule/{reschedule}/approve', [
            AdminController::class,
            'bookingRescheduleApprove'
        ])->name('booking-reschedules.approve');

        Route::post('/booking-reschedule/{reschedule}/reject', [
            AdminController::class,
            'bookingRescheduleReject'
        ])->name('booking-reschedules.reject');

        /*
        |--------------------------------------------------------------------------
        | MANAJEMEN REVIEW
        |--------------------------------------------------------------------------
        */

        Route::get('/reviews', [AdminController::class, 'reviews'])
            ->name('reviews');

        Route::post('/reviews/{review}/reply', [
            AdminController::class,
            'reviewReply'
        ])->name('reviews.reply');

        Route::post('/reviews/{review}/toggle', [
            AdminController::class,
            'reviewToggle'
        ])->name('reviews.toggle');

        Route::delete('/reviews/{review}', [
            AdminController::class,
            'reviewDelete'
        ])->name('reviews.delete');

        /*
        |--------------------------------------------------------------------------
        | MANAJEMEN PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        Route::get('/payments', [AdminController::class, 'payments'])
            ->name('payments');

        Route::get('/payments/{payment}/receipt', [AdminController::class, 'paymentReceipt'])
            ->name('payments.receipt');

        Route::post('/payments/{payment}/verify', [
            AdminController::class,
            'paymentVerify'
        ])->name('payments.verify');

        Route::post('/payments/{payment}/reject', [
            AdminController::class,
            'paymentReject'
        ])->name('payments.reject');

        Route::post('/payments/{payment}/sync', [
            AdminController::class,
            'paymentSync'
        ])->name('payments.sync');

        /*
        |--------------------------------------------------------------------------
        | LAPORAN
        |--------------------------------------------------------------------------
        */

        Route::get('/reports', [AdminController::class, 'reports'])
            ->name('reports');

        Route::get('/reports/export/csv', [
            AdminController::class,
            'exportReportsCsv'
        ])->name('reports.export.csv');

        Route::get('/reports/export/excel', [
            AdminController::class,
            'exportReportsExcel'
        ])->name('reports.export.excel');

        Route::get('/export/csv', [
            AdminController::class,
            'exportReportsCsv'
        ])->name('export.csv');

        Route::get('/export/excel', [
            AdminController::class,
            'exportReportsExcel'
        ])->name('export.excel');

        /*
        |--------------------------------------------------------------------------
        | PROFIL ADMIN
        |--------------------------------------------------------------------------
        */

        Route::get('/profile', [AdminController::class, 'profile'])
            ->name('profile');

        Route::post('/profile', [
            AdminController::class,
            'profileUpdate'
        ])->name('profile.update');

        Route::post('/booking/{booking}/perpanjang-manual', [
            AdminController::class,
            'bookingExtensionManual'
        ])->name('booking-extensions.manual');

        /*
        |--------------------------------------------------------------------------
        | LOGOUT ADMIN
        |--------------------------------------------------------------------------
        */

        Route::get('/logout', [AdminController::class, 'logoutConfirm'])
            ->name('logout');
    });

    Route::get('/chatbot/nearby-venues', [
    ChatbotController::class,
    'nearbyVenues'
])->name('chatbot.nearby-venues');

    Route::post('/chatbot/reply', [
        ChatbotController::class,
        'reply'
    ])->name('chatbot.reply');
