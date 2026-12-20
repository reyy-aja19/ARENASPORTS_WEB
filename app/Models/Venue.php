<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Venue extends Model
{
    protected $fillable = [
        'owner_admin_id',
        'venue_application_id',
        'name',
        'slug',
        'address',
        'contact_phone',
        'description',
        'photo',
        'sports',
        'status',
        'google_maps_url',
        'operating_hours',
        'city',
        'province',
        'latitude',
        'longitude',
        'facilities',
        'gallery',
        'company_name',
        'business_type',
        'nib',
        'company_address',
        'company_phone',
        'company_description',
        'entity_type',
        'operational_status',
        'opening_time',
        'closing_time',
        'operating_days',
    ];

    protected function casts(): array
    {
        return [
            'sports' => 'array',
            'facilities' => 'array',
            'gallery' => 'array',
            'operating_days' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function getIsOperatingAttribute(): bool
    {
        return ($this->operational_status ?: 'Beroperasi') === 'Beroperasi';
    }

    /**
     * Apakah venue sedang buka saat ini (WIB) berdasarkan status operasional,
     * hari operasional, dan jam buka-tutup.
     */
    public function getIsOpenNowAttribute(): bool
    {
        if (!$this->is_operating) {
            return false;
        }

        $nowWib = now('Asia/Jakarta');
        $dayMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
        $todayName = $dayMap[(int) $nowWib->dayOfWeekIso] ?? null;
        $operatingDays = $this->operating_days_list;
        if ($todayName && !empty($operatingDays) && !in_array($todayName, $operatingDays, true)) {
            return false;
        }

        if (strcasecmp(trim((string) $this->operating_hours), '24 Jam') === 0) {
            return true;
        }

        $open = $this->formatTime($this->opening_time);
        $close = $this->formatTime($this->closing_time);
        if (!$open || !$close) {
            return true;
        }

        if ($open === '00:00' && $close === '00:00') {
            return true;
        }

        $nowHm = $nowWib->format('H:i');
        if ($close <= $open) {
            // Jam tutup melewati tengah malam (mis. 08:00 - 00:00 atau 10:00 - 02:00)
            return $nowHm >= $open || $nowHm < $close;
        }

        return $nowHm >= $open && $nowHm < $close;
    }

    public function getLiveOperationalLabelAttribute(): string
    {
        if (!$this->is_operating) {
            return $this->operational_status ?: 'Tutup';
        }

        return $this->is_open_now ? 'Beroperasi' : 'Tutup (Di Luar Jam Operasional)';
    }

    /**
     * Nama pengelola yang ditampilkan di halaman publik. Perusahaan hanya
     * dipakai jika memang tersedia; jika tidak, gunakan nama pemilik venue.
     */
    public function getManagedByAttribute(): ?string
    {
        $company = trim((string) $this->company_name);

        if ($company !== '' && $this->entity_type !== 'Perorangan') {
            return $company;
        }

        return $this->owner?->name ?: $company ?: null;
    }

    public function getCompanyInformationAvailableAttribute(): bool
    {
        return collect([
            $this->company_name,
            $this->company_address,
            $this->company_phone,
            $this->company_description,
            $this->nib,
        ])->filter(fn ($value) => trim((string) $value) !== '')->isNotEmpty();
    }

    public function getOperatingDaysListAttribute(): array
    {
        $days = $this->operating_days;

        if (!is_array($days) || $days === []) {
            return ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        }

        return array_values(array_intersect(
            ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
            $days
        ));
    }

    public function getOperatingHoursTextAttribute(): string
    {
        if (strcasecmp(trim((string) $this->operating_hours), '24 Jam') === 0) {
            return '24 Jam';
        }

        if (!$this->opening_time && !$this->closing_time) {
            return trim((string) $this->operating_hours) ?: 'Belum diinformasikan';
        }

        $open = $this->formatTime($this->opening_time);
        $close = $this->formatTime($this->closing_time);

        if ($open === '00:00' && $close === '00:00') {
            return '24 Jam';
        }

        if ($open && $close) {
            return $open . ' – ' . $close;
        }

        return $open ?: ($close ?: 'Belum diinformasikan');
    }

    public function getOperatingDaysTextAttribute(): string
    {
        $days = $this->operating_days_list;

        if (count($days) === 7) {
            return 'Setiap hari';
        }

        return implode(', ', $days);
    }

    public function getUsableGoogleMapsUrlAttribute(): ?string
    {
        return self::sanitizeMapUrl($this->google_maps_url);
    }

    public static function sanitizeMapUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (!preg_match('/^https?:\/\//i', $url)) {
            return null;
        }

        // Tolak placeholder short-link yang menghasilkan "Dynamic Link Not Found".
        if (preg_match('/maps\.app\.goo\.gl\/example/i', $url)) {
            return null;
        }

        return $url;
    }

    /**
     * Foto utama + galeri, dipakai oleh slider di halaman detail venue.
     */
    public function getPhotoGalleryUrlsAttribute(): array
    {
        $urls = [];

        if ($cover = $this->photo_url) {
            $urls[] = $cover;
        }

        foreach ($this->gallery_urls as $url) {
            if (!in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    private function formatTime($value): ?string
    {
        if (!$value) {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($value)->format('H:i');
        } catch (\Throwable) {
            return null;
        }
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_admin_id');
    }

    public function lapangans()
    {
        return $this->hasMany(Lapangan::class, 'venue_id');
    }

    public function promos()
    {
        return $this->hasMany(Promo::class);
    }

    public function globalPromos()
    {
        return $this->belongsToMany(Promo::class, 'promo_venues')->withTimestamps();
    }

    public function withdrawals()
    {
        return $this->hasMany(VenueWithdrawal::class);
    }

    /**
     * Foto bawaan untuk venue yang fotonya tidak ada lagi di server
     * (misalnya karena container deploy dibuat ulang). Semua berkas ini
     * ikut tersimpan di repository sehingga selalu tersedia.
     */
    private const FALLBACK_PHOTOS = [
        'uploads/courts/20260425184205-6T9Ggss6.jpg',
        'uploads/courts/20260425184419-6s6ixWyv.jpg',
        'uploads/courts/20261112135504-RiuORs9p.png',
    ];

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->resolvePhotoUrl($this->photo) ?? $this->fallbackPhotoUrl();
    }

    /**
     * URL fallback yang hanya menunjuk berkas lokal yang benar-benar ada.
     * Dipakai oleh kartu venue sebagai percobaan kedua ketika request foto
     * utama gagal di browser.
     */
    public function getFallbackPhotoUrlAttribute(): ?string
    {
        return $this->fallbackPhotoUrl();
    }

    /**
     * Daftar foto galeri venue yang benar-benar bisa dibuka.
     */
    public function getGalleryUrlsAttribute(): array
    {
        $images = is_array($this->gallery) ? $this->gallery : [];

        $urls = [];
        foreach ($images as $image) {
            $url = $this->resolvePhotoUrl(is_string($image) ? $image : null);
            if ($url !== null) {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Ubah berbagai format path lama menjadi URL same-origin.
     *
     * URL relatif sengaja digunakan untuk file lokal agar host/port foto
     * mengikuti host/port halaman yang sedang dibuka (localhost,
     * 127.0.0.1, maupun domain deployment), bukan APP_URL yang mungkin
     * berbeda dari host aktual browser.
     */
    private function resolvePhotoUrl(?string $photo): ?string
    {
        $photo = trim((string) $photo);
        if ($photo === '') {
            return null;
        }

        // URL eksternal dan protocol-relative tetap dipertahankan.
        if (preg_match('/^(?:https?:)?\\/\\//i', $photo)) {
            return $photo;
        }

        $path = ltrim(str_replace('\\', '/', $photo), '/');
        $path = preg_replace('#/+#', '/', $path);

        // Normalisasi prefix URL/path lama, termasuk prefix berulang.
        do {
            $previous = $path;

            if (str_starts_with($path, 'public/storage/')) {
                $path = substr($path, strlen('public/storage/'));
            } elseif (str_starts_with($path, 'storage/')) {
                $path = substr($path, strlen('storage/'));
            } elseif (str_starts_with($path, 'public/')) {
                $path = substr($path, strlen('public/'));
            }
        } while ($path !== $previous);

        if ($path === '' || str_contains($path, '../')) {
            return null;
        }

        // File yang dikelola disk public: storage/app/public/{path}.
        if (Storage::disk('public')->exists($path)) {
            return $this->localPublicUrl('storage/' . $path);
        }

        // Kompatibilitas foto lama yang pernah disimpan di public/uploads.
        $legacyCandidates = [$path];

        if (str_starts_with($path, 'venues/')) {
            $legacyCandidates[] = 'uploads/' . $path;
            $legacyCandidates[] = 'uploads/venues/' . substr($path, strlen('venues/'));
        } elseif (str_starts_with($path, 'uploads/')) {
            $legacyCandidates[] = substr($path, strlen('uploads/'));
        }

        foreach (array_unique($legacyCandidates) as $candidate) {
            if (is_file(public_path($candidate))) {
                return $this->localPublicUrl($candidate);
            }
        }

        return null;
    }

    /**
     * Bentuk URL root-relative dan encode setiap segmen path.
     */
    private function localPublicUrl(string $path): string
    {
        $segments = array_map('rawurlencode', explode('/', ltrim($path, '/')));

        return '/' . implode('/', $segments);
    }

    private function fallbackPhotoUrl(): ?string
    {
        foreach (self::FALLBACK_PHOTOS as $candidate) {
            if (is_file(public_path($candidate))) {
                return $this->localPublicUrl($candidate);
            }
        }

        return null;
    }

}
