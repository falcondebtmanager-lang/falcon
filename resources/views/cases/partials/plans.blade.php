@php($methods = ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'mobile_money' => 'Mobile money', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other'])

<section class="card">
    <div class="card-header">
        <h2 class="card-title">Payment plans (PTP)</h2>
    </div>

    <div class="divide-y divide-line">
        @forelse ($case->paymentPlans as $plan)
            <div class="p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm">
                        <span class="font-semibold">{{ $case->currency }} {{ number_format((float) $plan->installment_amount, 2) }}</span>
                        <span class="text-muted">/ {{ $plan->frequency }}</span>
                        <span class="text-muted">from {{ $plan->start_date?->toFormattedDateString() }}</span>
                    </div>
                    <span class="badge {{ $plan->status === 'active' ? 'bg-brand-100 text-brand-800' : ($plan->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">{{ ucfirst($plan->status) }}</span>
                </div>

                <div class="mt-3 overflow-x-auto">
                    <table class="table-base">
                        <thead><tr><th class="th">Due</th><th class="th">Amount</th><th class="th">Status</th><th class="th"></th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($plan->installments as $installment)
                                <tr>
                                    <td class="td">{{ $installment->due_date?->toFormattedDateString() }}</td>
                                    <td class="td">{{ $case->currency }} {{ number_format((float) $installment->amount, 2) }}</td>
                                    <td class="td">
                                        <span class="badge {{ $installment->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($installment->isOverdue() ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">{{ $installment->isOverdue() ? 'Overdue' : ucfirst($installment->status) }}</span>
                                    </td>
                                    <td class="td text-right">
                                        @can('record-payments')
                                            @if ($installment->status !== 'paid')
                                                <form method="POST" action="{{ route('installments.pay', $installment) }}" class="flex flex-wrap items-center justify-end gap-2">
                                                    @csrf
                                                    <select name="method" class="input w-auto py-1 text-xs">@foreach ($methods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                                                    <button class="btn-gold btn-sm">Pay</button>
                                                </form>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <p class="p-4 text-sm text-muted">No payment plans yet.</p>
        @endforelse
    </div>

    @can('record-payments')
        <form method="POST" action="{{ route('cases.plans.store', $case) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <div><label class="label" for="plan_total">Total amount</label><input class="input" id="plan_total" name="total_amount" type="number" step="0.01" min="0.01" required></div>
            <div><label class="label" for="plan_installment">Instalment amount</label><input class="input" id="plan_installment" name="installment_amount" type="number" step="0.01" min="0.01" required></div>
            <div><label class="label" for="plan_frequency">Frequency</label><select class="input" id="plan_frequency" name="frequency"><option value="weekly">Weekly</option><option value="biweekly">Every 2 weeks</option><option value="monthly" selected>Monthly</option></select></div>
            <div><label class="label" for="plan_start">Start date</label><input class="input" id="plan_start" name="start_date" type="date" value="{{ now()->toDateString() }}" required></div>
            <div><label class="label" for="plan_count">Instalments (optional)</label><input class="input" id="plan_count" name="installments_count" type="number" min="1" max="120"></div>
            <div><label class="label" for="plan_notes">Notes</label><input class="input" id="plan_notes" name="notes" maxlength="2000"></div>
            <div class="sm:col-span-2 lg:col-span-3"><button class="btn-gold">Create plan</button></div>
        </form>
    @endcan
</section>
