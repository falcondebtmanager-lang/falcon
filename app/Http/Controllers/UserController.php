<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Client;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->with('client')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')))
            ->when($request->filled('client'), fn ($query) => $query->where('client_id', $request->string('client')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'clients' => Client::query()->orderBy('name')->get(),
            'roles' => Role::options(),
        ]);
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user,
            'clients' => Client::query()->orderBy('name')->get(),
            'roles' => Role::options(),
            'permissionOptions' => User::permissionOptions(),
        ]);
    }

    public function update(Request $request, User $user, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::enum(Role::class)],
            'client_id' => ['nullable', 'uuid', 'exists:clients,id'],
            'is_active' => ['nullable', 'boolean'],
            'team' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(User::permissionOptions()))],
        ]);

        $role = Role::from($data['role']);

        if ($role->isClient() && empty($data['client_id'])) {
            return back()->withErrors(['client_id' => 'Client roles must be assigned to a client.'])->withInput();
        }

        if ($user->is($request->user()) && $role !== $user->role) {
            return back()->withErrors(['role' => 'You cannot change your own role.'])->withInput();
        }

        $user->update([
            'name' => $data['name'],
            'role' => $role,
            'client_id' => $role->isFalcon() ? null : $data['client_id'],
            'is_active' => $request->boolean('is_active'),
            'team' => $data['team'] ?? null,
            'permissions' => array_values($data['permissions'] ?? []),
        ]);

        $audit->log('user.updated', $user, ['fields' => ['name', 'role', 'client_id', 'is_active', 'team', 'permissions']]);

        return redirect()->route('users.index')->with('status', 'User updated.');
    }

    public function resetTwoFactor(User $user, AuditLogger $audit)
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $audit->log('user.two_factor_reset', $user);

        return back()->with('status', 'Two-factor authentication reset for '.$user->name.'.');
    }

    public function unlock(User $user, AuditLogger $audit)
    {
        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();
        $audit->log('user.unlocked', $user);

        return back()->with('status', 'Account unlocked.');
    }
}
