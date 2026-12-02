@extends('layouts.app')

@section('title', 'Cases')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Cases</h1>
        <p class="text-sm text-slate-500">Debt cases you have access to.</p>
        @if ($savedViews->isNotEmpty())
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                <span class="text-muted">Saved views:</span>
                @foreach ($savedViews as $view)
                    <a href="{{ $view->url() }}" class="rounded-full border border-line bg-white px-2.5 py-1 font-semibold text-brand-700 hover:bg-soft">{{ $view->name }}</a>
                @endforeach
            </div>
        @endif
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search reference or debtor"
               class="w-56 rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        <select name="status" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="stage" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            <option value="">All stages</option>
            @foreach ($stages as $value => $label)
                <option value="{{ $value }}" @selected(request('stage') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($clients->isNotEmpty())
            <select name="client" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                <option value="">All clients</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(request('client') === $client->id)>{{ $client->name }}</option>
                @endforeach
            </select>
        @endif
        @if ($staff->isNotEmpty())
            <select name="assigned" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                <option value="">Any assignee</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" @selected(request('assigned') === $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
        @endif
        <button class="rounded-sm border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">Filter</button>
        @if (request()->hasAny(['q', 'status', 'stage', 'client', 'assigned']))
            <a href="{{ route('cases.index') }}" class="rounded-sm px-4 py-2 text-sm text-slate-500 hover:text-slate-700">Reset</a>
        @endif
    </form>

    @can('act-on-cases')
        <form id="bulk-form" method="POST" action="{{ route('cases.bulk.update') }}" class="mb-4 flex flex-wrap items-center gap-2 rounded-sm border border-line bg-soft/60 p-3 text-sm">
            @csrf
            @method('PATCH')
            <span class="font-semibold text-ink">Bulk update selected:</span>
            <select name="status" class="rounded-sm border border-slate-300 px-2 py-1.5 text-xs" required>
                @foreach ($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
            <select name="stage" class="rounded-sm border border-slate-300 px-2 py-1.5 text-xs" required>
                @foreach ($stages as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
            @if ($staff->isNotEmpty())
                <select name="assigned_to" class="rounded-sm border border-slate-300 px-2 py-1.5 text-xs">
                    <option value="">Unassign</option>
                    @foreach ($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach
                </select>
            @endif
            <button class="btn-gold btn-sm">Apply</button>
        </form>
    @endcan

    <div class="overflow-hidden rounded-sm border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    @can('act-on-cases')<th class="w-8 px-4 py-3"></th>@endcan
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Debtor</th>
                    @if (auth()->user()->isFalcon())
                        <th class="px-4 py-3">Client</th>
                    @endif
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Stage</th>
                    <th class="px-4 py-3">Assignee</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($cases as $case)
                    <tr class="hover:bg-slate-50">
                        @can('act-on-cases')
                            <td class="px-4 py-3"><input type="checkbox" name="case_ids[]" value="{{ $case->id }}" form="bulk-form" class="rounded border-line"></td>
                        @endcan
                        <td class="px-4 py-3">
                            <a href="{{ route('cases.show', $case) }}" class="font-medium text-brand-700 hover:text-brand-900">{{ $case->reference }}</a>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $case->debtor_name }}</td>
                        @if (auth()->user()->isFalcon())
                            <td class="px-4 py-3 text-slate-600">{{ $case->client?->name }}</td>
                        @endif
                        <td class="px-4 py-3 text-right font-medium">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</td>
                        <td class="px-4 py-3">@include('partials.case-status', ['status' => $case->status])</td>
                        <td class="px-4 py-3 text-slate-600">{{ $case->stage->label() }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $case->assignee?->name ?? 'Unassigned' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ auth()->user()->isFalcon() ? 8 : 7 }}" class="px-4 py-8 text-center text-slate-500">No cases found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $cases->links() }}</div>
@endsection
