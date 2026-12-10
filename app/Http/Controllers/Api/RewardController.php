<?php

namespace App\Http\Controllers\Api;

use App\Models\Redemption;
use App\Models\Reward;
use App\Models\User;
use App\Models\UserPointBalance;
use App\Notifications\ArenaUserNotification;
use App\Services\PointService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RewardController extends BaseApiController
{
    public function index(Request $request)
    {
        $user = $this->currentUser($request);
        $pointService = app(PointService::class);

        $pointBalances = UserPointBalance::with('venue')
            ->where('user_id', $user->id)
            ->orderByDesc('balance')
            ->get();

        $rewards = Reward::with(['venue', 'owner'])
            ->where('status', 'Aktif')
            ->orderBy('points_required')
            ->get()
            ->map(function (Reward $reward) use ($pointService, $user) {
                $payload = $this->rewardPayload($reward);
                $payload['available_points'] = $pointService->balanceForReward($user, $reward);
                $payload['can_redeem'] = $payload['available_points'] >= (int) $reward->points_required
                    && (is_null($reward->stock) || (int) $reward->stock > 0);
                return $payload;
            })
            ->values();

        $redemptions = Redemption::with(['reward.venue', 'reward.owner', 'venue'])
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(function (Redemption $redemption) {
                if ($redemption->isExpired() && $redemption->status !== 'Kedaluwarsa') {
                    $redemption->update(['status' => 'Kedaluwarsa']);
                    $redemption->refresh();
                }
                return $this->redemptionPayload($redemption);
            })
            ->values();

        $totalPoints = (int) $pointBalances->sum('balance');
        $totalSpentPoints = (int) $redemptions->sum('points_spent');
        $totalRedeemed = $redemptions->count();

        return $this->ok([
            'points' => $totalPoints,
            'total_points' => $totalPoints,
            'total_spent_points' => $totalSpentPoints,
            'total_redeemed' => $totalRedeemed,
            'point_balances' => $pointBalances->map(fn (UserPointBalance $balance) => [
                'venue_id' => $balance->venue_id ? (int) $balance->venue_id : null,
                'venue_scope_id' => (int) $balance->venue_scope_id,
                'venue_name' => $balance->venue?->name ?? 'ArenaSports (Global)',
                'balance' => (int) $balance->balance,
                'earned_total' => (int) $balance->earned_total,
                'spent_total' => (int) $balance->spent_total,
            ])->values(),
            'rewards' => $rewards,
            'redemptions' => $redemptions,
        ]);
    }

    public function redeem(Request $request, Reward $reward)
    {
        $user = $this->currentUser($request);

        $redemption = DB::transaction(function () use ($user, $reward) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedReward = Reward::with(['venue', 'owner'])->whereKey($reward->id)->lockForUpdate()->firstOrFail();

            if ($lockedReward->status !== 'Aktif') {
                abort(422, 'Reward sedang tidak tersedia.');
            }

            if (!is_null($lockedReward->stock) && (int) $lockedReward->stock <= 0) {
                abort(422, 'Stok reward ini sudah habis.');
            }

            $pointsRequired = (int) $lockedReward->points_required;
            $pointService = app(PointService::class);
            $available = $pointService->balanceForReward($lockedUser, $lockedReward);
            if ($available < $pointsRequired) {
                $scope = $lockedReward->venue_id ? 'venue ini' : 'ArenaSports (global)';
                abort(422, 'Poin untuk '.$scope.' belum mencukupi.');
            }

            $duplicate = Redemption::where('user_id', $lockedUser->id)
                ->where('reward_id', $lockedReward->id)
                ->where('created_at', '>=', now()->subSeconds(15))
                ->lockForUpdate()
                ->exists();
            if ($duplicate) {
                abort(422, 'Permintaan penukaran sedang diproses. Silakan cek riwayat penukaran Anda.');
            }

            $pointService->debitForReward($lockedUser, $lockedReward, $pointsRequired);

            if (!is_null($lockedReward->stock)) {
                $lockedReward->decrement('stock');
            }

            $expiresAt = $lockedReward->valid_days ? now()->addDays((int) $lockedReward->valid_days) : null;
            $code = 'AR-'.now()->format('ymd').'-'.strtoupper(Str::random(8));
            $initialStatus = $lockedReward->is_voucher ? 'Aktif' : 'Menunggu Pengambilan';

            $redemption = Redemption::create([
                'user_id' => $lockedUser->id,
                'reward_id' => $lockedReward->id,
                'points_spent' => $pointsRequired,
                'owner_admin_id' => $lockedReward->owner_admin_id,
                'venue_id' => $lockedReward->venue_id,
                'redeemed_at' => now(),
                'expires_at' => $expiresAt,
                'qr_code' => $code,
                'status' => $initialStatus,
            ]);

            $venueLabel = $lockedReward->venue?->name ?: 'ArenaSports';
            $lockedUser->notify(new ArenaUserNotification(
                'Penukaran Reward Berhasil',
                'Reward '.$lockedReward->title.' berhasil ditukar. Kode: '.$code.'. Berlaku di: '.$venueLabel.'.',
                route('user.rewards', [], false),
                'reward',
                false,
                ['reference_id' => (string) $redemption->id, 'redemption_id' => (string) $redemption->id, 'reward_id' => (string) $lockedReward->id, 'action' => 'reward_redeemed']
            ));

            return $redemption->load(['reward.venue', 'reward.owner', 'venue']);
        });

        $freshUser = User::find($user->id);
        $pointService = app(PointService::class);

        return $this->ok([
            'points' => $pointService->totalBalance($freshUser),
            'total_points' => $pointService->totalBalance($freshUser),
            'redemption' => $this->redemptionPayload($redemption),
        ], 'Reward berhasil ditukar. Simpan kode/QR penukaran Anda.');
    }

    private function rewardPayload(Reward $reward): array
    {
        return [
            'id' => (int) $reward->id,
            'title' => $reward->title,
            'type' => $reward->type,
            'type_label' => $reward->type_label,
            'benefit_label' => $reward->benefit_label,
            'points_required' => (int) $reward->points_required,
            'stock' => $reward->stock !== null ? (int) $reward->stock : null,
            'discount_percent' => $reward->discount_percent !== null ? (int) $reward->discount_percent : null,
            'free_hours' => $reward->free_hours !== null ? (int) $reward->free_hours : null,
            'valid_days' => $reward->valid_days !== null ? (int) $reward->valid_days : null,
            'badge' => $reward->badge,
            'description' => $reward->description,
            'terms' => $reward->terms,
            'image_url' => $this->absoluteImage($reward->image),
            'status' => $reward->status,
            'venue_id' => $reward->venue_id ? (int) $reward->venue_id : null,
            'venue_name' => $reward->venue?->name,
            'provider' => $reward->provider_label,
            'provider_type' => $reward->provider_type,
            'scope' => $reward->scope_label,
            'scope_label' => $reward->scope_label,
            'category' => $reward->category_label,
            'category_label' => $reward->category_label,
            'availability' => $reward->availability_label,
            'availability_label' => $reward->availability_label,
            'is_available' => $reward->isAvailable(),
            'owner_admin_id' => $reward->owner_admin_id ? (int) $reward->owner_admin_id : null,
        ];
    }

    private function redemptionPayload(Redemption $redemption): array
    {
        $reward = $redemption->reward;
        return [
            'id' => (int) $redemption->id,
            'reward_id' => $redemption->reward_id ? (int) $redemption->reward_id : null,
            'reward_title' => $reward?->title,
            'reward_badge' => $reward?->badge,
            'reward_type' => $reward?->type,
            'reward_type_label' => $reward?->type_label,
            'benefit_label' => $reward?->benefit_label,
            'discount_percent' => $reward?->discount_percent !== null ? (int) $reward->discount_percent : null,
            'free_hours' => $reward?->free_hours !== null ? (int) $reward->free_hours : null,
            'points_spent' => $redemption->points_spent !== null ? (int) $redemption->points_spent : null,
            'qr_code' => $redemption->qr_code,
            'status' => $redemption->status,
            'redeemed_at' => $redemption->redeemed_at?->toIso8601String(),
            'expires_at' => $redemption->expires_at?->toIso8601String(),
            'used_at' => $redemption->used_at?->toIso8601String(),
            'verified_at' => $redemption->verified_at?->toIso8601String(),
            'discount_amount' => $redemption->discount_amount !== null ? (float) $redemption->discount_amount : null,
            'venue' => $redemption->venue?->name ?? $reward?->venue?->name,
            'venue_id' => $redemption->venue_id ? (int) $redemption->venue_id : ($reward?->venue_id ? (int) $reward->venue_id : null),
            'provider' => $reward?->provider_label,
            'is_used' => $redemption->used_at !== null,
            'is_expired' => $redemption->isExpired() || $redemption->status === 'Kedaluwarsa',
            'can_use' => $redemption->canBeUsed(),
            'reward' => $reward ? $this->rewardPayload($reward) : null,
        ];
    }
}
