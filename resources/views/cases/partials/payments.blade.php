@php($methods = ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'mobile_money' => 'Mobile money', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other'])

<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Payments</h2>
            <p class="text-xs text-muted">Recovered {{ $case->currency }} {{ number_format($case->recoveredAmount(), 2) }} of {{ number_format((float) $case->amount_owed, 2) }} ({{ $case->recoveryRate() }}%).</p>
        </div>
        <span class="badge bg-emerald-100 text-emerald-800">{{ $case->confirmedPayments->count() }} payment(s)</span>
    </div>

    <div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-soft"><tr><th class="th">Date</th><th class="th">Receipt</th><th class="th">Amount</th><th class="th">Method</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($case->confirmedPayments as $payment)
                    <tr>
                        <td class="td">{{ $payment->paid_at?->toFormattedDateString() }}</td>
                        <td class="td font-mono text-xs">{{ $payment->receipt_number }}</td>
                        <td class="td font-semibold">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                        <td class="td">{{ $methods[$payment->method] ?? ucfirst(str_replace('_', ' ', $payment->method)) }}</td>
                        <td class="td"><span class="badge bg-emerald-100 text-emerald-800">Confirmed</span></td>
                        <td class="td text-right">
                            @can('record-payments')
                                <form method="POST" action="{{ route('payments.reverse', $payment) }}" onsubmit="return confirm('Reverse this payment?')">
                                    @csrf
                                    <button class="btn-outline btn-sm">Reverse</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td text-muted">No payments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @can('record-payments')
        <form method="POST" action="{{ route('cases.payments.store', $case) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <div><label class="label" for="payment_amount">Amount</label><input class="input" id="payment_amount" name="amount" type="number" step="0.01" min="0.01" required></div>
            <div><label class="label" for="payment_paid_at">Paid at</label><input class="input" id="payment_paid_at" name="paid_at" type="date" value="{{ now()->toDateString() }}" required></div>
            <div><label class="label" for="payment_method">Method</label><select class="input" id="payment_method" name="method">@foreach ($methods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
            <div><label class="label" for="payment_reference">Reference</label><input class="input" id="payment_reference" name="reference" maxlength="255"></div>
            <div class="sm:col-span-2"><label class="label" for="payment_notes">Notes</label><input class="input" id="payment_notes" name="notes" maxlength="2000"></div>
            <div class="sm:col-span-2 lg:col-span-3"><button class="btn-gold">Record payment</button></div>
        </form>
    @endcan
</section>
