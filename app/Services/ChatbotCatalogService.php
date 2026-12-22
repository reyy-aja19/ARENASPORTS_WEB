<?php

namespace App\Services;

use App\Models\Lapangan;
use App\Models\Promo;
use App\Models\Venue;
use Illuminate\Support\Collection;

class ChatbotCatalogService
{
    public function __construct(
        private PromoService $promos,
        private CourtPricingService $pricing,
        private CourtAvailabilityService $availability,
    ) {
    }

    /**
     * Jawab pertanyaan katalog (promo, harga, buka/tutup, jarak, rating, ketersediaan)
     * secara deterministik dari data database. Mengembalikan null jika pesan bukan
     * pertanyaan katalog sehingga bisa diteruskan ke LLM.
     *
     * @return array{reply:string,cards:array<int,array<string,mixed>>}|null
     */
    public function answer(string $message, ?float $lat = null, ?float $lng = null): ?array
    {
        $intent = $this->detectIntent($message);
        if (! $intent['is_catalog']) {
            return null;
        }

        if ($intent['promo']) {
            return $this->answerPromo($intent);
        }

        $wantsVenue = $intent['venue'] && ! $intent['court'] && ! $intent['sport'];
        if ($intent['mentions_venue_name'] || $intent['mentions_city']) {
            $wantsVenue = $intent['venue'] || ! $intent['court'];
        }

        if (! $intent['court'] && ! $intent['venue'] && ! $intent['sport']) {
            // Pertanyaan umum seperti "buka sekarang" / "terdekat" menampilkan venue.
            $wantsVenue = true;
        }

        if (($intent['nearest'] || $intent['farthest']) && ($lat === null || $lng === null)) {
            $kind = $wantsVenue ? 'venue' : 'lapangan';
            return [
                'reply' => "Saya belum tahu lokasimu, jadi belum bisa mengurutkan {$kind} terdekat/terjauh. "
                    . "Aktifkan izin lokasi di browser/aplikasi, atau sebutkan kota atau area kamu (contoh: \"venue terdekat di Bandung\").",
                'cards' => [],
            ];
        }

        return $wantsVenue
            ? $this->answerVenues($intent, $lat, $lng)
            : $this->answerCourts($intent, $lat, $lng);
    }

    private function detectIntent(string $message): array
    {
        $msg = mb_strtolower(trim($message));
        $has = static function (array $needles) use ($msg): bool {
            foreach ($needles as $needle) {
                if ($needle !== '' && str_contains($msg, $needle)) {
                    return true;
                }
            }
            return false;
        };

        $promo = $has(['promo', 'diskon', 'voucher', 'kupon', 'potongan', 'cashback', 'gratis jam']);
        $cheap = $has(['termurah', 'paling murah', 'murah', 'hemat', 'budget', 'miring', 'terjangkau', 'ekonomis']);
        $expensive = $has(['termahal', 'paling mahal', 'mahal', 'premium', 'mewah']);
        $nearest = $has(['terdekat', 'dekat sini', 'dekat sini', 'sekitar sini', 'terdekat dari', 'nearby']) || preg_match('/\bdekat\b/u', $msg);
        $farthest = $has(['terjauh', 'paling jauh', 'jauh dari', 'terjauh']);
        $closed = $has(['tutup', 'closed']);
        $open = ! $closed && ($has(['buka', 'open now', 'open', '24 jam', 'jam operasional', 'jam buka']));
        $rating = $has(['rating', 'terbaik', 'terpopuler', 'populer', 'favorit', 'terfavorit', 'paling bagus']);
        $available = $has(['tersedia', 'kosong', 'bisa booking', 'available']);
        $priceWord = $has(['harga', 'tarif', 'biaya', 'price', 'per jam']);
        $court = $has(['lapangan', 'court', 'futsal', 'badminton', 'basket', 'mini soccer', 'minisoccer', 'voli', 'tenis', 'padel', 'olahraga', 'main']);
        $venue = $has(['venue', 'tempat', 'lokasi', 'gedung', 'gor']);
        $recommendWord = $has(['rekomend', 'cari', 'daftar', 'list', 'apa aja', 'apa saja', 'mana', 'saran', 'tampilkan', 'lihat', 'info']);
        $range = $this->parsePriceCap($msg);
        $locationPhrase = (bool) preg_match('/\b(?:di|daerah|kota|kabupaten|kecamatan|area)\s+\p{L}/u', $msg);

        $sport = null;
        foreach (['Futsal' => ['futsal'], 'Badminton' => ['badminton', 'bulutangkis'], 'Basket' => ['basket'], 'Mini Soccer' => ['mini soccer', 'minisoccer'], 'Voli' => ['voli'], 'Tenis' => ['tenis'], 'Padel' => ['padel']] as $label => $words) {
            if ($has($words)) {
                $sport = $label;
                break;
            }
        }

        $isCatalog = $promo || $cheap || $expensive || $nearest || $farthest || $closed || $open
            || $rating || $available || $priceWord || $range !== null
            || (($court || $venue) && ($recommendWord || $sport !== null || $locationPhrase));

        return [
            'is_catalog' => $isCatalog,
            'promo' => $promo,
            'cheap' => $cheap,
            'expensive' => $expensive,
            'nearest' => (bool) $nearest,
            'farthest' => $farthest,
            'open' => $open,
            'closed' => $closed,
            'rating' => $rating,
            'available' => $available,
            'price_word' => $priceWord,
            'court' => $court,
            'venue' => $venue,
            'sport' => $sport,
            'price_cap' => $range,
            'message' => $msg,
            'mentions_venue_name' => false,
            'mentions_city' => false,
            'venue_filter' => null,
            'city_filter' => null,
        ];
    }

