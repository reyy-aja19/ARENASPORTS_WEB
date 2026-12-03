<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('open_matches', function (Blueprint $table) {
            if (!Schema::hasColumn('open_matches', 'venue_id')) {
                $table->foreignId('venue_id')->nullable()->after('booking_id')->constrained('venues')->nullOnDelete();
            }
            if (!Schema::hasColumn('open_matches', 'lapangan_id')) {
                $table->foreignId('lapangan_id')->nullable()->after('venue_id')->constrained('lapangan')->nullOnDelete();
            }
        });

        // Backfill dari booking yang sudah ada
        $matches = \DB::table('open_matches')->whereNotNull('booking_id')->get(['id', 'booking_id']);
        foreach ($matches as $match) {
            $booking = \DB::table('bookings')->where('id', $match->booking_id)->first(['lapangan_id']);
            if (!$booking || !$booking->lapangan_id) continue;
            $lapangan = \DB::table('lapangan')->where('id', $booking->lapangan_id)->first(['id', 'venue_id']);
            if (!$lapangan) continue;
            \DB::table('open_matches')->where('id', $match->id)->update([
                'lapangan_id' => $lapangan->id,
                'venue_id' => $lapangan->venue_id,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('open_matches', function (Blueprint $table) {
            if (Schema::hasColumn('open_matches', 'lapangan_id')) {
                $table->dropConstrainedForeignId('lapangan_id');
            }
            if (Schema::hasColumn('open_matches', 'venue_id')) {
                $table->dropConstrainedForeignId('venue_id');
            }
        });
    }
};
