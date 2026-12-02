<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user, AuditLogger $audit)
    {
        $original = $request->user();

        abort_unless($original->isAdmin(), 403);
        abort_if($original->is($user), 403, 'You cannot impersonate yourself.');
        abort_if($user->isAdmin(), 403, 'Administrators cannot be impersonated.');
        abort_if($request->session()->has('impersonator_id'), 403, 'Already impersonating.');

        $audit->log('user.impersonated', $user, ['actor' => $original->id]);

        Auth::login($user);
        $request->session()->put('impersonator_id', $original->id);
        $request->session()->put('2fa_verified', true);

        return redirect()->route('dashboard')->with('status', 'You are now impersonating '.$user->name.'.');
    }

    public function stop(Request $request, AuditLogger $audit)
    {
        $originalId = $request->session()->pull('impersonator_id');
        $original = $originalId ? User::find($originalId) : null;

        if (! $original) {
            Auth::logout();

            return redirect()->route('falcon.login');
        }

        $audit->log('user.impersonation_stopped', $original);
        Auth::login($original);
        $request->session()->put('2fa_verified', true);

        return redirect()->route('users.index')->with('status', 'Returned to your account.');
    }
}
