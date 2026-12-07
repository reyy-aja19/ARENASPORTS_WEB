<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_point_balances')) {
            Schema::create('user_point_balances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('venue_id')->nullable()->constrained('venues')->nullOnDelete();
                $table->unsignedBigInteger('venue_scope_id')->default(0); // 0 = global/legacy
                $table->unsignedInteger('balance')->default(0);
                $table->unsignedInteger('earned_total')->default(0);
                $table->unsignedInteger('spent_total')->default(0);
                $table->timestamps();

                $table->unique(['user_id', 'venue_scope_id'], 'user_point_balances_user_scope_unique');
                $table->index(['venue_id', 'user_id']);
            });
        }

        // Backfill saldo global lama (users.points) ke bucket global legacy.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'points')) {
            $now = now();
            $users = DB::table('users')->select('id', 'points')->get();
            foreach ($users as $user) {
                $points = max(0, (int) ($user->points ?? 0));
                $exists = DB::table('user_point_balances')
                    ->where('user_id', $user->id)
                    ->where('venue_scope_id', 0)
                    ->exists();
                if (!$exists) {
                    DB::table('user_point_balances')->insert([
                        'user_id' => $user->id,
                        'venue_id' => null,
                        'venue_scope_id' => 0,
                        'balance' => $points,
                        'earned_total' => $points,
                        'spent_total' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_point_balances');
    }
};