    private function parsePriceCap(string $msg): ?int
    {
        if (! preg_match('/(?:di ?bawah|kurang dari|dibawah|<|maks(?:imal)?|sampai|hingga|budget|rp)\s*(?:rp\.?\s*)?([\d.,]+)\s*(rb|ribu|k|juta|jt)?/i', $msg, $m)) {
            return null;
        }
        if (! in_array($m[2] ?? '', ['rb', 'ribu', 'k', 'juta', 'jt'], true) && ! str_contains($msg, 'bawah') && ! str_contains($msg, 'maks') && ! str_contains($msg, 'budget')) {
            return null;
        }

        $number = (float) str_replace(['.', ','], '', $m[1]);
        $unit = strtolower($m[2] ?? '');
        if (in_array($unit, ['rb', 'ribu', 'k'], true)) {
            $number *= 1000;
        } elseif (in_array($unit, ['juta', 'jt'], true)) {
            $number *= 1000000;
        }

        return $number > 0 ? (int) $number : null;
    }

    private function answerPromo(array $intent): array
    {
        $all = $this->promos->publicActiveQuery()->get()->unique('id')->values();

        $this->applyVenueNameFilter($intent, collect(), 'id');

        if ($intent['venue_filter']) {
            $all = $all->filter(function (Promo $promo) use ($intent) {
                if ((int) $promo->venue_id === $intent['venue_filter']) {
                    return true;
                }
                return $promo->venue_id === null
                    && $promo->venues->contains(fn ($v) => (int) $v->id === $intent['venue_filter']);
            })->values();
        } elseif ($intent['city_filter']) {
            $cityVenueIds = Venue::where('status', 'Aktif')
                ->where('city', $intent['city_filter'])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $all = $all->filter(function (Promo $promo) use ($cityVenueIds) {
                if ($promo->venue_id !== null) {
                    return in_array((int) $promo->venue_id, $cityVenueIds, true);
                }
                return $promo->venues->contains(fn ($v) => in_array((int) $v->id, $cityVenueIds, true));
            })->values();
        }

        $venueLabel = $intent['venue_filter_name'] ?? $intent['city_filter'] ?? null;

        if ($all->isEmpty()) {
            return [
                'reply' => $venueLabel
                    ? "Saat ini belum ada promo aktif untuk venue {$venueLabel}."
                    : 'Saat ini belum ada promo yang aktif.',
                'cards' => [],
            ];
        }

        $shown = $all->take(6);
        $lines = [];
        $lines[] = $venueLabel
            ? "Promo aktif untuk {$venueLabel} (total {$all->count()}):"
            : 'Promo aktif saat ini (total ' . $all->count() . '):';
        foreach ($shown as $promo) {
            $bits = [];
            $bits[] = trim($promo->name . ' - ' . $promo->value_label);
            $bits[] = 'venue: ' . $promo->venue_label;
            $bits[] = 'periode: ' . $promo->period_label;
            if ($promo->days_label) {
                $bits[] = 'hari: ' . $promo->days_label;
            }
            if ($promo->time_label) {
                $bits[] = 'jam: ' . $promo->time_label;
            }
            if ($promo->quota !== null) {
                $bits[] = 'sisa kuota: ' . max(0, (int) $promo->quota - (int) $promo->used_count);
            }
            $lines[] = '- ' . implode(' | ', $bits);
        }
        if ($all->count() > $shown->count()) {
            $lines[] = 'Menampilkan ' . $shown->count() . ' dari ' . $all->count() . ' promo.';
        }
        $lines[] = 'Promo otomatis diterapkan saat booking jika syaratnya terpenuhi.';

        return [
            'reply' => implode("\n", $lines),
            'cards' => $shown->take(4)->map(fn (Promo $promo) => $this->promoCard($promo))->values()->all(),
        ];
    }

