@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Reports &amp; KPIs</h1>
            <p class="text-sm text-muted">Recovery performance, client scorecards and exports.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.export.cases') }}" class="btn-outline">Export cases CSV</a>
            <a href="{{ route('reports.export.payments') }}" class="btn-gold">Export payments CSV</a>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="card p-4"><p class="label">Portfolio owed</p><p class="text-xl font-bold">{{ number_format($totalOwed, 2) }}</p></div>
        <div class="card p-4"><p class="label">Recovered</p><p class="text-xl font-bold text-emerald-700">{{ number_format($recovered, 2) }}</p></div>
        <div class="card p-4"><p class="label">Recovery rate</p><p class="text-xl font-bold">{{ $recoveryRate }}%</p></div>
        <div class="card p-4"><p class="label">Open cases</p><p class="text-xl font-bold">{{ number_format($openCases) }}</p></div>
        <div class="card p-4"><p class="label">Overdue tasks</p><p class="text-xl font-bold {{ $overdueTasks > 0 ? 'text-rose-700' : '' }}">{{ number_format($overdueTasks) }}</p></div>
        <div class="card p-4"><p class="label">Active plans</p><p class="text-xl font-bold">{{ number_format($activePlans) }}</p></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-4">
            <h2 class="mb-3 card-title">Recovery by month</h2>
            @php($maxMonth = max(1, $monthly->max('total')))
            <div class="space-y-2">
                @foreach ($monthly as $month)
                    <div>
                        <div class="flex justify-between text-xs"><span class="text-muted">{{ $month['label'] }}</span><span class="font-semibold">{{ number_format($month['total'], 2) }}</span></div>
                        <div class="mt-1 h-2 rounded-sm bg-soft"><div class="h-2 rounded-sm bg-brand-500" style="width: {{ round($month['total'] / $maxMonth * 100) }}%"></div></div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Recent payments</h2></div>
            <div class="divide-y divide-line">
                @forelse ($recentPayments as $payment)
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                        <div>
                            <p class="font-semibold">{{ $payment->debtCase?->reference }}</p>
                            <p class="text-xs text-muted">{{ $payment->paid_at?->toFormattedDateString() }} &middot; {{ $payment->receipt_number }}</p>
                        </div>
                        <span class="font-semibold text-emerald-700">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</span>
                    </div>
                @empty
                    <p class="p-4 text-sm text-muted">No payments recorded.</p>
                @endforelse
            </div>
        </div>
    </div>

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
