<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvitationAcceptanceController extends Controller
{
    public function show(string $token)
    {
        $invitation = Invitation::findValid($token);

        if (! $invitation) {
            return redirect()->route('login')->withErrors(['email' => 'This invitation is invalid or has expired.']);
        }

        return view('auth.invitations.accept', ['invitation' => $invitation, 'token' => $token]);
    }

    public function store(Request $request, string $token, AuditLogger $audit)
    {
        $invitation = Invitation::findValid($token);

        if (! $invitation) {
            return redirect()->route('login')->withErrors(['email' => 'This invitation is invalid or has expired.']);
        }

        if (User::where('email', $invitation->email)->exists()) {
            return redirect()->route('login')->withErrors(['email' => 'An account with this email already exists.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($invitation, $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $invitation->email,
                'role' => $invitation->role,
                'client_id' => $invitation->client_id,
                'password' => $data['password'],
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });

        $audit->log('invitation.accepted', $user, ['invitation_id' => $invitation->id], $user);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('2fa_verified', false);

        return redirect()->route('dashboard');
    }
}
