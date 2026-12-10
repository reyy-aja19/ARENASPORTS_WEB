<?php

namespace App\Services;

use App\Models\Promo;
use App\Models\User;
use App\Notifications\ArenaUserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PromoNotificationService
{
    /**
     * Kirim notifikasi promo baru ke pengguna yang pernah booking di venue terkait.
     * Anti-duplikat per promo+user dan menghormati preferensi notify_promos.
     */
    public function notifyPublished(Promo $promo): int
    {
        if (!$promo->isActiveNow()) {
            return 0;
        }

        $venueIds = $this->venueIds($promo);

        if ($venueIds === []) {
            return 0;
        }

        $sent = 0;

        $query = User::query()
            ->where('role', 'user')
            ->where('status', 'Aktif')
            ->where('notify_promos', true)
            ->whereHas('bookings.lapangan', function ($query) use ($venueIds) {
                $query->whereIn('venue_id', $venueIds);
            })
            ->select('id');

        $query->chunkById(100, function ($users) use ($promo, &$sent) {
            foreach ($users as $user) {
                $inserted = DB::table('promo_notification_logs')->insertOrIgnore([
                    'promo_id' => $promo->id,
                    'user_id' => $user->id,
                    'sent_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if (!$inserted) {
                    continue;
                }

                $target = User::find($user->id);
                if (!$target) {
                    continue;
                }

                try {
                    $target->notify(new ArenaUserNotification(
                        'Promo Baru: ' . $promo->name,
                        'Ada promo baru di ' . $promo->venue_label . '. ' . $promo->value_label . '.',
                        route('promo.show', $promo->id, false),
                        'promo',
                        false,
                        [
                            'reference_id' => (string) $promo->id,
                            'promo_id' => (string) $promo->id,
                            'action' => 'promo_published',
                        ]
                    ));
                    $sent++;
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim notifikasi promo: ' . $e->getMessage());
                }
            }
        });

        return $sent;
    }

    /**
     * @return array<int, int>
     */
    private function venueIds(Promo $promo): array
    {
        if ($promo->venue_id) {
            return [(int) $promo->venue_id];
        }

        return $promo->venues()->pluck('venues.id')->map(fn ($id) => (int) $id)->all();
    }
}
