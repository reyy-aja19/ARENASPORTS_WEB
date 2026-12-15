<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use App\Models\BookingExtension;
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

        $query = Booking::with(['lapangan.venue', 'payment', 'payments', 'extensions.payment', 'openMatch'])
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
            ->whereDoesntHave('openMatch')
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

        return $this->ok([
            'booking' => $this->bookingPayload($booking, true),
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->currentUser($request);

        $data = $request->validate([
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'hours' => ['required', 'integer', 'min:1', 'max:8'],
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

        abort_unless(
            $lapangan->is_bookable,
            422,
            'Lapangan tidak tersedia atau venue belum aktif.'
        );

        if (
            $data['booking_date'] === today()->toDateString()
            && strtotime($data['start_time']) <= strtotime(now()->format('H:i'))
        ) {
            throw ValidationException::withMessages([
                'start_time' => 'Untuk booking hari ini, jam mulai harus masih akan datang.',
            ]);
        }

        $endTime = date('H:i', strtotime($data['start_time']) + ((int) $data['hours'] * 3600));

        if ($endTime <= $data['start_time']) {
            throw ValidationException::withMessages([
                'hours' => 'Jam selesai melewati tengah malam. Pilih durasi yang lebih pendek.',
            ]);
        }

        $pricing = app(\App\Services\CourtPricingService::class);

        if (!$pricing->isOperatingDay($lapangan->venue, $data['booking_date'])) {
            throw ValidationException::withMessages([
                'booking_date' => 'Venue tidak beroperasi pada hari tersebut.',
            ]);
        }

        if (!$pricing->withinOperatingHours($lapangan->venue, $data['start_time'], (int) $data['hours'])) {
            throw ValidationException::withMessages([
                'start_time' => 'Jam booking di luar jam operasional venue.',
            ]);
        }

        if ($this->hasOverlap($lapangan->id, $data['booking_date'], $data['start_time'], $endTime)) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal tersebut sudah dipesan atau sedang menunggu pembayaran.',
            ]);
        }

        $booking = DB::transaction(function () use ($user, $lapangan, $data, $endTime, $promoId) {
            Lapangan::whereKey($lapangan->id)->lockForUpdate()->firstOrFail();

            if ($this->hasOverlap($lapangan->id, $data['booking_date'], $data['start_time'], $endTime)) {
                throw ValidationException::withMessages([
                    'start_time' => 'Jadwal tersebut baru saja dipesan pengguna lain. Pilih jam lain.',
                ]);
            }

            $totalPrice = (int) app(\App\Services\CourtPricingService::class)
                ->quote($lapangan, $data['booking_date'], $data['start_time'], (int) $data['hours'])['total'];
            $originalTotal = $totalPrice;
            $discountAmount = 0;
            $bonusHours = 0;
            $bonusSlots = [];
            $effectiveEndTime = $endTime;
            $appliedVoucher = null;
            $appliedPromo = null;
            $promoQuote = null;

            if ($promoId !== null) {
                $promoService = app(PromoService::class);
                $slotStarts = [];
                $cursor = substr((string) $data['start_time'], 0, 5);
                for ($i = 0; $i < max(1, (int) $data['hours']); $i++) {
                    $slotStarts[] = $cursor;
                    $cursor = $promoService->addHour($cursor);
                }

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

            $booking = Booking::create([
                'user_id' => $user->id,
                'lapangan_id' => $lapangan->id,
                'promo_id' => $appliedPromo?->id,
                'payment_method' => $paymentMethod,
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                'end_time' => $effectiveEndTime,
                'hours' => (int) $data['hours'],
                'bonus_hours' => $bonusHours,
                'original_price' => $originalTotal,
                'discount_amount' => $discountAmount,
                'total_price' => $totalPrice,
                'status' => $status,
            ]);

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
                            ? (int) config('payments.cash_ttl_minutes', 30)
                            : (int) config('payments.midtrans_ttl_minutes', 10)
                    ),
                'paid_at' => $isFreePaid ? now() : null,
                'transaction_id' => $isFreePaid ? strtoupper($freeMethod === 'Promo' ? 'PROMO-' : 'VOUCHER-').strtoupper(Str::random(8)) : null,
            ]);

            // Simpan detail slot agar availability dan pelepasan slot konsisten dengan web.
            $promoService = app(PromoService::class);
            $slotStarts = [];
            $cursor = substr((string) $data['start_time'], 0, 5);
            for ($i = 0; $i < max(1, (int) $data['hours']); $i++) {
                $slotStarts[] = $cursor;
                $cursor = $promoService->addHour($cursor);
            }

            foreach ($slotStarts as $index => $slotStart) {
                $slotEnd = $promoService->addHour($slotStart);
                if (!empty($bonusSlots)) {
                    foreach ($bonusSlots as $bonusSlot) {
                        if (substr((string) $bonusSlot['start_time'], 0, 5) === $slotStart) {
                            continue 2;
                        }
                    }
                }
                $booking->slots()->create([
                    'slot_date' => $data['booking_date'],
                    'start_time' => $slotStart,
                    'end_time' => $slotEnd,
                    'price' => (int) (app(\App\Services\CourtPricingService::class)
                        ->quote($lapangan, $data['booking_date'], $slotStart, 1)['total'] ?? 0),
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

        // Mirror the effective status logic from BaseApiController::bookingPayload.
        $effectiveStatus = $booking->status;
        if (! in_array($effectiveStatus, ['Dibatalkan', 'Selesai'], true)) {
            $end = Carbon::parse(
                $booking->booking_date?->toDateString().' '.substr((string) $booking->end_time, 0, 5)
            );
            if ($end->isPast()) {
                $effectiveStatus = 'Selesai';
            }
        }

        if (! in_array($effectiveStatus, ['Menunggu', 'DP'], true)) {
            return $this->fail('Booking ini tidak bisa dibatalkan pada saat ini.', 422);
        }

        $booking->loadMissing('lapangan.venue.owner');
        $booking->update(['status' => 'Dibatalkan']);

        app(PromoService::class)->releaseForBooking($booking);

        try {
            $user->notify(new ArenaUserNotification(
                'Booking Dibatalkan',
                'Booking lapangan '.($booking->lapangan?->nama ?? '').' pada '.optional($booking->booking_date)->format('d M Y').' berhasil dibatalkan.',
                route('user.bookings', [], false),
                'booking',
                false,
                ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id, 'action' => 'booking_cancelled']
            ));

            $venueOwner = $booking->lapangan?->venue?->owner ?? User::find($booking->lapangan?->owner_admin_id ?? 0);
            if ($venueOwner && (int) $venueOwner->id !== (int) $user->id) {
                $venueOwner->notify(new ArenaUserNotification(
                    'Booking Dibatalkan User',
                    'Booking #'.$booking->id.' lapangan '.($booking->lapangan?->nama ?? '-').' dibatalkan oleh user.',
                    route('admin.bookings', [], false),
                    'booking',
                    false,
                    ['reference_id' => (string) $booking->id, 'booking_id' => (string) $booking->id]
                ));
            }
        } catch (\Throwable $e) {
            report($e);
        }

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

        if (! in_array($booking->status, ['Lunas', 'Selesai'], true)) {
            return $this->fail('Review hanya dapat diberikan untuk booking yang selesai.', 403);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'max:1500'],
        ]);

        Review::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'lapangan_id' => $booking->lapangan_id,
            ],
            $data
        );

        return $this->ok(null, 'Review berhasil dikirim.');
    }

    public function extension(Request $request, Booking $booking)
    {
        $user = $this->currentUser($request);

        $this->authorizeOwner($request, $booking);

        $data = $request->validate([
            'hours' => ['required', 'integer', 'min:1', 'max:8'],
            'playtime_voucher_id' => ['nullable', 'integer', 'exists:redemptions,id'],
        ]);

        $extension = DB::transaction(function () use ($booking, $user, $data) {
            $lapangan = Lapangan::whereKey($booking->lapangan_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'Lunas') {
                throw ValidationException::withMessages([
                    'hours' => 'Perpanjangan hanya tersedia untuk booking yang sudah lunas.',
                ]);
            }

            $bookingStart = Carbon::parse($locked->booking_date->toDateString() . ' ' . substr((string) $locked->start_time, 0, 5));
            if (now()->greaterThanOrEqualTo($bookingStart)) {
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
            $newEnd = date('H:i', strtotime($previousEnd) + ((int) $data['hours'] * 3600));

            if ($newEnd <= $previousEnd) {
                throw ValidationException::withMessages([
                    'hours' => 'Perpanjangan melewati tengah malam. Pilih durasi yang lebih pendek.',
                ]);
            }

            $bookingDate = $locked->booking_date->toDateString();

            $overlap = Booking::where('lapangan_id', $locked->lapangan_id)
                ->whereDate('booking_date', $bookingDate)
                ->where('id', '!=', $locked->id)
                ->whereIn('status', ['Menunggu', 'DP', 'Lunas'])
                ->where('start_time', '<', $newEnd)
                ->where('end_time', '>', $previousEnd)
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'hours' => 'Jadwal perpanjangan berbenturan dengan booking lain.',
                ]);
            }

            $amount = (int) app(\App\Services\CourtPricingService::class)
                ->quote($lapangan, $bookingDate, $previousEnd, (int) $data['hours'])['total'];
            $paymentMethod = 'Midtrans';
            $extensionStatus = 'Menunggu';
            $extensionNote = 'Perpanjangan diajukan oleh pengguna.';
            $appliedVoucher = null;

            if (!empty($data['playtime_voucher_id'])) {
                $appliedVoucher = Redemption::with('reward')
                    ->whereKey($data['playtime_voucher_id'])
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
            ]);

            $paymentStatus = $extensionStatus === 'Lunas' ? 'Lunas' : 'Menunggu';
            $isCashExtension = in_array(strtolower((string) $paymentMethod), ['cash', 'tunai'], true);
            Payment::create([
                'booking_id' => $locked->id,
                'booking_extension_id' => $extension->id,
                'user_id' => $user->id,
                'method' => $paymentMethod,
                'amount' => $amount,
                'status' => $paymentStatus,
                'paid_at' => $paymentStatus === 'Lunas' ? now() : null,
                'expired_at' => $paymentStatus === 'Lunas'
                    ? null
                    : now()->addMinutes($isCashExtension
                        ? (int) config('payments.cash_ttl_minutes', 30)
                        : (int) config('payments.midtrans_ttl_minutes', 10)),
                'transaction_id' => $paymentStatus === 'Lunas' ? 'VOUCHER-EXT-'.strtoupper(Str::random(8)) : null,
            ]);

            if ($appliedVoucher) {
                $appliedVoucher->update([
                    'used_at' => now(),
                    'used_on_booking_extension_id' => $extension->id,
                    'status' => 'Terpakai',
                ]);

                $locked->update([
                    'end_time' => $newEnd,
                    'hours' => (int) $locked->hours + (int) $extension->hours,
                    'total_price' => (int) $locked->total_price + (int) $amount,
                ]);
            }

            return $extension;
        });

        $isVoucher = ($extension->payment_method ?? '') === 'Voucher' && $extension->status === 'Lunas';

        try {
            $user->notify(new ArenaUserNotification(
                $isVoucher ? 'Perpanjangan Booking Berhasil' : 'Pengajuan Perpanjangan Berhasil',
                $isVoucher
                    ? 'Perpanjangan booking #'.$booking->id.' berhasil dikonfirmasi menggunakan voucher.'
                    : 'Pengajuan perpanjangan booking #'.$booking->id.' berhasil dibuat. Silakan lanjutkan pembayaran.',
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
            'requires_payment' => !$isVoucher,
        ], $isVoucher
            ? 'Perpanjangan berhasil dikonfirmasi dengan voucher.'
            : 'Pengajuan perpanjangan berhasil dibuat. Silakan lanjutkan pembayaran.', 201);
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
}
