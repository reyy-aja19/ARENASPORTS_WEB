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
            if (!Schema::hasColumn('open_matches', 'created_by_admin_id')) {
                $table->foreignId('created_by_admin_id')->nullable()->after('lapangan_id')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('open_matches', function (Blueprint $table) {
            if (Schema::hasColumn('open_matches', 'created_by_admin_id')) {
                $table->dropConstrainedForeignId('created_by_admin_id');
            }
        });
    }
};
