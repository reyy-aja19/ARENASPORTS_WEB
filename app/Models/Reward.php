<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_admin_id',
        'venue_id',
        'title',
        'type',
        'points_required',
        'stock',
        'discount_percent',
        'free_hours',
        'valid_days',
        'badge',
        'description',
        'terms',
        'image',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'points_required' => 'integer',
            'stock' => 'integer',
            'discount_percent' => 'integer',
            'free_hours' => 'integer',
            'valid_days' => 'integer',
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

    public function redemptions()
    {
        return $this->hasMany(Redemption::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return \App\Support\Media::url($this->image);
    }

    public function getProviderLabelAttribute(): string
    {
        if (! $this->venue_id) {
            return 'ARENASPORTS';
        }

        return $this->venue?->name
            ?: $this->owner?->name
            ?: 'Venue';
    }

    public function getProviderTypeAttribute(): string
    {
        return $this->venue_id ? 'venue' : 'platform';
    }

    public function getScopeLabelAttribute(): string
    {
        return $this->venue_id ? 'Per Venue' : 'Global';
    }

    public function getCategoryLabelAttribute(): string
    {
        return $this->is_voucher ? 'Voucher' : 'Barang Fisik';
    }

    public function getAvailabilityLabelAttribute(): string
    {
        if ($this->status !== 'Aktif') {
            return 'Nonaktif';
        }

        if (! is_null($this->stock) && (int) $this->stock <= 0) {
            return 'Stok Habis';
        }

        return 'Tersedia';
    }

    public function getAvailabilityToneAttribute(): string
    {
        return match ($this->availability_label) {
            'Tersedia' => 'ok',
            'Stok Habis' => 'warn',
            default => 'off',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'discount_voucher' => 'Voucher Diskon',
            'playtime_voucher' => 'Voucher Jam Bermain',
            default => 'Barang Fisik',
        };
    }

    public function getIsVoucherAttribute(): bool
    {
        return in_array($this->type, ['discount_voucher', 'playtime_voucher'], true);
    }

    public function getBenefitLabelAttribute(): string
    {
        return match ($this->type) {
            'discount_voucher' => $this->discount_percent ? 'Diskon ' . $this->discount_percent . '%' : 'Voucher Diskon',
            'playtime_voucher' => $this->free_hours ? 'Gratis ' . $this->free_hours . ' jam' : 'Voucher Jam Bermain',
            default => 'Hadiah fisik',
        };
    }

    public function isAvailable(): bool
    {
        if ($this->status !== 'Aktif') return false;
        if (is_null($this->stock)) return true;
        return (int) $this->stock > 0;
    }
}
