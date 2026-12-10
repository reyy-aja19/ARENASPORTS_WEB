<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoStat extends Model
{
    protected $fillable = [
        'promo_id',
        'stat_date',
        'impressions',
        'detail_views',
        'clicks',
    ];

    protected function casts(): array
    {
        return [
            'stat_date' => 'date',
            'impressions' => 'integer',
            'detail_views' => 'integer',
            'clicks' => 'integer',
        ];
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class);
    }
}
