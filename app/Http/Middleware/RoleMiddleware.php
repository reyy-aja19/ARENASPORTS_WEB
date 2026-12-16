<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->session()->get('admin_logged_in')) {
            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $userId = $request->session()->get('admin_user_id');
        $role = $request->session()->get('admin_role');

        if (!$userId || !$role) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Sesi login tidak valid. Silakan login kembali.');
        }

        // Sinkronkan role sesi dengan role aktual DB untuk mencegah token/sesi lama
        // tetap memakai hak akses user setelah role berubah (mis. disetujui jadi venue_admin).
        $actualRole = \App\Models\User::whereKey($userId)->value('role');
        if (!is_string($actualRole) || $actualRole === '') {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Sesi login tidak valid. Silakan login kembali.');
        }

        if ($actualRole !== $role) {
            $request->session()->put('admin_role', $actualRole);
            $role = $actualRole;
        }

        if (!in_array($role, $roles, true)) {
            // Pemisahan role ketat: admin tidak boleh masuk area user, user tidak boleh masuk area admin.
            $adminRoles = ['admin', 'superadmin', 'venue_admin'];

            if (in_array($role, $adminRoles, true) && in_array('user', $roles, true)) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Akun admin hanya dapat mengakses dashboard admin.');
            }

            if ($role === 'user' && (in_array('superadmin', $roles, true) || in_array('venue_admin', $roles, true))) {
                return redirect()->route('user.home')
                    ->with('error', 'Akun pengguna hanya dapat mengakses halaman pengguna.');
            }

            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Kebijakan B2: pemohon venue (pending/revision) tetap boleh memakai fitur User.
        // Akses User baru ditutup ketika role benar-benar berubah menjadi venue_admin/superadmin.

        return $next($request);
    }
}
