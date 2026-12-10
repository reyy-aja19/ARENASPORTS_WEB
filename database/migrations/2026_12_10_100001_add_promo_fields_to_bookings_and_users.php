<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('bookings', 'promo_id')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->foreignId('promo_id')->nullable()->after('lapangan_id')->constrained('promos')->nullOnDelete();
                $table->unsignedInteger('original_price')->default(0)->after('total_price');
                $table->unsignedInteger('discount_amount')->default(0)->after('original_price');
                $table->unsignedTinyInteger('bonus_hours')->default(0)->after('hours');
                $table->json('promo_snapshot')->nullable()->after('promo_id');
            });
        }

        // Booking lama tidak punya promo: harga normal = harga final.
        DB::table('bookings')
            ->where('original_price', 0)
            ->update(['original_price' => DB::raw('total_price')]);

        if (!Schema::hasColumn('users', 'notify_promos')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('notify_promos')->default(true)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'notify_promos')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('notify_promos');
            });
        }

        if (Schema::hasColumn('bookings', 'promo_id')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropConstrainedForeignId('promo_id');
                $table->dropColumn(['original_price', 'discount_amount', 'bonus_hours', 'promo_snapshot']);
            });
        }
    }
};
