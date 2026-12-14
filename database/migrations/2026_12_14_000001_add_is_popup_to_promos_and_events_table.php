<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promos') && !Schema::hasColumn('promos', 'is_popup')) {
            Schema::table('promos', function (Blueprint $table) {
                $table->boolean('is_popup')->default(false)->after('status');
                $table->index(['is_popup', 'status']);
            });
        }

        if (Schema::hasTable('events') && !Schema::hasColumn('events', 'is_popup')) {
            Schema::table('events', function (Blueprint $table) {
                $table->boolean('is_popup')->default(false)->after('status');
                $table->index(['is_popup', 'status']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('promos') && Schema::hasColumn('promos', 'is_popup')) {
            Schema::table('promos', function (Blueprint $table) {
                $table->dropIndex(['is_popup', 'status']);
                $table->dropColumn('is_popup');
            });
        }

        if (Schema::hasTable('events') && Schema::hasColumn('events', 'is_popup')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropIndex(['is_popup', 'status']);
                $table->dropColumn('is_popup');
            });
        }
    }
};
