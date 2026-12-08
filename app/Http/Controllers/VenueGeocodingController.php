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
        $context = trim($validated['context'] ?? '');
        $searchText = $this->appendContext($this->expandAbbreviations($query), $context);
        $cacheKey = 'venue-geocode:v7:' . hash('sha256', Str::lower(Str::ascii($searchText)));

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return response()->json(['results' => $cached, 'cached' => true, 'provider' => 'Nominatim']);
        }

        try {
            // Use Nominatim free-form search globally. Do not force Indonesia:
            // the user may search for any venue, street, city, or landmark.
            $results = $this->searchNominatim($searchText);

            // If a detailed address fails, retry a shorter, still free-form query.
            $shortQuery = $this->simplifyAddress($this->expandAbbreviations($query));
            $shortQuery = $this->appendContext($shortQuery, $context);
            if ($results === [] && $shortQuery !== '' && Str::lower($shortQuery) !== Str::lower($searchText)) {
                usleep(1100000); // Nominatim public service: keep requests at least 1 second apart.
                $results = $this->searchNominatim($shortQuery);
            }

            $results = $this->rankAndDedupe($results, $query);
            $results = array_slice($results, 0, 10);

            if ($results !== []) {
                Cache::put($cacheKey, $results, now()->addHours(12));
            }

            return response()->json([
                'results' => $results,
                'cached' => false,
                'provider' => 'Nominatim',
            ]);
        } catch (Throwable $exception) {
            Log::warning('ArenaSports geocoding: Nominatim search failed.', [
                'query' => $query,
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'results' => [],
                'provider' => 'unavailable',
                'message' => 'Layanan pencarian lokasi sedang tidak dapat dihubungi. Silakan coba kembali.',
            ], 503);
        }
    }

    private function searchNominatim(string $query): array
    {
        $response = Http::acceptJson()
            ->withHeaders([
                'Accept-Language' => 'id,en',
                'User-Agent' => 'ArenaSports venue geocoder (' . (config('app.url') ?: 'local application') . ')',
            ])
            ->connectTimeout(5)
            ->timeout(15)
            ->get('https://nominatim.openstreetmap.org/search', [
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'namedetails' => 1,
                'limit' => 10,
                'accept-language' => 'id,en',
                'q' => $query,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Nominatim HTTP ' . $response->status());
        }

        $payload = $response->json();
        if (!is_array($payload)) {
            throw new \RuntimeException('Nominatim returned an invalid JSON payload.');
        }

        $rows = [];
        foreach ($payload as $item) {
            $lat = (float) ($item['lat'] ?? 0);
            $lon = (float) ($item['lon'] ?? 0);
            if (!$this->validCoordinates($lat, $lon)) {
                continue;
            }

            $address = is_array($item['address'] ?? null) ? $item['address'] : [];
            $namedetails = is_array($item['namedetails'] ?? null) ? $item['namedetails'] : [];
            $name = $item['name'] ?? $namedetails['name'] ?? $item['display_name'] ?? 'Lokasi';

            $rows[] = [
                'name' => $name,
                'display_name' => $item['display_name'] ?? $name,
                'lat' => $lat,
                'lon' => $lon,
                'type' => $item['type'] ?? $item['class'] ?? null,
                'source' => 'Nominatim',
                'address' => $address,
            ];
        }

        return $rows;
    }

    private function appendContext(string $query, string $context): string
    {
        $parts = array_values(array_filter([$query, $context], fn ($part) => $part !== ''));
        return implode(', ', array_unique($parts));
    }

    private function expandAbbreviations(string $query): string
    {
        return trim(preg_replace([
            '/\bJl\.?\s*/iu',
            '/\bJln\.?\s*/iu',
            '/\bKec\.?\s*/iu',
            '/\bKab\.?\s*/iu',
            '/\bKota Adm\.?\s*/iu',
        ], ['Jalan ', 'Jalan ', 'Kecamatan ', 'Kabupaten ', 'Kota Administrasi '], $query));
    }

    private function simplifyAddress(string $query): string
    {
        $value = preg_replace('/\b\d{5,6}\b/u', ' ', $query);
        $parts = array_values(array_filter(array_map('trim', preg_split('/[,;]+/u', $value))));
        if (count($parts) > 4) {
            $parts = array_merge(array_slice($parts, 0, 2), array_slice($parts, -2));
        }
        return trim(implode(', ', array_unique($parts)));
    }

    private function rankAndDedupe(array $rows, string $query): array
    {
        $needle = Str::lower(Str::ascii($query));
        $tokens = array_values(array_filter(
            explode(' ', preg_replace('/[^a-z0-9]+/i', ' ', $needle)),
            fn ($token) => strlen($token) >= 3
        ));

        $unique = [];
        foreach ($rows as $row) {
            $key = round((float) $row['lat'], 5) . ',' . round((float) $row['lon'], 5);
            if (isset($unique[$key])) {
                continue;
            }

            $haystack = Str::lower(Str::ascii(
                ($row['name'] ?? '') . ' ' .
                ($row['display_name'] ?? '') . ' ' .
                json_encode($row['address'] ?? [])
            ));

            $score = 0;
            foreach ($tokens as $token) {
                if (str_contains($haystack, $token)) {
                    $score += 5;
                }
            }

            // Exact venue/street name matches rank above broad administrative matches,
            // but results are not discarded solely because the text differs.
            $name = Str::lower(Str::ascii($row['name'] ?? ''));
            if ($name !== '' && str_contains($needle, $name)) {
                $score += 12;
            }
            if (in_array(strtolower((string) ($row['type'] ?? '')), ['city', 'county', 'state', 'administrative'], true)) {
                $score -= 2;
            }

            $row['_score'] = $score;
            $unique[$key] = $row;
        }

        $ranked = array_values($unique);
        usort($ranked, fn ($a, $b) => $b['_score'] <=> $a['_score']);
        return array_map(function ($row) {
            unset($row['_score']);
            return $row;
        }, $ranked);
    }

    private function validCoordinates(float $lat, float $lon): bool
    {
        return is_finite($lat) && is_finite($lon)
            && $lat >= -90 && $lat <= 90
            && $lon >= -180 && $lon <= 180;
    }
}
