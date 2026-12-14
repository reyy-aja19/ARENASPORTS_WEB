<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Promo extends Model
{
    public const TYPES = [
        'percentage' => 'Diskon Persentase',
        'nominal' => 'Potongan Nominal',
        'free_hour' => 'Gratis Tambahan Jam',
        'special_price' => 'Harga Khusus',
        'package' => 'Paket Booking',
    ];

    public const STATUSES = [
        'draft' => 'Draf',
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
    ];

    protected $fillable = [
        'owner_admin_id',
        'venue_id',
        'name',
        'slug',
        'description',
        'banner',
        'type',
        'value',
        'max_discount',
        'min_transaction',
        'min_hours',
        'days',
        'sports',
        'start_time',
        'end_time',
        'start_date',
        'end_date',
        'quota',
        'used_count',
        'priority',
        'terms',
        'status',
        'is_popup',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'sports' => 'array',
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_transaction' => 'integer',
            'min_hours' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'priority' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'published_at' => 'datetime',
            'is_popup' => 'boolean',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_admin_id');
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function venues()
    {
        return $this->belongsToMany(Venue::class, 'promo_venues')->withTimestamps();
    }

    public function lapangans()
    {
        return $this->belongsToMany(Lapangan::class, 'promo_lapangans', 'promo_id', 'lapangan_id')->withTimestamps();
    }

    public function usages()
    {
        return $this->hasMany(PromoUsage::class);
    }

    public function stats()
    {
        return $this->hasMany(PromoStat::class);
    }

    public function getIsGlobalAttribute(): bool
    {
        return $this->venue_id === null;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? Str::headline((string) $this->type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? Str::headline((string) $this->status);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->end_date !== null && $this->end_date->endOfDay()->isPast();
    }

    public function getIsQuotaExhaustedAttribute(): bool
    {
        return $this->quota !== null && (int) $this->used_count >= (int) $this->quota;
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status !== 'active') {
            return $this->status_label;
        }

        if ($this->is_expired) {
            return 'Berakhir';
        }

        if ($this->is_quota_exhausted) {
            return 'Kuota Habis';
        }

        if ($this->start_date && $this->start_date->isFuture()) {
            return 'Akan Datang';
        }

        return 'Aktif';
    }

    public function getStatusToneAttribute(): string
    {
        return match ($this->display_status) {
            'Aktif' => 'live',
            'Akan Datang' => 'upcoming',
            'Berakhir' => 'done',
            'Kuota Habis' => 'full',
            default => 'draft',
        };
    }

    public function getValueLabelAttribute(): string
    {
        $format = fn (int $number) => 'Rp ' . number_format($number, 0, ',', '.');

        return match ($this->type) {
            'percentage' => (int) $this->value . '%',
            'nominal' => $format((int) $this->value),
            'free_hour' => 'Gratis ' . max(1, (int) $this->value) . ' jam',
            'special_price' => $format((int) $this->value) . ' / jam',
            'package' => 'Paket ' . $format((int) $this->value),
            default => (string) $this->value,
        };
    }

    public function getPeriodLabelAttribute(): string
    {
        if (!$this->start_date && !$this->end_date) {
            return 'Tanpa batas waktu';
        }

        $start = $this->start_date?->format('d M Y') ?? 'Sekarang';
        $end = $this->end_date?->format('d M Y') ?? 'Selesai';

        return $start . ' - ' . $end;
    }

    public function getDaysLabelAttribute(): string
    {
        $days = is_array($this->days) ? array_values(array_filter($this->days)) : [];

        if ($days === [] || count($days) === 7) {
            return 'Setiap hari';
        }

        return implode(', ', $days);
    }

    public function getTimeLabelAttribute(): string
    {
        if (!$this->start_time && !$this->end_time) {
            return 'Sepanjang jam operasional';
        }

        return substr((string) $this->start_time, 0, 5) . ' - ' . substr((string) $this->end_time, 0, 5);
    }

    public function getVenueLabelAttribute(): string
    {
        if ($this->is_global) {
            $names = $this->relationLoaded('venues')
                ? $this->venues->pluck('name')
                : $this->venues()->pluck('name');

            return $names->isEmpty()
                ? 'Global ARENASPORTS'
                : 'Global: ' . $names->take(3)->implode(', ') . ($names->count() > 3 ? ' +' . ($names->count() - 3) : '');
        }

        return $this->venue?->name ?: 'Venue';
    }

    public function getBannerUrlAttribute(): ?string
    {
        $path = trim((string) $this->banner);

        if ($path === '') {
            return null;
        }

        if (preg_match('/^(?:https?:)?\/\//i', $path)) {
            return $path;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        foreach (['promos/', 'promo/'] as $prefix) {
            if (str_starts_with($path, 'storage/' . $prefix)) {
                $path = substr($path, strlen('storage/'));
                break;
            }
        }

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }

        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }

        if (Storage::disk('public')->exists($path)) {
            return '/storage/' . implode('/', array_map('rawurlencode', explode('/', $path)));
        }

        if (is_file(public_path($path))) {
            return '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
        }

        return null;
    }

    public function scopeActive($query)
    {
        $today = Carbon::today()->toDateString();

        return $query->where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->where(function ($q) {
                $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota');
            });
    }

    public function isActiveNow(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->start_date && $this->start_date->startOfDay()->isFuture()) {
            return false;
        }

        if ($this->end_date && $this->end_date->endOfDay()->isPast()) {
            return false;
        }

        return !$this->is_quota_exhausted;
    }
}
