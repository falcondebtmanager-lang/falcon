@can('manage-field')
<section class="card">
    <div class="card-header">
        <h2 class="card-title">Field visits</h2>
        <a href="{{ route('visits.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-800">All visits</a>
    </div>

    <div class="divide-y divide-line">
        @forelse ($case->fieldVisits as $visit)
            <div class="px-4 py-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-semibold">{{ $visit->scheduled_at->toDayDateTimeString() }}</p>
                    <span class="badge {{ $visit->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($visit->status === 'in_progress' ? 'bg-brand-100 text-brand-800' : 'bg-amber-100 text-amber-800') }}">{{ ucwords(str_replace('_', ' ', $visit->status)) }}</span>
                </div>
                <p class="text-xs text-muted">{{ $visit->agent?->name ?? 'Unassigned' }}@if ($visit->outcome) &middot; {{ $visit->outcome }}@endif</p>
                @if ($visit->notes)<p class="mt-1 text-sm">{{ $visit->notes }}</p>@endif
            </div>
        @empty
            <p class="p-4 text-sm text-muted">No field visits scheduled.</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('cases.visits.store', $case) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2">
        @csrf
        <div><label class="label" for="visit_at">Scheduled for</label><input class="input" id="visit_at" name="scheduled_at" type="datetime-local" required></div>
        <div><label class="label" for="visit_agent">Agent</label><select class="input" id="visit_agent" name="agent_id"><option value="">Unassigned</option>@foreach ($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><label class="label" for="visit_notes">Notes</label><input class="input" id="visit_notes" name="notes" maxlength="2000"></div>
        <div class="sm:col-span-2"><button class="btn-gold">Schedule visit</button></div>
    </form>
</section>
@endcan
