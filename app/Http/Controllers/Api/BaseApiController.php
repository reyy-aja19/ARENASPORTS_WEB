<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Lapangan;
use App\Models\OpenMatch;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BaseApiController extends Controller
{
    protected function ok(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    protected function fail(string $message, int $status = 422, mixed $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }

    protected function currentUser(Request $request): User
    {
        return $request->user();
    }

    protected function absoluteImage(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            return url($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return url('storage/'.$path);
        }

        return url($path);
    }

    protected function imageList(mixed $images): array
    {
        if (! is_array($images)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($image) => $this->absoluteImage(is_string($image) ? $image : null),
            $images
        )));
    }

    protected function distanceKm(?float $lat, ?float $lng, ?float $targetLat, ?float $targetLng): ?float
    {
        if ($lat === null || $lng === null || $targetLat === null || $targetLng === null) {
            return null;
        }

        $dLat = deg2rad($targetLat - $lat);
        $dLng = deg2rad($targetLng - $lng);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat))
            * cos(deg2rad($targetLat))
            * sin($dLng / 2) ** 2;

        return round(6371 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a))), 2);
    }

    protected function userPayload(User $user): array
    {
        return [
            'id' => (int) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'points' => (int) $user->points,
            'role' => $user->role,
            'status' => $user->status,
            'profile_photo_url' => $user->profile_photo_url,
            'email_verified' => $user->email_verified_at !== null,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    protected function venuePayload(Venue $venue, ?float $lat = null, ?float $lng = null, bool $withCourts = false): array
    {
        $courts = collect();

        if ($withCourts) {
            $courts = $venue->lapangans()
                ->where(function ($q) {
                $q->whereNull('operational_status')
                    ->orWhereIn('operational_status', ['Beroperasi', 'Perbaikan', 'Perawatan', 'Maintenance']);
            })
                ->latest()
                ->get();
        }

        $courtStats = $venue->lapangans()
            ->where(function ($q) {
                $q->whereNull('operational_status')
                    ->orWhereIn('operational_status', ['Beroperasi', 'Perbaikan', 'Perawatan', 'Maintenance']);
            })
            ->selectRaw('COUNT(*) as total, MIN(CASE WHEN harga > 0 THEN harga END) as min_price, AVG(rating) as rating')
            ->first();

        $availableCourtIds = $venue->lapangans()
            ->where(function ($q) {
                $q->whereNull('operational_status')
                    ->orWhereIn('operational_status', ['Beroperasi', 'Perbaikan', 'Perawatan', 'Maintenance']);
            })
            ->select('id');

        $reviewStats = \App\Models\Review::whereIn('lapangan_id', $availableCourtIds)
            ->where('is_visible', true)
            ->selectRaw('COUNT(*) as total, AVG(rating) as rating')
            ->first();

        $reviewCount = (int) ($reviewStats->total ?? 0);

        $venueLat = is_numeric($venue->latitude) ? (float) $venue->latitude : null;
        $venueLng = is_numeric($venue->longitude) ? (float) $venue->longitude : null;

        $activePromoCount = 0;
        $activePromoLabel = null;
        $activePromo = null;
        try {
            $activePromos = app(\App\Services\PromoService::class)->promosForVenue($venue);
            $activePromoCount = $activePromos->count();
            $firstPromo = $activePromos->first();
            $activePromoLabel = $firstPromo?->value_label;
            if ($firstPromo) {
                $activePromo = [
                    'id' => (int) $firstPromo->id,
                    'name' => $firstPromo->name,
                    'type' => $firstPromo->type,
                    'type_label' => $firstPromo->type_label,
                    'value' => (float) $firstPromo->value,
                    'max_discount' => $firstPromo->max_discount !== null ? (float) $firstPromo->max_discount : null,
                    'value_label' => $firstPromo->value_label,
                ];
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan payload venue jika promo bermasalah.
        }

        return [
            'id' => (int) $venue->id,
            'name' => $venue->name,
            'slug' => $venue->slug,
            'company_name' => $venue->company_name,
            'address' => $venue->address,
            'city' => $venue->city,
            'province' => $venue->province,
            'contact_phone' => $venue->contact_phone,
            'description' => $venue->description,
            'photo_url' => $venue->photo_url,
            'gallery' => $venue->photo_gallery_urls,
            'sports' => $venue->sports ?? [],
            'facilities' => $venue->facilities ?? [],
            'status' => $venue->status,
            'operational_status' => $venue->operational_status,
            'is_open_now' => $venue->is_open_now,
            'live_operational_label' => $venue->live_operational_label,
            'managed_by' => $venue->managed_by,
            'entity_type' => $venue->entity_type,
            'company' => $venue->company_information_available ? [
                'name' => $venue->company_name,
                'type' => $venue->business_type,
                'nib' => $venue->nib,
                'address' => $venue->company_address,
                'phone' => $venue->company_phone,
                'description' => $venue->company_description,
            ] : null,
            'operating_hours' => $venue->operating_hours_text,
            'operating_days' => $venue->operating_days_list,
            'google_maps_url' => $venue->google_maps_url,
            'latitude' => $venueLat,
            'longitude' => $venueLng,
            'distance_km' => $this->distanceKm($lat, $lng, $venueLat, $venueLng),
            'courts_count' => $withCourts
                ? $courts->count()
                : (int) ($venue->lapangans_count ?? ($courtStats->total ?? 0)),
            'min_price' => (int) ($courtStats->min_price ?? 0),
            'rating' => $reviewCount > 0
                ? round((float) $reviewStats->rating, 1)
                : round((float) ($courtStats->rating ?? 0), 1),
            'review_count' => $reviewCount,
            'has_active_promo' => $activePromoCount > 0,
            'active_promo_count' => $activePromoCount,
            'promo_label' => $activePromoLabel,
            'active_promo' => $activePromo,
            'courts' => $withCourts
                ? $courts->map(fn (Lapangan $court) => $this->courtPayload($court, $lat, $lng, true))->values()->all()
                : [],
        ];
    }

    protected function courtPayload(Lapangan $court, ?float $lat = null, ?float $lng = null, bool $withReviews = false): array
    {
        $court->loadMissing('venue');

        $latitude = $court->venue && is_numeric($court->venue->latitude)
            ? (float) $court->venue->latitude
            : (is_numeric($court->latitude) ? (float) $court->latitude : null);

        $longitude = $court->venue && is_numeric($court->venue->longitude)
            ? (float) $court->venue->longitude
            : (is_numeric($court->longitude) ? (float) $court->longitude : null);

        $payload = [
            'id' => (int) $court->id,
            'name' => $court->nama,
            'type' => $court->jenis,
            'location' => $court->display_location ?: $court->venue?->address,
            'price' => (int) $court->harga,
            'min_price' => $court->min_price,
            'rating' => (float) $court->rating,
            'status' => $court->status,
            'operational_status' => $court->operational_status ?: 'Beroperasi',
            'is_bookable' => $court->is_bookable,
            'description' => $court->deskripsi,
            'image_url' => $court->foto_url,
            'gallery_images' => $court->gallery_urls,
            'facilities' => $this->normalizeFacilityList($court->fasilitas ?? []),
            'court_facilities' => $this->normalizeFacilityList($court->court_facilities ?? $court->fasilitas ?? []),
            'area_type' => $court->area_type,
            'floor_type' => $court->floor_type,
            'price_rules' => $court->priceRules->map(fn ($rule) => [
                'label' => $rule->label,
                'day_type' => $rule->day_type,
                'days' => $rule->days,
                'start_time' => substr((string) $rule->start_time, 0, 5),
                'end_time' => substr((string) $rule->end_time, 0, 5),
                'price' => (int) $rule->price,
            ])->values()->all(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'venue_id' => $court->venue_id ? (int) $court->venue_id : null,
            'venue_name' => $court->venue?->name,
            'venue_address' => $court->venue?->address,
            'distance_km' => $this->distanceKm($lat, $lng, $latitude, $longitude),
        ];

        $availability = app(\App\Services\CourtAvailabilityService::class)->statusForDate(
            $court,
            now('Asia/Jakarta')->toDateString()
        );
        $payload['availability_status'] = $availability['availability_status'];
        $payload['is_available'] = (bool) ($availability['is_available'] ?? false);
        $payload['available_slots_today'] = (int) ($availability['available_slots'] ?? 0);
        $payload['availability_reason'] = $availability['availability_reason'];

        if ($withReviews) {
            $reviews = $court->reviews()
                ->where('is_visible', true)
                ->with('user:id,name,profile_photo')
                ->latest()
                ->get();

            $payload['review_count'] = $reviews->count();
            $payload['rating_average'] = $reviews->count() > 0
                ? round((float) $reviews->avg('rating'), 1)
                : (float) $court->rating;
            $payload['reviews'] = $reviews->map(fn ($review) => [
                'id' => (int) $review->id,
                'rating' => (int) $review->rating,
                'message' => $review->message,
                'reply_message' => $review->reply_message,
                'user_name' => $review->user?->name ?? 'Pengguna',
                'user_photo_url' => $review->user?->profile_photo_url,
                'created_at' => $review->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $payload;
    }

    protected function promoPayload(\App\Models\Promo $promo): array
    {
        $promo->loadMissing(['venue', 'venues', 'lapangans']);

        return [
            'id' => (int) $promo->id,
            'name' => $promo->name,
            'slug' => $promo->slug,
            'description' => $promo->description,
            'banner_url' => $promo->banner_url,
            'type' => $promo->type,
            'type_label' => $promo->type_label,
            'value' => (int) $promo->value,
            'value_label' => $promo->value_label,
            'max_discount' => $promo->max_discount !== null ? (int) $promo->max_discount : null,
            'min_transaction' => $promo->min_transaction !== null ? (int) $promo->min_transaction : null,
            'min_hours' => $promo->min_hours !== null ? (int) $promo->min_hours : null,
            'days' => $promo->days ?? [],
            'days_label' => $promo->days_label,
            'sports' => $promo->sports ?? [],
            'start_time' => $promo->start_time ? substr((string) $promo->start_time, 0, 5) : null,
            'end_time' => $promo->end_time ? substr((string) $promo->end_time, 0, 5) : null,
            'time_label' => $promo->time_label,
            'start_date' => $promo->start_date?->toDateString(),
            'end_date' => $promo->end_date?->toDateString(),
            'period_label' => $promo->period_label,
            'quota' => $promo->quota !== null ? (int) $promo->quota : null,
            'used_count' => (int) $promo->used_count,
            'remaining_quota' => $promo->quota !== null ? max(0, (int) $promo->quota - (int) $promo->used_count) : null,
            'is_global' => $promo->is_global,
            'venue_id' => $promo->venue_id ? (int) $promo->venue_id : null,
            'venue_name' => $promo->venue_label,
            'venue_ids' => $promo->is_global
                ? $promo->venues->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
                : ($promo->venue_id ? [(int) $promo->venue_id] : []),
            'terms' => $promo->terms,
            'status' => $promo->status,
            'display_status' => $promo->display_status,
            'url' => route('promo.show', $promo->id, false),
        ];
    }

    protected function normalizeFacilityList($value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $value = $decoded;
            } else {
                $value = preg_split('/\s*[,;\n]\s*/', $value) ?: [];
            }
        }

        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->flatMap(function ($item) {
                if (is_array($item)) {
                    return $item;
                }
                if (is_string($item)) {
                    $decoded = json_decode($item, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        return $decoded;
                    }
                    return preg_split('/\s*[,;\n]\s*/', $item) ?: [];
                }
                return [$item];
            })
            ->map(fn ($item) => trim((string) $item))
            ->filter(fn ($item) => $item !== '')
            ->unique()
            ->values()
            ->all();
    }

    protected function paymentPayload(?Payment $payment): ?array
    {
        if (! $payment) {
            return null;
        }

        return [
            'id' => (int) $payment->id,
            'method' => $payment->method,
            'amount' => (int) $payment->amount,
            'status' => $payment->status,
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'expired_at' => $payment->expired_at?->toIso8601String(),
            'transaction_id' => $payment->transaction_id,
            'midtrans_order_id' => $payment->midtrans_order_id,
            'has_snap_token' => filled($payment->snap_token),
            'booking_extension_id' => $payment->booking_extension_id
                ? (int) $payment->booking_extension_id
                : null,
        ];
    }

    protected function bookingPayload(Booking $booking, bool $withExtensions = false): array
    {
        $booking->loadMissing(['lapangan.venue', 'payment', 'payments', 'extensions.payment', 'rescheduleRequests' => fn ($q) => $q->latest()]);

        $payment = $booking->payment ?: $booking->payments->first();

        $effectiveStatus = $booking->status;
        if (! in_array($effectiveStatus, ['Dibatalkan', 'Selesai'], true)) {
            $end = \Illuminate\Support\Carbon::parse(
                $booking->booking_date?->toDateString().' '.substr((string) $booking->end_time, 0, 5)
            );
            if ($end->isPast()) {
                $effectiveStatus = 'Selesai';
            }
        }

        $court = $booking->lapangan;

        return [
            'id' => (int) $booking->id,
            'status' => $booking->status,
            'effective_status' => $effectiveStatus,
            'payment_method' => $booking->payment_method,
            'booking_date' => $booking->booking_date?->toDateString(),
            'start_time' => substr((string) $booking->start_time, 0, 5),
            'end_time' => substr((string) $booking->end_time, 0, 5),
            'hours' => (int) $booking->hours,
            'bonus_hours' => (int) $booking->bonus_hours,
            'original_price' => (int) $booking->original_price,
            'discount_amount' => (int) $booking->discount_amount,
            'total_price' => (int) $booking->total_price,
            'promo' => $booking->promo_snapshot ?: null,
            'promo_id' => $booking->promo_id ? (int) $booking->promo_id : null,
            'price_breakdown' => [
                'original_price' => (int) $booking->original_price,
                'discount_amount' => (int) $booking->discount_amount,
                'total_price' => (int) $booking->total_price,
                'bonus_hours' => (int) $booking->bonus_hours,
            ],
            'created_at' => $booking->created_at?->toIso8601String(),
            'court' => $court ? $this->courtPayload($court) : null,
            'payment' => $this->paymentPayload($payment),
            'is_paid' => $this->paymentIsPaid($payment, $booking),
            'open_match_id' => $booking->openMatch?->id,
            'has_review' => \App\Models\Review::where('user_id', $booking->user_id)
                ->where('lapangan_id', $booking->lapangan_id)
                ->exists(),
            'extensions' => $withExtensions
                ? $booking->extensions->map(fn ($extension) => [
                    'id' => (int) $extension->id,
                    'hours' => (int) $extension->hours,
                    'previous_end_time' => substr((string) $extension->previous_end_time, 0, 5),
                    'new_end_time' => substr((string) $extension->new_end_time, 0, 5),
                    'amount' => (int) $extension->amount,
                    'status' => $extension->status,
                    'payment_method' => $extension->payment_method,
                    'note' => $extension->note,
                    'created_at' => $extension->created_at?->toIso8601String(),
                    'expired_at' => $extension->expired_at?->toIso8601String(),
                    'payment' => $this->paymentPayload($extension->payment),
                ])->values()->all()
                : [],
            'reschedule_requests' => $booking->rescheduleRequests
                ->map(fn ($req) => [
                    'id' => (int) $req->id,
                    'booking_id' => (int) $req->booking_id,
                    'requested_date' => $req->requested_date?->toDateString(),
                    'requested_start_time' => substr((string) $req->requested_start_time, 0, 5),
                    'requested_end_time' => substr((string) $req->requested_end_time, 0, 5),
                    'note' => $req->note,
                    'status' => $req->status,
                    'admin_note' => $req->admin_note,
                    'processed_at' => $req->processed_at?->toIso8601String(),
                    'created_at' => $req->created_at?->toIso8601String(),
                ])->values()->all(),
        ];
    }

    protected function paymentIsPaid(?Payment $payment, ?Booking $booking = null): bool
    {
        $paidStatuses = ['lunas', 'selesai', 'settlement', 'capture', 'success'];

        if ($payment && in_array(strtolower((string) $payment->status), $paidStatuses, true)) {
            return true;
        }

        if ($booking && in_array(strtolower((string) $booking->status), $paidStatuses, true)) {
            return true;
        }

        return false;
    }

    protected function matchPayload(OpenMatch $match, ?User $user = null): array
    {
        $match->loadMissing('booking.lapangan.venue', 'booking.user', 'participants');

        $booking = $match->booking;
        $court = $booking?->lapangan;
        $venue = $court?->venue;
        $hostId = $booking?->user_id ? (int) $booking->user_id : null;

        $joined = false;
        $isHost = false;

        if ($user) {
            $isHost = $hostId === (int) $user->id;
            $joined = $isHost || DB::table('open_match_participants')
                ->where('open_match_id', $match->id)
                ->where('user_id', $user->id)
                ->exists();
        }

        return [
            'id' => (int) $match->id,
            'booking_id' => $match->booking_id ? (int) $match->booking_id : null,
            'title' => $match->title,
            'jenis' => $match->jenis,
            'registration_type' => $match->registration_type_label,
            'tanggal' => $match->tanggal?->toDateString(),
            'start_time' => substr((string) $match->start_time, 0, 5),
            'end_time' => substr((string) $match->end_time, 0, 5),
            'jumlah_pemain' => (int) $match->jumlah_pemain,
            'jumlah_bergabung' => (int) $match->jumlah_bergabung,
            'capacity' => (int) $match->jumlah_pemain,
            'capacity_unit' => $match->capacity_label,
            'remaining_slots' => $match->remaining_slots,
            'deskripsi' => $match->deskripsi,
            'status' => $match->status,
            'status_label' => $match->display_status,
            'status_tone' => $match->status_tone,
            'event_type' => 'open_match',
            'organizer' => $booking?->user?->name,
            'field_id' => $court?->id,
            'field_name' => $court?->nama,
            'venue_name' => $venue?->name,
            'venue_address' => $match->venue_address,
            'venue_latitude' => $venue?->latitude,
            'venue_longitude' => $venue?->longitude,
            'google_maps_url' => $match->maps_url,
            'google_maps_embed_url' => $match->maps_embed_url,
            'contact_phone' => $match->contact_phone,
            'contact_whatsapp' => $match->whatsapp_number,
            'contact_whatsapp_url' => $match->whatsapp_number ? ('https://wa.me/' . $match->whatsapp_number) : null,
            'participants' => $match->participants->map(fn ($participant) => [
                'id' => (int) $participant->id,
                'name' => $participant->name,
                'role' => $participant->pivot?->role ?: 'Lawan',
                'is_host' => strcasecmp((string) ($participant->pivot?->role), 'Host') === 0,
                'team_name' => $participant->pivot?->team_name,
                'member_count' => (int) ($participant->pivot?->member_count ?? 1),
            ])->values()->all(),
            'level' => $match->level,
            'biaya_per_pemain' => $match->biaya_per_pemain !== null ? (int) $match->biaya_per_pemain : null,
            'is_free' => $match->is_free,
            'booking_total_price' => $booking ? (int) $booking->total_price : null,
            'suggested_price_per_player' => $match->suggested_price_per_player,
            'image_url' => $match->cover_image_url,
            'cover_image_url' => $match->cover_image_url,
            'registration_fee' => $match->biaya_per_pemain !== null ? (int) $match->biaya_per_pemain : 0,
            'prize' => null,
            'joined' => $joined,
            'is_host' => $isHost,
            'is_full' => $match->is_full,
            'chat_available' => $joined,
            'has_started' => $match->has_started,
            'has_ended' => $match->has_ended,
        ];
    }

    protected function eventPayload(Event $event, ?User $user = null): array
    {
        $event->loadMissing('creator.venues', 'venue', 'activeRegistrations.user');

        $venue = $event->venue ?: $event->creator?->venues?->first();
        $registrations = $event->activeRegistrations;
        $registrationCount = $registrations->count();
        $userRegistration = $user
            ? $registrations->firstWhere('user_id', $user->id)
            : null;

        return [
            'id' => (int) $event->id,
            'booking_id' => null,
            'title' => $event->title,
            'jenis' => $event->jenis,
            'registration_type' => $event->registration_type_label,
            'tanggal' => $event->tanggal?->toDateString(),
            'start_time' => substr((string) $event->start_time, 0, 5),
            'end_time' => substr((string) $event->end_time, 0, 5),
            'jumlah_pemain' => (int) $event->kuota,
            'jumlah_bergabung' => $registrationCount,
            'capacity' => (int) $event->kuota,
            'capacity_unit' => $event->quota_unit,
            'remaining_quota' => $event->remaining_quota,
            'deskripsi' => $event->deskripsi,
            'status' => $event->status,
            'status_label' => $event->display_status,
            'status_tone' => $event->status_tone,
            'event_type' => 'tournament',
            'organizer' => $event->creator?->name,
            'field_id' => null,
            'field_name' => $event->lokasi,
            'venue_name' => $venue?->name ?: $event->lokasi,
            'venue_address' => $event->venue_address ?: $event->lokasi,
            'venue_latitude' => $venue?->latitude,
            'venue_longitude' => $venue?->longitude,
            'google_maps_url' => $event->maps_url,
            'google_maps_embed_url' => $event->maps_embed_url,
            'contact_phone' => $event->contact_phone,
            'contact_whatsapp' => $event->whatsapp_number,
            'image_url' => $event->cover_image_url,
            'cover_image_url' => $event->cover_image_url,
            'registration_fee' => (int) ($event->registration_fee ?? 0),
            'prize' => $event->prize,
            'registration_deadline' => $event->registration_deadline?->toDateString(),
            'registrations' => $registrations->map(fn ($registration) => [
                'id' => (int) $registration->id,
                'display_name' => $registration->display_name,
                'registration_type' => $registration->registration_type,
                'member_count' => (int) $registration->member_count,
                'status' => $registration->status,
                'is_mine' => $user ? (int) $registration->user_id === (int) $user->id : false,
            ])->values()->all(),
            'is_registered' => $userRegistration !== null,
            'registration_status' => $userRegistration?->status,
            'registration' => $userRegistration ? [
                'id' => (int) $userRegistration->id,
                'registration_type' => $userRegistration->registration_type,
                'team_name' => $userRegistration->team_name,
                'display_name' => $userRegistration->display_name,
                'captain_name' => $userRegistration->captain_name,
                'captain_phone' => $userRegistration->captain_phone,
                'member_count' => (int) $userRegistration->member_count,
                'status' => $userRegistration->status,
            ] : null,
            'joined' => $userRegistration !== null,
            'is_host' => false,
            'is_full' => $event->is_full,
            'chat_available' => false,
        ];
    }

    protected function notificationPayload($notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $extra = is_array($data['data'] ?? null) ? $data['data'] : [];

        return [
            'id' => $notification->id,
            'title' => $data['title'] ?? 'Notifikasi',
            'message' => $data['message'] ?? '',
            'url' => $data['url'] ?? null,
            'type' => $data['type'] ?? Str::afterLast((string) $notification->type, '\\'),
            'action' => $extra['action'] ?? null,
            'reference_id' => $extra['reference_id'] ?? null,
            'data' => $extra,
            'is_read' => $notification->read_at !== null,
            'time' => $notification->created_at?->diffForHumans(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }

    protected function ticketCodeFor(Booking $booking): string
    {
        return 'AS-'.str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT).'-'
            .strtoupper(substr(hash_hmac(
                'sha256',
                'booking:'.$booking->id,
                (string) config('app.key')
            ), 0, 10));
    }
}

