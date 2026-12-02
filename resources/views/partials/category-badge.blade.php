@php
    $tones = [
        'sky' => 'bg-sky-100 text-sky-800',
        'violet' => 'bg-violet-100 text-violet-800',
        'emerald' => 'bg-emerald-100 text-emerald-800',
        'amber' => 'bg-amber-100 text-amber-800',
        'teal' => 'bg-teal-100 text-teal-800',
        'rose' => 'bg-rose-100 text-rose-800',
        'orange' => 'bg-orange-100 text-orange-800',
        'lime' => 'bg-lime-100 text-lime-800',
        'indigo' => 'bg-indigo-100 text-indigo-800',
        'slate' => 'bg-slate-100 text-slate-700',
    ];
@endphp

@if (! empty($category))
    <span class="badge {{ $tones[$category->color] ?? $tones['slate'] }}">{{ $category->name }}</span>
@else
    <span class="badge bg-slate-100 text-slate-600">Uncategorised</span>
@endif
