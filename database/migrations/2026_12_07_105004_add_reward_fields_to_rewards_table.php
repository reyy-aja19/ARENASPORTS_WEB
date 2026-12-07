<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rewards', function (Blueprint $table) {
            if (!Schema::hasColumn('rewards', 'type')) {
                $table->string('type')->default('physical')->after('title'); // physical|discount_voucher|playtime_voucher
            }
            if (!Schema::hasColumn('rewards', 'stock')) {
                $table->unsignedInteger('stock')->nullable()->after('points_required');
            }
            if (!Schema::hasColumn('rewards', 'discount_percent')) {
                $table->unsignedTinyInteger('discount_percent')->nullable()->after('stock');
            }
            if (!Schema::hasColumn('rewards', 'free_hours')) {
                $table->unsignedTinyInteger('free_hours')->nullable()->after('discount_percent');
            }
            if (!Schema::hasColumn('rewards', 'valid_days')) {
                $table->unsignedInteger('valid_days')->nullable()->after('free_hours');
            }
            if (!Schema::hasColumn('rewards', 'terms')) {
                $table->text('terms')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rewards', function (Blueprint $table) {
            foreach (['terms', 'valid_days', 'free_hours', 'discount_percent', 'stock', 'type'] as $col) {
                if (Schema::hasColumn('rewards', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
