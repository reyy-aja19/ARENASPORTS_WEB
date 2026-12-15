<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingStatusLog;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingExpiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_payment_is_expired_and_slot_released(): void
    {
        Notification::fake();

        $owner = User::create([
            'name' => 'Owner', 'email' => 'owner-expiry@gmail.com', 'password' => Hash::make('password123'),
            'role' => 'venue_admin', 'status' => 'Aktif', 'points' => 0,
        ]);

        $venue = Venue::create([
            'owner_admin_id' => $owner->id, 'name' => 'Venue Expiry', 'slug' => 'venue-expiry',
            'status' => 'Aktif', 'city' => 'Jakarta', 'province' => 'DKI', 'address' => 'Jl. Expiry',
            'opening_time' => '07:00:00', 'closing_time' => '23:00:00',
            'latitude' => -6.2, 'longitude' => 106.8,
        ]);

        $court = Lapangan::create([
            'venue_id' => $venue->id, 'owner_admin_id' => $owner->id, 'nama' => 'Court Expiry',
            'jenis' => 'Futsal', 'harga' => 100000, 'status' => 'Tersedia', 'lokasi' => 'Jakarta',
        ]);

        $user = User::create([
            'name' => 'User Expiry', 'email' => 'user-expiry@gmail.com', 'password' => Hash::make('password123'),
            'role' => 'user', 'status' => 'Aktif', 'points' => 0,
        ]);

        $booking = Booking::create([
            'user_id' => $user->id,
            'lapangan_id' => $court->id,
            'payment_method' => 'Midtrans',
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'hours' => 1,
            'original_price' => 100000,
            'discount_amount' => 0,
            'total_price' => 100000,
            'status' => 'Menunggu',
        ]);

        $booking->slots()->create([
            'slot_date' => $booking->booking_date->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'price' => 100000,
        ]);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'method' => 'Midtrans',
            'amount' => 100000,
            'status' => 'Menunggu',
            'expired_at' => now()->subMinute(),
        ]);

        $expired = app(BookingExpiryService::class)->expirePendingPayments();

        $this->assertSame(1, $expired);
        $this->assertSame('Kedaluwarsa', $payment->fresh()->status);
        $this->assertSame('Dibatalkan', $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->count());
        $this->assertTrue(BookingStatusLog::where('booking_id', $booking->id)->exists());
    }

    public function test_expiry_is_idempotent(): void
    {
        Notification::fake();

        $owner = User::create([
            'name' => 'Owner2', 'email' => 'owner-expiry2@gmail.com', 'password' => Hash::make('password123'),
            'role' => 'venue_admin', 'status' => 'Aktif', 'points' => 0,
        ]);
        $venue = Venue::create([
            'owner_admin_id' => $owner->id, 'name' => 'Venue Expiry 2', 'slug' => 'venue-expiry-2',
            'status' => 'Aktif', 'city' => 'Bandung', 'province' => 'Jabar', 'address' => 'Jl. Expiry 2',
            'opening_time' => '07:00:00', 'closing_time' => '23:00:00',
        ]);
        $court = Lapangan::create([
            'venue_id' => $venue->id, 'owner_admin_id' => $owner->id, 'nama' => 'Court Expiry 2',
            'jenis' => 'Futsal', 'harga' => 90000, 'status' => 'Tersedia', 'lokasi' => 'Bandung',
        ]);
        $user = User::create([
            'name' => 'User Expiry 2', 'email' => 'user-expiry2@gmail.com', 'password' => Hash::make('password123'),
            'role' => 'user', 'status' => 'Aktif', 'points' => 0,
        ]);
        $booking = Booking::create([
            'user_id' => $user->id, 'lapangan_id' => $court->id, 'payment_method' => 'Cash',
            'booking_date' => now()->addDay()->toDateString(), 'start_time' => '09:00', 'end_time' => '10:00',
            'hours' => 1, 'original_price' => 90000, 'discount_amount' => 0, 'total_price' => 90000, 'status' => 'Menunggu',
        ]);
        Payment::create([
            'booking_id' => $booking->id, 'user_id' => $user->id, 'method' => 'Cash',
            'amount' => 90000, 'status' => 'Menunggu', 'expired_at' => now()->subMinute(),
        ]);

        $service = app(BookingExpiryService::class);
        $this->assertSame(1, $service->expirePendingPayments());
        $this->assertSame(0, $service->expirePendingPayments());
        $this->assertSame('Dibatalkan', $booking->fresh()->status);
    }
}
