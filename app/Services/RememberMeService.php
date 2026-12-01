<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

/**
 * "Ingat saya" untuk autentikasi berbasis session kustom.
 *
 * Cookie berisi "{user_id}|{token}". Yang disimpan di database hanya hash
 * token, sehingga jika isi database bocor token mentah tidak bisa dipakai.
 */
class RememberMeService
{
    public const COOKIE = 'arenasports_remember';

    private const DAYS = 30;

    /**
     * Aktifkan remember me: simpan hash token baru dan kirim cookie.
     */
    public function remember(User $user, Request $request): void
    {
        $token = Str::random(64);

        User::whereKey($user->getKey())->update([
            'remember_token' => hash('sha256', $token),
        ]);

        Cookie::queue($this->makeCookie(
            $request,
            $user->getKey() . '|' . $token
        ));
    }

    /**
     * Hapus token di database dan cookie di browser.
     */
    public function forget(User $user, Request $request): void
    {
        User::whereKey($user->getKey())->update([
            'remember_token' => null,
        ]);

        Cookie::queue(Cookie::forget(self::COOKIE, '/', null));
    }

    /**
     * Coba login otomatis dari cookie. Mengembalikan user jika token valid.
     */
    public function attempt(Request $request): ?User
    {
        $value = trim((string) $request->cookie(self::COOKIE, ''));

        if ($value === '' || ! str_contains($value, '|')) {
            return null;
        }

        [$id, $token] = explode('|', $value, 2);

        $id = (int) $id;
        $token = trim($token);

        if ($id < 1 || $token === '') {
            return null;
        }

        $user = User::find($id);

        if (! $user || ! $user->remember_token || $user->status !== 'Aktif') {
            return null;
        }

        if (! hash_equals($user->remember_token, hash('sha256', $token))) {
            return null;
        }

        // Rotasi token setiap kali auto-login untuk mengurangi risiko replay.
        $this->remember($user, $request);

        return $user;
    }

    private function makeCookie(Request $request, string $value): SymfonyCookie
    {
        return cookie(
            self::COOKIE,
            $value,
            self::DAYS * 24 * 60,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax'
        );
    }
}
