<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use App\Services\GeminiChatbotService;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function nearbyVenues(Request $request)
    {
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'include_closed' => ['nullable', 'boolean'],
        ]);

        $userLat = (float) $request->latitude;
        $userLng = (float) $request->longitude;
        $includeClosed = $request->boolean('include_closed');

        $venues = Venue::where('status', 'Aktif')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->withMin(['lapangans as min_price' => fn ($q) => $q->where(function ($inner) {
                $inner->whereNull('operational_status')->orWhere('operational_status', 'Beroperasi');
            })], 'harga')
            ->get();

        $results = [];

        foreach ($venues as $venue) {
            $isOpen = (bool) $venue->is_open_now;
            if (! $includeClosed && ! $isOpen) {
                continue;
            }

            $results[] = [
                'id' => (int) $venue->id,
                'name' => $venue->name,
                'address' => $venue->address,
                'city' => $venue->city,
                'distance' => $this->distanceKm($userLat, $userLng, (float) $venue->latitude, (float) $venue->longitude),
                'distance_km' => $this->distanceKm($userLat, $userLng, (float) $venue->latitude, (float) $venue->longitude),
                'is_open_now' => $isOpen,
                'operational_status' => $venue->operational_status,
                'operating_hours' => $venue->operating_hours_text,
                'operating_days' => $venue->operating_days_list,
                'min_price' => (int) ($venue->min_price ?? 0),
                'photo_url' => $venue->photo_url,
                'google_maps_url' => $venue->usable_google_maps_url,
                'url' => url('/user/venue/' . $venue->id),
            ];
        }

        usort($results, fn ($a, $b) => $a['distance'] <=> $b['distance']);

        return response()->json([
            'success' => true,
            'total' => count($results),
            'venues' => array_slice($results, 0, 5),
        ]);
    }

    public function reply(Request $request, GeminiChatbotService $gemini)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $lat = isset($data['latitude']) ? (float) $data['latitude'] : $request->session()->get('user_lat');
        $lng = isset($data['longitude']) ? (float) $data['longitude'] : $request->session()->get('user_lng');

        $result = $gemini->reply(
            $data['message'],
            is_numeric($lat) ? (float) $lat : null,
            is_numeric($lng) ? (float) $lng : null,
        );

        return response()->json([
            'success' => true,
            'reply' => $result['reply'] ?? '',
            'cards' => $result['cards'] ?? [],
        ]);
    }

    private function distanceKm(float $lat, float $lng, float $targetLat, float $targetLng): float
    {
        $dLat = deg2rad($targetLat - $lat);
        $dLng = deg2rad($targetLng - $lng);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($targetLat)) * sin($dLng / 2) ** 2;

        return round(6371 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a))), 2);
    }
}
