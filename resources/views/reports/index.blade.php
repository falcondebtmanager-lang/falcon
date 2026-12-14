@extends('layouts.app')

@section('title', 'Reports & Analytics')

@section('content')
    @php
        $queryParams = array_filter([
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'client' => $clientFilter,
        ]);
        $tabs = [
            'overview' => 'Executive Overview',
            'tracking' => 'Beneficiary Tracking',
            'collections' => 'Collections & Plans',
            'aging' => 'Ageing & Portfolio',
            'operations' => 'Falcon Operations',
        ];
    @endphp

    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            @if ($activeClient?->logoUrl())
                <img src="{{ $activeClient->logoUrl() }}" alt="{{ $activeClient->name }}" class="h-11 w-auto rounded-sm border border-slate-200 bg-white p-1">
            @endif
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Reports &amp; Analytics</h1>
                <p class="text-sm text-muted">
                    {{ $activeClient ? $activeClient->name.' &middot; ' : '' }}
                    {{ ucfirst($period) }} reporting from {{ $from->toFormattedDateString() }} to {{ $to->toFormattedDateString() }}.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.export.pdf', $queryParams) }}" class="btn-gold">Download PDF Report</a>
            <a href="{{ route('reports.export.tracking', $queryParams) }}" class="btn-outline">Export Tracking CSV</a>
            <a href="{{ route('reports.export.cases', $queryParams) }}" class="btn-outline">Export Cases CSV</a>
            <a href="{{ route('reports.export.payments', $queryParams) }}" class="btn-outline">Export Payments CSV</a>
        </div>
    </div>

    {{-- Date & Granularity Filter Bar --}}
    <form method="GET" action="{{ route('reports.index') }}" class="mb-5 rounded-sm border border-slate-200 bg-white p-4">
        <input type="hidden" name="report_type" value="{{ $reportType }}">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="period" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Granularity</label>
                <select id="period" name="period" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $val => $lbl)
                        <option value="{{ $val }}" @selected($period === $val)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="from" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">From date</label>
                <input id="from" type="date" name="from" value="{{ $from->toDateString() }}"
                       class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="to" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">To date</label>
                <input id="to" type="date" name="to" value="{{ $to->toDateString() }}"
                       class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            </div>

            @if ($clients->isNotEmpty())
                <div>
                    <label for="client" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-muted">Client</label>
                    <select id="client" name="client" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All clients</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected($clientFilter === $client->id)>{{ $client->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <button type="submit" class="rounded-sm bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Apply filter</button>

            <div class="ml-auto flex flex-wrap items-center gap-1.5 text-xs">
                <span class="text-muted">Presets:</span>
                <a href="{{ route('reports.index', ['report_type' => $reportType, 'period' => 'daily', 'from' => now()->toDateString(), 'to' => now()->toDateString(), 'client' => $clientFilter]) }}"
                   class="rounded-sm border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium hover:bg-slate-100">Today</a>
                <a href="{{ route('reports.index', ['report_type' => $reportType, 'period' => 'daily', 'from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString(), 'client' => $clientFilter]) }}"
                   class="rounded-sm border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium hover:bg-slate-100">7D</a>
                <a href="{{ route('reports.index', ['report_type' => $reportType, 'period' => 'daily', 'from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString(), 'client' => $clientFilter]) }}"
                   class="rounded-sm border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium hover:bg-slate-100">30D</a>
                <a href="{{ route('reports.index', ['report_type' => $reportType, 'period' => 'weekly', 'from' => now()->subDays(89)->toDateString(), 'to' => now()->toDateString(), 'client' => $clientFilter]) }}"
                   class="rounded-sm border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium hover:bg-slate-100">90D</a>
                <a href="{{ route('reports.index', ['report_type' => $reportType, 'period' => 'monthly', 'from' => now()->startOfYear()->toDateString(), 'to' => now()->toDateString(), 'client' => $clientFilter]) }}"
                   class="rounded-sm border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium hover:bg-slate-100">YTD</a>
                <a href="{{ route('reports.index', ['report_type' => $reportType, 'period' => 'yearly', 'from' => now()->subYears(4)->startOfYear()->toDateString(), 'to' => now()->toDateString(), 'client' => $clientFilter]) }}"
                   class="rounded-sm border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium hover:bg-slate-100">5Y</a>
            </div>
        </div>
    </form>

    {{-- Executive KPI Strip --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="card p-4">
            <p class="label">Portfolio owed</p>
            <p class="text-lg font-bold">{{ $currency }} {{ number_format($totalOwed, 2) }}</p>
            <p class="text-xs text-muted">{{ number_format($totalCases) }} beneficiaries</p>
        </div>
        <div class="card p-4">
            <p class="label">Recovered (period)</p>
            <p class="text-lg font-bold text-emerald-700">{{ $currency }} {{ number_format($recoveredInPeriod, 2) }}</p>
            <p class="text-xs text-muted">{{ number_format($paymentsInPeriodCount) }} payment(s)</p>
        </div>
        <div class="card p-4">
            <p class="label">Recovered (all-time)</p>
            <p class="text-lg font-bold text-emerald-700">{{ $currency }} {{ number_format($recovered, 2) }}</p>
            <p class="text-xs text-muted">{{ $recoveryRate }}% recovery rate</p>
        </div>
        <div class="card p-4">
            <p class="label">Tracked / Found</p>
            <p class="text-lg font-bold text-brand-700">{{ number_format($trackingReport['tracked']) }} / {{ number_format($trackingReport['found']) }}</p>
            <p class="text-xs text-muted">{{ $trackingReport['found_rate'] }}% located</p>
        </div>
        <div class="card p-4">
            <p class="label">Open cases</p>
            <p class="text-lg font-bold">{{ number_format($openCases) }}</p>
            <p class="text-xs text-muted">{{ number_format($casesPlacedInPeriod) }} placed in period</p>
        </div>
        <div class="card p-4">
            <p class="label">Active plans</p>
            <p class="text-lg font-bold">{{ number_format($activePlans) }}</p>
            <p class="text-xs text-muted">{{ number_format($overdueTasks) }} overdue tasks</p>
        </div>
    </div>

    {{-- Report Type Tabs --}}
    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        @foreach ($tabs as $tabKey => $tabLabel)
            <a href="{{ route('reports.index', array_merge($queryParams, ['report_type' => $tabKey])) }}"
               class="rounded-sm px-3.5 py-2 text-sm font-semibold {{ $reportType === $tabKey ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    {{-- TAB 1: EXECUTIVE OVERVIEW --}}
    @if ($reportType === 'overview')
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card p-4">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="card-title">{{ ucfirst($period) }} recovery trend</h2>
                    <span class="text-xs text-muted">{{ $timeSeries->count() }} period(s)</span>
                </div>
                @php($maxVal = max(1, $timeSeries->max('total')))
                <div class="space-y-2.5 max-h-96 overflow-y-auto pr-1">
                    @forelse ($timeSeries as $row)
                        <div>
                            <div class="flex justify-between text-xs">
                                <span class="font-medium text-slate-700">{{ $row['label'] }}</span>
                                <span class="font-semibold text-emerald-700">
                                    {{ $currency }} {{ number_format($row['total'], 2) }}
                                    <span class="text-muted font-normal">({{ $row['payment_count'] }} pmts &middot; {{ $row['tracked'] }} tracked)</span>
                                </span>
                            </div>
                            <div class="mt-1 h-2 rounded-sm bg-soft">
                                <div class="h-2 rounded-sm bg-brand-500" style="width: {{ round($row['total'] / $maxVal * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-muted">No periods in selected range.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Recent payments in period</h2>
                    <span class="text-xs text-muted">{{ number_format($paymentsInPeriodCount) }} total</span>
                </div>
                <div class="divide-y divide-line">
                    @forelse ($recentPayments as $payment)
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                            <div>
                                <p class="font-semibold">{{ $payment->debtCase?->debtor_name ?? $payment->debtCase?->reference }}</p>
                                <p class="text-xs text-muted">{{ $payment->paid_at?->toFormattedDateString() }} &middot; {{ $payment->receipt_number }} &middot; {{ ucwords(str_replace('_', ' ', $payment->method)) }}</p>
                            </div>
                            <span class="font-semibold text-emerald-700">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</span>
                        </div>
                    @empty
                        <p class="p-4 text-sm text-muted">No payments recorded in this date range.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="mt-6 card overflow-x-auto">
            <div class="card-header"><h2 class="card-title">{{ ucfirst($period) }} activity ledger</h2></div>
            <table class="table-base">
                <thead class="bg-soft">
                    <tr>
                        <th class="th">Period</th>
                        <th class="th text-right">Recovered ({{ $currency }})</th>
                        <th class="th text-right">Payments</th>
                        <th class="th text-right">Beneficiaries Placed</th>
                        <th class="th text-right">Beneficiaries Tracked</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($timeSeries as $row)
                        <tr>
                            <td class="td font-medium">{{ $row['label'] }}</td>
                            <td class="td text-right font-semibold text-emerald-700">{{ number_format($row['total'], 2) }}</td>
                            <td class="td text-right">{{ number_format($row['payment_count']) }}</td>
                            <td class="td text-right">{{ number_format($row['placed']) }}</td>
                            <td class="td text-right">{{ number_format($row['tracked']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- TAB 2: BENEFICIARY TRACKING --}}
    @if ($reportType === 'tracking')
        <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-5">
            <div class="card p-4">
                <p class="label">Tracked</p>
                <p class="text-2xl font-bold text-brand-700">{{ number_format($trackingReport['tracked']) }}</p>
                <p class="text-xs text-muted">{{ $trackingReport['tracked_rate'] }}% of portfolio</p>
            </div>
            <div class="card p-4">
                <p class="label">Found / Located</p>
                <p class="text-2xl font-bold text-emerald-700">{{ number_format($trackingReport['found']) }}</p>
                <p class="text-xs text-muted">{{ $trackingReport['found_rate'] }}% located</p>
            </div>
            <div class="card p-4">
                <p class="label">In Progress</p>
                <p class="text-2xl font-bold text-sky-700">{{ number_format($trackingReport['in_progress']) }}</p>
            </div>
            <div class="card p-4">
                <p class="label">Pending</p>
                <p class="text-2xl font-bold text-amber-700">{{ number_format($trackingReport['pending']) }}</p>
            </div>
            <div class="card p-4">
                <p class="label">Unreachable</p>
                <p class="text-2xl font-bold text-rose-700">{{ number_format($trackingReport['unreachable']) }}</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">Tracking status breakdown</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Status</th><th class="th text-right">Beneficiaries</th><th class="th text-right">Share</th><th class="th text-right">Amount Owed</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($trackingReport['byStatus'] as $row)
                            <tr>
                                <td class="td">@include('partials.tracking-status', ['trackingStatus' => $row['status']])</td>
                                <td class="td text-right font-semibold">{{ number_format($row['count']) }}</td>
                                <td class="td text-right">{{ $row['percent'] }}%</td>
                                <td class="td text-right">{{ $currency }} {{ number_format($row['owed'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($trackingReport['byInstitution']->isNotEmpty())
                <div class="card overflow-x-auto">
                    <div class="card-header"><h2 class="card-title">By institution</h2></div>
                    <table class="table-base">
                        <thead class="bg-soft"><tr><th class="th">Institution</th><th class="th text-right">Beneficiaries</th><th class="th text-right">Amount Owed</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($trackingReport['byInstitution'] as $row)
                                <tr>
                                    <td class="td font-medium">{{ $row->institution }}</td>
                                    <td class="td text-right">{{ number_format($row->total) }}</td>
                                    <td class="td text-right">{{ $currency }} {{ number_format((float) $row->owed, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if ($trackingReport['byGraduationYear']->isNotEmpty())
            <div class="mt-6 card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">By graduation year (years overdue)</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Graduation Year</th><th class="th text-right">Years Since Graduation</th><th class="th text-right">Beneficiaries</th><th class="th text-right">Amount Owed</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($trackingReport['byGraduationYear'] as $row)
                            <tr>
                                <td class="td font-semibold">Class of {{ $row->graduation_year }}</td>
                                <td class="td text-right text-muted">{{ max(0, now()->year - (int) $row->graduation_year) }} yrs</td>
                                <td class="td text-right">{{ number_format($row->total) }}</td>
                                <td class="td text-right">{{ $currency }} {{ number_format((float) $row->owed, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="mt-6 card overflow-x-auto">
            <div class="card-header"><h2 class="card-title">Tracking updates in selected period</h2></div>
            <table class="table-base">
                <thead class="bg-soft"><tr><th class="th">Beneficiary</th><th class="th">Tracking</th><th class="th">Tracing Notes</th><th class="th">Tracked At</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @forelse ($trackingReport['recentTracked'] as $case)
                        <tr>
                            <td class="td">
                                <div class="font-semibold">{{ $case->debtor_name }}</div>
                                <div class="text-xs text-muted">{{ $case->reference }}</div>
                            </td>
                            <td class="td">@include('partials.tracking-status', ['trackingStatus' => $case->tracking_status, 'short' => true])</td>
                            <td class="td text-sm text-slate-600">{{ $case->tracking_notes ?: '—' }}</td>
                            <td class="td text-xs text-muted">{{ $case->tracked_at?->toDayDateTimeString() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-muted">No tracking updates recorded in this date range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- TAB 3: COLLECTIONS & PLANS --}}
    @if ($reportType === 'collections')
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card p-4">
                <p class="label">Collected in period</p>
                <p class="text-xl font-bold text-emerald-700">{{ $currency }} {{ number_format($recoveredInPeriod, 2) }}</p>
            </div>
            <div class="card p-4">
                <p class="label">Active payment plans</p>
                <p class="text-xl font-bold">{{ number_format($collectionsReport['activePlansCount']) }}</p>
                <p class="text-xs text-muted">{{ $currency }} {{ number_format($collectionsReport['activePlansValue'], 2) }} arranged</p>
            </div>
            <div class="card p-4">
                <p class="label">Completed plans</p>
                <p class="text-xl font-bold">{{ number_format($collectionsReport['completedPlansCount']) }}</p>
            </div>
            <div class="card p-4">
                <p class="label">Pending installments</p>
                <p class="text-xl font-bold">{{ number_format($collectionsReport['pendingInstallmentsCount']) }}</p>
                <p class="text-xs text-muted">{{ $currency }} {{ number_format($collectionsReport['pendingInstallmentsValue'], 2) }} due</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">Collections by payment method</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Method</th><th class="th text-right">Payments</th><th class="th text-right">Amount</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($collectionsReport['byMethod'] as $row)
                            <tr>
                                <td class="td font-medium">{{ $row['method'] }}</td>
                                <td class="td text-right">{{ number_format($row['count']) }}</td>
                                <td class="td text-right font-semibold text-emerald-700">{{ $currency }} {{ number_format($row['amount'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-6 text-center text-sm text-muted">No payments in selected period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">Payments ledger (selected period)</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Receipt</th><th class="th">Beneficiary</th><th class="th">Date</th><th class="th text-right">Amount</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recentPayments as $payment)
                            <tr>
                                <td class="td font-mono text-xs">{{ $payment->receipt_number }}</td>
                                <td class="td">{{ $payment->debtCase?->debtor_name ?? $payment->debtCase?->reference }}</td>
                                <td class="td text-xs text-muted">{{ $payment->paid_at?->toDateString() }}</td>
                                <td class="td text-right font-semibold text-emerald-700">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-muted">No payments in selected period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 4: AGEING & PORTFOLIO --}}
    @if ($reportType === 'aging')
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">Portfolio ageing (open cases)</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Ageing Bucket</th><th class="th text-right">Beneficiaries</th><th class="th text-right">Exposure</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($agingReport['buckets'] as $bucket)
                            <tr>
                                <td class="td font-medium">{{ $bucket['label'] }}</td>
                                <td class="td text-right">{{ number_format($bucket['count']) }}</td>
                                <td class="td text-right font-semibold">{{ $currency }} {{ number_format($bucket['owed'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">By beneficiary category</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Category</th><th class="th text-right">Beneficiaries</th><th class="th text-right">Amount Owed</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($agingReport['byCategory'] as $cat)
                            <tr>
                                <td class="td font-medium">{{ $cat['name'] }}</td>
                                <td class="td text-right">{{ number_format($cat['count']) }}</td>
                                <td class="td text-right">{{ $currency }} {{ number_format($cat['owed'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">By case status</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Status</th><th class="th text-right">Beneficiaries</th><th class="th text-right">Amount Owed</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($agingReport['byStatus'] as $row)
                            <tr>
                                <td class="td">@include('partials.case-status', ['status' => $row['status']])</td>
                                <td class="td text-right">{{ number_format($row['count']) }}</td>
                                <td class="td text-right">{{ $currency }} {{ number_format($row['owed'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">By recovery stage</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Stage</th><th class="th text-right">Beneficiaries</th><th class="th text-right">Amount Owed</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($agingReport['byStage'] as $row)
                            <tr>
                                <td class="td font-medium">{{ $row['stage']->label() }}</td>
                                <td class="td text-right">{{ number_format($row['count']) }}</td>
                                <td class="td text-right">{{ $currency }} {{ number_format($row['owed'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 5: FALCON OPERATIONS --}}
    @if ($reportType === 'operations')
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card p-4">
                <p class="label">Communications (period)</p>
                <p class="text-2xl font-bold">{{ number_format($operationsReport['commsTotal']) }}</p>
                <p class="text-xs text-muted">Calls, SMS, email &amp; letters</p>
            </div>
            <div class="card p-4">
                <p class="label">Field visits (period)</p>
                <p class="text-2xl font-bold">{{ number_format($operationsReport['visitsTotal']) }}</p>
                <p class="text-xs text-muted">{{ $operationsReport['visitsCompleted'] }} completed &middot; {{ $operationsReport['visitsScheduled'] }} scheduled</p>
            </div>
            <div class="card p-4">
                <p class="label">Tasks</p>
                <p class="text-2xl font-bold">{{ number_format($operationsReport['tasksOpen']) }} open</p>
                <p class="text-xs text-muted">{{ $operationsReport['tasksCompleted'] }} completed &middot; {{ $operationsReport['tasksOverdue'] }} overdue</p>
            </div>
            <div class="card p-4">
                <p class="label">Legal matters</p>
                <p class="text-2xl font-bold">{{ number_format($operationsReport['legalOpen']) }} open</p>
                <p class="text-xs text-muted">{{ $operationsReport['legalTotal'] }} total</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">Outreach by channel (selected period)</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Channel</th><th class="th text-right">Count</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($operationsReport['commsByChannel'] as $channel => $total)
                            <tr>
                                <td class="td font-medium">{{ ucfirst($channel) }}</td>
                                <td class="td text-right font-semibold">{{ number_format($total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-6 text-center text-sm text-muted">No communications logged in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <div class="card-header"><h2 class="card-title">KYC &amp; document compliance</h2></div>
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Document Type</th><th class="th text-right">On File</th><th class="th text-right">Coverage</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        <tr>
                            <td class="td font-medium">National ID / NRC</td>
                            <td class="td text-right">{{ number_format($operationsReport['docsNationalId']) }}</td>
                            <td class="td text-right">{{ $totalCases > 0 ? round($operationsReport['docsNationalId'] / $totalCases * 100, 1) : 0 }}%</td>
                        </tr>
                        <tr>
                            <td class="td font-medium">Beneficiary Selfie</td>
                            <td class="td text-right">{{ number_format($operationsReport['docsSelfie']) }}</td>
                            <td class="td text-right">{{ $totalCases > 0 ? round($operationsReport['docsSelfie'] / $totalCases * 100, 1) : 0 }}%</td>
                        </tr>
                        <tr>
                            <td class="td font-medium">Loan Agreement</td>
                            <td class="td text-right">{{ number_format($operationsReport['docsAgreement']) }}</td>
                            <td class="td text-right">{{ $totalCases > 0 ? round($operationsReport['docsAgreement'] / $totalCases * 100, 1) : 0 }}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($clientRows->isNotEmpty())
        <div class="mt-6 card overflow-x-auto">
            <div class="card-header"><h2 class="card-title">Client scorecards</h2></div>
            <table class="table-base">
                <thead class="bg-soft"><tr><th class="th">Client</th><th class="th">Cases</th><th class="th">Owed</th><th class="th">Recovered</th><th class="th">Rate</th><th class="th">Commission</th><th class="th"></th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($clientRows as $row)
                        <tr>
                            <td class="td font-semibold">{{ $row['client']->name }}</td>
                            <td class="td">{{ number_format($row['cases']) }}</td>
                            <td class="td">{{ number_format($row['owed'], 2) }}</td>
                            <td class="td text-emerald-700">{{ number_format($row['recovered'], 2) }}</td>
                            <td class="td">{{ $row['rate'] }}%</td>
                            <td class="td">{{ $row['client']->commission_rate }}% &middot; {{ number_format($row['commission'], 2) }}</td>
                            <td class="td text-right"><a href="{{ route('reports.client', $row['client']) }}" class="text-xs font-semibold text-brand-700 hover:text-brand-900">Statement</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
