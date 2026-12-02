@can('manage-legal')
<section class="card">
    <div class="card-header"><h2 class="card-title">Legal &amp; bailiff workflow</h2></div>

    <div class="divide-y divide-line">
        @forelse ($case->legalMatters as $matter)
            <div class="px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge bg-brand-100 text-brand-800">{{ ucfirst($matter->type) }}</span>
                    <span class="text-sm font-semibold">{{ $matter->case_number ?: $matter->court ?: 'Legal matter' }}</span>
                    <span class="badge {{ $matter->status === 'won' ? 'bg-emerald-100 text-emerald-800' : ($matter->status === 'lost' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">{{ ucfirst($matter->status) }}</span>
                </div>
                <p class="mt-1 text-xs text-muted">
                    @if ($matter->court) {{ $matter->court }} &middot; @endif
                    @if ($matter->writ_number) Writ {{ $matter->writ_number }} &middot; @endif
                    @if ($matter->hearing_date) Hearing {{ $matter->hearing_date->toFormattedDateString() }} &middot; @endif
                    {{ $matter->assignee?->name ?? 'Unassigned' }}
                </p>
                @if ($matter->next_step)<p class="mt-1 text-sm">Next: {{ $matter->next_step }}</p>@endif
            </div>
        @empty
            <p class="p-4 text-sm text-muted">No legal matters recorded.</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('cases.legal.store', $case) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2 lg:grid-cols-3">
        @csrf
        <div><label class="label" for="legal_type">Type</label><select class="input" id="legal_type" name="type"><option value="court">Court</option><option value="writ">Writ</option><option value="judgment">Judgment</option><option value="mediation">Mediation</option><option value="enforcement">Enforcement</option></select></div>
        <div><label class="label" for="legal_court">Court</label><input class="input" id="legal_court" name="court" maxlength="255"></div>
        <div><label class="label" for="legal_case_number">Case number</label><input class="input" id="legal_case_number" name="case_number" maxlength="255"></div>
        <div><label class="label" for="legal_writ">Writ number</label><input class="input" id="legal_writ" name="writ_number" maxlength="255"></div>
        <div><label class="label" for="legal_hearing">Hearing date</label><input class="input" id="legal_hearing" name="hearing_date" type="date"></div>
        <div><label class="label" for="legal_next">Next step</label><input class="input" id="legal_next" name="next_step" maxlength="255"></div>
        <div><label class="label" for="legal_status">Status</label><select class="input" id="legal_status" name="status"><option value="open">Open</option><option value="pending">Pending</option><option value="hearing">Hearing</option><option value="won">Won</option><option value="lost">Lost</option><option value="closed">Closed</option></select></div>
        <div><label class="label" for="legal_assignee">Assigned to</label><select class="input" id="legal_assignee" name="assigned_to"><option value="">Unassigned</option>@foreach ($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select></div>
        <div><label class="label" for="legal_notes">Notes</label><input class="input" id="legal_notes" name="notes" maxlength="2000"></div>
        <div class="sm:col-span-2 lg:col-span-3"><button class="btn-gold">Record legal matter</button></div>
    </form>
</section>
@endcan
