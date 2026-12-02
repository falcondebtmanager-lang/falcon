<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showClient()
    {
        return $this->showForm('client');
    }

    public function showFalcon()
    {
        return $this->showForm('falcon');
    }

    public function storeClient(Request $request, AuditLogger $audit)
    {
        return $this->attempt($request, $audit, 'client');
    }

    public function storeFalcon(Request $request, AuditLogger $audit)
    {
        return $this->attempt($request, $audit, 'falcon');
    }

    public function destroy(Request $request, AuditLogger $audit)
    {
        $user = $request->user();
        $redirect = $user?->isFalcon() ? 'falcon.login' : 'login';

        if ($user) {
            $audit->log('auth.logout', $user, [], $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($redirect);
    }

    private function showForm(string $portal)
    {
        return view('auth.login', [
            'portal' => $portal,
            'action' => $portal === 'falcon' ? route('falcon.login.store') : route('login.store'),
            'switchUrl' => $portal === 'falcon' ? route('login') : route('falcon.login'),
            'switchLabel' => $portal === 'falcon' ? 'Client? Sign in to the client portal' : 'Falcon staff? Sign in here',
        ]);
    }

    private function attempt(Request $request, AuditLogger $audit, string $portal)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');
        $knownUser = User::where('email', strtolower($credentials['email']))->first();

        if ($knownUser?->isLocked()) {
            throw ValidationException::withMessages([
                'email' => 'This account is temporarily locked. Try again after '.$knownUser->locked_until->diffForHumans().'.',
            ]);
        }

        if (! Auth::attempt($credentials, $remember)) {
            if ($knownUser) {
                $attempts = $knownUser->failed_login_attempts + 1;
                $knownUser->forceFill([
                    'failed_login_attempts' => $attempts,
                    'locked_until' => $attempts >= 5 ? now()->addMinutes(15) : $knownUser->locked_until,
                ])->save();
            }

            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        $user = Auth::user();

        $allowed = $portal === 'falcon' ? $user->isFalcon() : $user->isClient();

        if (! $allowed) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => $portal === 'falcon'
                    ? 'This is the Falcon staff sign-in. Client accounts must use the client portal.'
                    : 'This is the client portal. Falcon staff must use the staff sign-in.',
            ]);
        }

        if (! $user->is_active || ($user->client_id && ! $user->client?->isActive())) {
            Auth::logout();

            throw ValidationException::withMessages(['email' => 'This account is not active.']);
        }

        $request->session()->regenerate();
        $request->session()->put('2fa_verified', false);

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
        $audit->log('auth.login', $user, ['portal' => $portal], $user);

        return redirect()->intended(route('dashboard'));
    }
}
