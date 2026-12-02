@php
    $enum = $status instanceof \App\Enums\BatchStatus ? $status : \App\Enums\BatchStatus::tryFrom((string) $status);
    $value = $enum?->value ?? (string) $status;
    $label = $enum?->label() ?? ucwords(str_replace('_', ' ', $value));
    $colour = match ($value) {
        'completed' => 'bg-emerald-100 text-emerald-800',
        'failed', 'rejected' => 'bg-rose-100 text-rose-800',
        'awaiting_mapping', 'awaiting_confirmation' => 'bg-amber-100 text-amber-800',
        'importing', 'parsing', 'scanning' => 'bg-sky-100 text-sky-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $colour }}">{{ $label }}</span>
