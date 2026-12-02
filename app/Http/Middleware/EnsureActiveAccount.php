<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every authenticated request: a deactivated user, or a user whose
 * client is suspended, is logged out immediately (kills existing sessions).
 */
class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $clientSuspended = $user->client_id && ! $user->client?->isActive();

            if (! $user->is_active || $clientSuspended) {
                $redirect = $user->isFalcon() ? 'falcon.login' : 'login';

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route($redirect)->withErrors(['email' => 'This account is not active.']);
            }
        }

        return $next($request);
    }
}
