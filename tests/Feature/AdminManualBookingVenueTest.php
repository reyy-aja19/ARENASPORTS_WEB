<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminManualBookingVenueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function sessionFor(User $admin): array
    {
        return [
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ];
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role).' '.$email,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
            'status' => 'Aktif',
            'points' => 0,
        ]);
    }

    private function makeVenue(User $owner, string $name, string $status = 'Aktif'): Venue
    {
        return Venue::create([
            'owner_admin_id' => $owner->id,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$owner->id,
            'status' => $status,
            'operational_status' => 'Beroperasi',
            'city' => 'Jakarta',
            'province' => 'DKI',
            'address' => 'Jl. Test',
            'opening_time' => '07:00:00',
            'closing_time' => '23:00:00',
            'latitude' => -6.2,
            'longitude' => 106.8,
        ]);
    }

    private function makeCourt(Venue $venue, User $owner, string $name): Lapangan
    {
        return Lapangan::create([
            'venue_id' => $venue->id,
            'owner_admin_id' => $owner->id,
            'nama' => $name,
            'jenis' => 'Futsal',
            'harga' => 120000,
            'status' => 'Tersedia',
            'operational_status' => 'Beroperasi',
            'lokasi' => 'Jakarta',
        ]);
    }

    private function bookingPayload(Venue $venue, Lapangan $court, User $user, array $overrides = []): array
    {
        return array_merge([
            'venue_id' => $venue->id,
            'user_id' => $user->id,
            'lapangan_id' => $court->id,
            'payment_method' => 'Cash',
            'booking_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'hours' => 1,
            'payment_status' => 'Lunas',
        ], $overrides);
    }

    public function test_admin_with_one_venue_sees_venue_field_and_auto_selected_venue_info(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-one@gmail.com');
        $this->makeUser('user', 'manual-user-one@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Satu Admin');
        $this->makeCourt($venue, $admin, 'Lapangan Satu');

        $this->withSession($this->sessionFor($admin))
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('PILIH VENUE')
            ->assertSee('id="mbVenue"', false)
            ->assertSee('Venue Satu Admin')
            ->assertSee('Booking dibuat untuk venue:', false)
            ->assertSee('id="mbLapangan"', false);
    }

    public function test_admin_with_multiple_venues_only_sees_managed_venues(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-many@gmail.com');
        $other = $this->makeUser('venue_admin', 'manual-owner-other@gmail.com');
        $venueA = $this->makeVenue($admin, 'Venue A Admin');
        $venueB = $this->makeVenue($admin, 'Venue B Admin');
        $outsider = $this->makeVenue($other, 'Venue Orang Lain');
        $this->makeCourt($venueA, $admin, 'Lapangan A');
        $this->makeCourt($venueB, $admin, 'Lapangan B');

        $response = $this->withSession($this->sessionFor($admin))
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('Venue A Admin')
            ->assertSee('Venue B Admin')
            ->assertDontSee('Venue Orang Lain')
            ->assertSee('data-courts-url=', false);

        // Tanpa old input, venue belum dipilih sehingga lapangan dinonaktifkan.
        $response->assertSee('name="lapangan_id" id="mbLapangan" required disabled', false);
        $this->assertDatabaseCount('venues', 3);
    }

    public function test_form_resets_court_and_time_when_venue_changes(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-reset@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Reset');
        $this->makeCourt($venue, $admin, 'Lapangan Reset');

        $this->withSession($this->sessionFor($admin))
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee("venue.addEventListener('change'", false)
            ->assertSee("loadVenueCourts('')", false)
            ->assertSee('selectedStarts = [];', false);
    }

    public function test_admin_cannot_choose_venue_outside_its_access(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-scope@gmail.com');
        $other = $this->makeUser('venue_admin', 'manual-owner-scope@gmail.com');
        $ownVenue = $this->makeVenue($admin, 'Venue Sendiri');
        $ownCourt = $this->makeCourt($ownVenue, $admin, 'Lapangan Sendiri');
        $outsiderVenue = $this->makeVenue($other, 'Venue Terlarang');
        $outsiderCourt = $this->makeCourt($outsiderVenue, $other, 'Lapangan Terlarang');
        $user = $this->makeUser('user', 'manual-user-scope@gmail.com');

        $this->withSession($this->sessionFor($admin))
            ->post(route('admin.bookings.store'), $this->bookingPayload($outsiderVenue, $outsiderCourt, $user))
            ->assertSessionHasErrors(['venue_id' => 'Venue di luar hak akses Anda.']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_admin_cannot_send_court_from_another_venue(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-cross@gmail.com');
        $other = $this->makeUser('venue_admin', 'manual-owner-cross@gmail.com');
        $ownVenue = $this->makeVenue($admin, 'Venue Cross Sendiri');
        $otherVenue = $this->makeVenue($other, 'Venue Cross Lain');
        $ownCourt = $this->makeCourt($ownVenue, $admin, 'Lapangan Cross Sendiri');
        $otherCourt = $this->makeCourt($otherVenue, $other, 'Lapangan Cross Lain');
        $user = $this->makeUser('user', 'manual-user-cross@gmail.com');

        $this->withSession($this->sessionFor($admin))
            ->post(route('admin.bookings.store'), $this->bookingPayload($ownVenue, $otherCourt, $user))
            ->assertSessionHasErrors(['lapangan_id' => 'Lapangan tidak tersedia untuk venue yang dipilih.']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_admin_court_list_endpoint_only_returns_courts_for_selected_managed_venue(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-endpoint@gmail.com');
        $venueA = $this->makeVenue($admin, 'Venue Endpoint A');
        $venueB = $this->makeVenue($admin, 'Venue Endpoint B');
        $courtA = $this->makeCourt($venueA, $admin, 'Lapangan Endpoint A');
        $courtB = $this->makeCourt($venueB, $admin, 'Lapangan Endpoint B');

        $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.bookings.venue-courts', $venueA))
            ->assertOk()
            ->assertJsonPath('venue_id', $venueA->id)
            ->assertJsonPath('courts.0.id', $courtA->id)
            ->assertJsonMissing(['id' => $courtB->id]);

        $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.bookings.venue-courts', $venueB))
            ->assertOk()
            ->assertJsonPath('venue_id', $venueB->id)
            ->assertJsonPath('courts.0.id', $courtB->id)
            ->assertJsonMissing(['id' => $courtA->id]);
    }

    public function test_admin_cannot_access_court_list_endpoint_for_venue_outside_its_access(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-endpoint-denied@gmail.com');
        $other = $this->makeUser('venue_admin', 'manual-owner-endpoint-denied@gmail.com');
        $outsiderVenue = $this->makeVenue($other, 'Venue Endpoint Terlarang');

        $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.bookings.venue-courts', $outsiderVenue))
            ->assertNotFound();
    }

    public function test_admin_can_create_manual_booking_for_managed_venue(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-success@gmail.com');
        $user = $this->makeUser('user', 'manual-user-success@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Sukses Admin');
        $court = $this->makeCourt($venue, $admin, 'Lapangan Sukses Admin');

        $this->withSession($this->sessionFor($admin))
            ->post(route('admin.bookings.store'), $this->bookingPayload($venue, $court, $user))
            ->assertSessionHas('success', 'Booking manual berhasil ditambahkan.');

        $booking = Booking::firstOrFail();
        $this->assertSame($venue->id, (int) $booking->lapangan->venue_id);
        $this->assertSame($court->id, (int) $booking->lapangan_id);
        $this->assertSame(120000, (int) $booking->total_price);
        $this->assertSame('Lunas', $booking->status);
        $this->assertDatabaseHas('booking_slots', [
            'booking_id' => $booking->id,
            'start_time' => '10:00',
            'end_time' => '11:00',
        ]);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'method' => 'Cash',
            'status' => 'Lunas',
            'amount' => 120000,
        ]);
    }

    public function test_superadmin_sees_all_active_venues_and_can_create_booking_for_any_venue(): void
    {
        $superadmin = $this->makeUser('superadmin', 'manual-superadmin@gmail.com');
        $owner = $this->makeUser('venue_admin', 'manual-owner-super@gmail.com');
        $user = $this->makeUser('user', 'manual-user-super@gmail.com');
        $venueA = $this->makeVenue($owner, 'Venue Super A');
        $venueB = $this->makeVenue($owner, 'Venue Super B');
        $courtB = $this->makeCourt($venueB, $owner, 'Lapangan Super B');
        $inactive = $this->makeVenue($owner, 'Venue Nonaktif Super', 'Nonaktif');

        $this->withSession($this->sessionFor($superadmin))
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('Venue Super A')
            ->assertSee('Venue Super B')
            ->assertDontSee('Venue Nonaktif Super');

        $this->withSession($this->sessionFor($superadmin))
            ->getJson(route('admin.bookings.venue-courts', $venueB))
            ->assertOk()
            ->assertJsonPath('venue_id', $venueB->id)
            ->assertJsonPath('courts.0.id', $courtB->id);

        $this->withSession($this->sessionFor($superadmin))
            ->post(route('admin.bookings.store'), $this->bookingPayload($venueB, $courtB, $user))
            ->assertSessionHas('success', 'Booking manual berhasil ditambahkan.');

        $this->assertDatabaseHas('bookings', [
            'user_id' => $user->id,
            'lapangan_id' => $courtB->id,
            'total_price' => 120000,
            'status' => 'Lunas',
        ]);
    }

    public function test_superadmin_cannot_use_inactive_venue(): void
    {
        $superadmin = $this->makeUser('superadmin', 'manual-superadmin-inactive@gmail.com');
        $owner = $this->makeUser('venue_admin', 'manual-owner-inactive@gmail.com');
        $user = $this->makeUser('user', 'manual-user-inactive@gmail.com');
        $venue = $this->makeVenue($owner, 'Venue Nonaktif Dipilih', 'Nonaktif');
        $court = $this->makeCourt($venue, $owner, 'Lapangan Nonaktif Dipilih');

        $this->withSession($this->sessionFor($superadmin))
            ->post(route('admin.bookings.store'), $this->bookingPayload($venue, $court, $user))
            ->assertSessionHasErrors(['venue_id' => 'Venue di luar hak akses Anda.']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_manual_booking_still_validates_operational_hours_and_conflict(): void
    {
        $admin = $this->makeUser('admin', 'manual-admin-validation@gmail.com');
        $user = $this->makeUser('user', 'manual-user-validation@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Validasi');
        $court = $this->makeCourt($venue, $admin, 'Lapangan Validasi');
        $date = now('Asia/Jakarta')->addDay()->toDateString();

        $this->withSession($this->sessionFor($admin))
            ->post(route('admin.bookings.store'), $this->bookingPayload($venue, $court, $user, [
                'start_time' => '06:00',
                'end_time' => '07:00',
            ]))
            ->assertSessionHasErrors(['start_time' => 'Jam booking berada di luar jam operasional venue.']);

        Booking::create([
            'user_id' => $user->id,
            'lapangan_id' => $court->id,
            'payment_method' => 'Cash',
            'booking_date' => $date,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'hours' => 1,
            'total_price' => 120000,
            'status' => 'Lunas',
        ]);

        $this->withSession($this->sessionFor($admin))
            ->post(route('admin.bookings.store'), $this->bookingPayload($venue, $court, $user, [
                'booking_date' => $date,
            ]))
            ->assertSessionHasErrors(['start_time' => 'Jadwal bentrok. Jam 10:00 sudah dibooking.']);

        $this->assertDatabaseCount('bookings', 1);
    }
}
