<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'booking_extension_id',
        'user_id',
        'method',
        'amount',
        'proof_image',
        'transaction_id',
        'midtrans_order_id',
        'snap_token',
        'status',
        'expired_at',
        'paid_at',
        'reward_points_awarded',
    ];

    protected function casts(): array
    {
        return [
            'expired_at' => 'datetime',
            'paid_at' => 'datetime',
            'reward_points_awarded' => 'boolean',
        ];
    }

    // Booking yang dibayar
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    // Pemilik pembayaran
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Data perpanjangan jika pembayaran merupakan transaksi extension
    public function extension()
    {
        return $this->belongsTo(
            BookingExtension::class,
            'booking_extension_id'
        );
    }
}