    private function answerCourts(array $intent, ?float $lat, ?float $lng): array
    {
        $courts = $this->courts($lat, $lng);
        $this->applyVenueNameFilter($intent, $courts, 'venue_id');

        if ($intent['sport']) {
            $courts = $courts->filter(fn ($c) => strcasecmp((string) $c->jenis, (string) $intent['sport']) === 0);
        }
        if ($intent['city_filter']) {
            $city = mb_strtolower((string) $intent['city_filter']);
            $courts = $courts->filter(fn ($c) => str_contains(mb_strtolower((string) $c->city), $city));
        }
        if ($intent['venue_filter']) {
            $courts = $courts->filter(fn ($c) => (int) $c->venue_id === (int) $intent['venue_filter']);
        }

        if ($intent['open']) {
            $courts = $courts->filter(fn ($c) => (bool) $c->is_open_now);
        } elseif ($intent['closed']) {
            $courts = $courts->filter(fn ($c) => ! $c->is_open_now);
        }

        if ($intent['available']) {
            $today = $this->availability->todayWib();
            $courts = $courts->filter(function ($court) use ($today) {
                try {
                    $status = $this->availability->statusForDate($court->model, $today);
                    $court->available_slots = (int) ($status['available_slots'] ?? 0);
                    return (bool) ($status['is_available'] ?? false);
                } catch (\Throwable) {
                    return true;
                }
            });
        }

        if ($intent['price_cap'] !== null) {
            $cap = (int) $intent['price_cap'];
            $courts = $courts->filter(fn ($c) => $c->price_min <= $cap);
        }

        $courts = $this->sortItems($courts, $intent);

        if ($courts->isEmpty()) {
            return [
                'reply' => $this->emptyCourtReply($intent),
                'cards' => [],
            ];
        }

        $shown = $courts->take(8)->values();
        $lines = [$this->courtIntro($intent, $shown->count(), $courts->count())];
        foreach ($shown as $court) {
            $bits = [];
            $bits[] = trim($court->nama . ' (' . $court->jenis . ')');
            $bits[] = $this->priceLabel($court->price_min, $court->price_max) . '/jam';
            $bits[] = 'venue: ' . ($court->venue_name ?: '-');
            if ($court->city) {
                $bits[] = 'kota: ' . $court->city;
            }
            if ($court->distance_km !== null) {
                $bits[] = 'jarak: ' . number_format($court->distance_km, 1, ',', '.') . ' km';
            }
            $bits[] = 'status: ' . ($court->is_open_now ? 'Buka sekarang' : 'Tutup sekarang') . ' (' . ($court->open_hours ?: 'jam tidak diketahui') . ')';
            $lines[] = '- ' . implode(' | ', $bits);
        }
        if ($courts->count() > $shown->count()) {
            $lines[] = 'Menampilkan ' . $shown->count() . ' dari ' . $courts->count() . ' lapangan.';
        }
        $lines[] = 'Ketik nama lapangan/venue untuk detail, atau "promo" untuk melihat promo aktif.';

        return [
            'reply' => implode("\n", $lines),
            'cards' => $courts->take(4)->map(fn ($court) => $this->courtCard($court))->values()->all(),
        ];
    }

