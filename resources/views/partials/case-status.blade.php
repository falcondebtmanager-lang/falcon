@php
    $enum = $status instanceof \App\Enums\CaseStatus ? $status : \App\Enums\CaseStatus::tryFrom((string) $status);
    $value = $enum?->value ?? (string) $status;
    $label = $enum?->label() ?? ucwords(str_replace('_', ' ', $value));
    $colour = match ($value) {
        'paid' => 'bg-emerald-100 text-emerald-800',
        'promise_to_pay', 'partial_payment' => 'bg-amber-100 text-amber-800',
        'legal_action', 'enforcement' => 'bg-rose-100 text-rose-800',
        'closed_unrecoverable', 'closed_withdrawn' => 'bg-slate-200 text-slate-600',
        'new' => 'bg-brand-100 text-brand-800',
        default => 'bg-sky-100 text-sky-800',
    };
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $colour }}">{{ $label }}</span>
