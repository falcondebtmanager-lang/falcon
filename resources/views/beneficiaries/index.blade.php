@extends('layouts.app')

@section('title', $archived ? 'Archived beneficiaries' : 'Beneficiaries')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">{{ $archived ? 'Archived beneficiaries' : 'Beneficiaries' }}</h1>
            <p class="text-sm text-slate-500">
                {{ $archived ? 'Removed beneficiaries that can be restored.' : 'Search, categorise and manage the beneficiaries in your portfolio.' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($archived)
                <a href="{{ route('beneficiaries.index') }}" class="btn-outline">&larr; Active beneficiaries</a>
            @else
                @can('manage-beneficiaries')
                    <a href="{{ route('beneficiaries.create') }}" class="btn-gold">Add beneficiary</a>
                @endcan
                <a href="{{ route('beneficiaries.export') }}" class="btn-outline">Export CSV</a>
                @can('upload')
                    <a href="{{ route('batches.create') }}" class="btn-outline">Import CSV</a>
                    <a href="{{ route('batches.index') }}" class="btn-outline">Import history</a>
                @endcan
                <a href="{{ route('beneficiaries.categories.index') }}" class="btn-outline">Categories</a>
                @can('manage-beneficiaries')
                    @if ($stats['total'] > 0 && (! auth()->user()->isFalcon() || request('client')))
                        <form method="POST" action="{{ route('beneficiaries.destroy-all') }}" onsubmit="return confirm('Remove ALL beneficiaries? This cannot be undone. Beneficiaries with payments or payment plans will be skipped.');">
                            @csrf
                            @method('DELETE')
                            @if (request('client'))
                                <input type="hidden" name="client" value="{{ request('client') }}">
                            @endif
                            <button type="submit" class="btn-outline border-rose-300 text-rose-700 hover:bg-rose-50">Remove all beneficiaries</button>
                        </form>
                    @endif
                @endcan
            @endif
        </div>
    </div>

    @unless ($archived)
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-6">
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Beneficiaries</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Open</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($stats['open']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">In arrears</p>
                <p class="mt-1 text-2xl font-bold {{ $stats['in_arrears'] > 0 ? 'text-rose-700' : '' }}">{{ number_format($stats['in_arrears']) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Outstanding</p>
                @forelse ($stats['currencyTotals'] as $ccy => $totals)
                    <p class="mt-1 text-lg font-bold">{{ $ccy }} {{ number_format($totals['outstanding'], 2) }}</p>
                @empty
                    <p class="mt-1 text-lg font-bold">{{ $currency }} 0.00</p>
                @endforelse
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Recovered</p>
                @forelse ($stats['currencyTotals'] as $ccy => $totals)
                    <p class="mt-1 text-lg font-bold text-emerald-700">{{ $ccy }} {{ number_format($totals['recovered'], 2) }}</p>
                @empty
                    <p class="mt-1 text-lg font-bold text-emerald-700">{{ $currency }} 0.00</p>
                @endforelse
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Settled</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($stats['settled']) }}</p>
            </div>
        </div>
    @endunless

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        @if ($archived)
            <input type="hidden" name="archived" value="1">
        @endif
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, reference or email"
               class="w-60 rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        <select name="category" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            <option value="">All categories</option>
            <option value="none" @selected(request('category') === 'none')>Uncategorised</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category') === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @unless ($archived)
            <select name="status" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="tracking_status" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                <option value="">All tracking</option>
                @foreach ($trackingStatuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('tracking_status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="aging" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                <option value="">All ageing</option>
                @foreach (\App\Models\DebtCase::agingFilterOptions() as $value => $label)
                    <option value="{{ $value }}" @selected(request('aging') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        @endunless
        @if ($clients->isNotEmpty())
            <select name="client" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                <option value="">All clients</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(request('client') === $client->id)>{{ $client->name }}</option>
                @endforeach
            </select>
        @endif
        <select name="sort" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            <option value="">Newest first</option>
            <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
            <option value="amount_desc" @selected(request('sort') === 'amount_desc')>Highest balance</option>
            <option value="amount_asc" @selected(request('sort') === 'amount_asc')>Lowest balance</option>
            <option value="due_asc" @selected(request('sort') === 'due_asc')>Due date</option>
        </select>
        <button class="btn-outline">Filter</button>
        @if (request()->hasAny(['q', 'category', 'status', 'tracking_status', 'aging', 'client', 'sort']))
            <a href="{{ route('beneficiaries.index', $archived ? ['archived' => 1] : []) }}" class="px-3 py-2 text-sm text-slate-500 hover:text-slate-700">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-sm border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead class="bg-soft">
                    <tr>
                        <th class="th">Beneficiary</th>
                        <th class="th">Category</th>
                        <th class="th">Contact</th>
                        <th class="th text-right">Outstanding</th>
                        @unless ($archived)
                            <th class="th">Status</th>
                            <th class="th">Tracking</th>
                            <th class="th">Ageing</th>
                            <th class="th">Due</th>
                        @endunless
                        <th class="th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($cases as $case)
                        <tr class="hover:bg-soft/60">
                            <td class="td">
                                @if ($archived)
                                    <span class="font-semibold">{{ $case->debtor_name }}</span>
                                @else
                                    <a href="{{ route('beneficiaries.show', $case) }}" class="font-semibold text-brand-700 hover:text-brand-900">{{ $case->debtor_name }}</a>
                                @endif
                                <div class="text-xs text-muted">{{ $case->reference }}@if ($clients->isNotEmpty()) &middot; {{ $case->client?->name }}@endif</div>
                            </td>
                            <td class="td">
                                @include('partials.category-badge', ['category' => $case->beneficiaryCategory])
                            </td>
                            <td class="td text-sm text-slate-600">
                                <div>{{ $case->debtor_phone ?: 'No phone' }}</div>
                                <div class="text-xs text-muted">{{ $case->debtor_email ?: 'No email' }}</div>
                            </td>
                            <td class="td text-right">
                                <div class="font-semibold">{{ $case->currency }} {{ number_format($case->outstandingAmount(), 2) }}</div>
                                <div class="text-xs text-muted">of {{ number_format((float) $case->amount_owed, 2) }}</div>
                            </td>
                            @unless ($archived)
                                <td class="td">@include('partials.case-status', ['status' => $case->status])</td>
                                <td class="td">@include('partials.tracking-status', ['trackingStatus' => $case->tracking_status, 'short' => true])</td>
                                <td class="td">
                                    @php($risk = $case->riskBand())
                                    <span class="badge {{ $risk['tone'] }}">{{ $risk['label'] }}</span>
                                    <div class="mt-1 text-xs text-muted">{{ $case->agingLabel() }}</div>
                                </td>
                                <td class="td text-sm text-slate-600">{{ $case->due_date?->toFormattedDateString() ?? '—' }}</td>
                            @endunless
                            <td class="td text-right">
                                @if ($archived)
                                    @can('manage-beneficiaries')
                                        <form method="POST" action="{{ route('beneficiaries.restore', $case->id) }}">
                                            @csrf
                                            <button class="btn-outline btn-sm">Restore</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('beneficiaries.show', $case) }}" class="btn-outline btn-sm">View</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $archived ? 5 : 9 }}" class="px-4 py-10 text-center">
                                @if ($archived)
                                    <p class="text-sm text-slate-500">No archived beneficiaries.</p>
                                @else
                                    <p class="text-sm font-semibold text-slate-700">No beneficiaries yet.</p>
                                    <p class="mt-1 text-sm text-slate-500">Add a beneficiary manually or import a CSV to get started.</p>
                                    @can('manage-beneficiaries')
                                        <div class="mt-3 flex justify-center gap-2">
                                            <a href="{{ route('beneficiaries.create') }}" class="btn-gold btn-sm">Add beneficiary</a>
                                            @can('upload')
                                                <a href="{{ route('batches.create') }}" class="btn-outline btn-sm">Import CSV</a>
                                            @endcan
                                        </div>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
        <div>{{ $cases->links() }}</div>
        @unless ($archived)
            @if ($stats['archived'] > 0)
                <a href="{{ route('beneficiaries.index', ['archived' => 1]) }}" class="text-xs font-semibold text-brand-700 hover:text-brand-900">
                    View archived ({{ number_format($stats['archived']) }})
                </a>
            @endif
        @endunless
    </div>

    @can('manage-beneficiaries')
        @unless ($archived)
            @if ($stats['total'] > 0 && (! auth()->user()->isFalcon() || request('client')))
                <div class="mt-4 card p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Bulk category update</h2>
                            <p class="text-xs text-muted">Apply a category to all beneficiaries matching the current filters{{ request('client') ? '' : ' for your organisation' }}.</p>
                        </div>
                        <div class="text-xs text-muted">{{ number_format($cases->total()) }} beneficiary(s) in current view</div>
                    </div>
                    <form method="POST" action="{{ route('beneficiaries.bulk-category') }}" class="mt-3 flex flex-wrap items-end gap-2"
                          onsubmit="return confirm('Apply this category to all beneficiaries matching the current filters?');">
                        @csrf
                        @foreach (['q', 'category', 'status', 'stage', 'tracking_status', 'aging', 'client', 'sort'] as $filter)
                            @if (request($filter) !== null && request($filter) !== '')
                                <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                            @endif
                        @endforeach
                        <div>
                            <label class="label" for="bulk_beneficiary_category_id">Category</label>
                            <select id="bulk_beneficiary_category_id" name="beneficiary_category_id" class="input min-w-56">
                                <option value="">Uncategorised</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-outline">Apply to filtered beneficiaries</button>
                    </form>
                </div>
            @endif
        @endunless
    @endcan
@endsection
@endsection