    private function answerVenues(array $intent, ?float $lat, ?float $lng): array
    {
        $venues = $this->venues($lat, $lng);
        $this->applyVenueNameFilter($intent, $venues, 'id');

        if ($intent['court'] || $intent['sport']) {
            $venues = $venues->filter(fn ($v) => $v->court_count > 0);
        }
        if ($intent['sport']) {
            $venues = $venues->filter(fn ($v) => in_array(strtolower((string) $intent['sport']), array_map('strtolower', $v->sports), true));
        }
        if ($intent['city_filter']) {
            $city = mb_strtolower((string) $intent['city_filter']);
            $venues = $venues->filter(fn ($v) => str_contains(mb_strtolower((string) $v->city), $city));
        }
        if ($intent['venue_filter']) {
            $venues = $venues->filter(fn ($v) => (int) $v->id === (int) $intent['venue_filter']);
        }

        if ($intent['open']) {
            $venues = $venues->filter(fn ($v) => (bool) $v->is_open_now);
        } elseif ($intent['closed']) {
            $venues = $venues->filter(fn ($v) => ! $v->is_open_now);
        }

        if ($intent['cheap'] || $intent['expensive'] || $intent['price_word'] || $intent['price_cap'] !== null) {
            $venues = $venues->filter(fn ($v) => $v->min_price !== null);
        }
        if ($intent['price_cap'] !== null) {
            $cap = (int) $intent['price_cap'];
            $venues = $venues->filter(fn ($v) => $v->min_price !== null && $v->min_price <= $cap);
        }

        $venues = $this->sortItems($venues, $intent);

        if ($venues->isEmpty()) {
            return [
                'reply' => $this->emptyVenueReply($intent),
                'cards' => [],
            ];
        }

        $shown = $venues->take(8)->values();
        $lines = [$this->venueIntro($intent, $shown->count(), $venues->count())];
        foreach ($shown as $venue) {
            $bits = [];
            $bits[] = $venue->name . ($venue->city ? ' (' . $venue->city . ')' : '');
            $bits[] = $venue->min_price !== null
                ? $this->priceLabel($venue->min_price, $venue->max_price) . '/jam'
                : 'harga hubungi venue';
            if ($venue->court_count > 0) {
                $bits[] = $venue->court_count . ' lapangan';
            }
            if ($venue->rating > 0) {
                $bits[] = 'rating ' . number_format($venue->rating, 1, ',', '.');
            }
            if ($venue->distance_km !== null) {
                $bits[] = 'jarak ' . number_format($venue->distance_km, 1, ',', '.') . ' km';
            }
            $bits[] = $venue->is_open_now
                ? 'Buka (' . ($venue->open_hours ?: 'jam operasional') . ')'
                : 'Tutup (' . ($venue->open_hours ?: 'jam operasional') . ')';
            if ($venue->promo_label) {
                $bits[] = 'promo: ' . $venue->promo_label;
            }
            $lines[] = '- ' . implode(' | ', $bits);
        }
        if ($venues->count() > $shown->count()) {
            $lines[] = 'Menampilkan ' . $shown->count() . ' dari ' . $venues->count() . ' venue.';
        }
        $lines[] = 'Ketik nama venue untuk info lebih lanjut, atau "promo" untuk melihat promo aktif.';

        return [
            'reply' => implode("\n", $lines),
            'cards' => $venues->take(4)->map(fn ($venue) => $this->venueCard($venue))->values()->all(),
        ];
    }

