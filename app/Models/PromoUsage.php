<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoUsage extends Model
{
    protected $fillable = [
        'promo_id',
        'booking_id',
        'user_id',
        'venue_id',
        'lapangan_id',
        'status',
        'original_amount',
        'discount_amount',
        'final_amount',
        'bonus_hours',
        'applied_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'original_amount' => 'integer',
            'discount_amount' => 'integer',
            'final_amount' => 'integer',
            'bonus_hours' => 'integer',
        ];
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }
}
