<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pattern = '%maps.app.goo.gl/example%';

        DB::table('venues')
            ->where('google_maps_url', 'like', $pattern)
            ->update(['google_maps_url' => null]);

        DB::table('venue_applications')
            ->where('google_maps_url', 'like', $pattern)
            ->update(['google_maps_url' => null]);
    }

    public function down(): void
    {
        // Data cleanup migration: cannot restore previous placeholder URLs.
    }
};