    private function applyVenueNameFilter(array &$intent, Collection $items, string $idKey): void
    {
        if ($intent['venue_filter'] || ! $intent['message']) {
            return;
        }

        $venues = Venue::where('status', 'Aktif')->get(['id', 'name', 'city']);
        $msg = $intent['message'];

        // Cocokkan nama venue paling panjang dulu agar "Kelapa Gading" tidak salah cocok.
        foreach ($venues->sortByDesc(fn ($v) => mb_strlen((string) $v->name)) as $venue) {
            $name = mb_strtolower(trim((string) $venue->name));
            if (mb_strlen($name) >= 4 && str_contains($msg, $name)) {
                $intent['venue_filter'] = (int) $venue->id;
                $intent['venue_filter_name'] = $venue->name;
                return;
            }
        }

        // Cocokkan kota (termasuk nama kota tanpa prefix "Kab."/"Kota").
        foreach ($venues->pluck('city')->filter()->unique()->sortByDesc(fn ($c) => mb_strlen((string) $c)) as $city) {
            $cityLower = mb_strtolower(trim((string) $city));
            if (mb_strlen($cityLower) >= 4 && str_contains($msg, $cityLower)) {
                $intent['city_filter'] = $city;
                $intent['mentions_city'] = true;
                return;
            }

            $plain = preg_replace('/^(kab\.?|kabupaten|kota)\s+/u', '', $cityLower);
            foreach (preg_split('/\s+/u', (string) $plain) ?: [] as $part) {
                if (mb_strlen($part) >= 4 && str_contains($msg, $part)) {
                    $intent['city_filter'] = $city;
                    $intent['mentions_city'] = true;
                    return;
                }
            }
        }
    }

    private function venues(?float $lat, ?float $lng): Collection
    {
        $venues = Venue::where('status', 'Aktif')
            ->with(['lapangans' => function ($q) {
                $q->where(function ($inner) {
                    $inner->whereNull('operational_status')->orWhere('operational_status', 'Beroperasi');
                })->with('priceRules');
            }])
            ->get();

        $promoSummaries = collect();
        try {
            $promoSummaries = $this->promos->promoSummariesForVenues($venues->pluck('id')->all());
        } catch (\Throwable) {
            // abaikan jika tabel promo bermasalah
        }

        return $venues->map(function (Venue $venue) use ($lat, $lng, $promoSummaries) {
            $courts = $venue->lapangans;
            $prices = $courts->map(fn (Lapangan $court) => $this->courtPriceRange($court));
            $minPrice = $prices->pluck('min')->filter(fn ($v) => $v !== null)->min();
            $maxPrice = $prices->pluck('max')->filter(fn ($v) => $v !== null)->max();
            $ratings = $courts->pluck('rating')->filter(fn ($r) => is_numeric($r) && (float) $r > 0);

            $latValue = is_numeric($venue->latitude) ? (float) $venue->latitude : null;
            $lngValue = is_numeric($venue->longitude) ? (float) $venue->longitude : null;
            $promoSummary = $promoSummaries->get((int) $venue->id);

            return (object) [
                'model' => $venue,
                'id' => (int) $venue->id,
                'name' => $venue->name,
                'city' => $venue->city,
                'address' => $venue->address,
                'sports' => is_array($venue->sports) ? $venue->sports : [],
                'court_count' => $courts->count(),
                'min_price' => $minPrice !== null ? (int) $minPrice : null,
                'max_price' => $maxPrice !== null ? (int) $maxPrice : null,
                'rating' => $ratings->isNotEmpty() ? round((float) $ratings->avg(), 1) : 0.0,
                'review_count' => 0,
                'is_open_now' => (bool) $venue->is_open_now,
                'open_hours' => $venue->operating_hours_text,
                'operating_days' => $venue->operating_days_list,
                'distance_km' => $this->distanceKm($lat, $lng, $latValue, $lngValue),
                'image' => $this->absoluteImageUrl($venue->photo_url),
                'url' => url('/user/venue/' . $venue->id),
                'promo_label' => $promoSummary['label'] ?? null,
                'promo_id' => $promoSummary['id'] ?? null,
            ];
        });
    }

