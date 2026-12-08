<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('open_matches', function (Blueprint $table) {
            if (!Schema::hasColumn('open_matches', 'cover_image')) {
                $table->string('cover_image')->nullable()->after('deskripsi');
            }
        });

        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'cover_image')) {
                $table->string('cover_image')->nullable()->after('deskripsi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('open_matches', function (Blueprint $table) {
            if (Schema::hasColumn('open_matches', 'cover_image')) {
                $table->dropColumn('cover_image');
            }
        });

        Schema::table('events', function (Blueprint $table) {
            if (Schema::hasColumn('events', 'cover_image')) {
                $table->dropColumn('cover_image');
            }
        });
    }
};
