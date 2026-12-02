@extends('layouts.app')

@section('title', 'Statement — '.$client->name)

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">{{ $client->name }} statement</h1>
            <p class="text-sm text-muted">Commission {{ $client->commission_rate }}% &middot; generated {{ now()->toDayDateTimeString() }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.client.pdf', $client) }}" class="btn-gold">Download PDF</a>
            <button onclick="window.print()" class="btn-outline">Print</button>
            <a href="{{ route('reports.index') }}" class="btn-outline">Back</a>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-4"><p class="label">Cases</p><p class="text-xl font-bold">{{ $cases->count() }}</p></div>
        <div class="card p-4"><p class="label">Owed</p><p class="text-xl font-bold">{{ number_format($owed, 2) }}</p></div>
        <div class="card p-4"><p class="label">Recovered</p><p class="text-xl font-bold text-emerald-700">{{ number_format($recovered, 2) }}</p></div>
        <div class="card p-4"><p class="label">Commission earned</p><p class="text-xl font-bold">{{ number_format($recovered * (float) $client->commission_rate / 100, 2) }}</p></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Cases</h2></div>
            <div class="max-h-96 divide-y divide-line overflow-y-auto">
                @foreach ($cases as $case)
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                        <div>
                            <a href="{{ route('cases.show', $case) }}" class="font-semibold text-brand-700 hover:text-brand-900">{{ $case->reference }}</a>
                            <p class="text-xs text-muted">{{ $case->debtor_name }} &middot; {{ $case->stage->label() }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</p>
                            <p class="text-xs text-emerald-700">{{ $case->recoveryRate() }}% recovered</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Payments</h2></div>
            <div class="max-h-96 divide-y divide-line overflow-y-auto">
                @forelse ($payments as $payment)
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                        <div>
                            <p class="font-semibold">{{ $payment->receipt_number }}</p>
                            <p class="text-xs text-muted">{{ $payment->paid_at?->toFormattedDateString() }} &middot; {{ $payment->debtCase?->reference }}</p>
                        </div>
                        <span class="font-semibold">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</span>
                    </div>
                @empty
                    <p class="p-4 text-sm text-muted">No payments.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
