<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPointBalance extends Model
{
    protected $fillable = [
        'user_id',
        'venue_id',
        'venue_scope_id',
        'balance',
        'earned_total',
        'spent_total',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }
}
