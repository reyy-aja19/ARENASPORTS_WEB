<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class OpenMatch extends Model
{
    use HasFactory;

    public const REGISTRATION_INDIVIDU = 'Individu';

    public const REGISTRATION_KELOMPOK = 'Kelompok';

    public const STATUS_OPEN = 'Open';

    public const STATUS_PENUH = 'Penuh';

    public const STATUS_SELESAI = 'Selesai';

    public const STATUS_DIBATALKAN = 'Dibatalkan';

    protected $fillable = [
        'booking_id',
        'venue_id',
        'lapangan_id',
        'created_by_admin_id',
        'title',
        'jenis',
        'registration_type',
        'tanggal',
        'start_time',
        'end_time',
        'jumlah_pemain',
        'jumlah_bergabung',
        'deskripsi',
        'cover_image',
        'biaya_per_pemain',
        'level',
        'contact_phone',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'biaya_per_pemain' => 'integer',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function directVenue()
    {
        return $this->belongsTo(Venue::class, 'venue_id');
    }

    public function directLapangan()
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }

    public function creatorAdmin()
    {
        return $this->belongsTo(User::class, 'created_by_admin_id');
    }

    public function messages()
    {
        return $this->hasMany(OpenMatchMessage::class);
    }

    public function participantRecords()
    {
        return $this->hasMany(OpenMatchParticipant::class);
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'open_match_participants')
            ->withPivot(['role', 'team_name', 'member_count'])
            ->withTimestamps();
    }

    public static function registrationTypes(): array
    {
        return [self::REGISTRATION_INDIVIDU, self::REGISTRATION_KELOMPOK];
    }

    public static function statuses(): array
    {
        return [self::STATUS_OPEN, self::STATUS_PENUH, self::STATUS_SELESAI, self::STATUS_DIBATALKAN];
    }

    public function getIsGroupAttribute(): bool
    {
        return $this->registration_type === self::REGISTRATION_KELOMPOK;
    }

    public function getRegistrationTypeLabelAttribute(): string
    {
        return $this->registration_type ?: self::REGISTRATION_INDIVIDU;
    }

    public function getCapacityLabelAttribute(): string
    {
        return $this->is_group ? 'kelompok' : 'pemain';
    }

    public function getRemainingSlotsAttribute(): int
    {
        return max(0, (int) $this->jumlah_pemain - (int) $this->jumlah_bergabung);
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

        $lapanganPhoto = $this->resolved_lapangan?->foto ?? null;
        if ($lapanganPhoto) {
            return \App\Support\Media::url($lapanganPhoto);
        }

        return null;
    }

    public function getIsFullAttribute(): bool
    {
        return $this->jumlah_pemain > 0 && $this->jumlah_bergabung >= $this->jumlah_pemain;
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === self::STATUS_DIBATALKAN) {
            return 'Dibatalkan';
        }

        if ($this->status === self::STATUS_SELESAI || $this->has_ended) {
            return 'Selesai';
        }

        if ($this->has_started) {
            return 'Berlangsung';
        }

        if ($this->status === self::STATUS_PENUH || $this->is_full) {
            return 'Penuh';
        }

        return 'Mencari Pemain';
    }

    public function getStatusToneAttribute(): string
    {
        return match ($this->display_status) {
            'Berlangsung' => 'live',
            'Penuh' => 'full',
            'Selesai' => 'done',
            'Dibatalkan' => 'cancelled',
            default => 'open',
        };
    }

    public function getStartsAtAttribute(): ?Carbon
    {
        if (! $this->tanggal) {
            return null;
        }

        $startTime = substr((string) ($this->start_time ?: '00:00'), 0, 5);

        return Carbon::parse($this->tanggal->toDateString().' '.$startTime);
    }

    public function getHasStartedAttribute(): bool
    {
        return $this->starts_at !== null && $this->starts_at->isPast();
    }

    public function getEndsAtAttribute(): ?Carbon
    {
        if (! $this->tanggal) {
            return null;
        }

        $endTime = substr((string) ($this->end_time ?: $this->start_time), 0, 5);

        if ($endTime === '') {
            return $this->tanggal->copy()->endOfDay();
        }

        return Carbon::parse($this->tanggal->toDateString().' '.$endTime);
    }

    public function getHasEndedAttribute(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    public function getIsFreeAttribute(): bool
    {
        return ! $this->biaya_per_pemain || (int) $this->biaya_per_pemain <= 0;
    }

    public function getSuggestedPricePerPlayerAttribute(): int
    {
        $total = (int) ($this->booking?->total_price ?? 0);
        $players = max(1, (int) ($this->jumlah_pemain ?? 1));

        return $total > 0 ? (int) ceil($total / $players) : 0;
    }

    public function getResolvedLapanganAttribute()
    {
        return $this->directLapangan ?: $this->booking?->lapangan;
    }

    public function getVenueAttribute()
    {
        $lapangan = $this->resolved_lapangan;
        return $lapangan?->venue ?: $this->directVenue ?: $this->booking?->lapangan?->venue;
    }

    public function getMapsUrlAttribute(): ?string
    {
        $venue = $this->venue;
        $lapangan = $this->resolved_lapangan;
        $address = $venue?->address ?: $lapangan?->lokasi;

        $venueMapUrl = $venue?->usable_google_maps_url;
        if ($venueMapUrl) {
            return $venueMapUrl;
        }

        if ($venue && is_numeric($venue->latitude) && is_numeric($venue->longitude)) {
            $lat = $venue->latitude;
            $lng = $venue->longitude;

            return 'https://www.google.com/maps/dir/?api=1&destination='.$lat.','.$lng;
        }

        return $address
            ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($address)
            : null;
    }

    public function getMapsEmbedUrlAttribute(): ?string
    {
        $venue = $this->venue;

        if ($venue && is_numeric($venue->latitude) && is_numeric($venue->longitude)) {
            $lat = (float) $venue->latitude;
            $lng = (float) $venue->longitude;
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

    public function getVenueAddressAttribute(): ?string
    {
        $lapangan = $this->resolved_lapangan;
        return $this->venue?->address ?: $lapangan?->lokasi;
    }

    public function getWhatsappNumberAttribute(): ?string
    {
        $phone = trim((string) $this->contact_phone);

        if ($phone === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }
}
