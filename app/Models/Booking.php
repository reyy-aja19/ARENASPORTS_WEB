<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'lapangan_id',
        'promo_id',
        'promo_snapshot',
        'payment_method',
        'booking_date',
        'start_time',
        'end_time',
        'hours',
        'bonus_hours',
        'original_price',
        'discount_amount',
        'discount_source',
        'venue_discount_amount',
        'platform_discount_amount',
        'total_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'promo_snapshot' => 'array',
            'original_price' => 'integer',
            'discount_amount' => 'integer',
            'venue_discount_amount' => 'integer',
            'platform_discount_amount' => 'integer',
            'bonus_hours' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lapangan()
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class);
    }

    public function promoUsage()
    {
        return $this->hasOne(PromoUsage::class);
    }

    public function openMatch()
    {
        return $this->hasOne(OpenMatch::class);
    }

    // Pembayaran booking awal saja
    public function payment()
    {
        return $this->hasOne(Payment::class)
            ->whereNull('booking_extension_id');
    }

    // Semua pembayaran, termasuk perpanjangan
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // Riwayat perpanjangan booking
    public function extensions()
    {
        return $this->hasMany(BookingExtension::class);
    }

    public function rescheduleRequests()
    {
        return $this->hasMany(BookingRescheduleRequest::class);
    }

    public function slots()
    {
        return $this->hasMany(BookingSlot::class)->orderBy('start_time');
    }

    public function statusLogs()
    {
        return $this->hasMany(BookingStatusLog::class)->latest();
    }

    /**
     * Status efektif:
     * - Booking pending yang sudah lewat batas pembayaran dianggap Dibatalkan.
     * - Booking yang sudah dibayar dan lewat jam main dianggap Selesai.
     * - Status lain dikembalikan apa adanya.
     */
    public function getEffectiveStatusAttribute(): string
    {
        $status = (string) ($this->status ?? 'Menunggu');

        if (in_array($status, ['Dibatalkan', 'Selesai'], true)) {
            return $status;
        }

        $pending = in_array(strtolower($status), ['menunggu', 'pending', 'dp', 'menunggu pembayaran', 'menunggu konfirmasi'], true);

        if ($pending) {
            $payment = $this->relationLoaded('payment') ? $this->payment : $this->payment()->first();
            $paymentStatus = strtolower((string) ($payment?->status ?? ''));

            if (in_array($paymentStatus, config('payments.paid_statuses', []), true)) {
                // Sudah dibayar: pending lokal tidak relevan, lanjut cek jam main.
            } elseif ($payment && $payment->expired_at && $payment->expired_at->isPast()) {
                return 'Dibatalkan';
            }
        }

        if ($this->booking_date) {
            $end = Carbon::parse(
                $this->booking_date->toDateString().' '.substr((string) $this->end_time, 0, 5)
            );

            if ($end->isPast()) {
                // Booking yang belum dibayar dan lewat jadwal tidak boleh tampil "Selesai".
                if ($pending && ! $this->is_paid) {
                    return 'Dibatalkan';
                }

                return 'Selesai';
            }
        }

        return $status;
    }

    public function getIsPaidAttribute(): bool
    {
        $paymentStatus = strtolower((string) ($this->payment?->status ?? ''));
        $bookingStatus = strtolower((string) ($this->status ?? ''));

        return in_array($paymentStatus, ['lunas', 'settlement', 'capture', 'success', 'selesai'], true)
            || in_array($bookingStatus, ['lunas', 'selesai'], true);
    }
}