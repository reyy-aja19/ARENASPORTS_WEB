<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payments') && !Schema::hasColumn('payments', 'expired_at')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->timestamp('expired_at')->nullable()->after('status')->index();
            });
        }

        if (Schema::hasTable('booking_extensions') && !Schema::hasColumn('booking_extensions', 'expired_at')) {
            Schema::table('booking_extensions', function (Blueprint $table) {
                $table->timestamp('expired_at')->nullable()->after('status')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'expired_at')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('expired_at');
            });
        }

        if (Schema::hasTable('booking_extensions') && Schema::hasColumn('booking_extensions', 'expired_at')) {
            Schema::table('booking_extensions', function (Blueprint $table) {
                $table->dropColumn('expired_at');
            });
        }
    }
};