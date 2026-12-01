<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Helper untuk mengubah nilai media yang tersimpan di database menjadi URL
 * yang bisa langsung dipakai di view/API.
 *
 * Nilai berupa URL absolut (mis. Cloudinary) dikembalikan apa adanya.
 */
class Media
{
    public static function url(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        // URL protocol-relative (//cdn.example.com/...).
        if (str_starts_with($path, '//')) {
            return $path;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        do {
            $previous = $path;

            foreach (['public/storage/', 'storage/', 'public/'] as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    $path = substr($path, strlen($prefix));
                    break;
                }
            }
        } while ($path !== $previous);

        if ($path === '' || str_contains($path, '../')) {
            return null;
        }

        if (Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        $candidates = [$path];

        if (str_starts_with($path, 'venues/')) {
            $candidates[] = 'uploads/' . $path;
            $candidates[] = 'uploads/venues/' . substr($path, strlen('venues/'));
        } elseif (str_starts_with($path, 'lapangan/')) {
            $candidates[] = 'uploads/courts/' . basename($path);
        } elseif (str_starts_with($path, 'uploads/')) {
            $candidates[] = substr($path, strlen('uploads/'));
        }

        foreach (array_unique($candidates) as $candidate) {
            if (is_file(public_path($candidate))) {
                return asset($candidate);
            }
        }

        return null;
    }
}
