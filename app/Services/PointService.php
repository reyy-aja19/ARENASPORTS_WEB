<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Reward;
use App\Models\User;
use App\Models\UserPointBalance;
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
     * - Reward global: saldo global legacy (venue_scope_id=0).
     */
    public function balanceForReward(User $user, Reward $reward): int
    {
        return $this->balanceFor($user, $reward->venue_id ? (int) $reward->venue_id : null);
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
     * Potong poin untuk reward. Harus dipanggil dalam transaksi dengan row lock user/balance.
     */
    public function debitForReward(User $lockedUser, Reward $reward, int $points): UserPointBalance
    {
        $venueId = $reward->venue_id ? (int) $reward->venue_id : null;
        $scopeId = $this->scopeIdForVenue($venueId);

        $balance = UserPointBalance::where('user_id', $lockedUser->id)
            ->where('venue_scope_id', $scopeId)
            ->lockForUpdate()
            ->first();

        $available = (int) ($balance?->balance ?? 0);
        if ($available < $points) {
            $label = $venueId ? 'venue ini' : 'ArenaSports (global)';
            abort(422, 'Poin untuk ' . $label . ' tidak mencukupi.');
        }

        $balance->decrement('balance', $points);
        $balance->increment('spent_total', $points);

        $lockedUser->forceFill(['points' => $this->totalBalance($lockedUser)])->save();

        return $balance;
    }

    public function resolveVenueIdForBooking(?Booking $booking): ?int
    {
        if (!$booking) return null;
        $booking->loadMissing('lapangan.venue');
        return $booking->lapangan?->venue_id ? (int) $booking->lapangan->venue_id : null;
    }
}
