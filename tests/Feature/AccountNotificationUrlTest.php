<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccountActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountNotificationUrlTest extends TestCase
{
    use RefreshDatabase;
    public function test_user_login_notification_points_to_existing_profile_route(): void
    {
        $user = User::create([
            'name' => 'Notif User',
            'email' => 'notif-user@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'Aktif',
            'points' => 0,
        ]);

        $notification = new AccountActivityNotification('Login Berhasil', 'Anda baru saja login.', 'Web', now()->toDateTimeString());
        $data = $notification->toDatabase($user);

        $this->assertSame('/user/profil', $data['url']);
        $this->assertNotSame('/profile', $data['url']);
    }

    public function test_admin_notification_points_to_admin_profile_route(): void
    {
        $admin = User::create([
            'name' => 'Notif Admin',
            'email' => 'notif-admin@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'status' => 'Aktif',
            'points' => 0,
        ]);

        $notification = new AccountActivityNotification('Login Berhasil', 'Admin baru saja login.', 'Web', now()->toDateTimeString());

        $this->assertSame('/admin/profile', $notification->toDatabase($admin)['url']);
    }
}
