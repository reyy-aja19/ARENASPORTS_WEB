<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Redemption extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reward_id',
        'points_spent',
        'owner_admin_id',
        'venue_id',
        'redeemed_at',
        'expires_at',
        'used_at',
        'used_on_booking_id',
        'used_on_booking_extension_id',
        'discount_amount',
        'qr_code',
        'status',
        'verified_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'redeemed_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'verified_at' => 'datetime',
            'discount_amount' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reward()
    {
        return $this->belongsTo(Reward::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_admin_id');
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function usedOnBooking()
    {
        return $this->belongsTo(Booking::class, 'used_on_booking_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast() && !in_array($this->status, ['Terverifikasi', 'Terpakai', 'Ditolak'], true);
    }

    public function canBeVerified(): bool
    {
        return in_array($this->status, ['Menunggu Verifikasi', 'Menunggu Pengambilan'], true) && !$this->isExpired();
    }

    public function canBeUsed(): bool
    {
        if ($this->isExpired()) return false;
        if ($this->used_at) return false;
        return in_array($this->status, ['Menunggu Verifikasi', 'Terverifikasi', 'Aktif'], true);
    }
}
