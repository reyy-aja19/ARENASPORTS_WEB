<?php

namespace App\Http\Controllers\Api;

use App\Models\Promo;
use App\Services\PromoService;
use Illuminate\Http\Request;

class PromoController extends BaseApiController
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'type' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $service = app(PromoService::class);

        if (!empty($data['venue_id'])) {
            $promos = $service->promosForVenue((int) $data['venue_id']);
        } else {
            $promos = $service->publicActiveQuery()->get();
        }

        if (!empty($data['type'])) {
            $promos = $promos->where('type', $data['type'])->values();
        }

        if (!empty($data['q'])) {
            $term = mb_strtolower(trim($data['q']));
            $promos = $promos->filter(fn (Promo $promo) => str_contains(mb_strtolower($promo->name), $term)
                || str_contains(mb_strtolower((string) $promo->description), $term))->values();
        }

        $perPage = (int) ($data['per_page'] ?? 20);
        $page = max(1, (int) $request->query('page', 1));
        $total = $promos->count();
        $items = $promos->forPage($page, $perPage)->values();

        foreach ($items as $promo) {
            $service->recordStat($promo, 'impressions');
        }

        return $this->ok([
            'promos' => $items->map(fn (Promo $promo) => $this->promoPayload($promo))->values()->all(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    public function show(Request $request, Promo $promo)
    {
        abort_unless($promo->isActiveNow(), 404, 'Promo tidak ditemukan atau sudah berakhir.');

        $promo->load(['venue', 'venues', 'lapangans']);
        app(PromoService::class)->recordStat($promo, 'detail_views');

        return $this->ok([
            'promo' => $this->promoPayload($promo),
        ]);
    }
}
