@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php($user = auth()->user())

    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Welcome, {{ $user->name }}</h1>
            <p class="text-sm text-slate-500">
                @if ($user->isFalcon())
                    Portfolio overview across all clients.
                @else
                    Overview for {{ $client?->name ?? 'your organisation' }}.
                @endif
            </p>
        </div>
        @can('upload')
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('batches.create') }}" class="rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">Upload file</a>
                <a href="{{ $user->isFalcon() ? route('cases.index') : route('borrowers.index') }}" class="rounded-sm border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    {{ $user->isFalcon() ? 'View cases' : 'View borrowers' }}
                </a>
                @unless ($user->isFalcon())
                    <a href="{{ route('borrowers.create') }}" class="rounded-sm border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Add borrower</a>
                @endunless
            </div>
        @endcan
    </div>

    @if ($user->isFalcon())
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-sm border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total cases</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($totalCases) }}</p>
            </div>
            <div class="rounded-sm border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Open cases</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($openCases) }}</p>
            </div>
            <div class="rounded-sm border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Clients</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($clientCount) }}</p>
                <p class="text-xs text-slate-400">{{ $activeClientCount }} active</p>
            </div>
            <div class="rounded-sm border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Users</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($userCount) }}</p>
            </div>
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Recovered this month</p>
                @forelse ($recoveredThisMonthByCurrency as $ccy => $total)
                    <p class="mt-1 text-lg font-bold text-emerald-700">{{ $ccy }} {{ number_format($total, 2) }}</p>
                @empty
                    <p class="mt-1 text-2xl font-bold text-emerald-700">0.00</p>
                @endforelse
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Total recovered</p>
                @forelse ($recoveredTotalByCurrency as $ccy => $total)
                    <p class="mt-1 text-lg font-bold">{{ $ccy }} {{ number_format($total, 2) }}</p>
                @empty
                    <p class="mt-1 text-2xl font-bold">0.00</p>
                @endforelse
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Overdue tasks</p>
                <p class="mt-1 text-2xl font-bold {{ $overdueTasks > 0 ? 'text-rose-700' : '' }}">{{ number_format($overdueTasks) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Active payment plans</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($activePlans) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Upcoming field visits</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($upcomingVisits) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">My open tasks</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($myTasks) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Recent payments</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($recentPayments->count()) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Open cases</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($openCases) }}</p>
            </div>
        </div>

        <div class="mb-6 rounded-sm border border-slate-200 bg-white p-4">
            <h2 class="mb-3 text-sm font-semibold text-slate-700">Cases by status</h2>
            <div class="flex flex-wrap gap-2">
                @forelse ($statusCounts as $status => $total)
                    <div class="flex items-center gap-2 rounded-sm bg-slate-50 px-3 py-2">
                        @include('partials.case-status', ['status' => $status])
                        <span class="text-sm font-semibold text-slate-700">{{ number_format($total) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No cases yet.</p>
                @endforelse
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-sm border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-700">Recent cases</h2>
                    <a href="{{ route('cases.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">View all</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($recentCases as $case)
                        <a href="{{ route('cases.show', $case) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $case->reference }}</p>
                                <p class="text-xs text-slate-500">{{ $case->debtor_name }} &middot; {{ $case->client?->name }}</p>
                            </div>
                            <div class="text-right">
                                @include('partials.case-status', ['status' => $case->status])
                                <p class="mt-1 text-xs text-slate-500">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</p>
                            </div>
                        </a>
                    @empty
                        <p class="px-4 py-6 text-sm text-slate-500">No cases yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-sm border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-700">Recent uploads</h2>
                    @can('upload')
                        <a href="{{ route('batches.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">View all</a>
                    @endcan
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($recentBatches as $batch)
                        <a href="{{ route('batches.show', $batch) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $batch->original_filename }}</p>
                                <p class="text-xs text-slate-500">{{ $batch->client?->name }} &middot; {{ $batch->created_at->diffForHumans() }}</p>
                            </div>
                            @include('partials.batch-status', ['status' => $batch->status])
                        </a>
                    @empty
                        <p class="px-4 py-6 text-sm text-slate-500">No uploads yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        @if (! empty($recentAudit))
            <div class="mt-6 rounded-sm border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-700">Recent activity</h2>
                    <a href="{{ route('audit.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">Audit log</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentAudit as $log)
                        <li class="flex items-center justify-between px-4 py-2.5 text-sm">
                            <span class="font-mono text-xs text-slate-600">{{ $log->action }}</span>
                            <span class="text-xs text-slate-500">
                                {{ $log->user?->name ?? 'System' }} &middot; {{ $log->created_at?->diffForHumans() }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @else
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Total borrowers</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($totalCases) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Active borrowers</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($openCases) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">In arrears</p>
                <p class="mt-1 text-2xl font-bold {{ $inArrearsCount > 0 ? 'text-rose-700' : '' }}">{{ number_format($inArrearsCount) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Active payment plans</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($activePlans) }}</p>
            </div>
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Outstanding</p>
                @forelse ($outstandingByCurrency as $ccy => $total)
                    <p class="mt-1 text-lg font-bold">{{ $ccy }} {{ number_format($total, 2) }}</p>
                @empty
                    <p class="mt-1 text-lg font-bold">0.00</p>
                @endforelse
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Recovered this month</p>
                @forelse ($recoveredThisMonthByCurrency as $ccy => $total)
                    <p class="mt-1 text-lg font-bold text-emerald-700">{{ $ccy }} {{ number_format($total, 2) }}</p>
                @empty
                    <p class="mt-1 text-lg font-bold text-emerald-700">0.00</p>
                @endforelse
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Total recovered</p>
                @forelse ($recoveredTotalByCurrency as $ccy => $total)
                    <p class="mt-1 text-lg font-bold">{{ $ccy }} {{ number_format($total, 2) }}</p>
                @empty
                    <p class="mt-1 text-lg font-bold">0.00</p>
                @endforelse
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">Next payment due</p>
                @if ($nextPaymentDue && $nextPaymentDue->plan?->debtCase)
                    <p class="mt-1 text-lg font-bold">{{ $nextPaymentDue->plan->debtCase->currency }} {{ number_format((float) $nextPaymentDue->amount, 2) }}</p>
                    <p class="text-xs text-muted">{{ $nextPaymentDue->due_date?->toFormattedDateString() }} &middot; {{ $nextPaymentDue->plan->debtCase->debtor_name }}</p>
                @else
                    <p class="mt-1 text-sm font-medium text-slate-500">No upcoming dues</p>
                @endif
            </div>
        </div>

        <div class="mb-6 grid gap-6 lg:grid-cols-2">
            <div class="card p-4">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-700">Portfolio ageing</h2>
                    <a href="{{ route('borrowers.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">Filter borrowers</a>
                </div>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                    @foreach (['current' => 'Current', '1-30' => '1–30d', '31-60' => '31–60d', '61-90' => '61–90d', '90+' => '90+d'] as $bucket => $label)
                        <a href="{{ route('borrowers.index', ['aging' => $bucket]) }}" class="rounded-sm border border-slate-200 bg-slate-50 p-3 text-center hover:bg-slate-100">
                            <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                            <p class="mt-1 text-lg font-bold {{ $bucket !== 'current' && ($agingBreakdown[$bucket] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-800' }}">
                                {{ number_format($agingBreakdown[$bucket] ?? 0) }}
                            </p>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="card p-4">
                <h2 class="mb-3 text-sm font-semibold text-slate-700">Borrowers by status</h2>
                <div class="flex flex-wrap gap-2">
                    @forelse ($statusCounts as $status => $total)
                        <a href="{{ route('borrowers.index', ['status' => $status]) }}" class="flex items-center gap-2 rounded-sm bg-slate-50 px-3 py-2 hover:bg-slate-100">
                            @include('partials.case-status', ['status' => $status])
                            <span class="text-sm font-semibold text-slate-700">{{ number_format($total) }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-slate-500">No borrowers yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="mb-6 grid gap-6 lg:grid-cols-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Recovery trend (last 6 months)</h2>
                    <a href="{{ route('reports.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">Reports</a>
                </div>
                <div class="divide-y divide-line">
                    @foreach ($recoveryTrend as $month)
                        <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                            <span class="font-medium text-slate-700">{{ $month['label'] }}</span>
                            <div class="text-right">
                                @forelse ($month['byCurrency'] as $ccy => $amount)
                                    <span class="ml-3 font-semibold text-emerald-700">{{ $ccy }} {{ number_format($amount, 2) }}</span>
                                @empty
                                    <span class="text-xs text-muted">No payments</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Next payments due</h2>
                    <span class="text-xs text-muted">Active payment plans</span>
                </div>
                <div class="divide-y divide-line">
                    @forelse ($nextInstallments as $installment)
                        @php($borrower = $installment->plan?->debtCase)
                        @if ($borrower)
                            <a href="{{ route('borrowers.show', $borrower) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-soft/60">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-800">{{ $borrower->debtor_name }}</p>
                                    <p class="text-xs text-slate-500">Due {{ $installment->due_date?->toFormattedDateString() }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-semibold">{{ $borrower->currency }} {{ number_format((float) $installment->amount, 2) }}</p>
                                    <span class="badge {{ $installment->isOverdue() ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $installment->isOverdue() ? 'Overdue' : 'Scheduled' }}
                                    </span>
                                </div>
                            </a>
                        @endif
                    @empty
                        <p class="px-4 py-6 text-sm text-slate-500">No upcoming scheduled payments.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="mb-6 grid gap-6 lg:grid-cols-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Top overdue borrowers</h2>
                    <a href="{{ route('borrowers.index', ['sort' => 'due_asc']) }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">View all</a>
                </div>
                <div class="divide-y divide-line">
                    @forelse ($topOverdueBorrowers as $case)
                        <a href="{{ route('borrowers.show', $case) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-soft/60">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $case->debtor_name }}</p>
                                <p class="text-xs text-slate-500">{{ $case->reference }} &middot; {{ $case->daysOverdue() }} days overdue</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</p>
                                <span class="badge bg-rose-100 text-rose-800">{{ $case->agingLabel() }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="px-4 py-6 text-sm text-slate-500">No overdue borrowers.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Highest balances</h2>
                    <a href="{{ route('borrowers.index', ['sort' => 'amount_desc']) }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">View all</a>
                </div>
                <div class="divide-y divide-line">
                    @forelse ($topOutstanding ?? [] as $case)
                        <a href="{{ route('borrowers.show', $case) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-soft/60">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $case->debtor_name }}</p>
                                <p class="text-xs text-slate-500">{{ $case->reference }} &middot; {{ $case->borrowerCategory?->name ?? 'Uncategorised' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</p>
                                @include('partials.case-status', ['status' => $case->status])
                            </div>
                        </a>
                    @empty
                        <p class="px-4 py-6 text-sm text-slate-500">No open borrowers yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        @php($maxCategoryCount = max(1, (int) ($categoryBreakdown->max('count') ?? 0)))
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Portfolio by category</h2>
                        <p class="text-xs text-muted">{{ $client?->name }}</p>
                    </div>
                    <a href="{{ route('borrowers.categories.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">Manage</a>
                </div>
                <div class="space-y-3 p-4">
                    @forelse ($categoryBreakdown as $row)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-700">{{ $row['category']->name }}</span>
                                <span class="text-xs text-muted">{{ number_format($row['count']) }} borrower(s)</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-brand-500" style="width: {{ round($row['count'] / $maxCategoryCount * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No categories configured yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-sm border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-700">Recent borrowers</h2>
                    <a href="{{ route('borrowers.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">View all</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($recentCases as $case)
                        <a href="{{ route('borrowers.show', $case) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $case->reference }}</p>
                                <p class="text-xs text-slate-500">{{ $case->debtor_name }}</p>
                            </div>
                            <div class="text-right">
                                @include('partials.case-status', ['status' => $case->status])
                                <p class="mt-1 text-xs text-slate-500">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</p>
                            </div>
                        </a>
                    @empty
                        <p class="px-4 py-6 text-sm text-slate-500">No borrowers yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
@endsection
