@extends('layouts.app')

@section('title', 'Invitations')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Invitations</h1>
        <p class="text-sm text-slate-500">Invite users to Falcon Portal. Invitations expire after 3 days.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-1">
            <form method="POST" action="{{ route('invitations.store') }}" class="rounded-sm border border-slate-200 bg-white p-5">
                @csrf
                <h2 class="mb-4 text-sm font-semibold text-slate-700">New invitation</h2>

                <div class="space-y-4">
                    <div>
                        <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}"
                               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                    </div>

                    <div>
                        <label for="role" class="mb-1 block text-sm font-medium">Role</label>
                        <select id="role" name="role"
                                class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                            @foreach ($roles as $value => $label)
                                @continue($value === 'falcon_admin' && ! auth()->user()->isAdmin())
                                <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="client_id" class="mb-1 block text-sm font-medium">Client</label>
                        <select id="client_id" name="client_id"
                                class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                            <option value="">— None (Falcon users) —</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected(old('client_id') === $client->id)>{{ $client->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Required for client roles.</p>
                    </div>
                </div>

                <button type="submit" class="mt-5 w-full rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">
                    Send invitation
                </button>
            </form>
        </div>

        <div class="lg:col-span-2">
            <div class="overflow-hidden rounded-sm border border-slate-200 bg-white">
                <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-700">Sent invitations</h2></div>
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Expires</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($invitations as $invitation)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800">{{ $invitation->email }}</div>
                                    <div class="text-xs text-slate-500">by {{ $invitation->inviter?->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $invitation->role->label() }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $invitation->client?->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($invitation->accepted_at)
                                        <span class="text-emerald-600">Accepted</span>
                                    @elseif ($invitation->isExpired())
                                        <span class="text-rose-600">Expired</span>
                                    @else
                                        <span class="text-amber-600">Pending</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-500">{{ $invitation->expires_at->toFormattedDateString() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No invitations sent yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $invitations->links() }}</div>
        </div>
    </div>
@endsection
