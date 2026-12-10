<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoreApiFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_me_and_delete_account_flow(): void
    {
        $register = $this->postJson('/api/auth/register', [
            'name' => 'User Test',
            'email' => 'usertest@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $register->assertCreated()->assertJsonPath('success', true);
        $token = $register->json('data.token');
        $this->assertNotEmpty($token);

        $me = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/auth/me');
        $me->assertOk()->assertJsonPath('data.user.email', 'usertest@gmail.com');

        $delete = $this->withHeader('Authorization', 'Bearer '.$token)->deleteJson('/api/auth/account', [
            'password' => 'password123',
        ]);
        $delete->assertOk()->assertJsonPath('success', true);

        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_delete_account_endpoint_requires_password_for_password_accounts(): void
    {
        $user = User::create([
            'name' => 'Delete Me',
            'email' => 'deleteme@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'Aktif',
            'points' => 0,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'identifier' => 'deleteme@gmail.com',
            'password' => 'password123',
        ])->assertOk();
        $token = $login->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/auth/account', ['password' => 'wrong'])
            ->assertStatus(422);
    }

    public function test_role_middleware_blocks_non_superadmin(): void
    {
        $admin = User::create([
            'name' => 'Venue Admin',
            'email' => 'venueadmin@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'venue_admin',
            'status' => 'Aktif',
            'points' => 0,
        ]);

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ])->get('/admin/users')->assertForbidden();
    }

    public function test_booking_api_prevents_double_booking_overlap(): void
    {
        $owner = User::create(['name'=>'Owner','email'=>'owner@gmail.com','password'=>Hash::make('password123'),'role'=>'venue_admin','status'=>'Aktif','points'=>0]);
        $venue = Venue::create(['owner_admin_id'=>$owner->id,'name'=>'Venue A','slug'=>'venue-a','status'=>'Aktif','city'=>'Jakarta','province'=>'DKI','address'=>'Jl. A','opening_time'=>'07:00:00','closing_time'=>'23:00:00','latitude'=>-6.2,'longitude'=>106.8]);
        $court = Lapangan::create(['venue_id'=>$venue->id,'owner_admin_id'=>$owner->id,'nama'=>'Court 1','jenis'=>'Futsal','harga'=>100000,'status'=>'Tersedia','lokasi'=>'Jakarta']);

        $user = User::create(['name'=>'User Booking','email'=>'booking@gmail.com','password'=>Hash::make('password123'),'role'=>'user','status'=>'Aktif','points'=>0]);
        $login = $this->postJson('/api/auth/login', ['identifier'=>'booking@gmail.com','password'=>'password123'])->assertOk();
        $token = $login->json('data.token');

        $payload = [
            'lapangan_id' => $court->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'hours' => 2,
            'payment_method' => 'Cash',
        ];

        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/bookings', $payload)
            ->assertCreated()->assertJsonPath('success', true);

        $overlap = $payload;
        $overlap['start_time'] = '11:00';
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/bookings', $overlap)
            ->assertStatus(422);
    }
}

