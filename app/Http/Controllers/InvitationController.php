<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Invitation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class InvitationController extends Controller
{
    public function index()
    {
        return view('invitations.index', [
            'invitations' => Invitation::query()->with(['client', 'inviter'])->latest()->paginate(20),
            'clients' => Client::query()->orderBy('name')->get(),
            'roles' => Role::options(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::enum(Role::class)],
            'client_id' => ['nullable', 'uuid', 'exists:clients,id'],
        ]);

        $role = Role::from($data['role']);
        $actor = $request->user();

        if ($role->isFalcon() && ! $actor->isAdmin()) {
            return back()->withErrors(['role' => 'Only a Falcon admin can invite Falcon users.'])->withInput();
        }

        if ($role->isClient() && empty($data['client_id'])) {
            return back()->withErrors(['client_id' => 'Select a client for this invitation.'])->withInput();
        }

        if ($role->isFalcon()) {
            $data['client_id'] = null;
        }

        if (User::where('email', strtolower($data['email']))->exists()) {
            return back()->withErrors(['email' => 'A user with this email already exists.'])->withInput();
        }

        [$invitation, $rawToken] = Invitation::issue(
            $data['email'],
            $role,
            $data['client_id'] ?? null,
            $actor,
        );

        $url = route('invitations.accept', ['token' => $rawToken]);

        try {
            Mail::raw(
                "You have been invited to Falcon Portal.\n\nSet up your account here:\n{$url}\n\nThis link expires on {$invitation->expires_at->toDayDateTimeString()}.",
                fn ($message) => $message->to($invitation->email)->subject('Your Falcon Portal invitation')
            );
        } catch (\Throwable $e) {
            report($e);
        }

        $audit->log('invitation.created', $invitation, ['role' => $role->value, 'client_id' => $invitation->client_id]);

        return redirect()->route('invitations.index')
            ->with('status', 'Invitation created. Share the link below if email delivery is not configured.')
            ->with('invitation_link', $url);
    }
}
