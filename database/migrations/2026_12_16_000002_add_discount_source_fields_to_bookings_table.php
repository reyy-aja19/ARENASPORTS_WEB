<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'discount_source')) {
                $table->string('discount_source', 40)->nullable()->after('discount_amount');
            }
            if (!Schema::hasColumn('bookings', 'venue_discount_amount')) {
                $table->unsignedInteger('venue_discount_amount')->default(0)->after('discount_source');
            }
            if (!Schema::hasColumn('bookings', 'platform_discount_amount')) {
                $table->unsignedInteger('platform_discount_amount')->default(0)->after('venue_discount_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'platform_discount_amount')) {
                $table->dropColumn('platform_discount_amount');
            }
            if (Schema::hasColumn('bookings', 'venue_discount_amount')) {
                $table->dropColumn('venue_discount_amount');
            }
            if (Schema::hasColumn('bookings', 'discount_source')) {
                $table->dropColumn('discount_source');
            }
        });
    }
};