    private function courts(?float $lat, ?float $lng): Collection
    {
        $courts = Lapangan::with(['venue', 'priceRules'])->bookable()->get();

        return $courts->map(function (Lapangan $court) use ($lat, $lng) {
            $range = $this->courtPriceRange($court);
            $venue = $court->venue;

            $latitude = is_numeric($court->effective_latitude) ? (float) $court->effective_latitude : null;
            $longitude = is_numeric($court->effective_longitude) ? (float) $court->effective_longitude : null;

            return (object) [
                'model' => $court,
                'id' => (int) $court->id,
                'venue_id' => $court->venue_id ? (int) $court->venue_id : null,
                'nama' => $court->nama,
                'jenis' => $court->jenis ?: 'Lapangan',
                'venue_name' => $venue?->name,
                'city' => $venue?->city,
                'address' => $court->display_location ?: $venue?->address,
                'price_min' => $range['min'],
                'price_max' => $range['max'],
                'rating' => (float) ($court->rating ?? 0),
                'review_count' => 0,
                'is_open_now' => $venue ? (bool) $venue->is_open_now : true,
                'open_hours' => $venue?->operating_hours_text,
                'distance_km' => $this->distanceKm($lat, $lng, $latitude, $longitude),
                'image' => $this->absoluteImageUrl($court->foto_url ?: $venue?->photo_url),
                'url' => $venue ? url('/user/venue/' . $venue->id) : url('/user/courts'),
                'available_slots' => null,
            ];
        });
    }

    private function courtPriceRange(Lapangan $court): array
    {
        $prices = $court->priceRules->pluck('price')->filter(fn ($p) => $p !== null && (int) $p > 0)->map(fn ($p) => (int) $p);
        if ((int) $court->harga > 0) {
            $prices->push((int) $court->harga);
        }
        if ($prices->isEmpty()) {
            return ['min' => null, 'max' => null];
        }

        return ['min' => (int) $prices->min(), 'max' => (int) $prices->max()];
    }

    private function sortItems(Collection $items, array $intent): Collection
    {
        if ($intent['nearest']) {
            return $items->filter(fn ($i) => $i->distance_km !== null)->sortBy('distance_km')->values();
        }
        if ($intent['farthest']) {
            return $items->filter(fn ($i) => $i->distance_km !== null)->sortByDesc('distance_km')->values();
        }
        if ($intent['cheap'] || ($intent['price_word'] && ! $intent['expensive'])) {
            return $items->sortBy(fn ($i) => $i->price_min ?? PHP_INT_MAX)->values();
        }
        if ($intent['expensive']) {
            return $items->sortByDesc(fn ($i) => $i->price_max ?? $i->price_min ?? -1)->values();
        }
        if ($intent['rating']) {
            return $items->sortByDesc('rating')->values();
        }
        if ($intent['open'] || $intent['closed']) {
            return $items->sortBy(fn ($i) => [($i->distance_km ?? INF), ($i->price_min ?? PHP_INT_MAX)])->values();
        }
        // Default: harga termurah lalu nama.
        return $items->sortBy(fn ($i) => [($i->price_min ?? PHP_INT_MAX), mb_strtolower((string) ($i->name ?? $i->nama ?? ''))])->values();
    }

    private function courtIntro(array $intent, int $shown, int $total): string
    {
        $subject = 'Lapangan' . ($intent['sport'] ? ' ' . $intent['sport'] : '');
        $scope = $intent['venue_filter_name'] ?? $intent['city_filter'] ?? null;

        if ($intent['nearest']) {
            return "{$subject} terdekat dari lokasimu" . ($scope ? " di {$scope}" : '') . ":";
        }
        if ($intent['farthest']) {
            return "{$subject} terjauh dari lokasimu" . ($scope ? " di {$scope}" : '') . ":";
        }
        if ($intent['cheap'] || ($intent['price_word'] && ! $intent['expensive'])) {
            return "{$subject} termurah" . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['expensive']) {
            return "{$subject} termahal" . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['open']) {
            return "{$subject} yang sedang buka sekarang" . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['closed']) {
            return "{$subject} yang sedang tutup sekarang" . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['available']) {
            return "{$subject} yang masih tersedia hari ini" . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['rating']) {
            return "{$subject} dengan rating terbaik" . ($scope ? " di {$scope}" : '') . ":";
        }

        return "{$subject} tersedia" . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
    }

