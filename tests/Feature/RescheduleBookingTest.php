<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingRescheduleRequest;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RescheduleBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function makeSession(User $user): array
    {
        return [
            'admin_logged_in' => true,
            'admin_user_id' => $user->id,
            'admin_role' => $user->role,
        ];
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role), 'email' => $email, 'password' => Hash::make('password123'),
            'role' => $role, 'status' => 'Aktif', 'points' => 0,
        ]);
    }

    private function makeVenue(User $owner): array
    {
        $venue = Venue::create([
            'owner_admin_id' => $owner->id, 'name' => 'Venue RS', 'slug' => 'venue-rs-'.$owner->id,
            'status' => 'Aktif', 'city' => 'Jakarta', 'province' => 'DKI', 'address' => 'Jl. RS',
            'opening_time' => '07:00:00', 'closing_time' => '23:00:00',
            'latitude' => -6.2, 'longitude' => 106.8,
        ]);
        $court = Lapangan::create([
            'venue_id' => $venue->id, 'owner_admin_id' => $owner->id, 'nama' => 'Court RS',
            'jenis' => 'Futsal', 'harga' => 100000, 'status' => 'Tersedia', 'lokasi' => 'Jakarta',
        ]);

        return [$venue, $court];
    }

    private function makeBooking(User $user, Lapangan $court, string $date, string $start, string $end, string $status = 'Lunas'): Booking
    {
        $booking = Booking::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'payment_method' => 'Midtrans',
            'booking_date' => $date, 'start_time' => $start, 'end_time' => $end, 'hours' => 1,
            'original_price' => 100000, 'discount_amount' => 0, 'total_price' => 100000, 'status' => $status,
        ]);
        Payment::create([
            'booking_id' => $booking->id, 'user_id' => $user->id, 'method' => 'Midtrans',
            'amount' => 100000, 'status' => 'Lunas', 'paid_at' => now(),
        ]);

        return $booking;
    }

    private function payload(string $date, string $start, string $end): array
    {
        return ['requested_date' => $date, 'requested_start_time' => $start, 'requested_end_time' => $end];
    }

    public function test_user_can_request_reschedule_before_booking_starts(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-1@gmail.com');
        $user = $this->makeUser('user', 'rs-user-1@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->addDay()->toDateString(), '10:00', '11:00');

        $this->withSession($this->makeSession($user))
            ->post(route('user.bookings.reschedule', $booking), $this->payload(now()->addDays(2)->toDateString(), '12:00', '13:00'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('booking_reschedule_requests', [
            'booking_id' => $booking->id, 'status' => 'Menunggu', 'requested_start_time' => '12:00',
        ]);
    }

    public function test_user_cannot_request_reschedule_after_booking_started(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-2@gmail.com');
        $user = $this->makeUser('user', 'rs-user-2@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->subDay()->toDateString(), '10:00', '11:00');

        $this->withSession($this->makeSession($user))
            ->post(route('user.bookings.reschedule', $booking), $this->payload(now()->addDay()->toDateString(), '12:00', '13:00'))
            ->assertSessionHas('error', 'Reschedule tidak dapat dilakukan karena jadwal booking kamu sudah dimulai atau terlewat.');
    }

    public function test_past_reschedule_date_is_rejected_with_specific_message(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-3@gmail.com');
        $user = $this->makeUser('user', 'rs-user-3@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->addDay()->toDateString(), '10:00', '11:00');

        $this->withSession($this->makeSession($user))
            ->post(route('user.bookings.reschedule', $booking), $this->payload(now()->subDay()->toDateString(), '12:00', '13:00'))
            ->assertSessionHasErrors(['requested_date' => 'Tanggal booking yang dipilih sudah berlalu. Silakan pilih tanggal lain.']);
    }

    public function test_start_time_before_opening_hours_is_rejected(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-4@gmail.com');
        $user = $this->makeUser('user', 'rs-user-4@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->addDay()->toDateString(), '10:00', '11:00');

        $this->withSession($this->makeSession($user))
            ->post(route('user.bookings.reschedule', $booking), $this->payload(now()->addDays(2)->toDateString(), '06:00', '07:00'))
            ->assertSessionHasErrors(['requested_start_time' => 'Jadwal yang kamu pilih berada di luar jam operasional venue. Jam mulai (06:00 WIB) lebih awal dari jam buka. Silakan pilih jadwal antara pukul 07:00 s.d. 23:00 WIB.']);
    }

    public function test_end_time_after_closing_hours_is_rejected(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-5@gmail.com');
        $user = $this->makeUser('user', 'rs-user-5@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->addDay()->toDateString(), '10:00', '12:00');
        $booking->update(['hours' => 2]);

        $this->withSession($this->makeSession($user))
            ->post(route('user.bookings.reschedule', $booking), $this->payload(now()->addDays(2)->toDateString(), '22:00', '00:00'))
            ->assertSessionHasErrors(['requested_end_time' => 'Jadwal booking tidak sesuai dengan jam operasional venue. Waktu selesai booking (00:00 WIB) melewati batas operasional. Silakan pilih jam lain dalam rentang 07:00 s.d. 23:00 WIB.']);
    }

    public function test_booked_target_slot_is_rejected(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-6@gmail.com');
        $user = $this->makeUser('user', 'rs-user-6@gmail.com');
        $other = $this->makeUser('user', 'rs-user-6b@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->addDay()->toDateString(), '10:00', '11:00');
        $this->makeBooking($other, $court, now()->addDays(2)->toDateString(), '12:00', '13:00');

        $this->withSession($this->makeSession($user))
            ->post(route('user.bookings.reschedule', $booking), $this->payload(now()->addDays(2)->toDateString(), '12:00', '13:00'))
            ->assertSessionHasErrors(['requested_date' => 'Jadwal yang kamu pilih sudah dipesan pengguna lain. Silakan pilih waktu yang tersedia.']);
    }

    public function test_admin_can_approve_valid_reschedule(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-7@gmail.com');
        $user = $this->makeUser('user', 'rs-user-7@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->addDay()->toDateString(), '10:00', '11:00');
        $request = BookingRescheduleRequest::create([
            'booking_id' => $booking->id, 'user_id' => $user->id,
            'requested_date' => now()->addDays(2)->toDateString(),
            'requested_start_time' => '12:00', 'requested_end_time' => '13:00', 'status' => 'Menunggu',
        ]);

        $this->withSession($this->makeSession($owner))
            ->post(route('admin.booking-reschedules.approve', $request))
            ->assertSessionHas('success');

        $this->assertSame('Disetujui', $request->fresh()->status);
        $this->assertSame('12:00', substr((string) $booking->fresh()->start_time, 0, 5));
    }

    public function test_expired_pending_request_cannot_be_approved_and_is_not_listed_as_pending(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-8@gmail.com');
        $user = $this->makeUser('user', 'rs-user-8@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->subDay()->toDateString(), '10:00', '11:00');
        $request = BookingRescheduleRequest::create([
            'booking_id' => $booking->id, 'user_id' => $user->id,
            'requested_date' => now()->addDay()->toDateString(),
            'requested_start_time' => '12:00', 'requested_end_time' => '13:00', 'status' => 'Menunggu',
        ]);

        $this->withSession($this->makeSession($owner))
            ->post(route('admin.booking-reschedules.approve', $request))
            ->assertSessionHas('error', 'Permintaan reschedule tidak dapat disetujui karena jadwal booking awal sudah dimulai atau terlewat.');

        $this->assertSame('Kedaluwarsa', $request->fresh()->status);
        $this->assertDatabaseHas('booking_reschedule_requests', [
            'id' => $request->id,
            'admin_note' => 'Kedaluwarsa otomatis karena jadwal booking awal sudah dimulai atau terlewat.',
        ]);
        $this->assertSame(0, BookingRescheduleRequest::where('booking_id', $booking->id)->where('status', 'Menunggu')->count());
    }

    public function test_scheduler_command_expires_overdue_pending_requests(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-9@gmail.com');
        $user = $this->makeUser('user', 'rs-user-9@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->subDay()->toDateString(), '10:00', '11:00');
        $request = BookingRescheduleRequest::create([
            'booking_id' => $booking->id, 'user_id' => $user->id,
            'requested_date' => now()->addDay()->toDateString(),
            'requested_start_time' => '12:00', 'requested_end_time' => '13:00', 'status' => 'Menunggu',
        ]);

        $this->artisan('reschedules:expire-pending')->assertSuccessful();

        $this->assertSame('Kedaluwarsa', $request->fresh()->status);
    }

    public function test_original_booking_schedule_is_unchanged_when_expired(): void
    {
        $owner = $this->makeUser('venue_admin', 'rs-owner-10@gmail.com');
        $user = $this->makeUser('user', 'rs-user-10@gmail.com');
        [, $court] = $this->makeVenue($owner);
        $booking = $this->makeBooking($user, $court, now()->subDay()->toDateString(), '10:00', '11:00');
        $request = BookingRescheduleRequest::create([
            'booking_id' => $booking->id, 'user_id' => $user->id,
            'requested_date' => now()->addDay()->toDateString(),
            'requested_start_time' => '12:00', 'requested_end_time' => '13:00', 'status' => 'Menunggu',
        ]);

        $this->withSession($this->makeSession($owner))
            ->post(route('admin.booking-reschedules.approve', $request));

        $fresh = $booking->fresh();
        $this->assertSame('10:00', substr((string) $fresh->start_time, 0, 5));
        $this->assertSame(now()->subDay()->toDateString(), $fresh->booking_date->toDateString());
    }
}
