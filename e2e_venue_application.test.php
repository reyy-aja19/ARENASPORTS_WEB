<?php

/**
 * E2E Test: Alur Pengajuan Pengelola Venue (Venue Manager Application)
 * 
 * Alur yang diuji:
 * 1. Registrasi user baru
 * 2. Login user
 * 3. User mengajukan diri sebagai pengelola venue via API
 * 4. Login superadmin
 * 5. Superadmin melihat daftar pengajuan
 * 6. Superadmin menyetujui pengajuan via API
 * 7. Verifikasi role user berubah menjadi 'venue_admin'
 * 8. Anti-duplikasi: pengajuan ganda saat masih pending ditolak
 * 9. Verifikasi venue dibuat otomatis saat disetujui
 * 
 * Cara menjalankan:
 *   1. Pastikan Laravel server berjalan: php artisan serve
 *   2. Pastikan database sudah di-migrate
 *   3. Jalankan test: php e2e_venue_application.test.php
 */

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Artisan;

$baseUrl = config('app.url', 'http://127.0.0.1:8000');
$testsPassed = 0;
$testsFailed = 0;
$authTokenUser = null;
$authTokenSuperAdmin = null;
$applicationId = null;
$testUserId = null;

function check(bool $condition, string $message): void {
    global $testsPassed, $testsFailed;
    if ($condition) {
        echo "  âœ… $message\n";
        $testsPassed++;
    } else {
        echo "  âŒ $message\n";
        $testsFailed++;
    }
}

function apiRequest(string $method, string $path, array $body = [], ?string $token = null): array {
    global $baseUrl;
    $client = Http::withHeaders([
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ]);
    if ($token) {
        $client = $client->withToken($token);
    }
    
    $response = $client->{$method}($baseUrl . $path, $body);
    return [
        'status' => $response->status(),
        'body' => $response->json() ?? [],
        'ok' => $response->successful(),
    ];
}

echo "\nðŸš€ Memulai E2E Test: Pengajuan Pengelola Venue\n";
echo str_repeat('=', 60) . "\n";

// -----------------------------------------------------------
// 1. Pastikan database migrate
// -----------------------------------------------------------
echo "\nðŸ“‹ [1] Database Migration\n";
try {
    Artisan::call('migrate:fresh', ['--force' => true]);
    check(true, 'Database di-migrate ulang');
} catch (\Exception $e) {
    check(false, 'Migration gagal: ' . $e->getMessage());
}

// Buat superadmin default jika belum ada
\App\Models\User::firstOrCreate(
    ['email' => 'superadmin@arenasports.id'],
    [
        'name' => 'Super Admin Sistem',
        'phone' => '08000000000',
        'role' => 'superadmin',
        'status' => 'Aktif',
        'password' => bcrypt('admin123'),
    ]
);

// -----------------------------------------------------------
// 2. Registrasi user baru
// -----------------------------------------------------------
echo "\nðŸ“‹ [2] Registrasi User Baru\n";
$reg = apiRequest('POST', '/api/auth/register', [
    'name' => 'Test Pengajuan User',
    'email' => 'test.pengajuan@example.com',
    'phone' => '08123456799',
    'password' => 'password123',
]);
check($reg['ok'] && ($reg['body']['status'] ?? false), 'User berhasil terdaftar');
if ($reg['ok']) {
    $testUserId = $reg['body']['data']['user']['id'] ?? $reg['body']['user']['id'] ?? null;
    check($testUserId !== null, 'Mendapatkan ID user');
}

// -----------------------------------------------------------
// 3. Login user
// -----------------------------------------------------------
echo "\nðŸ“‹ [3] Login User\n";
$login = apiRequest('POST', '/api/auth/login', [
    'email' => 'test.pengajuan@example.com',
    'password' => 'password123',
]);
check($login['ok'], 'Login berhasil');
if ($login['ok']) {
    $authTokenUser = $login['body']['data']['token'] ?? $login['body']['token'] ?? null;
    check($authTokenUser !== null, 'Mendapatkan token auth');
}

// -----------------------------------------------------------
// 4. Login superadmin
// -----------------------------------------------------------
echo "\nðŸ“‹ [4] Login Super Admin\n";
$saLogin = apiRequest('POST', '/api/auth/login', [
    'email' => 'superadmin@arenasports.id',
    'password' => 'admin123',
]);
check($saLogin['ok'], 'Login superadmin berhasil');
if ($saLogin['ok']) {
    $authTokenSuperAdmin = $saLogin['body']['data']['token'] ?? $saLogin['body']['token'] ?? null;
}

// -----------------------------------------------------------
// 5. Cek aplikasi sebelum pengajuan (harus kosong)
// -----------------------------------------------------------
echo "\nðŸ“‹ [5] Cek Aplikasi Sebelum Pengajuan\n";
$showBefore = apiRequest('GET', '/api/venue-application', [], $authTokenUser);
check($showBefore['ok'], 'Dapat mengakses endpoint show');
check(($showBefore['body']['data']['has_application'] ?? false) === false, 'Belum ada aplikasi sebelum pengajuan');

