@extends('layouts.app')

@section('title', 'Edit user')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Edit {{ $user->name }}</h1>
        <p class="text-sm text-slate-500">{{ $user->email }}</p>
    </div>

    <form method="POST" action="{{ route('users.update', $user) }}" class="max-w-2xl rounded-sm border border-slate-200 bg-white p-5">
        @csrf
        @method('PATCH')

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="mb-1 block text-sm font-medium">Full name</label>
                <input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}"
                       class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
            </div>

            <div>
                <label for="role" class="mb-1 block text-sm font-medium">Role</label>
                <select id="role" name="role"
                        class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user->role->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="client_id" class="mb-1 block text-sm font-medium">Client</label>
                <select id="client_id" name="client_id"
                        class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                    <option value="">— None (Falcon users) —</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" @selected(old('client_id', $user->client_id) === $client->id)>{{ $client->name }}</option>
                    @endforeach
                </select>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300">
                Account is active
            </label>

            <div>
                <label for="team" class="mb-1 block text-sm font-medium">Team</label>
                <input id="team" name="team" type="text" value="{{ old('team', $user->team) }}"
                       class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
            </div>

            <div class="sm:col-span-2">
                <span class="mb-1 block text-sm font-medium">Extra permissions</span>
                <p class="mb-2 text-xs text-slate-500">Role defaults are always included. Add extra capabilities below.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($permissionOptions as $value => $label)
                        <label class="flex items-start gap-2 text-xs text-slate-700">
                            <input type="checkbox" name="permissions[]" value="{{ $value }}" @checked(in_array($value, old('permissions', $user->permissions ?? []), true)) class="mt-0.5 rounded border-slate-300">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="mt-5 flex items-center gap-3">
            <button type="submit" class="rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">Save changes</button>
            <a href="{{ route('users.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Cancel</a>
        </div>
    </form>

    @php($me = auth()->user())
    @if (! $user->is($me))
        <div class="mt-6 max-w-2xl rounded-sm border border-slate-200 bg-white p-5">
            <h2 class="mb-3 text-sm font-semibold text-slate-700">Account actions</h2>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('users.reset-two-factor', $user) }}">@csrf<button class="rounded-sm border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold hover:bg-slate-100">Reset 2FA</button></form>
                <form method="POST" action="{{ route('users.unlock', $user) }}">@csrf<button class="rounded-sm border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold hover:bg-slate-100">Unlock account</button></form>
                @if (! $user->isAdmin())
                    <form method="POST" action="{{ route('users.impersonate', $user) }}">@csrf<button class="rounded-sm bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">Impersonate</button></form>
                @endif
            </div>
            @if ($user->isLocked())
                <p class="mt-3 text-xs text-rose-700">Currently locked until {{ $user->locked_until->toDayDateTimeString() }}.</p>
            @endif
        </div>
    @endif
@endsection
