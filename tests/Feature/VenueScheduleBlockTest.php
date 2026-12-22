<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueScheduleBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VenueScheduleBlockTest extends TestCase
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

    private function makeVenue(User $owner, string $name, array $overrides = []): Venue
    {
        return Venue::create(array_merge([
            'owner_admin_id' => $owner->id,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$owner->id,
            'status' => 'Aktif',
            'operational_status' => 'Beroperasi',
            'city' => 'Jakarta',
            'province' => 'DKI',
            'address' => 'Jl. Test',
            'opening_time' => '07:00:00',
            'closing_time' => '23:00:00',
            'latitude' => -6.2,
            'longitude' => 106.8,
        ], $overrides));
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

    private function makeBooking(User $user, Lapangan $court, string $date, string $start, string $end, string $status = 'Lunas'): Booking
    {
        return Booking::create([
            'user_id' => $user->id,
            'lapangan_id' => $court->id,
            'payment_method' => 'Cash',
            'booking_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'hours' => 1,
            'total_price' => 120000,
            'status' => $status,
        ]);
    }

    private function findSlot(array $slots, string $start): array
    {
        foreach ($slots as $slot) {
            if ($slot['start'] === $start) {
                return $slot;
            }
        }
        $this->fail('Slot '.$start.' tidak ditemukan.');
    }

    public function test_venue_profile_renders_schedule_block_slot_picker(): void
    {
        $admin = $this->makeUser('venue_admin', 'block-profile-admin@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Profil Blokir');
        $this->makeCourt($venue, $admin, 'Lapangan Profil Blokir');

        $this->withSession($this->sessionFor($admin))
            ->get(route('admin.venue-profile'))
            ->assertOk()
            ->assertSee('id="scheduleBlockForm"', false)
            ->assertSee(route('admin.schedule-blocks.slots'), false)
            ->assertSee('sbSlotsGrid', false)
            ->assertSee('vpIs24Hours', false)
            ->assertSee('vp-24h-toggle', false);
    }

    public function test_slots_endpoint_marks_active_bookings_and_existing_blocks(): void
    {
        $admin = $this->makeUser('venue_admin', 'block-slots-admin@gmail.com');
        $player = $this->makeUser('user', 'block-slots-user@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Blokir Slots');
        $courtA = $this->makeCourt($venue, $admin, 'Lapangan A');
        $courtB = $this->makeCourt($venue, $admin, 'Lapangan B');
        $date = now('Asia/Jakarta')->addDay()->toDateString();

        $this->makeBooking($player, $courtA, $date, '10:00', '11:00');
        $this->makeBooking($player, $courtA, $date, '15:00', '16:00', 'Dibatalkan');
        VenueScheduleBlock::create([
            'venue_id' => $venue->id,
            'lapangan_id' => $courtA->id,
            'block_date' => $date,
            'start_time' => '12:00',
            'end_time' => '13:00',
            'created_by' => $admin->id,
        ]);

        $response = $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.schedule-blocks.slots', [
                'venue_id' => $venue->id,
                'lapangan_id' => $courtA->id,
                'block_date' => $date,
            ]))
            ->assertOk()
            ->assertJsonPath('is_closed_day', false);

        $slots = $response->json('slots');
        $this->assertCount(16, $slots);
        $this->assertTrue($this->findSlot($slots, '10:00')['is_booked']);
        $this->assertTrue($this->findSlot($slots, '12:00')['is_blocked']);
        $this->assertFalse($this->findSlot($slots, '15:00')['is_booked']);
        $this->assertTrue($this->findSlot($slots, '15:00')['available']);

        // Mode semua lapangan: booking di lapangan A membuat slot terbooking untuk venue.
        $allResponse = $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.schedule-blocks.slots', [
                'venue_id' => $venue->id,
                'block_date' => $date,
            ]))
            ->assertOk();
        $allSlots = $allResponse->json('slots');
        $this->assertTrue($this->findSlot($allSlots, '10:00')['is_booked']);
        // Blokir hanya di lapangan A belum memblokir seluruh venue.
        $this->assertFalse($this->findSlot($allSlots, '12:00')['is_blocked']);
        // Lapangan B tidak terkena booking lapangan A.
        $courtBResponse = $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.schedule-blocks.slots', [
                'venue_id' => $venue->id,
                'lapangan_id' => $courtB->id,
                'block_date' => $date,
            ]))
            ->assertOk();
        $this->assertFalse($this->findSlot($courtBResponse->json('slots'), '10:00')['is_booked']);
    }

    public function test_slots_endpoint_supports_24_hour_venue_and_venue_wide_blocks(): void
    {
        $admin = $this->makeUser('venue_admin', 'block-24h-admin@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue 24 Jam Blokir', [
            'opening_time' => '00:00:00',
            'closing_time' => '00:00:00',
            'operating_hours' => '24 Jam',
        ]);
        $court = $this->makeCourt($venue, $admin, 'Lapangan 24 Jam');
        $date = now('Asia/Jakarta')->addDay()->toDateString();

        VenueScheduleBlock::create([
            'venue_id' => $venue->id,
            'lapangan_id' => null,
            'block_date' => $date,
            'start_time' => '23:00',
            'end_time' => '00:00',
            'created_by' => $admin->id,
        ]);

        $response = $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.schedule-blocks.slots', [
                'venue_id' => $venue->id,
                'lapangan_id' => $court->id,
                'block_date' => $date,
            ]))
            ->assertOk();

        $slots = $response->json('slots');
        $this->assertCount(24, $slots);
        $this->assertSame('23:00', $slots[23]['start']);
        $this->assertSame('00:00', $slots[23]['end']);
        $this->assertTrue($this->findSlot($slots, '23:00')['is_blocked']);
    }

    public function test_slots_endpoint_rejects_court_from_another_venue(): void
    {
        $admin = $this->makeUser('venue_admin', 'block-owner-a@gmail.com');
        $other = $this->makeUser('venue_admin', 'block-owner-b@gmail.com');
        $venueA = $this->makeVenue($admin, 'Venue Blokir A');
        $venueB = $this->makeVenue($other, 'Venue Blokir B');
        $courtB = $this->makeCourt($venueB, $other, 'Lapangan Venue B');
        $date = now('Asia/Jakarta')->addDay()->toDateString();

        $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.schedule-blocks.slots', [
                'venue_id' => $venueA->id,
                'lapangan_id' => $courtB->id,
                'block_date' => $date,
            ]))
            ->assertForbidden();
    }

    public function test_mobile_and_web_booking_slots_mark_blocked_schedule(): void
    {
        $admin = $this->makeUser('venue_admin', 'block-mobile-admin@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Mobile Blokir');
        $court = $this->makeCourt($venue, $admin, 'Lapangan Mobile Blokir');
        $date = now('Asia/Jakarta')->addDay()->toDateString();

        VenueScheduleBlock::create([
            'venue_id' => $venue->id,
            'lapangan_id' => null,
            'block_date' => $date,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'created_by' => $admin->id,
        ]);

        $mobileResponse = $this->getJson('/api/courts/'.$court->id.'/availability?date='.$date)
            ->assertOk()
            ->assertJsonPath('data.blocked_slots.0.start_time', '10:00');

        $slots = collect($mobileResponse->json('data.slots'))->keyBy('start_time');
        $this->assertTrue($slots['10:00']['blocked']);
        $this->assertTrue($slots['10:00']['booked']);
        $this->assertFalse($slots['10:00']['is_booked']);
        $this->assertFalse($slots['10:00']['available']);
        $this->assertTrue($slots['11:00']['available']);
        $this->assertFalse($slots['11:00']['blocked']);

        $webResponse = $this->getJson(route('user.courts.availability', $court).'?date='.$date)
            ->assertOk();
        $webSlots = collect($webResponse->json('slots'))->keyBy('start_time');
        $this->assertTrue($webSlots['10:00']['blocked']);
        $this->assertTrue($webSlots['10:00']['booked']);
        $this->assertFalse($webSlots['10:00']['available']);

        $adminResponse = $this->withSession($this->sessionFor($admin))
            ->getJson(route('admin.bookings.available-slots', [
                'venue_id' => $venue->id,
                'lapangan_id' => $court->id,
                'date' => $date,
            ]))
            ->assertOk();
        $adminSlots = collect($adminResponse->json('slots'))->keyBy('start');
        $this->assertTrue($adminSlots['10:00']['is_blocked']);
        $this->assertFalse($adminSlots['10:00']['available']);
        $this->assertFalse($adminSlots['11:00']['is_blocked']);
    }

    public function test_store_block_rejects_range_with_active_booking(): void
    {
        $admin = $this->makeUser('venue_admin', 'block-store-admin@gmail.com');
        $player = $this->makeUser('user', 'block-store-user@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Store Blokir');
        $court = $this->makeCourt($venue, $admin, 'Lapangan Store Blokir');
        $date = now('Asia/Jakarta')->addDay()->toDateString();
        $this->makeBooking($player, $court, $date, '10:00', '11:00');

        $this->withSession($this->sessionFor($admin))
            ->post(route('admin.schedule-blocks.store'), [
                'venue_id' => $venue->id,
                'lapangan_id' => $court->id,
                'block_date' => $date,
                'start_time' => '10:00',
                'end_time' => '12:00',
                'reason' => 'Maintenance',
            ])
            ->assertSessionHas('error', 'Tidak bisa memblokir jadwal karena sudah ada booking aktif/pending pada rentang waktu tersebut.');

        $this->assertDatabaseCount('venue_schedule_blocks', 0);
    }

    public function test_store_block_accepts_midnight_end_time(): void
    {
        $admin = $this->makeUser('venue_admin', 'block-midnight-admin@gmail.com');
        $venue = $this->makeVenue($admin, 'Venue Midnight Blokir', [
            'opening_time' => '00:00:00',
            'closing_time' => '00:00:00',
            'operating_hours' => '24 Jam',
        ]);
        $court = $this->makeCourt($venue, $admin, 'Lapangan Midnight');
        $date = now('Asia/Jakarta')->addDay()->toDateString();

        $this->withSession($this->sessionFor($admin))
            ->post(route('admin.schedule-blocks.store'), [
                'venue_id' => $venue->id,
                'lapangan_id' => $court->id,
                'block_date' => $date,
                'start_time' => '23:00',
                'end_time' => '00:00',
                'reason' => 'Maintenance malam',
            ])
            ->assertSessionHas('success', 'Jadwal berhasil diblokir.');

        $this->assertDatabaseHas('venue_schedule_blocks', [
            'venue_id' => $venue->id,
            'lapangan_id' => $court->id,
            'start_time' => '23:00:00',
            'end_time' => '00:00:00',
        ]);
    }
}
