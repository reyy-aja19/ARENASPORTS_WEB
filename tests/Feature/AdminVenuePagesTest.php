<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminVenuePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_venue_admin_pages_render_without_server_errors(): void
    {
        $admin = User::create([
            'name' => 'Venue Admin Test',
            'email' => 'venueadmin-pages@example.test',
            'password' => Hash::make('password123'),
            'role' => 'venue_admin',
            'status' => 'Aktif',
            'points' => 0,
        ]);

        $venue = Venue::create([
            'owner_admin_id' => $admin->id,
            'name' => 'Venue Test',
            'slug' => 'venue-test',
            'address' => 'Jl. Test No. 1',
            'status' => 'Aktif',
        ]);

        Lapangan::create([
            'venue_id' => $venue->id,
            'owner_admin_id' => $admin->id,
            'nama' => 'Lapangan Test',
            'jenis' => 'Futsal',
            'lokasi' => 'Jl. Test No. 1',
            'harga' => 100000,
            'status' => 'Tersedia',
        ]);

        $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ArenaUserNotification',
            'data' => [
                'title' => 'Notifikasi Uji Venue',
                'message' => 'Isi notifikasi untuk halaman venue admin.',
                'url' => '/admin/dashboard',
                'type' => 'info',
            ],
            'read_at' => null,
        ]);

        $session = [
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ];

        $pages = [
            '/admin/dashboard',
            '/admin/venue-profile',
            '/admin/venue-finance',
            '/admin/venue-register',
            '/admin/media-check',
            '/admin/rewards',
            '/admin/open-match',
            '/admin/events',
            '/admin/events/create',
            '/admin/lapangan',
            '/admin/booking',
            '/admin/reviews',
            '/admin/payments',
            '/admin/reports',
            '/admin/profile',
            '/admin/notifikasi',
        ];

        foreach ($pages as $page) {
            $response = $this->withSession($session)
                ->get($page)
                ->assertStatus(200);

            $this->assertPageHasUniquePrimaryTitle($response->getContent(), $page);
        }
    }

    public function test_superadmin_direct_view_pages_render_without_server_errors(): void
    {
        $admin = User::create([
            'name' => 'Superadmin Test',
            'email' => 'superadmin-pages@example.test',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'status' => 'Aktif',
            'points' => 0,
        ]);

        $session = [
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ];

        $pages = [
            '/admin/dashboard',
            '/admin/venue-applications',
            '/admin/venue-withdrawals',
            '/admin/chatbot-settings',
            '/admin/users',
            '/admin/venues-manage',
            '/admin/promos',
            '/admin/promos/create',
            '/admin/promos/statistics',
            '/admin/rewards',
            '/admin/notifikasi',
        ];

        foreach ($pages as $page) {
            $response = $this->withSession($session)
                ->get($page)
                ->assertStatus(200);

            $this->assertPageHasUniquePrimaryTitle($response->getContent(), $page);
        }
    }

    private function assertPageHasUniquePrimaryTitle(string $html, string $page): void
    {
        preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $primaryHeadings);
        $this->assertCount(1, $primaryHeadings[1], "Expected exactly one primary heading on {$page}.");

        $primaryTitle = $this->normalizeHeading($primaryHeadings[1][0]);
        preg_match_all('/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $secondaryHeadings);

        foreach ($secondaryHeadings[1] as $secondaryHeading) {
            $this->assertNotSame(
                $primaryTitle,
                $this->normalizeHeading($secondaryHeading),
                "Found a duplicated page title on {$page}."
            );
        }
    }

    private function normalizeHeading(string $heading): string
    {
        $text = html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }
}
