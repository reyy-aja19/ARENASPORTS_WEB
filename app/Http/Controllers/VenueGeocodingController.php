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
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:200'],
            'context' => ['nullable', 'string', 'max:160'],
        ]);

        $query = trim(preg_replace('/\s+/u', ' ', $validated['q']));
        $query = trim($query, " \t\n\r\0\x0B,;.-");
        $context = trim($validated['context'] ?? '');
        $expanded = $this->expandAbbreviations($query);
        $simplified = $this->simplifyAddress($expanded);
        $queries = array_values(array_unique(array_filter([
            $this->appendContext($expanded, $context),
            $this->appendContext($simplified, $context),
            $expanded,
            $simplified,
            $simplified !== '' ? $simplified . ', Indonesia' : '',
        ], fn ($value) => $value !== '')));

        $cacheKey = 'venue-geocode:v8:' . hash('sha256', Str::lower(Str::ascii(implode('|', $queries))));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return response()->json(['results' => $cached, 'cached' => true, 'provider' => $this->providerSummary($cached)]);
        }

        $results = [];
        $providerErrors = [];
        $nominatimAttempted = false;

        // Nominatim is tried first. Keep public-service requests sequential and
        // at least one second apart; do not send multiple variants concurrently.
        foreach (array_slice($queries, 0, 3) as $index => $candidate) {
            try {
                Log::info('ArenaSports geocoding query', ['provider' => 'Nominatim', 'stage' => $index + 1, 'query' => $candidate]);
                $nominatimAttempted = true;
                $batch = $this->searchNominatim($candidate);
                Log::info('ArenaSports geocoding response', ['provider' => 'Nominatim', 'stage' => $index + 1, 'count' => count($batch)]);
                $results = array_merge($results, $batch);
                if ($results !== []) break;
            } catch (Throwable $exception) {
                $providerErrors[] = 'Nominatim: ' . $exception->getMessage();
                Log::warning('ArenaSports Nominatim failed', ['stage' => $index + 1, 'query' => $candidate, 'exception' => get_class($exception), 'message' => $exception->getMessage()]);
            }
            if ($index < min(count($queries), 3) - 1) usleep(1100000);
        }

        // Photon is an independent fallback for empty Nominatim results and
        // connectivity/provider errors. Its response is normalized to the same schema.
        if ($results === []) {
            foreach (array_slice($queries, 0, 2) as $index => $candidate) {
                try {
                    Log::info('ArenaSports geocoding query', ['provider' => 'Photon', 'stage' => $index + 1, 'query' => $candidate]);
                    $batch = $this->searchPhoton($candidate);
                    Log::info('ArenaSports geocoding response', ['provider' => 'Photon', 'stage' => $index + 1, 'count' => count($batch)]);
                    $results = array_merge($results, $batch);
                    if ($results !== []) break;
                } catch (Throwable $exception) {
                    $providerErrors[] = 'Photon: ' . $exception->getMessage();
                    Log::warning('ArenaSports Photon failed', ['stage' => $index + 1, 'query' => $candidate, 'exception' => get_class($exception), 'message' => $exception->getMessage()]);
                }
            }
        }

        $results = array_slice($this->rankAndDedupe($results, $query), 0, 10);
        if ($results !== []) {
            Cache::put($cacheKey, $results, now()->addHours(12));
        }

        $failedProviders = array_unique(array_map(fn ($error) => str_contains($error, 'Nominatim:') ? 'Nominatim' : 'Photon', $providerErrors));
        if ($results === [] && count($failedProviders) === 2) {
            return response()->json([
                'results' => [], 'cached' => false, 'provider' => 'unavailable',
                'message' => 'Layanan pencarian lokasi sedang tidak dapat dihubungi. Silakan coba kembali.',
            ], 503);
        }

        return response()->json([
            'results' => $results,
            'cached' => false,
            'provider' => $results !== [] ? $this->providerSummary($results) : 'Nominatim/Photon',
        ]);
    }

    private function searchNominatim(string $query): array
    {
        $response = Http::acceptJson()->withHeaders([
            'Accept-Language' => 'id,en',
            'User-Agent' => 'ArenaSports venue geocoder (' . (config('app.url') ?: 'local application') . ')',
        ])->connectTimeout(5)->timeout(12)->get('https://nominatim.openstreetmap.org/search', [
            'format' => 'jsonv2', 'addressdetails' => 1, 'namedetails' => 1,
            'limit' => 10, 'accept-language' => 'id,en', 'countrycodes' => 'id', 'q' => $query,
        ]);

        if (!$response->successful()) throw new \RuntimeException('HTTP ' . $response->status());
        $payload = $response->json();
        if (!is_array($payload)) throw new \RuntimeException('Invalid JSON payload');

        $rows = [];
        foreach ($payload as $item) {
            $lat = (float) ($item['lat'] ?? 0); $lon = (float) ($item['lon'] ?? 0);
            if (!$this->validCoordinates($lat, $lon)) continue;
            $address = is_array($item['address'] ?? null) ? $item['address'] : [];
            $details = is_array($item['namedetails'] ?? null) ? $item['namedetails'] : [];
            $name = $item['name'] ?? $details['name'] ?? $item['display_name'] ?? 'Lokasi';
            $rows[] = ['name' => $name, 'display_name' => $item['display_name'] ?? $name,
                'lat' => $lat, 'lon' => $lon, 'type' => $item['type'] ?? $item['class'] ?? null,
                'source' => 'Nominatim', 'address' => $address];
        }
        return $rows;
    }

    private function searchPhoton(string $query): array
    {
        $response = Http::acceptJson()->withHeaders([
            'User-Agent' => 'ArenaSports venue geocoder (' . (config('app.url') ?: 'local application') . ')',
        ])->connectTimeout(5)->timeout(12)->get('https://photon.komoot.io/api/', [
            'q' => $query, 'limit' => 10, 'lang' => 'en',
        ]);        if (!$response->successful()) throw new \RuntimeException('HTTP ' . $response->status());
        $payload = $response->json();
        if (!is_array($payload) || !is_array($payload['features'] ?? null)) throw new \RuntimeException('Invalid JSON payload');

        $rows = [];
        foreach ($payload['features'] as $feature) {
            $coordinates = $feature['geometry']['coordinates'] ?? [];
            $lon = (float) ($coordinates[0] ?? 0); $lat = (float) ($coordinates[1] ?? 0);
            if (!$this->validCoordinates($lat, $lon)) continue;
            $p = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $name = $p['name'] ?? $p['street'] ?? $p['city'] ?? 'Lokasi';
            $addressParts = array_filter([$p['name'] ?? null, $p['street'] ?? null, $p['housenumber'] ?? null,
                $p['district'] ?? null, $p['city'] ?? null, $p['state'] ?? null, $p['country'] ?? null]);
            $rows[] = ['name' => $name, 'display_name' => implode(', ', array_unique($addressParts)) ?: $name,
                'lat' => $lat, 'lon' => $lon, 'type' => $p['type'] ?? $p['osm_value'] ?? null,
                'source' => 'Photon', 'address' => $p];
        }
        return $rows;
    }

    private function providerSummary(array $rows): string
    {
        $providers = array_values(array_unique(array_column($rows, 'source')));
        return implode('/', $providers) ?: 'Nominatim/Photon';
    }

    private function appendContext(string $query, string $context): string
    {
        return implode(', ', array_values(array_unique(array_filter([$query, $context], fn ($part) => $part !== ''))));
    }

    private function expandAbbreviations(string $query): string
    {
        return trim(preg_replace(['/\bJl\.?\s*/iu', '/\bJln\.?\s*/iu', '/\bKec\.?\s*/iu', '/\bKab\.?\s*/iu', '/\bKota Adm\.?\s*/iu'],
            ['Jalan ', 'Jalan ', 'Kecamatan ', 'Kabupaten ', 'Kota Administrasi '], $query));
    }

    private function simplifyAddress(string $query): string
    {
        $value = preg_replace('/\b\d{5,6}\b/u', ' ', $query);
        $parts = array_values(array_filter(array_map('trim', preg_split('/[,;]+/u', $value))));
        if (count($parts) > 4) $parts = array_merge(array_slice($parts, 0, 2), array_slice($parts, -2));
        return trim(implode(', ', array_unique($parts)));
    }

    private function rankAndDedupe(array $rows, string $query): array
    {
        $needle = Str::lower(Str::ascii($query));
        $tokens = array_values(array_filter(explode(' ', preg_replace('/[^a-z0-9]+/i', ' ', $needle)), fn ($token) => strlen($token) >= 3));
        $unique = [];
        foreach ($rows as $row) {
            $key = round((float) $row['lat'], 5) . ',' . round((float) $row['lon'], 5);
            if (isset($unique[$key])) continue;
            $haystack = Str::lower(Str::ascii(($row['name'] ?? '') . ' ' . ($row['display_name'] ?? '') . ' ' . json_encode($row['address'] ?? [])));
            $score = 0;
            foreach ($tokens as $token) if (str_contains($haystack, $token)) $score += 5;
            $name = Str::lower(Str::ascii($row['name'] ?? ''));
            if ($name !== '' && str_contains($needle, $name)) $score += 12;
            if (in_array(strtolower((string) ($row['type'] ?? '')), ['city', 'county', 'state', 'administrative'], true)) $score -= 2;
            $row['_score'] = $score; $unique[$key] = $row;
        }
        $ranked = array_values($unique);
        usort($ranked, fn ($a, $b) => $b['_score'] <=> $a['_score']);
        return array_map(function ($row) { unset($row['_score']); return $row; }, $ranked);
    }

    private function validCoordinates(float $lat, float $lon): bool
    {
        return is_finite($lat) && is_finite($lon) && $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180;
    }
}
