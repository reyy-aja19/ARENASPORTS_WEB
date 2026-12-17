<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingRescheduleRequest extends Model
{
    protected $fillable = [
        'booking_id',
        'user_id',
        'requested_date',
        'requested_start_time',
        'requested_end_time',
        'note',
        'status',
        'admin_note',
        'processed_by_admin_id',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'processed_at' => 'datetime',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by_admin_id');
    }
}
