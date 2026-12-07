<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('redemptions', function (Blueprint $table) {
            if (!Schema::hasColumn('redemptions', 'points_spent')) {
                $table->unsignedInteger('points_spent')->nullable()->after('reward_id');
            }
            if (!Schema::hasColumn('redemptions', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('redeemed_at');
            }
            if (!Schema::hasColumn('redemptions', 'used_at')) {
                $table->timestamp('used_at')->nullable()->after('expires_at');
            }
            if (!Schema::hasColumn('redemptions', 'used_on_booking_id')) {
                $table->foreignId('used_on_booking_id')->nullable()->after('used_at')->constrained('bookings')->nullOnDelete();
            }
            if (!Schema::hasColumn('redemptions', 'used_on_booking_extension_id')) {
                $table->unsignedBigInteger('used_on_booking_extension_id')->nullable()->after('used_on_booking_id');
            }
            if (!Schema::hasColumn('redemptions', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->nullable()->after('used_on_booking_extension_id');
            }
        });

        // Normalisasi status lama agar sesuai alur baru.
        if (Schema::hasTable('redemptions') && Schema::hasColumn('redemptions', 'status')) {
            DB::table('redemptions')->where('status', 'Berhasil')->update(['status' => 'Menunggu Verifikasi']);
            DB::table('redemptions')->where('status', 'Diverifikasi')->update(['status' => 'Terverifikasi']);
        }

        Schema::table('redemptions', function (Blueprint $table) {
            // index unik qr_code bila belum ada (nama dicek manual via try/catch tidak praktis; gunakan raw)
        });

        try {
            Schema::table('redemptions', function (Blueprint $table) {
                $table->unique('qr_code', 'redemptions_qr_code_unique');
            });
        } catch (\Throwable $e) {
            // Abaikan jika index sudah ada / data lama tidak kompatibel.
        }
    }

    public function down(): void
    {
        try {
            Schema::table('redemptions', function (Blueprint $table) {
                $table->dropUnique('redemptions_qr_code_unique');
            });
        } catch (\Throwable $e) {}

        Schema::table('redemptions', function (Blueprint $table) {
            if (Schema::hasColumn('redemptions', 'used_on_booking_id')) {
                $table->dropConstrainedForeignId('used_on_booking_id');
            }
            foreach (['discount_amount', 'used_on_booking_extension_id', 'used_at', 'expires_at', 'points_spent'] as $col) {
                if (Schema::hasColumn('redemptions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
