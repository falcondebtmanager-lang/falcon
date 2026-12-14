@extends('layouts.app')

@section('title', $case->debtor_name)

@section('content')
    @php($user = auth()->user())
    @php($risk = $case->riskBand())
    @php($missing = collect([
        'phone' => $case->debtor_phone,
        'email' => $case->debtor_email,
        'address' => $case->debtor_address,
        'national ID' => $case->debtor_national_id,
    ])->filter(fn ($value) => blank($value)))

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            @if (isset($selfieDocument) && $selfieDocument)
                <button type="button"
                        data-doc-view-trigger
                        data-doc-id="{{ $selfieDocument->id }}"
                        class="h-14 w-14 flex-none overflow-hidden rounded-full border-2 border-gold bg-soft shadow-xs transition hover:opacity-90"
                        title="View beneficiary selfie">
                    <img src="{{ route('documents.view', $selfieDocument) }}"
                         alt="{{ $case->debtor_name }} selfie"
                         class="h-full w-full object-cover">
                </button>
            @endif
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight">{{ $case->debtor_name }}</h1>
                    @include('partials.category-badge', ['category' => $case->beneficiaryCategory])
                    @include('partials.case-status', ['status' => $case->status])
                    @include('partials.tracking-status', ['trackingStatus' => $case->tracking_status])
                    <span class="badge {{ $risk['tone'] }}">{{ $risk['label'] }} risk</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $case->reference }} &middot; {{ $case->client?->name }} &middot; added {{ $case->created_at?->toFormattedDateString() }}
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('beneficiaries.index') }}" class="btn-outline">&larr; Beneficiaries</a>
            <a href="{{ route('beneficiaries.statement', $case) }}" class="btn-outline">Download statement</a>
            @can('manage-beneficiaries')
                <a href="{{ route('beneficiaries.edit', $case) }}" class="btn-gold">Edit beneficiary</a>
            @endcan
        </div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Amount owed</p>
            <p class="mt-1 text-lg font-bold">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Recovered</p>
            <p class="mt-1 text-lg font-bold text-emerald-700">{{ $case->currency }} {{ number_format($recovered, 2) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Outstanding</p>
            <p class="mt-1 text-lg font-bold">{{ $case->currency }} {{ number_format($outstanding, 2) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Recovery rate</p>
            <p class="mt-1 text-2xl font-bold">{{ $case->recoveryRate() }}%</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Ageing</p>
            <p class="mt-1 text-lg font-bold">{{ $case->agingLabel() }}</p>
            <p class="text-xs text-muted">{{ $case->daysOverdue() > 0 ? $case->daysOverdue().' days overdue' : 'Not overdue' }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Beneficiary profile</h2>
                    <span class="text-xs text-muted">Personal and contact details</span>
                </div>
                <dl class="grid gap-4 p-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-muted">Phone</dt><dd class="font-medium">{{ $case->debtor_phone ?: '—' }}</dd></div>
                    <div><dt class="text-muted">Alternate phone</dt><dd>{{ $case->debtor_alt_phone ?: '—' }}</dd></div>
                    <div><dt class="text-muted">Email</dt><dd>{{ $case->debtor_email ?: '—' }}</dd></div>
                    <div><dt class="text-muted">National ID</dt><dd>{{ $case->debtor_national_id ?: '—' }}</dd></div>
                    @if ($case->institution)
                        <div><dt class="text-muted">Institution</dt><dd>{{ $case->institution }}</dd></div>
                    @endif
                    @if ($case->graduation_year)
                        <div><dt class="text-muted">Graduation year</dt><dd>{{ $case->graduation_year }} ({{ max(0, now()->year - $case->graduation_year) }} yrs ago)</dd></div>
                    @endif
                    <div class="sm:col-span-2"><dt class="text-muted">Address</dt><dd>{{ $case->debtor_address ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-muted">Tracking update</dt><dd>@include('partials.tracking-status', ['trackingStatus' => $case->tracking_status]) @if ($case->tracking_notes) <span class="ml-2 text-slate-600">{{ $case->tracking_notes }}</span> @endif</dd></div>
                    <div class="sm:col-span-2"><dt class="text-muted">Notes</dt><dd class="whitespace-pre-line">{{ $case->notes ?: '—' }}</dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Payments</h2>
                        <p class="text-xs text-muted">Confirmed payments received against this beneficiary.</p>
                    </div>
                    <span class="badge bg-emerald-100 text-emerald-800">{{ $case->confirmedPayments->count() }} payment(s)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead class="bg-soft">
                            <tr>
                                <th class="th">Date</th>
                                <th class="th">Receipt</th>
                                <th class="th">Amount</th>
                                <th class="th">Method</th>
                                <th class="th">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($case->confirmedPayments as $payment)
                                <tr>
                                    <td class="td">{{ $payment->paid_at?->toFormattedDateString() }}</td>
                                    <td class="td font-mono text-xs">{{ $payment->receipt_number }}</td>
                                    <td class="td font-semibold">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                                    <td class="td capitalize">{{ str_replace('_', ' ', $payment->method) }}</td>
                                    <td class="td"><span class="badge bg-emerald-100 text-emerald-800">Confirmed</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="td text-muted">No payments recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($plan)
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Payment plan</h2>
                            <p class="text-xs text-muted">
                                {{ $case->currency }} {{ number_format((float) $plan->installment_amount, 2) }} / {{ $plan->frequency }}
                                from {{ $plan->start_date?->toFormattedDateString() }}
                            </p>
                        </div>
                        <span class="badge {{ $plan->status === 'active' ? 'bg-brand-100 text-brand-800' : 'bg-slate-100 text-slate-700' }}">{{ ucfirst($plan->status) }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead class="bg-soft"><tr><th class="th">Due</th><th class="th">Amount</th><th class="th">Status</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($plan->installments as $installment)
                                    <tr>
                                        <td class="td">{{ $installment->due_date?->toFormattedDateString() }}</td>
                                        <td class="td">{{ $case->currency }} {{ number_format((float) $installment->amount, 2) }}</td>
                                        <td class="td">
                                            <span class="badge {{ $installment->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($installment->isOverdue() ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                                {{ $installment->isOverdue() ? 'Overdue' : ucfirst($installment->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Beneficiary documents</h2>
                        <p class="text-xs text-muted">ID, selfie, payslip, proof of address, and supporting documents.</p>
                    </div>
                    <span class="text-xs text-muted">{{ $documents->count() }} file(s)</span>
                </div>

                @include('partials.document-checklist', ['documents' => $documents])

                @include('partials.document-list', [
                    'documents' => $documents,
                    'emptyMessage' => 'No beneficiary documents uploaded yet.',
                ])

                @can('upload')
                    @include('partials.document-upload-form', ['case' => $case, 'formId' => 'beneficiary-doc-upload'])
                @endcan
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Activity timeline</h2>
                    <span class="text-xs text-muted">{{ $events->count() }} {{ $events->count() === 1 ? 'entry' : 'entries' }}</span>
                </div>
                <div class="space-y-4 p-4">
                    @forelse ($events as $event)
                        <div class="flex gap-3">
                            <div class="mt-1 h-2 w-2 flex-none rounded-full bg-brand-400"></div>
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span class="font-medium text-slate-700">{{ ucwords(str_replace('_', ' ', $event->type)) }}</span>
                                    @if ($event->is_internal)
                                        <span class="badge bg-amber-100 text-amber-800">Internal</span>
                                    @endif
                                    <span>&middot;</span>
                                    <span>{{ $event->creator?->name ?? 'System' }}</span>
                                    <span>&middot;</span>
                                    <span>{{ $event->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $event->description }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No activity yet.</p>
                    @endforelse
                </div>

                @can('manage-beneficiaries')
                    <form method="POST" action="{{ route('beneficiaries.notes.store', $case) }}" class="border-t border-line p-4">
                        @csrf
                        <label for="description" class="label">Add a note</label>
                        <textarea id="description" name="description" rows="2" required maxlength="5000"
                                  class="input">{{ old('description') }}</textarea>
                        <div class="mt-2 flex justify-end">
                            <button class="btn-gold btn-sm">Add note</button>
                        </div>
                    </form>
                @endcan
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-4 text-sm">
                <h2 class="mb-3 text-sm font-semibold text-slate-700">Loan summary</h2>
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt class="text-muted">Category</dt><dd>@include('partials.category-badge', ['category' => $case->beneficiaryCategory])</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Status</dt><dd>@include('partials.case-status', ['status' => $case->status])</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Stage</dt><dd>{{ $case->stage->label() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Due date</dt><dd>{{ $case->due_date?->toFormattedDateString() ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Date of default</dt><dd>{{ $case->date_of_default?->toFormattedDateString() ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Case manager</dt><dd>{{ $case->assignee?->name ?? 'Unassigned' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Last updated</dt><dd>{{ $case->updated_at?->diffForHumans() }}</dd></div>
                </dl>
            </div>

            <div class="card p-4 text-sm">
                <h2 class="mb-3 text-sm font-semibold text-slate-700">Data quality</h2>
                @if ($missing->isEmpty())
                    <p class="flex items-center gap-2 text-emerald-700">
                        <span class="badge bg-emerald-100 text-emerald-800">Complete</span>
                        All key contact fields are captured.
                    </p>
                @else
                    <p class="text-xs text-muted">Missing contact details make recovery harder:</p>
                    <ul class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($missing as $field => $value)
                            <li class="badge bg-amber-100 text-amber-800">{{ ucfirst($field) }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @can('manage-beneficiaries')
                <div class="card p-4">
                    <h2 class="mb-3 text-sm font-semibold text-slate-700">Manage</h2>
                    <div class="space-y-2">
                        <a href="{{ route('beneficiaries.edit', $case) }}" class="btn-outline w-full">Edit beneficiary</a>
                        <a href="{{ route('beneficiaries.statement', $case) }}" class="btn-outline w-full">Download statement</a>
                        <form method="POST" action="{{ route('beneficiaries.destroy', $case) }}"
                              onsubmit="return confirm('Remove this beneficiary? They will be moved to the archived list.')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-outline w-full justify-center text-rose-700 hover:bg-rose-50">Remove beneficiary</button>
                        </form>
                    </div>
                    <p class="mt-2 text-xs text-muted">Beneficiaries with payments or payment plans cannot be removed.</p>
                </div>
            @endcan
        </div>
    </div>

    @include('partials.document-viewer-modal', ['documents' => $documents])
@endsection
