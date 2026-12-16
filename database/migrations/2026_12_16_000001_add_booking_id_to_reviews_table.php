<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (!Schema::hasColumn('reviews', 'booking_id')) {
                $table->foreignId('booking_id')
                    ->nullable()
                    ->after('lapangan_id')
                    ->constrained('bookings')
                    ->nullOnDelete();
            }
        });

        Schema::table('reviews', function (Blueprint $table) {
            // Unique per booking when booking_id is present.
            // MySQL allows multiple NULL values in a unique index.
            $table->unique('booking_id', 'reviews_booking_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique('reviews_booking_id_unique');
        });

        Schema::table('reviews', function (Blueprint $table) {
            if (Schema::hasColumn('reviews', 'booking_id')) {
                $table->dropConstrainedForeignId('booking_id');
            }
        });
    }
};
