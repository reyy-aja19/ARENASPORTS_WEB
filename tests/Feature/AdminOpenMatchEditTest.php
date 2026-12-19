<?php

namespace Tests\Feature;

use App\Models\OpenMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminOpenMatchEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_can_edit_match_and_keep_existing_cover(): void
    {
        $admin = User::create([
            'name' => 'Open Match Admin',
            'email' => 'openmatch-admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'Aktif',
            'points' => 0,
        ]);

        $match = OpenMatch::create([
            'created_by_admin_id' => $admin->id,
            'title' => 'Judul Lama',
            'jenis' => 'Futsal',
            'registration_type' => 'Individu',
            'tanggal' => now()->addDays(3)->toDateString(),
            'start_time' => '19:00',
            'end_time' => '20:00',
            'jumlah_pemain' => 5,
            'jumlah_bergabung' => 0,
            'biaya_per_pemain' => 0,
            'status' => 'Open',
            'cover_image' => 'open-matches/covers/existing.jpg',
        ]);

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ])->put(route('admin.openmatches.update', $match), [
            'title' => 'Judul Baru',
            'jenis' => 'Futsal',
            'registration_type' => 'Individu',
            'tanggal' => now()->addDays(3)->toDateString(),
            'start_time' => '19:00',
            'end_time' => '20:00',
            'jumlah_pemain' => 5,
            'jumlah_bergabung' => 0,
            'biaya_per_pemain' => 0,
            'status' => 'Open',
            'cover_image_source' => 'keep',
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('open_matches', [
            'id' => $match->id,
            'title' => 'Judul Baru',
            'cover_image' => 'open-matches/covers/existing.jpg',
        ]);

        Storage::fake('public');
        config([
            'services.cloudinary.url' => '',
            'services.cloudinary.cloud_name' => '',
            'services.cloudinary.api_key' => '',
            'services.cloudinary.api_secret' => '',
        ]);

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $admin->id,
            'admin_role' => $admin->role,
        ])->put(route('admin.openmatches.update', $match), [
            'title' => 'Judul Dengan Foto Baru',
            'jenis' => 'Futsal',
            'registration_type' => 'Individu',
            'tanggal' => now()->addDays(3)->toDateString(),
            'start_time' => '19:00',
            'end_time' => '20:00',
            'jumlah_pemain' => 5,
            'jumlah_bergabung' => 0,
            'biaya_per_pemain' => 0,
            'status' => 'Open',
            'cover_image_source' => 'upload',
            'cover_image' => UploadedFile::fake()->createWithContent(
                'cover.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
            ),
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $match->refresh();
        $this->assertSame('Judul Dengan Foto Baru', $match->title);
        $this->assertNotSame('open-matches/covers/existing.jpg', $match->cover_image);
        Storage::disk('public')->assertExists($match->cover_image);
    }
}
