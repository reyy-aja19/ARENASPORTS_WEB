<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\BookingRescheduleRequest;
use App\Models\Lapangan;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\Redemption;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ArenaUserNotification;
use App\Services\PromoService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingController extends BaseApiController
{
    public function index(Request $request)
    {
        $user = $this->currentUser($request);

        $query = Booking::with(['lapangan.venue', 'payment', 'payments', 'extensions.payment', 'rescheduleRequests' => fn ($q) => $q->latest(), 'openMatch'])
            ->where('user_id', $user->id);

        $scope = (string) $request->query('scope', 'all');

        if ($scope === 'active') {
            $query->whereIn('status', ['Menunggu', 'DP', 'Lunas', 'Selesai']);
        } elseif ($scope === 'completed') {
            $query->whereIn('status', ['Selesai', 'Dibatalkan']);
        }

        $bookings = $query->latest()->get()
            ->map(fn (Booking $booking) => $this->bookingPayload($booking, true))
            ->values();

        return $this->ok([
            'bookings' => $bookings,
            'total' => $bookings->count(),
        ]);
    }

    public function eligible(Request $request)
    {
        $user = $this->currentUser($request);

        $bookings = Booking::with(['lapangan.venue', 'payment'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['DP', 'Lunas'])
            ->whereDate('booking_date', '>=', today())
            ->whereDoesntHave('openMatch', function ($query) {
                $query->whereIn('status', ['Open', 'Penuh']);
            })
            ->orderBy('booking_date')
            ->get()
            ->filter(fn (Booking $booking) => Carbon::parse(
                $booking->booking_date?->toDateString().' '.$booking->start_time
            )->isFuture())
            ->map(fn (Booking $booking) => $this->bookingPayload($booking))
            ->values();

        return $this->ok(['bookings' => $bookings]);
    }

    public function show(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);

        $booking->load(['rescheduleRequests' => fn ($q) => $q->latest()]);

        return $this->ok([
            'booking' => $this->bookingPayload($booking, true),
        ]);
    }

    /**
     * Mengajukan reschedule booking yang sudah Lunas (butuh persetujuan admin venue).
     */
    public function reschedule(Request $request, Booking $booking)
    {
        $user = $this->currentUser($request);
        $this->authorizeOwner($request, $booking);

        $booking->loadMissing(['lapangan.venue.owner', 'slots', 'payment']);

        $bookingStart = Carbon::parse($booking->booking_date?->toDateString().' '.substr((string) $booking->start_time, 0, 5), 'Asia/Jakarta');
        $nowWib = Carbon::now('Asia/Jakarta');
        if ($nowWib->greaterThanOrEqualTo($bookingStart)) {
            throw ValidationException::withMessages([
                'booking' => 'Reschedule tidak dapat dilakukan karena jadwal booking kamu sudah dimulai atau terlewat.',
            ]);
        }

        if (! $booking->is_paid || strtolower((string) $booking->effective_status) !== 'lunas') {
            throw ValidationException::withMessages([
                'booking' => 'Reschedule hanya bisa diajukan untuk booking yang sudah Lunas.',
            ]);
        }

        BookingRescheduleRequest::expireOverduePending([$booking->id]);

        $hasPending = BookingRescheduleRequest::where('booking_id', $booking->id)
            ->where('status', 'Menunggu')
            ->exists();
        if ($hasPending) {
            throw ValidationException::withMessages([
                'booking' => 'Masih ada pengajuan reschedule yang menunggu persetujuan admin venue.',
            ]);
        }

        $data = $request->validate([
            'requested_date' => ['required', 'date', 'after_or_equal:today'],
            'requested_start_time' => ['required', 'date_format:H:i'],
            'requested_end_time' => ['required', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'requested_date.after_or_equal' => 'Tanggal booking yang dipilih sudah berlalu. Silakan pilih tanggal lain.',
        ]);

        $newDate = $data['requested_date'];
        $nowWib = Carbon::now('Asia/Jakarta');
        if ($newDate < $nowWib->toDateString()) {
            throw ValidationException::withMessages([
                'requested_date' => 'Tanggal booking yang dipilih sudah berlalu. Silakan pilih tanggal lain.',
            ]);
        }

        $startTs = strtotime($data['requested_start_time']);
        $endTs = strtotime($data['requested_end_time']);
        if ($endTs === false || $startTs === false) {
            throw ValidationException::withMessages([
                'requested_start_time' => 'Format jam reschedule tidak valid. Silakan pilih jam yang tersedia.',
            ]);
        }
        if ($endTs <= $startTs) {
            $endTs += 24 * 3600;
        }

        $expectedSeconds = max(1, (int) $booking->hours) * 3600;
        if (($endTs - $startTs) !== $expectedSeconds) {
            throw ValidationException::withMessages([
                'requested_end_time' => 'Jam yang dipilih tidak sesuai dengan durasi booking awal Anda ('.max(1, (int) $booking->hours).' jam). Silakan pilih rentang waktu selama '.max(1, (int) $booking->hours).' jam.',
            ]);
        }

        if ($newDate === $nowWib->toDateString() && $startTs <= strtotime($nowWib->format('H:i'))) {
            throw ValidationException::withMessages([
                'requested_start_time' => 'Reschedule tidak dapat dilakukan karena jadwal yang kamu pilih sudah lewat. Silakan pilih waktu yang akan datang.',
            ]);
        }

        $lapangan = $booking->lapangan;
        $venue = $lapangan?->venue;
        $pricing = app(\App\Services\CourtPricingService::class);
        $open = $venue?->opening_time ? substr((string) $venue->opening_time, 0, 5) : null;
        $close = $venue?->closing_time ? substr((string) $venue->closing_time, 0, 5) : null;
        $hoursText = ($open && $close)
            ? $open.' s.d. '.$close.' WIB'
            : (((string) ($venue?->operating_hours_text ?? '')) ?: 'jam operasional venue');

        if ($open && $close && $newDate === $nowWib->toDateString()) {
            $closeMinutes = ((int) substr($close, 0, 2) * 60) + (int) substr($close, 3, 2);
            $openMinutes = ((int) substr($open, 0, 2) * 60) + (int) substr($open, 3, 2);
            if ($closeMinutes > $openMinutes) {
                $nowMinutes = ((int) $nowWib->format('H')) * 60 + (int) $nowWib->format('i');
                if ($nowMinutes >= $closeMinutes) {
                    throw ValidationException::withMessages([
                        'requested_start_time' => 'Reschedule tidak dapat dilakukan karena sudah melewati jam operasional venue ('.$hoursText.'). Silakan pilih tanggal lain atau jadwal pada jam operasional.',
                    ]);
                }
            }
        }

        if (! $pricing->isOperatingDay($venue, $newDate)) {
            $daysText = $venue?->operating_days_text ?: 'Setiap hari';
            throw ValidationException::withMessages([
                'requested_date' => 'Tidak bisa reschedule karena venue tutup pada tanggal yang dipilih. Hari operasional venue: '.$daysText.'. Silakan pilih tanggal lain.',
            ]);
        }
        if (! $pricing->withinOperatingHours($venue, $data['requested_start_time'], max(1, (int) $booking->hours))) {
            $endStr = $data['requested_end_time'];
            $startMinutes = ((int) substr($data['requested_start_time'], 0, 2) * 60) + (int) substr($data['requested_start_time'], 3, 2);
            $endMinutes = ((int) substr($endStr, 0, 2) * 60) + (int) substr($endStr, 3, 2);
            $openMinutes = $open ? (((int) substr($open, 0, 2) * 60) + (int) substr($open, 3, 2)) : null;
            $closeMinutes = $close ? (((int) substr($close, 0, 2) * 60) + (int) substr($close, 3, 2)) : null;
            if ($openMinutes !== null && $startMinutes < $openMinutes) {
                throw ValidationException::withMessages([
                    'requested_start_time' => 'Jadwal yang kamu pilih berada di luar jam operasional venue. Jam mulai ('.$data['requested_start_time'].' WIB) lebih awal dari jam buka. Silakan pilih jadwal antara pukul '.$hoursText.'.',
                ]);
            }
            if ($openMinutes !== null && $closeMinutes !== null) {
                $closeAdj = $closeMinutes;
                if ($closeAdj <= $openMinutes) {
                    $closeAdj += 24 * 60; // 00:00 = 24:00 / tutup lintas hari
                }
                $endAdj = $endMinutes;
                if ($endAdj <= $startMinutes) {
                    $endAdj += 24 * 60;
                }
                if ($endAdj > $closeAdj) {
                    $maxStart = $closeAdj - (max(1, (int) $booking->hours) * 60);
                    $maxStartLabel = sprintf('%02d:%02d', intdiv((($maxStart % 1440) + 1440) % 1440, 60), (($maxStart % 1440) + 1440) % 60);
                    throw ValidationException::withMessages([
                        'requested_end_time' => 'Jadwal reschedule melebihi jam tutup venue. Untuk durasi '.max(1, (int) $booking->hours).' jam, jam mulai maksimal adalah '.$maxStartLabel.' WIB (jam operasional '.$hoursText.').',
                    ]);
                }
            }
            throw ValidationException::withMessages([
                'requested_start_time' => 'Jadwal yang kamu pilih berada di luar jam operasional venue. Silakan pilih jadwal antara pukul '.$hoursText.'.',
            ]);
        }

        $slotItems = [];
        $cursor = $startTs;
        for ($i = 0; $i < max(1, (int) $booking->hours); $i++) {
            $slotItems[] = [
                'start_time' => date('H:i', $cursor + ($i * 3600)),
                'end_time' => date('H:i', $cursor + (($i + 1) * 3600)),
            ];
        }

        $conflict = $this->bookingSlotsConflict((int) $booking->lapangan_id, $newDate, $slotItems, (int) $booking->id);
        if ($conflict) {
            throw ValidationException::withMessages([
                'requested_date' => 'Jadwal yang kamu pilih sudah dipesan pengguna lain. Silakan pilih waktu yang tersedia.',
            ]);
        }

        try {
            $reschedule = \Illuminate\Support\Facades\DB::transaction(function () use ($booking, $user, $newDate, $data) {
                Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

                $hasPending = BookingRescheduleRequest::where('booking_id', $booking->id)
                    ->where('status', 'Menunggu')
                    ->lockForUpdate()
                    ->exists();
                if ($hasPending) {
                    throw \RuntimeException('Masih ada pengajuan reschedule yang menunggu persetujuan admin venue.');
                }

                return BookingRescheduleRequest::create([
                    'booking_id' => $booking->id,
                    'user_id' => $user->id,
                    'requested_date' => $newDate,
                    'requested_start_time' => $data['requested_start_time'],
                    'requested_end_time' => $data['requested_end_time'],
                    'note' => $data['note'] ?? null,
                    'status' => 'Menunggu',
                ]);
            });
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['booking' => $e->getMessage()]);
        }

        $venueOwner = $lapangan?->venue?->owner ?? User::find($lapangan?->owner_admin_id ?? 0);
        if ($venueOwner && (int) $venueOwner->id !== (int) $user->id) {
            try {
                $venueOwner->notify(new ArenaUserNotification(
                    'Pengajuan Reschedule Booking',
                    'User '.($user->name ?? 'User').' mengajukan reschedule booking #'.$booking->id.' ('.($lapangan?->nama ?? 'Lapangan').') ke '.Carbon::parse($newDate)->format('d M Y').' '.$data['requested_start_time'].'-'.$data['requested_end_time'].'.',
                    route('admin.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $reschedule->id, 'booking_id' => (string) $booking->id, 'action' => 'reschedule_requested_admin']
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->ok([
            'reschedule' => [
                'id' => (int) $reschedule->id,
                'booking_id' => (int) $reschedule->booking_id,
                'requested_date' => $reschedule->requested_date?->toDateString(),
                'requested_start_time' => substr((string) $reschedule->requested_start_time, 0, 5),
                'requested_end_time' => substr((string) $reschedule->requested_end_time, 0, 5),
                'note' => $reschedule->note,
                'status' => $reschedule->status,
                'created_at' => $reschedule->created_at?->toIso8601String(),
            ],
        ], 'Pengajuan reschedule berhasil dikirim. Menunggu persetujuan admin venue.', 201);
    }

    private function bookingSlotsConflict(int $lapanganId, string $date, array $slotItems, int $excludeBookingId): ?string
    {
        $venueId = (int) (\App\Models\Lapangan::whereKey($lapanganId)->value('venue_id') ?? 0);

        foreach ($slotItems as $slot) {
            $start = $slot['start_time'];
            $end = $slot['end_time'];
            $conflict = Booking::where('lapangan_id', $lapanganId)
                ->whereDate('booking_date', $date)
                ->where('id', '!=', $excludeBookingId)
                ->whereNotIn('status', ['Dibatalkan'])
                ->where(function ($q) use ($start, $end) {
                    $q->where('start_time', '<', $end)->where('end_time', '>', $start);
                })
                ->exists();

            if ($conflict) {
                return 'Slot '.$start.'-'.$end.' sudah dibooking pada tanggal tersebut.';
            }

            if ($venueId > 0) {
                $venueConflict = Booking::whereDate('booking_date', $date)
                    ->where('id', '!=', $excludeBookingId)
                    ->whereNotIn('status', ['Dibatalkan'])
                    ->whereHas('lapangan', fn ($q) => $q->where('venue_id', $venueId))
                    ->where(function ($q) use ($start, $end) {
                        $q->where('start_time', '<', $end)->where('end_time', '>', $start);
                    })
                    ->exists();

                if ($venueConflict) {
                    return 'Slot '.$start.'-'.$end.' sudah dibooking pada tanggal tersebut.';
                }
            }
        }

        return null;
    }

    public function store(Request $request)
    {
        $user = $this->currentUser($request);

        $data = $request->validate([
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'selected_slots' => ['required_without:start_time', 'nullable', 'array', 'min:1', 'max:12'],
            'selected_slots.*' => ['date_format:H:i'],
            'start_time' => ['required_without:selected_slots', 'nullable', 'date_format:H:i'],
            'hours' => ['required_without:selected_slots', 'nullable', 'integer', 'min:1', 'max:8'],
            'payment_method' => ['required', Rule::in(['Midtrans', 'Cash'])],
            'discount_voucher_id' => ['nullable', 'integer', 'exists:redemptions,id'],
            'promo_id' => ['nullable'],
        ]);

        $promoInput = $data['promo_id'] ?? null;
        $promoId = null;
        if ($promoInput !== null && $promoInput !== '') {
            if ($promoInput === 'auto') {
                $promoId = 'auto';
            } elseif (is_numeric($promoInput) && (int) $promoInput > 0) {
                $promoId = (int) $promoInput;
            } else {
                throw ValidationException::withMessages(['promo_id' => 'Promo tidak valid.']);
            }
        }

        if (!empty($data['discount_voucher_id']) && $promoId !== null) {
            throw ValidationException::withMessages([
                'promo_id' => 'Promo tidak dapat digabung dengan voucher. Pilih salah satu.',
            ]);
        }

        /** @var Lapangan $lapangan */
        $lapangan = Lapangan::with('venue')->findOrFail($data['lapangan_id']);

        if (! $lapangan->is_bookable) {
            $reason = $lapangan->isUnderMaintenance()
                ? 'Lapangan sedang dalam perbaikan dan belum dapat dibooking.'
                : 'Lapangan tidak tersedia atau venue belum aktif.';
            return $this->fail($reason, 422);
        }

        $pricing = app(\App\Services\CourtPricingService::class);

        if (!$pricing->isOperatingDay($lapangan->venue, $data['booking_date'])) {
            throw ValidationException::withMessages([
                'booking_date' => 'Venue tidak beroperasi pada hari tersebut.',
            ]);
        }

        $selectedSlots = collect($data['selected_slots'] ?? [])
            ->filter()
            ->map(fn ($s) => substr((string) $s, 0, 5))
            ->unique()
            ->sort()
            ->values();

        if ($selectedSlots->isEmpty() && !empty($data['start_time'])) {
            $startMin = ((int) substr((string) $data['start_time'], 0, 2)) * 60 + ((int) substr((string) $data['start_time'], 3, 2));
            $hoursCountInput = max(1, (int) ($data['hours'] ?? 1));
            for ($i = 0; $i < $hoursCountInput; $i++) {
                $m = $startMin + ($i * 60);
                $selectedSlots->push(str_pad((string) intdiv($m, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT));
            }
            $selectedSlots = $selectedSlots->unique()->sort()->values();
        }

        if ($selectedSlots->isEmpty()) {
            throw ValidationException::withMessages([
                'selected_slots' => 'Pilih minimal satu jam booking.',
            ]);
        }

        $slotItems = [];
        $nowMinutes = ((int) now('Asia/Jakarta')->format('H')) * 60 + (int) now('Asia/Jakarta')->format('i');
        $isToday = $data['booking_date'] === now('Asia/Jakarta')->toDateString();
        foreach ($selectedSlots as $slotStart) {
            $slotStartMin = ((int) substr($slotStart, 0, 2)) * 60 + ((int) substr($slotStart, 3, 2));
            $slotEndMin = $slotStartMin + 60;
            $slotEnd = str_pad((string) intdiv($slotEndMin, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($slotEndMin % 60), 2, '0', STR_PAD_LEFT);

            if ($isToday && $slotStartMin <= $nowMinutes) {
                throw ValidationException::withMessages([
                    'selected_slots' => 'Jam ' . $slotStart . ' sudah berlalu. Pilih jam lain.',
                ]);
            }

            if (!$pricing->withinOperatingHours($lapangan->venue, $slotStart, 1)) {
                throw ValidationException::withMessages([
                    'selected_slots' => 'Jam ' . $slotStart . ' di luar jam operasional venue.',
                ]);
            }

            $quote = $pricing->quote($lapangan, $data['booking_date'], $slotStart, 1);
            $price = (int) ($quote['items'][0]['price'] ?? $lapangan->harga ?? 0);
            if ($price <= 0) {
                throw ValidationException::withMessages([
                    'selected_slots' => 'Harga lapangan belum tersedia untuk jam ' . $slotStart . '.',
                ]);
            }

            $slotItems[] = [
                'start_time' => $slotStart,
                'end_time' => $slotEnd,
                'price' => $price,
            ];
        }

        $firstStart = $slotItems[0]['start_time'];
        $lastEnd = collect($slotItems)->pluck('end_time')->sort()->last();
        $totalPrice = (int) collect($slotItems)->sum('price');
        $hoursCount = count($slotItems);
        $endTime = $lastEnd; // compat for downstream code

        $conflict = $this->bookingSlotsConflict((int) $lapangan->id, $data['booking_date'], $slotItems, 0);
        if ($conflict) {
            throw ValidationException::withMessages([
                'selected_slots' => $conflict,
            ]);
        }

        $booking = DB::transaction(function () use ($user, $lapangan, $data, $slotItems, $firstStart, $lastEnd, $totalPrice, $hoursCount, $promoId) {
            Lapangan::whereKey($lapangan->id)->lockForUpdate()->firstOrFail();

            $conflictNow = $this->bookingSlotsConflict((int) $lapangan->id, $data['booking_date'], $slotItems, 0);
            if ($conflictNow) {
                throw ValidationException::withMessages([
                    'selected_slots' => $conflictNow,
                ]);
            }

            $originalTotal = (int) $totalPrice;
            $discountAmount = 0;
            $bonusHours = 0;
            $bonusSlots = [];
            $effectiveEndTime = $lastEnd;
            $appliedVoucher = null;
            $appliedPromo = null;
            $promoQuote = null;

            if ($promoId !== null) {
                $promoService = app(PromoService::class);
                $slotStarts = collect($slotItems)->pluck('start_time')->all();

                $promoQuote = $promoService->quote(
                    $lapangan,
                    $data['booking_date'],
                    $slotStarts,
                    $promoId === 'auto' ? null : (int) $promoId
                );

                if (empty($promoQuote['promo_id'])) {
                    throw ValidationException::withMessages([
                        'promo_id' => $promoId === 'auto'
                            ? 'Belum ada promo yang memenuhi syarat untuk jadwal ini.'
                            : 'Promo tidak memenuhi syarat untuk jadwal ini.',
                    ]);
                }

                $appliedPromo = $promoQuote['promo'];
                $discountAmount = (int) $promoQuote['discount'];
                $totalPrice = (int) $promoQuote['total'];
                $originalTotal = (int) $promoQuote['original_total'];
                $bonusHours = (int) $promoQuote['bonus_hours'];
                $bonusSlots = $promoQuote['bonus_slots'];

                if ($bonusSlots !== []) {
                    $effectiveEndTime = collect($bonusSlots)->pluck('end_time')->sort()->last();

                    foreach ($bonusSlots as $bonusSlot) {
                        if ($this->hasOverlap($lapangan->id, $data['booking_date'], $bonusSlot['start_time'], $bonusSlot['end_time'])) {
                            throw ValidationException::withMessages([
                                'promo_id' => 'Slot bonus promo tidak tersedia. Pilih jadwal lain atau hapus promo.',
                            ]);
                        }
                    }
                }
            }

            if (!empty($data['discount_voucher_id'])) {
                $appliedVoucher = Redemption::with('reward')
                    ->whereKey($data['discount_voucher_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$appliedVoucher || (int) $appliedVoucher->user_id !== (int) $user->id) {
                    throw ValidationException::withMessages(['discount_voucher_id' => 'Voucher tidak valid.']);
                }
                if ($appliedVoucher->used_at || !in_array($appliedVoucher->status, ['Menunggu Verifikasi', 'Terverifikasi', 'Aktif'], true)) {
                    throw ValidationException::withMessages(['discount_voucher_id' => 'Voucher sudah digunakan atau tidak aktif.']);
                }
                if ($appliedVoucher->expires_at && $appliedVoucher->expires_at->isPast()) {
                    $appliedVoucher->update(['status' => 'Kedaluwarsa']);
                    throw ValidationException::withMessages(['discount_voucher_id' => 'Voucher sudah kedaluwarsa.']);
                }
                $reward = $appliedVoucher->reward;
                if (!$reward || $reward->type !== 'discount_voucher') {
                    throw ValidationException::withMessages(['discount_voucher_id' => 'Voucher yang dipilih bukan voucher diskon.']);
                }
                $rewardVenueId = (int) ($appliedVoucher->venue_id ?? $reward->venue_id ?? 0);
                $lapanganVenueId = (int) ($lapangan->venue_id ?? 0);
                if ($rewardVenueId !== 0 && $rewardVenueId !== $lapanganVenueId) {
                    throw ValidationException::withMessages(['discount_voucher_id' => 'Voucher ini tidak berlaku untuk venue/lapangan ini.']);
                }
                $percent = max(1, min(100, (int) ($reward->discount_percent ?? 0)));
                $discountAmount = (int) floor($originalTotal * $percent / 100);
                $totalPrice = max(0, $originalTotal - $discountAmount);
            }

            $isFreePaid = $totalPrice <= 0 && ($appliedVoucher !== null || $appliedPromo !== null);
            $freeMethod = $appliedPromo !== null && $appliedVoucher === null ? 'Promo' : 'Voucher';
            $paymentMethod = $isFreePaid ? $freeMethod : $data['payment_method'];
            $status = $isFreePaid ? 'Lunas' : 'Menunggu';
            $paymentStatus = $isFreePaid ? 'Lunas' : 'Menunggu';

            $discountSource = null;
            $venueDiscountAmount = 0;
            $platformDiscountAmount = 0;
            if ($appliedPromo && $discountAmount > 0) {
                $discountSource = $appliedPromo->venue_id ? 'venue_promo' : 'platform_promo';
                if ($discountSource === 'platform_promo') {
                    $platformDiscountAmount = $discountAmount;
                } else {
                    $venueDiscountAmount = $discountAmount;
                }
            } elseif ($appliedVoucher && $discountAmount > 0) {
                $reward = $appliedVoucher->reward;
                $isPlatformVoucher = ! ((int) ($appliedVoucher->venue_id ?? $reward?->venue_id ?? 0) > 0);
                $discountSource = $isPlatformVoucher ? 'platform_voucher' : 'venue_voucher';
                if ($isPlatformVoucher) {
                    $platformDiscountAmount = $discountAmount;
                } else {
                    $venueDiscountAmount = $discountAmount;
                }
            }

            $booking = Booking::create([
                'user_id' => $user->id,
                'lapangan_id' => $lapangan->id,
                'promo_id' => $appliedPromo?->id,
                'payment_method' => $paymentMethod,
                'booking_date' => $data['booking_date'],
                'start_time' => $firstStart,
                'end_time' => $effectiveEndTime,
                'hours' => (int) $hoursCount,
                'bonus_hours' => $bonusHours,
                'original_price' => $originalTotal,
                'discount_amount' => $discountAmount,
                'discount_source' => $discountSource,
                'venue_discount_amount' => $venueDiscountAmount,
                'platform_discount_amount' => $platformDiscountAmount,
                'total_price' => $totalPrice,
                'status' => $status,
            ]);

            // Simpan detail slot agar availability/riwayat konsisten (termasuk multi-slot non-berurutan).
            foreach ($slotItems as $slot) {
                $booking->slots()->create([
                    'slot_date' => $data['booking_date'],
                    'start_time' => substr((string) $slot['start_time'], 0, 5),
                    'end_time' => substr((string) $slot['end_time'], 0, 5),
                    'price' => (int) ($slot['price'] ?? 0),
                ]);
            }

            foreach ($bonusSlots as $bonusSlot) {
                $booking->slots()->create([
                    'slot_date' => $data['booking_date'],
                    'start_time' => substr((string) $bonusSlot['start_time'], 0, 5),
                    'end_time' => substr((string) $bonusSlot['end_time'], 0, 5),
                    'price' => 0,
                ]);
            }

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'method' => $paymentMethod,
                'amount' => $totalPrice,
                'status' => $paymentStatus,
                'expired_at' => $isFreePaid
                    ? null
                    : now()->addMinutes(
                        $paymentMethod === 'Cash'
                            ? (int) config('payments.booking_cash_ttl_minutes', 30)
                            : (int) config('payments.booking_midtrans_ttl_minutes', 15)
                    ),
                'paid_at' => $isFreePaid ? now() : null,
                'transaction_id' => $isFreePaid ? strtoupper($freeMethod === 'Promo' ? 'PROMO-' : 'VOUCHER-').strtoupper(Str::random(8)) : null,
            ]);

            if ($appliedVoucher) {
                $appliedVoucher->update([
                    'used_at' => now(),
                    'used_on_booking_id' => $booking->id,
                    'discount_amount' => $discountAmount,
                    'status' => 'Terpakai',
                ]);
            }

            if ($appliedPromo && $promoQuote !== null) {
                app(PromoService::class)->reserve($appliedPromo, $booking, $promoQuote);
                $booking->refresh();
            }

            $user->notify(new ArenaUserNotification(
                $isFreePaid ? 'Booking Berhasil ('.$freeMethod.')' : 'Booking Berhasil Dibuat',
                'Booking lapangan '.($lapangan->nama ?? '').' untuk '.$data['booking_date']
                    .($isFreePaid ? ' berhasil dikonfirmasi menggunakan '.strtolower($freeMethod).' diskon.' : ' berhasil dibuat dan menunggu pembayaran/konfirmasi.'),
                route('user.payments', [], false),
                'booking',
                false,
                ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => $isFreePaid ? 'booking_confirmed' : 'booking_created']
            ));

            $venueOwner = $lapangan->venue?->owner ?? User::find($lapangan->owner_admin_id);

            $adminRecipients = collect();
            if ($venueOwner && $venueOwner->role === 'venue_admin') {
                $adminRecipients->push($venueOwner);
            } elseif (!$venueOwner) {
                $adminRecipients = User::where('role', 'superadmin')->where('status', 'Aktif')->get();
            }

            $paymentNote = match ($booking->payment_method) {
                'Cash' => ' Pembayaran tunai di venue dan perlu dikonfirmasi admin.',
                'Midtrans' => ' Menunggu pembayaran online Midtrans.',
                'Promo' => ' Booking dikonfirmasi otomatis dengan promo.',
                'Voucher' => ' Booking dikonfirmasi otomatis dengan voucher.',
                default => '',
            };

            foreach ($adminRecipients->unique('id') as $adminRecipient) {
                $adminRecipient->notify(new ArenaUserNotification(
                    'Booking Baru Masuk',
                    'Ada booking baru untuk lapangan '.($lapangan->nama ?? '-').' pada '.$data['booking_date'].'.'.$paymentNote,
                    route('admin.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'booking_created_admin']
                ));
            }

            return $booking;
        });

        $booking->load(['lapangan.venue', 'payment']);

        try {
            BookingRescheduleRequest::autoRejectConflictingReschedules(
                (int) $booking->lapangan_id,
                (string) $booking->booking_date?->toDateString(),
                substr((string) $booking->start_time, 0, 5),
                substr((string) $booking->end_time, 0, 5),
                (int) $booking->id
            );
        } catch (\Throwable $e) { report($e); }

        $requiresPayment = $booking->payment_method === 'Midtrans'
            && strtolower((string) ($booking->payment?->status ?? '')) !== 'lunas'
            && strtolower((string) $booking->status) !== 'lunas';

        return $this->ok([
            'booking' => $this->bookingPayload($booking),
            'requires_payment' => $requiresPayment,
        ], $requiresPayment
            ? 'Booking berhasil dibuat. Lanjutkan pembayaran melalui Midtrans.'
            : (strtolower((string) $booking->payment_method) === 'promo'
                ? 'Booking berhasil dibuat dan dikonfirmasi dengan promo.'
                : ($booking->payment_method === 'Cash'
                    ? 'Booking berhasil dibuat. Pembayaran tunai dilakukan di venue dan harus dikonfirmasi Admin Venue.'
                    : 'Booking berhasil dibuat dan dikonfirmasi dengan voucher.')), 201);
    }

    public function cancel(Request $request, Booking $booking)
    {
        $user = $this->currentUser($request);
        $this->authorizeOwner($request, $booking);

        $booking = DB::transaction(function () use ($booking, $user) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $locked->loadMissing('payment', 'payments', 'lapangan.venue.owner');

            $effectiveStatus = $locked->status;
            if (! in_array($effectiveStatus, ['Dibatalkan', 'Selesai'], true)) {
                $end = Carbon::parse(
                    $locked->booking_date?->toDateString().' '.substr((string) $locked->end_time, 0, 5)
                );
                if ($end->isPast()) {
                    $effectiveStatus = 'Selesai';
                }
            }

            $alreadyPaid = Payment::where('booking_id', $locked->id)
                ->whereNull('booking_extension_id')
                ->whereIn(DB::raw('LOWER(status)'), ['lunas', 'selesai', 'settlement', 'capture', 'success'])
                ->exists();

            $bookingStart = Carbon::parse($locked->booking_date?->toDateString().' '.substr((string) $locked->start_time, 0, 5));

            if ($alreadyPaid || $locked->is_paid || ! in_array($effectiveStatus, ['Menunggu'], true) || now()->greaterThanOrEqualTo($bookingStart)) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking ini tidak bisa dibatalkan. Booking yang sudah dibayar tidak dapat dibatalkan.',
                ]);
            }

            $locked->update(['status' => 'Dibatalkan']);

            Payment::where('booking_id', $locked->id)
                ->whereNull('booking_extension_id')
                ->whereNotIn(DB::raw('LOWER(status)'), ['lunas', 'selesai', 'settlement', 'capture', 'success'])
                ->update(['status' => 'Gagal']);

            app(\App\Services\BookingExpiryService::class)->restoreVoucherForBooking((int) $locked->id);
            app(PromoService::class)->releaseForBooking($locked);

            try {
                $user->notify(new ArenaUserNotification(
                    'Booking Dibatalkan',
                    'Booking lapangan '.($locked->lapangan?->nama ?? '').' pada '.optional($locked->booking_date)->format('d M Y').' berhasil dibatalkan.',
                    route('user.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $locked->id, 'booking_id' => (string) $locked->id, 'action' => 'booking_cancelled']
                ));

                $venueOwner = $locked->lapangan?->venue?->owner ?? User::find($locked->lapangan?->owner_admin_id ?? 0);
                if ($venueOwner && (int) $venueOwner->id !== (int) $user->id) {
                    $venueOwner->notify(new ArenaUserNotification(
                        'Booking Dibatalkan User',
                        'Booking #'.$locked->id.' lapangan '.($locked->lapangan?->nama ?? '-').' dibatalkan oleh user.',
                        route('admin.bookings', [], false),
                        'booking',
                        false,
                        ['reference_id' => (string) $locked->id, 'booking_id' => (string) $locked->id, 'action' => 'booking_cancelled_admin']
                    ));
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return $locked->fresh();
        });

        return $this->ok([
            'booking' => $this->bookingPayload($booking, true),
        ], 'Booking berhasil dibatalkan.');
    }

    public function ticket(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);

        $booking->load(['lapangan.venue', 'payment', 'user']);

        if (! $this->paymentIsPaid($booking->payment, $booking)) {
            return $this->fail('Tiket hanya tersedia setelah pembayaran lunas.', 403);
        }

        return $this->ok([
            'booking' => $this->bookingPayload($booking),
            'ticket_code' => $this->ticketCodeFor($booking),
            'qr_payload' => $this->ticketCodeFor($booking),
        ]);
    }

    public function review(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);
        $booking->loadMissing('payment');

        $status = strtolower((string) $booking->status);
        $paymentStatus = strtolower((string) ($booking->payment?->status ?? ''));
        $isPaid = $this->paymentIsPaid($booking->payment, $booking) || in_array($paymentStatus, ['lunas', 'settlement', 'capture', 'success', 'selesai'], true) || $status === 'lunas';
        $isValidStatus = in_array($status, ['lunas', 'selesai'], true);
        $bookingEnd = Carbon::parse($booking->booking_date?->toDateString() . ' ' . substr((string) $booking->end_time, 0, 5));

        if (! $isPaid || ! $isValidStatus || $bookingEnd->isFuture()) {
            return $this->fail('Review hanya bisa diberikan setelah pembayaran lunas dan waktu bermain selesai.', 422);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'max:1500'],
        ]);

        $hasBookingIdColumn = \Illuminate\Support\Facades\Schema::hasColumn('reviews', 'booking_id');

        if ($hasBookingIdColumn) {
            if (Review::where('booking_id', $booking->id)->exists()) {
                return $this->fail('Booking ini sudah pernah direview.', 422);
            }

            Review::create([
                'booking_id' => $booking->id,
                'user_id' => $request->user()->id,
                'lapangan_id' => $booking->lapangan_id,
                'rating' => $data['rating'],
                'message' => $data['message'],
            ]);
        } else {
            $existing = Review::where('user_id', $request->user()->id)
                ->where('lapangan_id', $booking->lapangan_id)
                ->first();

            if ($existing) {
                return $this->fail('Anda sudah memberikan review untuk lapangan ini.', 422);
            }

            Review::create([
                'user_id' => $request->user()->id,
                'lapangan_id' => $booking->lapangan_id,
                'rating' => $data['rating'],
                'message' => $data['message'],
            ]);
        }

        $averageRating = Review::where('lapangan_id', $booking->lapangan_id)
            ->where('is_visible', true)
            ->avg('rating');

        \App\Models\Lapangan::whereKey($booking->lapangan_id)->update([
            'rating' => round((float) ($averageRating ?? 0), 2),
        ]);

        return $this->ok(null, 'Review berhasil dikirim.');
    }

    public function extension(Request $request, Booking $booking)
    {
        $user = $this->currentUser($request);

        $this->authorizeOwner($request, $booking);

        $data = $request->validate([
            'hours' => ['required', 'integer', 'min:1', 'max:8'],
            'payment_method' => ['nullable', Rule::in(['Midtrans', 'Tunai', 'Cash', 'midtrans', 'tunai', 'cash'])],
            'playtime_voucher_id' => ['nullable', 'integer', 'exists:redemptions,id'],
        ]);

        $voucherId = $data['playtime_voucher_id'] ?? null;
        $requestedMethod = strtolower((string) ($data['payment_method'] ?? 'midtrans'));
        $paymentMethod = $voucherId
            ? 'Voucher'
            : (in_array($requestedMethod, ['cash', 'tunai'], true) ? 'Tunai' : 'Midtrans');
        if (!$voucherId && !in_array($paymentMethod, ['Midtrans', 'Tunai'], true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran perpanjangan hanya Midtrans atau Tunai.',
            ]);
        }

        $extension = DB::transaction(function () use ($booking, $user, $data, $paymentMethod, $voucherId) {
            $lapangan = Lapangan::whereKey($booking->lapangan_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'Lunas') {
                throw ValidationException::withMessages([
                    'hours' => 'Perpanjangan hanya tersedia untuk booking yang sudah lunas.',
                ]);
            }

            $bookingDate = $locked->booking_date->toDateString();
            $bookingStart = Carbon::parse($bookingDate . ' ' . substr((string) $locked->start_time, 0, 5));
            $bookingEnd = Carbon::parse($bookingDate . ' ' . substr((string) $locked->end_time, 0, 5));
            if (now()->greaterThanOrEqualTo($bookingEnd)) {
                throw ValidationException::withMessages([
                    'hours' => 'Perpanjangan tidak bisa dilakukan karena waktu booking sudah selesai.',
                ]);
            }
            if (Carbon::now('Asia/Jakarta')->greaterThanOrEqualTo($bookingStart)) {
                throw ValidationException::withMessages([
                    'hours' => 'Perpanjangan hanya bisa dilakukan sebelum jadwal booking dimulai.',
                ]);
            }

            $originalPayment = Payment::where('booking_id', $locked->id)
                ->whereNull('booking_extension_id')
                ->whereIn(DB::raw('LOWER(status)'), ['lunas', 'selesai', 'settlement', 'capture', 'success'])
                ->exists();

            if (! $originalPayment) {
                throw ValidationException::withMessages([
                    'hours' => 'Pembayaran booking awal belum terverifikasi lunas.',
                ]);
            }

            if (BookingExtension::where('booking_id', $locked->id)->where('status', 'Menunggu')->exists()) {
                throw ValidationException::withMessages([
                    'hours' => 'Masih ada perpanjangan yang menunggu pembayaran.',
                ]);
            }

            $previousEnd = substr((string) $locked->end_time, 0, 5);
            $prevMin = ((int) substr($previousEnd, 0, 2)) * 60 + (int) substr($previousEnd, 3, 2);
            $newMinRaw = $prevMin + ((int) $data['hours'] * 60);

            $lapangan->loadMissing('venue');
            $venueClose = $lapangan->venue?->closing_time ? substr((string) $lapangan->venue->closing_time, 0, 5) : null;
            $venueOpen = $lapangan->venue?->opening_time ? substr((string) $lapangan->venue->opening_time, 0, 5) : null;
            $closeMin = $venueClose ? ((int) substr($venueClose, 0, 2)) * 60 + (int) substr($venueClose, 3, 2) : 0;
            $openMin = $venueOpen ? ((int) substr($venueOpen, 0, 2)) * 60 + (int) substr($venueOpen, 3, 2) : 0;

            // 00:00 = akhir hari (24:00). close lintas hari (mis. 01:00 saat buka 08:00) valid.
            $isCrossDayClose = $venueClose !== null && ($closeMin <= $openMin) && $closeMin > 0;
            $allowedMax = $closeMin === 0 ? (24 * 60) : ($isCrossDayClose ? (24 * 60 + $closeMin) : (24 * 60));
            if ($newMinRaw > $allowedMax) {
                throw ValidationException::withMessages([
                    'hours' => 'Perpanjangan melewati jam operasional venue.',
                ]);
            }

            $newEnd = sprintf('%02d:%02d', intdiv($newMinRaw % (24 * 60), 60), $newMinRaw % 60);
            $pricing = app(\App\Services\CourtPricingService::class);
            if (!$pricing->isOperatingDay($lapangan->venue, $bookingDate)) {
                throw ValidationException::withMessages([
                    'hours' => 'Venue tidak beroperasi pada tanggal booking tersebut.',
                ]);
            }
            if (!$pricing->withinOperatingHours($lapangan->venue, $previousEnd, (int) $data['hours'])) {
                throw ValidationException::withMessages([
                    'hours' => 'Perpanjangan melewati jam operasional venue.',
                ]);
            }

            $slotItems = [];
            $cursor = strtotime($previousEnd);
            for ($i = 0; $i < (int) $data['hours']; $i++) {
                $s = date('H:i', $cursor + ($i * 3600));
                $e = date('H:i', $cursor + (($i + 1) * 3600));
                $slotItems[] = ['start_time' => $s, 'end_time' => $e];
            }

            $conflict = $this->extensionSlotsConflict((int) $locked->lapangan_id, $bookingDate, $slotItems, (int) $locked->id);
            if ($conflict) {
                throw ValidationException::withMessages([
                    'hours' => $conflict,
                ]);
            }

            $quotedAmount = (int) $pricing->quote($lapangan, $bookingDate, $previousEnd, (int) $data['hours'])['total'];
            if ($quotedAmount <= 0) {
                throw ValidationException::withMessages([
                    'hours' => 'Harga lapangan belum tersedia untuk jam perpanjangan ini.',
                ]);
            }
            $amount = $quotedAmount;
            $extensionStatus = 'Menunggu';
            $extensionNote = $paymentMethod === 'Tunai'
                ? 'Perpanjangan diajukan oleh pengguna (Tunai, menunggu konfirmasi admin).'
                : 'Perpanjangan diajukan oleh pengguna.';
            $appliedVoucher = null;

            if (!empty($voucherId)) {
                $appliedVoucher = Redemption::with('reward')
                    ->whereKey($voucherId)
                    ->lockForUpdate()
                    ->first();

                if (!$appliedVoucher || (int) $appliedVoucher->user_id !== (int) $user->id) {
                    throw ValidationException::withMessages(['playtime_voucher_id' => 'Voucher tidak valid.']);
                }
                if ($appliedVoucher->used_at || !in_array($appliedVoucher->status, ['Menunggu Verifikasi', 'Terverifikasi', 'Aktif'], true)) {
                    throw ValidationException::withMessages(['playtime_voucher_id' => 'Voucher sudah digunakan atau tidak aktif.']);
                }
                if ($appliedVoucher->expires_at && $appliedVoucher->expires_at->isPast()) {
                    $appliedVoucher->update(['status' => 'Kedaluwarsa']);
                    throw ValidationException::withMessages(['playtime_voucher_id' => 'Voucher sudah kedaluwarsa.']);
                }
                $reward = $appliedVoucher->reward;
                if (!$reward || $reward->type !== 'playtime_voucher') {
                    throw ValidationException::withMessages(['playtime_voucher_id' => 'Voucher yang dipilih bukan voucher gratis jam bermain.']);
                }
                $rewardVenueId = (int) ($appliedVoucher->venue_id ?? $reward->venue_id ?? 0);
                $bookingVenueId = (int) ($lapangan->venue_id ?? 0);
                if ($rewardVenueId !== 0 && $rewardVenueId !== $bookingVenueId) {
                    throw ValidationException::withMessages(['playtime_voucher_id' => 'Voucher ini tidak berlaku untuk venue/lapangan ini.']);
                }
                $freeHours = max(1, (int) ($reward->free_hours ?? 1));
                if ((int) $data['hours'] !== $freeHours) {
                    throw ValidationException::withMessages(['hours' => 'Voucher ini hanya berlaku untuk tambahan '.$freeHours.' jam.']);
                }

                $amount = 0;
                $paymentMethod = 'Voucher';
                $extensionStatus = 'Lunas';
                $extensionNote = 'Perpanjangan menggunakan voucher gratis jam bermain.';
            }

            $extensionExpiredAt = null;
            if ($extensionStatus !== 'Lunas') {
                // Perpanjangan: 10 menit untuk semua metode pembayaran.
                $extensionExpiredAt = now()->addMinutes((int) config('payments.extension_ttl_minutes', 10));
            }

            $extension = BookingExtension::create([
                'booking_id' => $locked->id,
                'user_id' => $user->id,
                'admin_user_id' => null,
                'hours' => (int) $data['hours'],
                'previous_end_time' => $previousEnd,
                'new_end_time' => $newEnd,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'status' => $extensionStatus,
                'note' => $extensionNote,
                'expired_at' => $extensionExpiredAt,
                'processed_at' => $extensionStatus === 'Lunas' ? now() : null,
            ]);

            $paymentStatus = $extensionStatus === 'Lunas'
                ? 'Lunas'
                : ($paymentMethod === 'Tunai' ? 'Menunggu Konfirmasi' : 'Menunggu');

            Payment::create([
                'booking_id' => $locked->id,
                'booking_extension_id' => $extension->id,
                'user_id' => $user->id,
                'method' => $paymentMethod,
                'amount' => $amount,
                'status' => $paymentStatus,
                'paid_at' => $paymentStatus === 'Lunas' ? now() : null,
                'expired_at' => $extensionExpiredAt,
                'transaction_id' => $paymentStatus === 'Lunas' ? 'VOUCHER-EXT-'.strtoupper(Str::random(8)) : null,
            ]);

            if ($appliedVoucher && $extensionStatus === 'Lunas') {
                $appliedVoucher->update([
                    'used_at' => now(),
                    'used_on_booking_extension_id' => $extension->id,
                    'discount_amount' => $quotedAmount,
                    'status' => 'Terpakai',
                ]);

                $locked->update([
                    'end_time' => $newEnd,
                    'hours' => (int) $locked->hours + (int) $extension->hours,
                ]);

                foreach ($slotItems as $slot) {
                    \App\Models\BookingSlot::create([
                        'booking_id' => $locked->id,
                        'slot_date' => $bookingDate,
                        'start_time' => $slot['start_time'],
                        'end_time' => $slot['end_time'],
                        'price' => 0,
                    ]);
                }
            }

            return $extension;
        });

        $isVoucher = ($extension->payment_method ?? '') === 'Voucher' && $extension->status === 'Lunas';
        $isCash = in_array(strtolower((string) ($extension->payment_method ?? '')), ['cash', 'tunai'], true);
        $requiresMidtransPayment = !$isVoucher && !$isCash;

        try {
            $user->notify(new ArenaUserNotification(
                $isVoucher ? 'Perpanjangan Booking Berhasil' : 'Pengajuan Perpanjangan Berhasil',
                $isVoucher
                    ? 'Perpanjangan booking #'.$booking->id.' berhasil dikonfirmasi menggunakan voucher.'
                    : ($isCash
                        ? 'Pengajuan perpanjangan booking #'.$booking->id.' berhasil dibuat. Menunggu konfirmasi pembayaran tunai oleh admin venue.'
                        : 'Pengajuan perpanjangan booking #'.$booking->id.' berhasil dibuat. Silakan lanjutkan pembayaran.'),
                route('user.bookings', [], false),
                'booking_extension',
                false,
                ['reference_id' => (string) $extension->id, 'booking_id' => (string) $booking->id, 'extension_id' => (string) $extension->id, 'action' => $isVoucher ? 'extension_approved' : 'extension_requested']
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->ok([
            'extension' => [
                'id' => (int) $extension->id,
                'booking_id' => (int) $extension->booking_id,
                'hours' => (int) $extension->hours,
                'amount' => (int) $extension->amount,
                'status' => $extension->status,
                'payment_method' => $extension->payment_method,
                'previous_end_time' => substr((string) $extension->previous_end_time, 0, 5),
                'new_end_time' => substr((string) $extension->new_end_time, 0, 5),
            ],
            'requires_payment' => $requiresMidtransPayment,
            'requires_midtrans_payment' => $requiresMidtransPayment,
            'requires_admin_confirmation' => $isCash,
        ], $isVoucher
            ? 'Perpanjangan berhasil dikonfirmasi dengan voucher.'
            : ($isCash
                ? 'Pengajuan perpanjangan tunai berhasil dibuat. Menunggu konfirmasi admin venue.'
                : 'Pengajuan perpanjangan berhasil dibuat. Silakan lanjutkan pembayaran.'), 201);
    }
    private function authorizeOwner(Request $request, Booking $booking): void
    {
        abort_unless(
            (int) $booking->user_id === (int) $request->user()->id,
            403,
            'Booking ini bukan milik akun kamu.'
        );
    }

    private function hasOverlap(int $lapanganId, string $date, string $startTime, string $endTime): bool
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
            $lapangan = Lapangan::select('id', 'venue_id')->find($lapanganId);
            $blocked = \App\Models\VenueScheduleBlock::whereDate('block_date', $date)
                ->where(function ($q) use ($lapanganId, $lapangan) {
                    $q->where('lapangan_id', $lapanganId);
                    if ($lapangan?->venue_id) {
                        $q->orWhere(function ($vq) use ($lapangan) {
                            $vq->where('venue_id', $lapangan->venue_id)->whereNull('lapangan_id');
                        });
                    }
                })
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->exists();
            if ($blocked) {
                return true;
            }
        }

        $overlap = Booking::where('lapangan_id', $lapanganId)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();

        if ($overlap) {
            return true;
        }

        return BookingExtension::where('status', 'Menunggu')
            ->where('previous_end_time', '<', $endTime)
            ->where('new_end_time', '>', $startTime)
            ->whereHas('booking', function ($query) use ($lapanganId, $date) {
                $query->where('lapangan_id', $lapanganId)
                    ->whereDate('booking_date', $date)
                    ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);
            })
            ->exists();
    }

    private function extensionSlotsConflict(int $lapanganId, string $bookingDate, array $slotItems, ?int $excludeBookingId = null): ?string
    {
        $bookingsQuery = Booking::with('slots:id,booking_id,start_time,end_time')
            ->where('lapangan_id', $lapanganId)
            ->whereDate('booking_date', $bookingDate)
            ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);

        if ($excludeBookingId) {
            $bookingsQuery->where('id', '!=', $excludeBookingId);
        }

        $bookings = $bookingsQuery->get(['id', 'start_time', 'end_time']);

        foreach ($slotItems as $slot) {
            $start = $slot['start_time'];
            $end = $slot['end_time'];

            if (\Illuminate\Support\Facades\Schema::hasTable('venue_schedule_blocks')) {
                $lapangan = Lapangan::select('id', 'venue_id')->find($lapanganId);
                $blocked = \App\Models\VenueScheduleBlock::whereDate('block_date', $bookingDate)
                    ->where(function ($q) use ($lapanganId, $lapangan) {
                        $q->where('lapangan_id', $lapanganId);
                        if ($lapangan?->venue_id) {
                            $q->orWhere(function ($vq) use ($lapangan) {
                                $vq->where('venue_id', $lapangan->venue_id)->whereNull('lapangan_id');
                            });
                        }
                    })
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->exists();
                if ($blocked) {
                    return 'Jam ' . $start . ' tidak tersedia karena jadwal diblokir pengelola venue.';
                }
            }

            foreach ($bookings as $booking) {
                if ($booking->slots && $booking->slots->isNotEmpty()) {
                    foreach ($booking->slots as $existing) {
                        $es = substr((string) $existing->start_time, 0, 5);
                        $ee = substr((string) $existing->end_time, 0, 5);
                        if ($es < $end && $ee > $start) {
                            return 'Jam ' . $start . ' sudah dipesan. Silakan pilih jam lain.';
                        }
                    }
                } else {
                    $bs = substr((string) $booking->start_time, 0, 5);
                    $be = substr((string) $booking->end_time, 0, 5);
                    if ($bs < $end && $be > $start) {
                        return 'Jam ' . $start . ' sudah dipesan. Silakan pilih jam lain.';
                    }
                }
            }

            $pendingExtension = BookingExtension::where('status', 'Menunggu')
                ->where('previous_end_time', '<', $end)
                ->where('new_end_time', '>', $start)
                ->whereHas('booking', function ($query) use ($lapanganId, $bookingDate, $excludeBookingId) {
                    $query->where('lapangan_id', $lapanganId)
                        ->whereDate('booking_date', $bookingDate)
                        ->whereIn('status', ['Menunggu', 'DP', 'Lunas']);

                    if ($excludeBookingId) {
                        $query->where('id', '!=', $excludeBookingId);
                    }
                })
                ->exists();

            if ($pendingExtension) {
                return 'Jam ' . $start . ' sedang menunggu pembayaran perpanjangan. Pilih jam lain.';
            }
        }

        return null;
    }
}