    private function venueIntro(array $intent, int $shown, int $total): string
    {
        $scope = $intent['venue_filter_name'] ?? $intent['city_filter'] ?? null;

        if ($intent['nearest']) {
            return 'Venue terdekat dari lokasimu' . ($scope ? " di {$scope}" : '') . ":";
        }
        if ($intent['farthest']) {
            return 'Venue terjauh dari lokasimu' . ($scope ? " di {$scope}" : '') . ":";
        }
        if ($intent['cheap'] || ($intent['price_word'] && ! $intent['expensive'])) {
            return 'Venue termurah' . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['expensive']) {
            return 'Venue termahal' . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['open']) {
            return 'Venue yang sedang buka sekarang' . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['closed']) {
            return 'Venue yang sedang tutup sekarang' . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }
        if ($intent['rating']) {
            return 'Venue dengan rating terbaik' . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
        }

        return 'Venue aktif' . ($scope ? " di {$scope}" : '') . " (menampilkan {$shown} dari {$total}):";
    }

    private function emptyCourtReply(array $intent): string
    {
        $subject = 'lapangan' . ($intent['sport'] ? ' ' . $intent['sport'] : '');
        if ($intent['open']) {
            return "Saat ini tidak ada {$subject} yang sedang buka.";
        }
        if ($intent['closed']) {
            return "Saat ini tidak ada {$subject} yang sedang tutup.";
        }
        if ($intent['available']) {
            return "Saat ini belum ada {$subject} yang tersedia untuk hari ini.";
        }
        if ($intent['price_cap'] !== null) {
            return "Tidak ada {$subject} dengan harga di bawah Rp " . number_format($intent['price_cap'], 0, ',', '.') . '/jam.';
        }
        return "Maaf, belum ada {$subject} yang cocok dengan pencarianmu.";
    }

    private function emptyVenueReply(array $intent): string
    {
        if ($intent['open']) {
            return 'Saat ini tidak ada venue yang sedang buka.';
        }
        if ($intent['closed']) {
            return 'Saat ini tidak ada venue yang sedang tutup.';
        }
        if ($intent['price_cap'] !== null) {
            return 'Tidak ada venue dengan harga di bawah Rp ' . number_format($intent['price_cap'], 0, ',', '.') . '/jam.';
        }
        return 'Maaf, belum ada venue yang cocok dengan pencarianmu.';
    }

    private function priceLabel(?int $min, ?int $max): string
    {
        if ($min === null) {
            return 'harga hubungi venue';
        }
        if ($max !== null && $max > $min) {
            return 'Rp ' . number_format($min, 0, ',', '.') . ' - Rp ' . number_format($max, 0, ',', '.');
        }
        return 'Rp ' . number_format($min, 0, ',', '.');
    }

    private function courtCard(object $court): array
    {
        $price = (int) ($court->price_min ?? 0);
        $subtitleBits = [$court->jenis, $this->priceLabel($court->price_min, $court->price_max) . '/jam'];
        if ($court->distance_km !== null) {
            $subtitleBits[] = number_format($court->distance_km, 1, ',', '.') . ' km';
        }

        $metaBits = [];
        if ($court->venue_name) {
            $metaBits[] = $court->venue_name;
        }
        $metaBits[] = $court->is_open_now ? 'Buka sekarang' : 'Tutup sekarang';
        if ($court->open_hours) {
            $metaBits[] = $court->open_hours;
        }

        return [
            'type' => 'court',
            'court_id' => $court->id,
            'id' => $court->id,
            'venue_id' => $court->venue_id,
            'name' => $court->nama,
            'venue_name' => $court->venue_name ?? '',
            'title' => $court->nama,
            'subtitle' => implode(' - ', $subtitleBits),
            'type_label' => $court->jenis,
            'court_type' => $court->jenis,
            'price' => $price,
            'min_price' => $court->price_min,
            'max_price' => $court->price_max,
            'image' => $court->image,
            'image_url' => $court->image,
            'venue_address' => $court->address ?? '',
            'address' => $court->address ?? '',
            'city' => $court->city,
            'rating' => $court->rating,
            'review_count' => $court->review_count,
            'distance_km' => $court->distance_km,
            'is_open_now' => $court->is_open_now,
            'open_hours' => $court->open_hours,
            'url' => $court->url,
            'meta' => implode(' - ', $metaBits),
        ];
    }

