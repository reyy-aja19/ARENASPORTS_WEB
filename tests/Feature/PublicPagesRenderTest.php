<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Promo;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    private function seedVenueWithPromo(): array
    {
        $owner = User::create([
            'name' => 'Owner Public', 'email' => 'owner-public@gmail.com', 'password' => Hash::make('password123'),
            'role' => 'venue_admin', 'status' => 'Aktif', 'points' => 0,
        ]);

        $venue = Venue::create([
            'owner_admin_id' => $owner->id, 'name' => 'Venue Public', 'slug' => 'venue-public',
            'status' => 'Aktif', 'city' => 'Jakarta', 'province' => 'DKI', 'address' => 'Jl. Public',
            'opening_time' => '07:00:00', 'closing_time' => '23:00:00',
            'sports' => ['Futsal'], 'latitude' => -6.2, 'longitude' => 106.8,
        ]);

        $court = Lapangan::create([
            'venue_id' => $venue->id, 'owner_admin_id' => $owner->id, 'nama' => 'Court Public',
            'jenis' => 'Futsal', 'harga' => 100000, 'status' => 'Tersedia', 'lokasi' => 'Jakarta',
        ]);

        $promo = Promo::create([
            'owner_admin_id' => $owner->id,
            'venue_id' => $venue->id,
            'name' => 'Promo Public 20%',
            'slug' => 'promo-public-20',
            'type' => 'percentage',
            'value' => 20,
            'status' => 'active',
            'published_at' => now(),
        ]);

        return [$venue, $court, $promo];
    }

    public function test_landing_page_renders_location_dropdown(): void
    {
        $this->seedVenueWithPromo();

        $this->get('/')
            ->assertOk()
            ->assertSee('landingLokasi', false)
            ->assertSee('Jakarta');
    }

    public function test_venue_page_shows_promo_banner_and_badge(): void
    {
        $this->seedVenueWithPromo();

        $this->get('/user/venue')
            ->assertOk()
            ->assertSee('PROMO', false)
            ->assertSee('Promo Public 20%');
    }

    public function test_venue_detail_and_court_detail_render(): void
    {
        [$venue, $court] = $this->seedVenueWithPromo();

        $this->get('/user/venue/'.$venue->id)->assertOk();
        $this->get('/lapangan/'.$court->id)->assertOk()->assertSee('Promo &', false);
    }
}
