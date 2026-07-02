<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || blank($user->getAppAuthenticationSecret())) {
            abort(403, 'Two-factor authentication is required.');
        }

        return $next($request);
    }
}