    private function venueCard(object $venue): array
    {
        $price = (int) ($venue->min_price ?? 0);
        $subtitleBits = [];
        if ($venue->city) {
            $subtitleBits[] = $venue->city;
        }
        $subtitleBits[] = $venue->min_price !== null
            ? $this->priceLabel($venue->min_price, $venue->max_price) . '/jam'
            : 'Harga hubungi venue';
        if ($venue->distance_km !== null) {
            $subtitleBits[] = number_format($venue->distance_km, 1, ',', '.') . ' km';
        }

        $metaBits = [];
        $metaBits[] = $venue->is_open_now ? 'Buka sekarang' : 'Tutup sekarang';
        if ($venue->open_hours) {
            $metaBits[] = $venue->open_hours;
        }
        if ($venue->promo_label) {
            $metaBits[] = 'Promo: ' . $venue->promo_label;
        }

        return [
            'type' => 'venue',
            'venue_id' => $venue->id,
            'id' => $venue->id,
            'name' => $venue->name,
            'venue_name' => $venue->name,
            'title' => $venue->name,
            'subtitle' => implode(' - ', $subtitleBits),
            'type_label' => 'Venue',
            'court_type' => 'Venue',
            'price' => $price,
            'min_price' => $venue->min_price,
            'max_price' => $venue->max_price,
            'image' => $venue->image,
            'image_url' => $venue->image,
            'venue_address' => $venue->address ?? '',
            'address' => $venue->address ?? '',
            'city' => $venue->city,
            'rating' => $venue->rating,
            'review_count' => $venue->review_count,
            'distance_km' => $venue->distance_km,
            'is_open_now' => $venue->is_open_now,
            'open_hours' => $venue->open_hours,
            'promo_label' => $venue->promo_label,
            'url' => $venue->url,
            'meta' => implode(' - ', $metaBits),
        ];
    }

    private function promoCard(Promo $promo): array
    {
        $image = $this->absoluteImageUrl($promo->banner_url);
        $remaining = $promo->quota !== null ? max(0, (int) $promo->quota - (int) $promo->used_count) : null;
        $metaBits = array_filter([
            $promo->period_label,
            $promo->days_label,
            $promo->time_label,
            $remaining !== null ? 'sisa kuota ' . $remaining : null,
        ]);

        return [
            'type' => 'promo',
            'id' => (int) $promo->id,
            'promo_id' => (int) $promo->id,
            'title' => $promo->name,
            'name' => $promo->name,
            'subtitle' => ($promo->value_label ?? 'Promo') . ' - ' . $promo->venue_label,
            'description' => $promo->description ?? '',
            'image' => $image,
            'image_url' => $image,
            'banner_url' => $image,
            'url' => url('/promo/' . $promo->id),
            'meta' => implode(' - ', $metaBits),
            'venue_name' => $promo->venue_label,
        ];
    }

    private function distanceKm(?float $lat, ?float $lng, ?float $targetLat, ?float $targetLng): ?float
    {
        if ($lat === null || $lng === null || $targetLat === null || $targetLng === null) {
            return null;
        }

        $dLat = deg2rad($targetLat - $lat);
        $dLng = deg2rad($targetLng - $lng);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($targetLat)) * sin($dLng / 2) ** 2;

        return round(6371 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a))), 2);
    }

    private function absoluteImageUrl(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }
        if (preg_match('/^(?:https?:)?\/\//i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }

        return url($path);
    }
}
