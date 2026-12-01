<?php

namespace App\Http\Middleware;

use App\Services\RememberMeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RememberMe
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('admin_logged_in')) {
            $user = app(RememberMeService::class)->attempt($request);

            if ($user) {
                $request->session()->regenerate();

                $request->session()->put([
                    'admin_logged_in' => true,
                    'admin_user_id' => $user->id,
                    'admin_role' => $user->role,
                ]);
            }
        }

        return $next($request);
    }
}
