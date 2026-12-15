<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Mail::extend('brevo', function () {
            return (new BrevoTransportFactory)->create(
                new Dsn(
                    'brevo+api',
                    'default',
                    config('services.brevo.key')
                )
            );
        });

        // Rate limit semua permintaan API (mobile + guest).
        // Kunci: token Bearer (per perangkat), email/identifier saat login, IP sebagai fallback.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(1200)->by(
                $request->bearerToken()
                    ?: $request->input('identifier')
                    ?: $request->input('email')
                    ?: $request->ip()
            );
        });

        if (
            $this->app->environment('production')
            || request()->header('X-Forwarded-Proto') === 'https'
            || config('app.force_https')
        ) {
            URL::forceScheme('https');
        }

        /*
         * Semua halaman yang memakai layout pengguna membutuhkan profil
         * pengguna aktif (nama dan saldo poin). Sebagian halaman lama belum
         * mengirimkan variabel $user dari controller, sehingga ambil dari
         * ID sesi yang sudah divalidasi oleh middleware CekLogin.
         *
         * HANYA role "user" yang diperlakukan sebagai pengguna login di layout
         * user. Admin/superadmin/venue_admin yang membuka halaman publik tetap
         * diperlakukan sebagai tamu agar tidak "masuk" ke area user.
         */
        View::composer('layouts.user', function ($view): void {
            $user = $view->getData()['user'] ?? null;

            if (!$user && session()->has('admin_user_id') && session('admin_role') === 'user') {
                $user = User::whereKey(session('admin_user_id'))
                    ->where('role', 'user')
                    ->where('status', 'Aktif')
                    ->first();
            }

            // Safety: jangan pernah merender layout user sebagai admin login.
            if ($user && $user->role !== 'user') {
                $user = null;
            }

            $view->with('user', $user);
        });

        /*
         * Semua halaman yang memakai layout admin membutuhkan data $adminUser,
         * notifikasi, serta peran admin untuk topbar, sidebar, dan header profil.
         */
        View::composer('layouts.admin', function ($view): void {
            $data = $view->getData();
            $adminUser = $data['adminUser'] ?? null;

            if (!$adminUser && session()->has('admin_user_id')) {
                $adminUser = User::find(session('admin_user_id'));
            }

            $view->with('adminUser', $adminUser);

            // Halaman yang merender view langsung (tanpa AdminController::layoutData)
            // tetap mendapat struktur data layout yang sama: notifikasi DB saja,
            // badge unread, dan ringkasan tindakan terpisah.
            if (
                !isset($data['totalNotificationCount'])
                || !isset($data['notifications'])
                || !isset($data['actionSummary'])
            ) {
                $layout = app(\App\Services\AdminLayoutDataService::class)->build(
                    $adminUser,
                    session('admin_role') === 'superadmin'
                );

                foreach ($layout as $key => $value) {
                    if (!array_key_exists($key, $data)) {
                        $view->with($key, $value);
                    }
                }
            }
        });
    }
}
