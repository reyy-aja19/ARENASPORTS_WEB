<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Reward;
use App\Models\User;
use App\Models\UserPointBalance;
use App\Notifications\ArenaUserNotification;
use Illuminate\Support\Facades\DB;

class PointService
{
    public const DEFAULT_BOOKING_POINTS = 10;

    public function scopeIdForVenue(?int $venueId): int
    {
        return $venueId ? (int) $venueId : 0;
    }

    public function balanceFor(User $user, ?int $venueId): int
    {
        $scopeId = $this->scopeIdForVenue($venueId);
        return (int) UserPointBalance::where('user_id', $user->id)
            ->where('venue_scope_id', $scopeId)
            ->value('balance');
    }

    public function totalBalance(User $user): int
    {
        return (int) UserPointBalance::where('user_id', $user->id)->sum('balance');
    }

    /**
     * Ambil saldo yang relevan untuk reward.
     * - Reward venue: saldo venue tersebut.
     * - Reward global ArenaSports: total gabungan seluruh saldo poin user (semua venue + global).
     */
    public function balanceForReward(User $user, Reward $reward): int
    {
        if ($reward->venue_id) {
            return $this->balanceFor($user, (int) $reward->venue_id);
        }

        return $this->totalBalance($user);
    }

    public function awardBookingPoints(User $user, ?int $venueId, int $points = self::DEFAULT_BOOKING_POINTS): void
    {
        $this->credit($user, $venueId, $points);
    }

    public function credit(User $user, ?int $venueId, int $points): void
    {
        if ($points <= 0) return;

        $scopeId = $this->scopeIdForVenue($venueId);
        $balance = UserPointBalance::where('user_id', $user->id)
            ->where('venue_scope_id', $scopeId)
            ->lockForUpdate()
            ->first();

        if (!$balance) {
            $balance = UserPointBalance::create([
                'user_id' => $user->id,
                'venue_id' => $venueId ?: null,
                'venue_scope_id' => $scopeId,
                'balance' => 0,
                'earned_total' => 0,
                'spent_total' => 0,
            ]);
            $balance = UserPointBalance::whereKey($balance->id)->lockForUpdate()->firstOrFail();
        }

        $balance->increment('balance', $points);
        $balance->increment('earned_total', $points);

        // Sinkronkan total ke users.points untuk kompatibilitas tampilan lama.
        $user->refresh();
        $user->forceFill(['points' => $this->totalBalance($user)])->save();
    }

    /**
     * Tetapkan total poin user (gabungan seluruh saldo) ke nilai tertentu.
     * Dipakai untuk koreksi/penyesuaian manual admin. Saldo venue yang sudah ada
     * dipertahankan; kekurangan/kelebihan disesuaikan pada bucket global lebih dulu,
     * lalu bucket venue jika total target lebih kecil dari akumulasi saldo venue.
     */
    public function setTotalPoints(User $user, int $targetTotal): void
    {
        $targetTotal = max(0, $targetTotal);

        DB::transaction(function () use ($user, $targetTotal): void {
            $balances = UserPointBalance::where('user_id', $user->id)
                ->lockForUpdate()
                ->orderByRaw('CASE WHEN venue_scope_id = 0 THEN 0 ELSE 1 END')
                ->orderByDesc('balance')
                ->orderBy('id')
                ->get();

            $currentTotal = (int) $balances->sum('balance');

            if ($currentTotal < $targetTotal) {
                $this->credit($user, null, $targetTotal - $currentTotal);
                return;
            }

            if ($currentTotal > $targetTotal) {
                $remaining = $currentTotal - $targetTotal;

                foreach ($balances as $balance) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $deduct = min((int) $balance->balance, $remaining);
                    if ($deduct > 0) {
                        $balance->decrement('balance', $deduct);
                        $remaining -= $deduct;
                    }
                }
            }

            $user->forceFill(['points' => $this->totalBalance($user)])->save();
        });
    }

    /**
     * Potong poin untuk reward. Harus dipanggil dalam transaksi dengan row lock user/balance.
     * - Reward venue: potong dari saldo scope venue tersebut.
     * - Reward global ArenaSports: potong dari total gabungan saldo user (semua scope), aman untuk poin yang tersebar di beberapa venue.
     */
    public function debitForReward(User $lockedUser, Reward $reward, int $points): UserPointBalance
    {
        if ($points <= 0) {
            abort(422, 'Nominal poin tidak valid.');
        }

        $venueId = $reward->venue_id ? (int) $reward->venue_id : null;

        if ($venueId) {
            $scopeId = $this->scopeIdForVenue($venueId);
            $balance = UserPointBalance::where('user_id', $lockedUser->id)
                ->where('venue_scope_id', $scopeId)
                ->lockForUpdate()
                ->first();

            $available = (int) ($balance?->balance ?? 0);
            if ($available < $points) {
                abort(422, 'Poin untuk venue ini tidak mencukupi.');
            }

            $balance->decrement('balance', $points);
            $balance->increment('spent_total', $points);

            $lockedUser->forceFill(['points' => $this->totalBalance($lockedUser)])->save();

            return $balance;
        }

        // Global reward: gunakan total gabungan semua scope milik user.
        $balances = UserPointBalance::where('user_id', $lockedUser->id)
            ->lockForUpdate()
            ->orderByRaw('CASE WHEN venue_scope_id = 0 THEN 0 ELSE 1 END')
            ->orderByDesc('balance')
            ->orderBy('id')
            ->get();

        $available = (int) $balances->sum('balance');
        if ($available < $points) {
            abort(422, 'Poin untuk ArenaSports (global) belum mencukupi.');
        }

        $remaining = $points;
        $primaryBalance = null;

        foreach ($balances as $balance) {
            if ($remaining <= 0) {
                break;
            }

            $rowBalance = (int) $balance->balance;
            if ($rowBalance <= 0) {
                continue;
            }

            $deduct = min($rowBalance, $remaining);
            $balance->decrement('balance', $deduct);
            $balance->increment('spent_total', $deduct);
            $remaining -= $deduct;

            if ($primaryBalance === null) {
                $primaryBalance = $balance;
            }
        }

        if ($remaining > 0 || $primaryBalance === null) {
            // Safety net: should not happen because we checked total above under row locks.
            abort(422, 'Poin untuk ArenaSports (global) belum mencukupi.');
        }

        $lockedUser->forceFill(['points' => $this->totalBalance($lockedUser)])->save();

        return $primaryBalance;
    }

    public function resolveVenueIdForBooking(?Booking $booking): ?int
    {
        if (!$booking) return null;
        $booking->loadMissing('lapangan.venue');
        return $booking->lapangan?->venue_id ? (int) $booking->lapangan->venue_id : null;
    }
}
