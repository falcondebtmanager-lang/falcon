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

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <a href="{{ route('cases.index', request()->except('tracking_status', 'page')) }}" class="rounded-sm border border-slate-200 bg-white p-3 hover:bg-slate-50">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Total beneficiaries</p>
            <p class="mt-1 text-xl font-bold text-slate-800">{{ number_format($trackingCounts['total']) }}</p>
        </a>
        <div class="rounded-sm border border-slate-200 bg-white p-3">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Tracked</p>
            <p class="mt-1 text-xl font-bold text-brand-700">{{ number_format($trackingCounts['tracked']) }}</p>
        </div>
        <a href="{{ route('cases.index', array_merge(request()->except('page'), ['tracking_status' => 'found'])) }}" class="rounded-sm border border-slate-200 bg-white p-3 hover:bg-slate-50">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Found</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($trackingCounts['found']) }}</p>
        </a>
        <a href="{{ route('cases.index', array_merge(request()->except('page'), ['tracking_status' => 'in_progress'])) }}" class="rounded-sm border border-slate-200 bg-white p-3 hover:bg-slate-50">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">In progress</p>
            <p class="mt-1 text-xl font-bold text-sky-700">{{ number_format($trackingCounts['in_progress']) }}</p>
        </a>
        <a href="{{ route('cases.index', array_merge(request()->except('page'), ['tracking_status' => 'pending'])) }}" class="rounded-sm border border-slate-200 bg-white p-3 hover:bg-slate-50">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Pending</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($trackingCounts['pending']) }}</p>
        </a>
        <a href="{{ route('cases.index', array_merge(request()->except('page'), ['tracking_status' => 'unreachable'])) }}" class="rounded-sm border border-slate-200 bg-white p-3 hover:bg-slate-50">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Unreachable</p>
            <p class="mt-1 text-xl font-bold text-rose-700">{{ number_format($trackingCounts['unreachable']) }}</p>
        </a>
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
        <select name="tracking_status" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            <option value="">All tracking</option>
            @foreach ($trackingStatuses as $value => $label)
                <option value="{{ $value }}" @selected(request('tracking_status') === $value)>{{ $label }}</option>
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
        @if (request()->hasAny(['q', 'status', 'stage', 'tracking_status', 'client', 'assigned']))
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
                    <th class="px-4 py-3">Tracking</th>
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
                        <td class="px-4 py-3">@include('partials.tracking-status', ['trackingStatus' => $case->tracking_status, 'short' => true])</td>
                        <td class="px-4 py-3 text-slate-600">{{ $case->stage->label() }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $case->assignee?->name ?? 'Unassigned' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ auth()->user()->isFalcon() ? 9 : 8 }}" class="px-4 py-8 text-center text-slate-500">No cases found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $cases->links() }}</div>
@endsection
