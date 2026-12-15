<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class RoleSeparationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role).' Test',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
            'status' => 'Aktif',
            'points' => 0,
        ]);
    }

    public function test_venue_admin_cannot_open_user_area(): void
    {
        $admin = $this->makeUser('venue_admin', 'va-sep@example.test');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ])->get('/user')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_cannot_open_admin_area(): void
    {
        $user = $this->makeUser('user', 'user-sep@example.test');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $user->id,
            'admin_role' => $user->role,
        ])->get('/admin/dashboard')
            ->assertRedirect(route('user.home'));
    }

    public function test_legacy_profile_notification_url_redirects_to_user_profile(): void
    {
        $user = $this->makeUser('user', 'notif-legacy@example.test');

        $id = (string) Str::uuid();
        \DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'App\\Notifications\\AccountActivityNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'title' => 'Login berhasil',
                'message' => 'Akun digunakan untuk login.',
                'url' => '/profile',
                'type' => 'account',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $user->id,
            'admin_role' => $user->role,
        ])->post('/user/notifikasi/'.$id.'/read')
            ->assertRedirect(route('user.profile'));

        $this->assertNotNull($user->notifications()->where('id', $id)->first()->read_at);
    }

    public function test_user_profile_page_renders_venue_registration_entry(): void
    {
        $user = $this->makeUser('user', 'profile-link@example.test');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $user->id,
            'admin_role' => $user->role,
        ])->get('/user/profil')
            ->assertOk()
            ->assertSee('Daftarkan Venue');
    }

    public function test_authenticated_navbar_shows_home_link(): void
    {
        $user = $this->makeUser('user', 'nav-home@example.test');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $user->id,
            'admin_role' => $user->role,
        ])->get('/user')
            ->assertOk()
            ->assertSee('Beranda');
    }

    public function test_landing_page_shows_dashboard_link_for_logged_in_admin(): void
    {
        $admin = $this->makeUser('venue_admin', 'landing-admin@example.test');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ])->get('/')
            ->assertOk()
            ->assertSee(route('admin.dashboard'))
            ->assertDontSee('>Masuk<', false);
    }

    public function test_login_page_redirects_logged_in_admin_to_dashboard(): void
    {
        $admin = $this->makeUser('superadmin', 'login-admin@example.test');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ])->get('/login')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_browsing_public_venue_page_is_treated_as_guest(): void
    {
        $admin = $this->makeUser('venue_admin', 'public-admin@example.test');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ])->get('/user/venue')
            ->assertOk()
            ->assertDontSee('Booking Saya');
    }

    public function test_invalid_notification_url_falls_back_to_user_home(): void
    {
        $user = $this->makeUser('user', 'notif-invalid@example.test');

        $id = (string) Str::uuid();
        \DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'App\\Notifications\\AccountActivityNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'title' => 'Halaman hilang',
                'message' => 'Tautan tidak valid.',
                'url' => '/halaman-tidak-ada',
                'type' => 'account',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $user->id,
            'admin_role' => $user->role,
        ])->post('/user/notifikasi/'.$id.'/read')
            ->assertRedirect(route('user.home'));
    }
}
