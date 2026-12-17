<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Event extends Model
{
    public const REGISTRATION_INDIVIDU = 'Individu';

    public const REGISTRATION_TIM = 'Tim';

    public const STATUS_DRAFT = 'Draft';

    public const STATUS_PUBLIKASI = 'Publikasi';

    public const STATUS_DIBATALKAN = 'Dibatalkan';

    protected $fillable = [
        'title',
        'jenis',
        'registration_type',
        'tanggal',
        'start_time',
        'end_time',
        'lokasi',
        'kuota',
        'registration_fee',
        'prize',
        'contact_phone',
        'registration_deadline',
        'venue_id',
        'deskripsi',
        'cover_image',
        'status',
        'is_popup',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'registration_deadline' => 'date',
            'registration_fee' => 'integer',
            'is_popup' => 'boolean',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function activeRegistrations()
    {
        return $this->registrations()->where('status', '!=', EventRegistration::STATUS_CANCELLED);
    }

    public static function registrationTypes(): array
    {
        return [self::REGISTRATION_INDIVIDU, self::REGISTRATION_TIM];
    }

    public function getIsIndividualAttribute(): bool
    {
        return $this->registration_type === self::REGISTRATION_INDIVIDU;
    }

    public function getRegistrationTypeLabelAttribute(): string
    {
        return $this->registration_type ?: self::REGISTRATION_TIM;
    }

    public function getQuotaUnitAttribute(): string
    {
        return $this->is_individual ? 'peserta' : 'tim';
    }

    public function getRegistrationCountAttribute(): int
    {
        if ($this->relationLoaded('activeRegistrations')) {
            return $this->activeRegistrations->count();
        }

        if ($this->relationLoaded('registrations')) {
            return $this->registrations
                ->where('status', '!=', EventRegistration::STATUS_CANCELLED)
                ->count();
        }

        return $this->activeRegistrations()->count();
    }

    public function getRemainingQuotaAttribute(): int
    {
        return max(0, (int) $this->kuota - $this->registration_count);
    }

    public function getIsFullAttribute(): bool
    {
        return (int) $this->kuota > 0 && $this->registration_count >= (int) $this->kuota;
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        $cover = trim((string) ($this->cover_image ?? ''));
        if ($cover !== '') {
            if (str_starts_with($cover, 'http://') || str_starts_with($cover, 'https://') || str_starts_with($cover, '/')) {
                return $cover;
            }
            return \App\Support\Media::url($cover);
        }

        return $this->venue?->image_url ?? null;
    }

    public function getIsFinishedAttribute(): bool
    {
        return $this->tanggal !== null && $this->tanggal->lt(today());
    }

    public function getStartsAtAttribute(): ?Carbon
    {
        if (! $this->tanggal) {
            return null;
        }

        return Carbon::parse(
            $this->tanggal->toDateString().' '.substr((string) ($this->start_time ?: '00:00'), 0, 5)
        );
    }

    public function getHasStartedAttribute(): bool
    {
        return $this->starts_at !== null && ! $this->starts_at->isFuture();
    }

    public function getIsRegistrationClosedAttribute(): bool
    {
        return $this->is_full
            || $this->is_finished
            || ($this->registration_deadline !== null && $this->registration_deadline->lt(today()));
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === self::STATUS_DIBATALKAN) {
            return 'Dibatalkan';
        }

        if ($this->status === self::STATUS_DRAFT) {
            return 'Segera Dibuka';
        }

        if ($this->is_finished) {
            return 'Selesai';
        }

        if ($this->has_started) {
            return 'Berlangsung';
        }

        if ($this->is_registration_closed) {
            return 'Penuh';
        }

        return 'Dibuka';
    }

    public function getStatusToneAttribute(): string
    {
        return match ($this->display_status) {
            'Segera Dibuka' => 'draft',
            'Penuh' => 'full',
            'Berlangsung' => 'done',
            'Selesai' => 'done',
            'Dibatalkan' => 'cancelled',
            default => 'open',
        };
    }

    public function getIsRegistrationOpenAttribute(): bool
    {
        return $this->status === self::STATUS_PUBLIKASI
            && ! $this->is_registration_closed
            && ! $this->has_started;
    }

    /**
     * Nomor WhatsApp penyelenggara dalam format internasional.
     */
    public function getWhatsappNumberAttribute(): ?string
    {
        $phone = trim((string) ($this->contact_phone ?: $this->venue?->contact_phone ?: $this->creator?->venue?->contact_phone ?: $this->creator?->phone));

        if ($phone === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    public function getVenueAddressAttribute(): ?string
    {
        return $this->venue?->address
            ?: $this->venue?->name
            ?: $this->lokasi;
    }

    public function getMapsUrlAttribute(): ?string
    {
        $venueMapUrl = $this->venue?->usable_google_maps_url;
        if ($venueMapUrl) {
            return $venueMapUrl;
        }

        if ($this->venue && is_numeric($this->venue->latitude) && is_numeric($this->venue->longitude)) {
            $lat = $this->venue->latitude;
            $lng = $this->venue->longitude;

            return 'https://www.google.com/maps/dir/?api=1&destination='.$lat.','.$lng;
        }

        $address = $this->venue?->address ?: $this->lokasi;

        if ($address) {
            return 'https://www.google.com/maps/search/?api=1&query='.urlencode($address);
        }

        return null;
    }

    public function getMapsEmbedUrlAttribute(): ?string
    {
        if ($this->venue && is_numeric($this->venue->latitude) && is_numeric($this->venue->longitude)) {
            $lat = (float) $this->venue->latitude;
            $lng = (float) $this->venue->longitude;
            $delta = 0.01;

            $bbox = implode(',', [$lng - $delta, $lat - $delta, $lng + $delta, $lat + $delta]);

            return 'https://www.openstreetmap.org/export/embed.html?bbox='.urlencode($bbox).'&layer=mapnik&marker='.urlencode($lat.','.$lng);
        }

        return null;
    }

    public function getMapLatitudeAttribute(): ?float
    {
        return is_numeric($this->venue?->latitude) ? (float) $this->venue->latitude : null;
    }

    public function getMapLongitudeAttribute(): ?float
    {
        return is_numeric($this->venue?->longitude) ? (float) $this->venue->longitude : null;
    }
}
