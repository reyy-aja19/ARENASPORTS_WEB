<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueScheduleBlock extends Model
{
    protected $fillable = [
        'venue_id',
        'lapangan_id',
        'block_date',
        'start_time',
        'end_time',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'block_date' => 'date',
    ];

    public function venue() { return $this->belongsTo(Venue::class); }
    public function lapangan() { return $this->belongsTo(Lapangan::class, 'lapangan_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
