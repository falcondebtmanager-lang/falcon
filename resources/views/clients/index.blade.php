@extends('layouts.app')

@section('title', 'Clients')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Clients</h1>
            <p class="text-sm text-slate-500">Organisations whose debt portfolios you manage. Click a client to open their dashboard.</p>
        </div>
        <a href="{{ route('clients.create') }}" class="rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">
            New client
        </a>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, registration, email"
               class="w-64 rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        <select name="status" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
        </select>
        <button class="rounded-sm border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">Filter</button>
    </form>

    <div class="overflow-hidden rounded-sm border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Client</th>
                    <th class="px-4 py-3">Contact</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Users</th>
                    <th class="px-4 py-3 text-right">Cases</th>
                    <th class="px-4 py-3 text-right">Uploads</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($clients as $client)
                    <tr class="cursor-pointer hover:bg-slate-50" onclick="window.location='{{ route('clients.show', $client) }}'">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if ($client->logoUrl())
                                    <img src="{{ $client->logoUrl() }}" alt="{{ $client->name }}" class="h-8 w-8 flex-none rounded-sm border border-slate-200 bg-white object-contain p-0.5">
                                @endif
                                <div>
                                    <a href="{{ route('clients.show', $client) }}" class="font-medium text-brand-700 hover:text-brand-900">{{ $client->name }}</a>
                                    <div class="text-xs text-slate-500">{{ $client->registration_number }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            <div>{{ $client->contact_name }}</div>
                            <div class="text-xs text-slate-500">{{ $client->contact_email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $client->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ ucfirst($client->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">{{ number_format($client->users_count) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($client->debt_cases_count) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($client->upload_batches_count) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('clients.show', $client) }}"
                               class="inline-flex items-center gap-1 rounded-sm border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-slate-100">
                                View
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No clients found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $clients->links() }}</div>
@endsection
