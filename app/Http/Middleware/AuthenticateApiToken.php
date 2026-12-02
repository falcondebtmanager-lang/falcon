<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $bearer = $request->bearerToken();

        if (! $bearer) {
            return response()->json(['message' => 'Missing API token.'], 401);
        }

        $token = ApiToken::query()
            ->with('user.client')
            ->where('token_hash', hash('sha256', $bearer))
            ->first();

        if (! $token || $token->isExpired() || ! $token->user?->is_active) {
            return response()->json(['message' => 'Invalid or expired API token.'], 401);
        }

        if ($ability && ! $token->hasAbility($ability)) {
            return response()->json(['message' => 'Token does not allow this action.'], 403);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        Auth::setUser($token->user);

        return $next($request);
    }
}
