<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateWebOrApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken()) {
            return app(AuthenticateApiToken::class)->handle($request, $next);
        }

        return app(CekLogin::class)->handle($request, $next);
    }
}
