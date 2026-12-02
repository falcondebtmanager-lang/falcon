<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mandatory two-factor authentication.
 * - Users who have not configured 2FA are sent to setup.
 * - Users who have configured it must verify it once per session.
 */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('auth.two_factor.required')) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user || $request->routeIs('logout', 'two-factor.*')) {
            return $next($request);
        }

        if (! $user->hasTwoFactor()) {
            return redirect()->route('two-factor.setup');
        }

        if (! $request->session()->get('2fa_verified')) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
