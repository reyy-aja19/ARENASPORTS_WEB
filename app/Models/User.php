<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'pin_hash',
        'role',
        'phone',
        'points',
        'status',
        'notify_promos',
        'profile_photo',
    ];

    protected $hidden = [
        'password',
        'pin_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_promos' => 'boolean',
        ];
    }


    public function isSuperAdmin()
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin()
    {
        return in_array($this->role, ['admin', 'superadmin', 'venue_admin']);
    }

    public function venue()
    {
        return $this->hasOne(Venue::class, 'owner_admin_id');
    }

    public function venues()
    {
        return $this->hasMany(Venue::class, 'owner_admin_id');
    }

    public function venueApplications()
    {
        return $this->hasMany(VenueApplication::class);
    }

    public function deviceTokens()
    {
        return $this->hasMany(UserDeviceToken::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function pointBalances()
    {
        return $this->hasMany(UserPointBalance::class);
    }

    public function redemptions()
    {
        return $this->hasMany(Redemption::class);
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        $photo = trim((string) $this->profile_photo);
        if ($photo === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $photo)) {
            return $photo;
        }

        $path = ltrim(str_replace('\\', '/', $photo), '/');
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        if (is_file(public_path($path))) {
            return asset($path);
        }

        return null;
    }
}