// -----------------------------------------------------------
// 6. User mengajukan diri sebagai pengelola venue
// -----------------------------------------------------------
echo "\nðŸ“‹ [6] User Mengajukan Pengelola Venue\n";
$apply = apiRequest('POST', '/api/venue-application', [
    'applicant_phone' => '08123456799',
    'applicant_relationship' => 'owner',
    'identity_number' => '1234567890123456',
    'owner_address' => 'Jl. Pemilik No. 1, Kota Test',
    'accepted_terms' => true,
    'entity_type' => 'Perorangan',
    'business_type' => 'Perorangan',
    'company_name' => 'Lapangan Test Futsal',
    'nib' => null,
    'company_address' => 'Jl. Pemilik No. 1, Kota Test',
    'city' => 'Indramayu',
    'province' => 'Jawa Barat',
    'company_phone' => null,
    'company_description' => null,
    'venue_name' => 'Lapangan Test Futsal',
    'address' => 'Jl. Venue No. 123, Kota Test',
    'contact_phone' => '08123456799',
    'description' => 'Lapangan futsal baru untuk komunitas lokal.',
    'sports' => ['Futsal'],
    'ownership_type' => 'Milik Sendiri',
    'google_maps_url' => 'https://maps.google.com/test',
    'operating_hours' => '08:00 - 22:00',
    'latitude' => -6.3265,
    'longitude' => 108.3250,
    'facilities' => ['Parkir', 'Kamar mandi'],
], $authTokenUser);
check($apply['ok'], 'Pengajuan berhasil dikirim');
if ($apply['ok']) {
    $applicationId = $apply['body']['data']['application']['id'] ?? null;
    check($applicationId !== null, 'Mendapatkan ID pengajuan');
    check($apply['body']['data']['application']['status'] === 'pending', 'Status pengajuan adalah pending');
}

// -----------------------------------------------------------
// 7. Cek aplikasi setelah pengajuan
// -----------------------------------------------------------
echo "\nðŸ“‹ [7] Cek Aplikasi Setelah Pengajuan\n";
$showAfter = apiRequest('GET', '/api/venue-application', [], $authTokenUser);
check($showAfter['ok'], 'Dapat melihat aplikasi setelah pengajuan');
check(($showAfter['body']['data']['has_application'] ?? false) === true, 'Aplikasi ditemukan setelah pengajuan');
check(($showAfter['body']['data']['is_active'] ?? false) === true, 'Status aplikasi adalah active (pending/revision)');

// -----------------------------------------------------------
// 8. Anti-duplikasi: pengajuan ganda saat masih pending
// -----------------------------------------------------------
echo "\nðŸ“‹ [8] Anti-Duplikasi: Pengajuan Ganda Saat Masih Pending\n";
$dup = apiRequest('POST', '/api/venue-application', [
    'applicant_phone' => '08123456799',
    'applicant_relationship' => 'owner',
    'identity_number' => '1234567890123456',
    'owner_address' => 'Jl. Duplikat No. 1',
    'accepted_terms' => true,
    'entity_type' => 'Perorangan',
    'business_type' => 'Perorangan',
    'company_name' => 'Lapangan Duplikat',
    'nib' => null,
    'company_address' => 'Jl. Duplikat No. 1',
    'city' => 'Indramayu',
    'province' => 'Jawa Barat',
    'company_phone' => null,
    'company_description' => null,
    'venue_name' => 'Lapangan Duplikat',
    'address' => 'Jl. Duplikat No. 1',
    'contact_phone' => '08123456799',
    'description' => 'Ini adalah duplikat.',
    'sports' => ['Futsal'],
    'ownership_type' => 'Milik Sendiri',
    'google_maps_url' => null,
    'operating_hours' => '08:00 - 22:00',
    'latitude' => null,
    'longitude' => null,
    'facilities' => [],
], $authTokenUser);
check(!$dup['ok'], 'Pengajuan duplikat ditolak');
check($dup['status'] === 422, 'Mengembalikan status 422 (unprocessable)');

// -----------------------------------------------------------
// 9. Superadmin menyetujui pengajuan via API
// -----------------------------------------------------------
echo "\nðŸ“‹ [9] Superadmin Menyetujui Pengajuan via API\n";
if ($authTokenSuperAdmin && $applicationId) {
    $approve = apiRequest('POST', "/api/venue-applications/{$applicationId}/approve", [
        'admin_note' => 'Disetujui setelah verifikasi dokumen lengkap.',
    ], $authTokenSuperAdmin);
    check($approve['ok'], 'Pengajuan disetujui via API');
    check($approve['body']['data']['application']['status'] === 'approved', 'Status berubah menjadi approved');

    // -----------------------------------------------------------
    // 10. Verifikasi role user berubah menjadi venue_admin
    // -----------------------------------------------------------
    echo "\nðŸ“‹ [10] Verifikasi Perubahan Role User\n";
    $me = apiRequest('GET', '/api/auth/me', [], $authTokenUser);
    check($me['ok'], 'Dapat mengambil data user terbaru');
    $userRole = $me['body']['data']['user']['role'] ?? $me['body']['user']['role'] ?? null;
    check($userRole === 'venue_admin', 'Role user berubah menjadi "venue_admin"');

    // -----------------------------------------------------------
    // 11. Verifikasi venue dibuat otomatis
    // -----------------------------------------------------------
    echo "\nðŸ“‹ [11] Verifikasi Venue Dibuat Otomatis\n";
    $venueCount = \App\Models\Venue::where('venue_application_id', $applicationId)->count();
    check($venueCount === 1, 'Venue baru dibuat otomatis saat disetujui');
} else {
    echo "  âš ï¸  Lewati: Token superadmin atau application ID tidak tersedia\n";
}

// -----------------------------------------------------------
// Ringkasan
// -----------------------------------------------------------
echo "\n" . str_repeat('=', 60) . "\n";
echo "ðŸ“Š HASIL: $testsPassed lulus, $testsFailed gagal\n";
echo str_repeat('=', 60) . "\n\n";

exit($testsFailed > 0 ? 1 : 0);

