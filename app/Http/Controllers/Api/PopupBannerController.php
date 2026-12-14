<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PopupBannerController extends BaseApiController
{
    public function index(Request $request)
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        $promos = Promo::query()
            ->where('is_popup', true)
            ->where('status', 'active')
            ->where(function ($query) use ($today) {
                $query->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->where(function ($query) {
                $query->whereNull('quota')->orWhereColumn('used_count', '<', 'quota');
            })
            ->get()
            ->map(function (Promo $promo) {
                return [
                    'id' => (int) $promo->id,
                    'type' => 'promo',
                    'title' => $promo->name,
                    'description' => $promo->description,
                    'image_url' => $this->absoluteImageUrl($promo->banner_url),
                    'target_id' => (int) $promo->id,
                    'created_at' => $promo->created_at?->toIso8601String(),
                ];
            });

        $events = Event::query()
            ->where('is_popup', true)
            ->where('status', Event::STATUS_PUBLIKASI)
            ->whereDate('tanggal', '>=', $today)
            ->get()
            ->map(function (Event $event) {
                return [
                    'id' => (int) $event->id,
                    'type' => 'event',
                    'title' => $event->title,
                    'description' => $event->deskripsi,
                    'image_url' => $this->absoluteImageUrl($event->cover_image_url),
                    'target_id' => (int) $event->id,
                    'created_at' => $event->created_at?->toIso8601String(),
                ];
            });

        $data = $promos
            ->concat($events)
            ->sortByDesc(function (array $item) {
                return $item['created_at'] ?? '';
            })
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    private function absoluteImageUrl(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        return url($path);
    }
}
