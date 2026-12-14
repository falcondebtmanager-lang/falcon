@php
    $checklistTypes = $checklistTypes ?? \App\Enums\DocumentCategory::checklistTypes();
    $byCategory = $documents->groupBy('category');
    $collectedCount = collect($checklistTypes)->filter(fn ($type) => $byCategory->has($type->value))->count();
@endphp

<div class="border-b border-line bg-soft/60 px-4 py-3">
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-semibold uppercase tracking-wide text-muted">Beneficiary document checklist</span>
        <span class="text-xs font-semibold {{ $collectedCount === count($checklistTypes) ? 'text-emerald-700' : 'text-muted' }}">
            {{ $collectedCount }} / {{ count($checklistTypes) }} core documents collected
        </span>
    </div>
    <div class="flex flex-wrap gap-2">
        @foreach ($checklistTypes as $type)
            @php($match = $byCategory->get($type->value)?->first())
            @if ($match)
                <button type="button"
                        data-doc-view-trigger
                        data-doc-id="{{ $match->id }}"
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800 transition hover:bg-emerald-100"
                        title="Click to view {{ $type->shortLabel() }}">
                    <svg viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5 text-emerald-600"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/></svg>
                    {{ $type->shortLabel() }}
                </button>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    {{ $type->shortLabel() }} &middot; Missing
                </span>
            @endif
        @endforeach
    </div>
</div>
