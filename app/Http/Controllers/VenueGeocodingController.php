<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class VenueGeocodingController extends Controller
{
    /**
     * Bounding box wilayah Indonesia untuk membatasi hasil Photon.
     */
    private const INDONESIA_BBOX = '95.0,-11.0,141.0,6.1';

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:200'],
            'context' => ['nullable', 'string', 'max:160'],
        ]);

        $query = trim(preg_replace('/\s+/u', ' ', $validated['q']));
        $query = trim($query, " \t\n\r\0\x0B,;.-");
        $context = trim((string) ($validated['context'] ?? ''));

        $area = $this->parseAreaContext($context);
        $expanded = $this->expandAbbreviations($query);
        $queries = $this->buildStagedQueries($expanded, $context, $area);

        $cacheKey = 'venue-geocode:v9:' . hash('sha256', Str::lower(Str::ascii(implode('|', $queries) . '|' . $context)));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $provider = $this->providerSummary($cached);

            return response()->json([
                'success' => true,
                'message' => 'OK',
                'data' => [
                    'results' => $cached,
                    'cached' => true,
                    'provider' => $provider,
                ],
                'results' => $cached,
                'cached' => true,
                'provider' => $provider,
            ]);
        }

        $results = [];
        $providerErrors = [];
        $rateLimited = false;

        // Tahap 1: Cari melalui Nominatim secara bertahap.
        // Tidak langsung berhenti bila hasil pertama belum relevan dengan wilayah yang dipilih.
        foreach (array_slice($queries, 0, 4) as $index => $candidate) {
            try {
                Log::info('ArenaSports geocoding query', ['provider' => 'Nominatim', 'stage' => $index + 1, 'query' => $candidate]);
                $batch = $this->searchNominatim($candidate);
                Log::info('ArenaSports geocoding response', ['provider' => 'Nominatim', 'stage' => $index + 1, 'count' => count($batch)]);
                $results = array_merge($results, $batch);

                $areaMatches = $this->filterByArea($results, $area);
                if (count($areaMatches) >= 5) {
                    break;
                }
            } catch (Throwable $exception) {
                $msg = $exception->getMessage();
                if (str_contains($msg, '429')) {
                    $rateLimited = true;
                }
                $providerErrors[] = 'Nominatim: ' . $msg;
                Log::warning('ArenaSports Nominatim failed', [
                    'stage' => $index + 1,
                    'query' => $candidate,
                    'exception' => get_class($exception),
                    'message' => $msg,
                ]);
                if ($rateLimited) {
                    break;
                }
            }

            if ($index < min(count($queries), 4) - 1) {
                usleep(450000);
            }
        }

        // Tahap 2: Selalu lengkapi hasil dengan Photon apabila hasil relevan masih sedikit (< 5)
        // atau ketika Nominatim tidak mengembalikan hasil yang sesuai wilayah.
        $currentAreaMatches = $this->filterByArea($results, $area);
        if (count($currentAreaMatches) < 5) {
            foreach (array_slice($queries, 0, 3) as $index => $candidate) {
                try {
                    Log::info('ArenaSports geocoding query', ['provider' => 'Photon', 'stage' => $index + 1, 'query' => $candidate]);
                    $batch = $this->searchPhoton($candidate);
                    Log::info('ArenaSports geocoding response', ['provider' => 'Photon', 'stage' => $index + 1, 'count' => count($batch)]);
                    $results = array_merge($results, $batch);

                    if (count($this->filterByArea($results, $area)) >= 6) {
                        break;
                    }
                } catch (Throwable $exception) {
                    $msg = $exception->getMessage();
                    if (str_contains($msg, '429')) {
                        $rateLimited = true;
                    }
                    $providerErrors[] = 'Photon: ' . $msg;
                    Log::warning('ArenaSports Photon failed', [
                        'stage' => $index + 1,
                        'query' => $candidate,
                        'exception' => get_class($exception),
                        'message' => $msg,
                    ]);
                    if ($rateLimited) {
                        break;
                    }
                }
            }
        }

        // Terapkan filter wilayah (jangan tampilkan hasil kabupaten/provinsi berbeda saat wilayah dipilih)
        $filtered = $this->filterByArea($results, $area);
        $ranked = array_slice($this->rankAndDedupe($filtered, $expanded, $area), 0, 10);

        if ($ranked !== []) {
            Cache::put($cacheKey, $ranked, now()->addHours(12));
        }

        $failedProviders = array_unique(array_map(
            fn ($error) => str_contains($error, 'Nominatim:') ? 'Nominatim' : 'Photon',
            $providerErrors
        ));

        if ($ranked === [] && count($failedProviders) === 2) {
            $message = $rateLimited
                ? 'Layanan pencarian lokasi sedang sibuk. Silakan tunggu beberapa saat lalu coba kembali.'
                : 'Layanan pencarian lokasi sedang tidak dapat dihubungi. Silakan coba kembali atau pilih titik pada peta.';

            return response()->json([
                'success' => false,
                'message' => $message,
                'results' => [],
                'cached' => false,
                'provider' => 'unavailable',
            ], 503);
        }

        $provider = $ranked !== [] ? $this->providerSummary($ranked) : 'Nominatim/Photon';

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'results' => $ranked,
                'cached' => false,
                'provider' => $provider,
            ],
            'results' => $ranked,
            'cached' => false,
            'provider' => $provider,
        ]);
    }

    private function searchNominatim(string $query): array
    {
        $response = Http::acceptJson()->withHeaders([
            'Accept-Language' => 'id,en',
            'User-Agent' => 'ArenaSports venue geocoder (' . (config('app.url') ?: 'local application') . ')',
        ])->connectTimeout(4)->timeout(8)->get('https://nominatim.openstreetmap.org/search', [
            'format' => 'jsonv2',
            'addressdetails' => 1,
            'namedetails' => 1,
            'limit' => 10,
            'accept-language' => 'id,en',
            'countrycodes' => 'id',
            'q' => $query,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('HTTP ' . $response->status());
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new \RuntimeException('Invalid JSON payload');
        }

        $rows = [];
        foreach ($payload as $item) {
            $lat = (float) ($item['lat'] ?? 0);
            $lon = (float) ($item['lon'] ?? 0);
            if (! $this->validCoordinates($lat, $lon)) {
                continue;
            }

            $address = is_array($item['address'] ?? null) ? $item['address'] : [];
            $details = is_array($item['namedetails'] ?? null) ? $item['namedetails'] : [];
            $displayName = trim((string) ($item['display_name'] ?? ''));
            $name = trim((string) ($item['name'] ?? $details['name'] ?? ''));
            if ($name === '') {
                $name = trim(explode(',', $displayName)[0] ?? 'Lokasi');
            }

            $rows[] = [
                'name' => $name ?: 'Lokasi',
                'display_name' => $displayName ?: ($name ?: 'Lokasi'),
                'lat' => $lat,
                'lon' => $lon,
                'type' => $item['type'] ?? $item['class'] ?? null,
                'source' => 'Nominatim',
                'address' => $address,
            ];
        }

        return $rows;
    }

    private function searchPhoton(string $query): array
    {
        $response = Http::acceptJson()->withHeaders([
            'User-Agent' => 'ArenaSports venue geocoder (' . (config('app.url') ?: 'local application') . ')',
        ])->connectTimeout(4)->timeout(8)->get('https://photon.komoot.io/api/', [
            'q' => $query,
            'limit' => 10,
            'lang' => 'en',
            'bbox' => self::INDONESIA_BBOX,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('HTTP ' . $response->status());
        }

        $payload = $response->json();
        if (! is_array($payload) || ! is_array($payload['features'] ?? null)) {
            throw new \RuntimeException('Invalid JSON payload');
        }

        $rows = [];
        foreach ($payload['features'] as $feature) {
            $coordinates = $feature['geometry']['coordinates'] ?? [];
            $lon = (float) ($coordinates[0] ?? 0);
            $lat = (float) ($coordinates[1] ?? 0);
            if (! $this->validCoordinates($lat, $lon)) {
                continue;
            }

            $p = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $countryCode = strtoupper((string) ($p['countrycode'] ?? ''));
            $country = Str::lower((string) ($p['country'] ?? ''));
            if ($countryCode !== '' && $countryCode !== 'ID') {
                continue;
            }
            if ($countryCode === '' && $country !== '' && ! str_contains($country, 'indonesia')) {
                continue;
            }

            $name = trim((string) ($p['name'] ?? $p['street'] ?? $p['locality'] ?? $p['district'] ?? $p['city'] ?? 'Lokasi'));
            $addressParts = array_values(array_unique(array_filter([
                $p['name'] ?? null,
                $p['street'] ?? null,
                $p['housenumber'] ?? null,
                $p['locality'] ?? null,
                $p['district'] ?? null,
                $p['county'] ?? null,
                $p['city'] ?? null,
                $p['state'] ?? null,
                $p['country'] ?? 'Indonesia',
            ], fn ($part) => is_string($part) && trim($part) !== '')));

            $rows[] = [
                'name' => $name ?: 'Lokasi',
                'display_name' => implode(', ', $addressParts) ?: $name,
                'lat' => $lat,
                'lon' => $lon,
                'type' => $p['type'] ?? $p['osm_value'] ?? null,
                'source' => 'Photon',
                'address' => $p,
            ];
        }

        return $rows;
    }

    /**
     * Membangun daftar query bertahap tanpa menghilangkan jalan, desa, atau kecamatan,
     * serta mencegah pengulangan bagian kota/provinsi yang sudah ada di query.
     *
     * @param  array{city: string, province: string, cityTokens: array<int, string>, provinceTokens: array<int, string>}  $area
     * @return array<int, string>
     */
    private function buildStagedQueries(string $expanded, string $context, array $area): array
    {
        $cleanNoZip = trim(preg_replace('/\b\d{5,6}\b/u', ' ', $expanded));
        $cleanNoZip = trim(preg_replace('/\s*,\s*/u', ', ', preg_replace('/\s+/u', ' ', $cleanNoZip)), ' ,');

        $cleanNoHouseNum = trim(preg_replace([
            '/\b(?:no|nomor)\.?\s*[a-z0-9\-\/]+/iu',
            '/\b(?:rt|rw)\.?\s*\d+(?:\s*\/\s*\d+)?/iu',
            '/\bblok\s+[a-z0-9\-]+/iu',
        ], ' ', $cleanNoZip));
        $cleanNoHouseNum = trim(preg_replace('/\s*,\s*/u', ', ', preg_replace('/\s+/u', ' ', $cleanNoHouseNum)), ' ,');

        $parts = array_values(array_filter(array_map('trim', preg_split('/[,;]+/u', $cleanNoHouseNum))));
        $coreParts = count($parts) > 4 ? array_slice($parts, 0, 4) : $parts;
        $coreQuery = implode(', ', $coreParts);

        $cityClean = $this->expandAbbreviations($area['city']);
        $provClean = $this->expandAbbreviations($area['province']);
        $cityShort = trim(preg_replace('/\b(kabupaten|kota administrasi|kota)\b/iu', '', $cityClean));

        $candidates = [
            // 1. Query lengkap + konteks kota/provinsi (dedup segmen) + Indonesia
            $this->mergeUniqueParts([$cleanNoZip, $cityClean, $provClean, 'Indonesia']),
            // 2. Query tanpa nomor rumah/RT/RW + kota/provinsi + Indonesia
            $this->mergeUniqueParts([$cleanNoHouseNum, $cityClean, $provClean, 'Indonesia']),
            // 3. Jika segmen pertama nama jalan gagal/tidak terdaftar di OSM, coba mulai dari desa/kecamatan (segmen ke-2 dst)
            count($parts) >= 2
                ? $this->mergeUniqueParts([implode(', ', array_slice($parts, 1)), $cityShort ?: $cityClean, $provClean, 'Indonesia'])
                : '',
            // 4. Nama wilayah ringkas tanpa prefiks "Kabupaten/Kota" (lebih disukai Nominatim/Photon)
            $this->mergeUniqueParts([$coreQuery, $cityShort ?: $cityClean, $provClean]),
            // 5. Fallback nama kota/kabupaten & provinsi ringkas
            $cityShort !== '' ? $this->mergeUniqueParts([$cityShort, $provClean, 'Indonesia']) : '',
        ];

        return array_values(array_unique(array_filter($candidates, fn ($v) => trim($v) !== '')));
    }

    /**
     * Menggabungkan segmen alamat tanpa menduplikasi kota/provinsi/Indonesia yang sudah ada.
     *
     * @param  array<int, string>  $segments
     */
    private function mergeUniqueParts(array $segments): string
    {
        $seen = [];
        $out = [];

        foreach ($segments as $segment) {
            foreach (explode(',', $segment) as $piece) {
                $trimmed = trim($piece);
                if ($trimmed === '') {
                    continue;
                }
                $norm = $this->normalizeArea($trimmed);
                $key = $norm !== '' ? $norm : Str::lower(Str::ascii($trimmed));
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $out[] = $trimmed;
            }
        }

        return implode(', ', $out);
    }

    /**
     * @return array{city: string, province: string, cityTokens: array<int, string>, provinceTokens: array<int, string>}
     */
    private function parseAreaContext(string $context): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $context))));
        $city = $parts[0] ?? '';
        $province = $parts[1] ?? '';

        return [
            'city' => $city,
            'province' => $province,
            'cityTokens' => $this->areaTokens($city),
            'provinceTokens' => $this->areaTokens($province),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function areaTokens(string $value): array
    {
        $normalized = $this->normalizeArea($value);
        if ($normalized === '') {
            return [];
        }

        return array_values(array_filter(
            explode(' ', $normalized),
            fn ($t) => strlen($t) >= 3
        ));
    }

    private function normalizeArea(string $value): string
    {
        $text = Str::lower(Str::ascii($value));
        $text = preg_replace('/\b(kabupaten|kab\.?|kota administrasi|kota adm\.?|kota|provinsi|prov\.?|daerah khusus ibukota|dki|daerah istimewa|di)\b/u', ' ', $text);
        $text = preg_replace('/[^a-z0-9\s]+/u', ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Saring hasil agar kabupaten/provinsi yang berbeda tidak tampil saat wilayah sudah dipilih.
     *
     * @param  array{city: string, province: string, cityTokens: array<int, string>, provinceTokens: array<int, string>}  $area
     */
    private function filterByArea(array $rows, array $area): array
    {
        if ($rows === [] || ($area['cityTokens'] === [] && $area['provinceTokens'] === [])) {
            return $rows;
        }

        $matched = [];
        foreach ($rows as $row) {
            if ($this->matchesArea($row, $area)) {
                $matched[] = $row;
            }
        }

        return $matched;
    }

    /**
     * @param  array{city: string, province: string, cityTokens: array<int, string>, provinceTokens: array<int, string>}  $area
     */
    private function matchesArea(array $row, array $area): bool
    {
        $addr = is_array($row['address'] ?? null) ? $row['address'] : [];
        $hay = $this->normalizeArea(
            ($row['display_name'] ?? '') . ' ' . json_encode($addr)
        );

        $cityMatch = $area['cityTokens'] === [] || $this->containsAllOrMain($hay, $area['cityTokens']);
        $provMatch = $area['provinceTokens'] === [] || $this->containsAllOrMain($hay, $area['provinceTokens']);

        // Jika kota cocok namun provinsi di hasil kosong/tidak tertulis lengkap, tetap terima jika tidak ada provinsi lain yang bertentangan
        if ($area['cityTokens'] !== [] && $cityMatch) {
            $stateText = $this->normalizeArea((string) ($addr['state'] ?? ''));
            if ($stateText === '' || $provMatch) {
                return true;
            }
        }

        return $cityMatch && $provMatch;
    }

    /**
     * @param  array<int, string>  $tokens
     */
    private function containsAllOrMain(string $haystack, array $tokens): bool
    {
        if ($tokens === []) {
            return true;
        }

        $hits = 0;
        foreach ($tokens as $token) {
            if (str_contains($haystack, $token)) {
                $hits++;
            }
        }

        return $hits >= max(1, (int) ceil(count($tokens) * 0.6));
    }

    private function providerSummary(array $rows): string
    {
        $providers = array_values(array_unique(array_column($rows, 'source')));

        return implode('/', $providers) ?: 'Nominatim/Photon';
    }

    private function appendContext(string ...$parts): string
    {
        $clean = array_values(array_filter(array_map('trim', $parts), fn ($part) => $part !== ''));

        return implode(', ', array_unique($clean));
    }

    private function expandAbbreviations(string $query): string
    {
        return trim(preg_replace(
            [
                '/\bJl\.?\s*/iu',
                '/\bJln\.?\s*/iu',
                '/\bPs\.?\s*/iu',
                '/\bGg\.?\s*/iu',
                '/\bKp\.?\s*/iu',
                '/\bKomp\.?\s*/iu',
                '/\bPerum\.?\s*/iu',
                '/\bDs\.?\s*/iu',
                '/\bKel\.?\s*/iu',
                '/\bKec\.?\s*/iu',
                '/\bKab\.?\s*/iu',
                '/\bKota Adm\.?\s*/iu',
            ],
            [
                'Jalan ',
                'Jalan ',
                'Pasar ',
                'Gang ',
                'Kampung ',
                'Komplek ',
                'Perumahan ',
                'Desa ',
                'Kelurahan ',
                'Kecamatan ',
                'Kabupaten ',
                'Kota Administrasi ',
            ],
            $query
        ));
    }

    /**
     * Urutkan berdasarkan relevansi kata kunci + kecocokan wilayah, dan gabungkan duplikat
     * dalam radius ~120 meter.
     *
     * @param  array{city: string, province: string, cityTokens: array<int, string>, provinceTokens: array<int, string>}  $area
     */
    private function rankAndDedupe(array $rows, string $query, array $area): array
    {
        $needle = Str::lower(Str::ascii($query));
        $tokens = array_values(array_filter(
            explode(' ', preg_replace('/[^a-z0-9]+/i', ' ', $needle)),
            fn ($token) => strlen($token) >= 2
        ));

        $scored = [];
        foreach ($rows as $row) {
            $haystack = Str::lower(Str::ascii(
                ($row['name'] ?? '') . ' ' . ($row['display_name'] ?? '') . ' ' . json_encode($row['address'] ?? [])
            ));
            $score = 0;
            $queryTokenHits = 0;

            foreach ($tokens as $token) {
                if (str_contains($haystack, $token)) {
                    $score += 6;
                    $queryTokenHits++;
                }
            }

            if ($tokens !== [] && $queryTokenHits === 0) {
                continue;
            }

            $name = Str::lower(Str::ascii($row['name'] ?? ''));
            if ($name !== '' && (str_contains($needle, $name) || str_contains($name, $needle))) {
                $score += 14;
            }

            if ($area['cityTokens'] !== [] && $this->containsAllOrMain($this->normalizeArea($haystack), $area['cityTokens'])) {
                $score += 12;
            }
            if ($area['provinceTokens'] !== [] && $this->containsAllOrMain($this->normalizeArea($haystack), $area['provinceTokens'])) {
                $score += 8;
            }

            if (in_array(strtolower((string) ($row['type'] ?? '')), ['city', 'county', 'state', 'administrative'], true)) {
                $score -= 3;
            }

            // Prioritaskan hasil dengan alamat lebih lengkap
            $score += min(4, substr_count((string) ($row['display_name'] ?? ''), ','));

            $row['_score'] = $score;
            $scored[] = $row;
        }

        usort($scored, fn ($a, $b) => $b['_score'] <=> $a['_score']);

        $deduped = [];
        foreach ($scored as $candidate) {
            $isDup = false;
            foreach ($deduped as $existing) {
                if ($this->distanceMeters((float) $candidate['lat'], (float) $candidate['lon'], (float) $existing['lat'], (float) $existing['lon']) <= 120.0) {
                    $isDup = true;
                    break;
                }
            }
            if (! $isDup) {
                unset($candidate['_score']);
                $deduped[] = $candidate;
            }
        }

        return $deduped;
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }

    private function validCoordinates(float $lat, float $lon): bool
    {
        return is_finite($lat)
            && is_finite($lon)
            && $lat >= -11.5
            && $lat <= 6.5
            && $lon >= 94.5
            && $lon <= 141.5;
    }
}
