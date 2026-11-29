<?php

namespace Tests\Unit;

use App\Models\Venue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VenuePhotoUrlTest extends TestCase
{
    public function test_public_storage_paths_are_normalized_without_duplicate_prefixes(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('venues/sample image.jpg', 'image');

        $venue = new Venue();
        $venue->photo = 'storage/storage/venues/sample image.jpg';

        $this->assertSame('/storage/venues/sample%20image.jpg', $venue->photo_url);
    }

    public function test_external_photo_urls_are_preserved(): void
    {
        $venue = new Venue();
        $venue->photo = 'https://cdn.example.test/venue/photo.jpg';

        $this->assertSame('https://cdn.example.test/venue/photo.jpg', $venue->photo_url);
    }

    public function test_missing_photo_uses_an_existing_local_fallback(): void
    {
        $venue = new Venue();
        $venue->photo = 'venues/photo-that-does-not-exist.jpg';

        $fallback = '/uploads/courts/20260425184205-6T9Ggss6.jpg';

        $this->assertFileExists(public_path('uploads/courts/20260425184205-6T9Ggss6.jpg'));
        $this->assertSame($fallback, $venue->fallback_photo_url);
        $this->assertSame($fallback, $venue->photo_url);
    }

    public function test_empty_photo_uses_fallback_without_database_access(): void
    {
        $venue = new Venue();

        $this->assertSame(
            '/uploads/courts/20260425184205-6T9Ggss6.jpg',
            $venue->photo_url
        );
    }
}
