<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('rewards')) {
            return;
        }

        $now = now();

        // 1) Reward per venue harus memiliki pemilik yang sama dengan venue.
        $rewards = DB::table('rewards')->orderBy('id')->get();

        foreach ($rewards as $reward) {
            $venueId = $reward->venue_id ? (int) $reward->venue_id : null;
            $ownerId = $reward->owner_admin_id ? (int) $reward->owner_admin_id : null;

            if ($venueId) {
                $venueOwnerId = DB::table('venues')->where('id', $venueId)->value('owner_admin_id');
                if (! $ownerId && $venueOwnerId) {
                    DB::table('rewards')->where('id', $reward->id)->update([
                        'owner_admin_id' => (int) $venueOwnerId,
                        'updated_at' => $now,
                    ]);
                    Log::info('Reward ownership repaired from venue', [
                        'reward_id' => $reward->id,
                        'venue_id' => $venueId,
                        'owner_admin_id' => (int) $venueOwnerId,
                    ]);
                }

                continue;
            }

            // Reward global tidak boleh dimiliki akun venue admin.
            if (! $ownerId) {
                continue;
            }

            $ownedVenueIds = DB::table('venues')
                ->where('owner_admin_id', $ownerId)
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values();

            if ($ownedVenueIds->count() === 1) {
                DB::table('rewards')->where('id', $reward->id)->update([
                    'venue_id' => $ownedVenueIds->first(),
                    'owner_admin_id' => $ownerId,
                    'updated_at' => $now,
                ]);
                Log::info('Global reward moved to its owner venue', [
                    'reward_id' => $reward->id,
                    'venue_id' => $ownedVenueIds->first(),
                    'owner_admin_id' => $ownerId,
                ]);
            } else {
                DB::table('rewards')->where('id', $reward->id)->update([
                    'owner_admin_id' => null,
                    'status' => 'Nonaktif',
                    'updated_at' => $now,
                ]);
                Log::warning('Global reward owned by venue admin without a single venue was deactivated', [
                    'reward_id' => $reward->id,
                    'owner_admin_id' => $ownerId,
                    'owned_venue_count' => $ownedVenueIds->count(),
                ]);
            }
        }

        // 2) Penukaran reward harus menyimpan venue dan pemilik reward terkait.
        if (DB::getSchemaBuilder()->hasTable('redemptions')) {
            DB::table('redemptions')
                ->whereNull('venue_id')
                ->orWhereNull('owner_admin_id')
                ->orderBy('id')
                ->chunkById(200, function ($redemptions): void {
                    foreach ($redemptions as $redemption) {
                        $reward = DB::table('rewards')->where('id', $redemption->reward_id)->first();
                        if (! $reward) {
                            continue;
                        }

                        $venueId = $redemption->venue_id ?: $reward->venue_id;
                        $ownerId = $redemption->owner_admin_id ?: $reward->owner_admin_id;

                        if ($venueId !== $redemption->venue_id || $ownerId !== $redemption->owner_admin_id) {
                            DB::table('redemptions')->where('id', $redemption->id)->update([
                                'venue_id' => $venueId,
                                'owner_admin_id' => $ownerId,
                                'updated_at' => now(),
                            ]);
                        }
                    }
                });
        }

        // 3) Poin lama yang hanya tersimpan di users.points dipindahkan ke bucket global.
        if (DB::getSchemaBuilder()->hasTable('user_point_balances')) {
            $users = DB::table('users')->select('id', 'points')->orderBy('id')->get();

            foreach ($users as $user) {
                $balanceSum = (int) DB::table('user_point_balances')
                    ->where('user_id', $user->id)
                    ->sum('balance');
                $legacyPoints = (int) ($user->points ?? 0);

                if ($legacyPoints > $balanceSum) {
                    $difference = $legacyPoints - $balanceSum;
                    $globalId = DB::table('user_point_balances')
                        ->where('user_id', $user->id)
                        ->where('venue_scope_id', 0)
                        ->value('id');

                    if ($globalId) {
                        DB::table('user_point_balances')->where('id', $globalId)->update([
                            'balance' => DB::raw('balance + ' . $difference),
                            'earned_total' => DB::raw('earned_total + ' . $difference),
                            'updated_at' => $now,
                        ]);
                    } else {
                        DB::table('user_point_balances')->insert([
                            'user_id' => $user->id,
                            'venue_id' => null,
                            'venue_scope_id' => 0,
                            'balance' => $difference,
                            'earned_total' => $difference,
                            'spent_total' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }

                    Log::info('Legacy points migrated to global balance bucket', [
                        'user_id' => $user->id,
                        'points' => $difference,
                    ]);
                }

                $newSum = (int) DB::table('user_point_balances')
                    ->where('user_id', $user->id)
                    ->sum('balance');

                if ((int) ($user->points ?? 0) !== $newSum) {
                    DB::table('users')->where('id', $user->id)->update(['points' => $newSum]);
                }
            }
        }
    }

    public function down(): void
    {
        // Perbaikan data tidak dibalik otomatis agar tidak menghapus poin pengguna.
    }
};
