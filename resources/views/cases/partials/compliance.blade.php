@can('act-on-cases')
<section class="card">
    <div class="card-header"><h2 class="card-title">Priority, consent &amp; retention</h2></div>

    <form method="POST" action="{{ route('cases.compliance.update', $case) }}" class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
        @csrf
        <div><label class="label" for="comp_priority">Priority</label><select class="input" id="comp_priority" name="priority">@foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)<option value="{{ $value }}" @selected($case->priority === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label class="label" for="comp_next">Next action</label><input class="input" id="comp_next" name="next_action_at" type="datetime-local" value="{{ $case->next_action_at?->format('Y-m-d\TH:i') }}"></div>
        <div><label class="label" for="comp_consent">Consent status</label><select class="input" id="comp_consent" name="consent_status"><option value="">Not set</option>@foreach (['granted' => 'Granted', 'withdrawn' => 'Withdrawn', 'pending' => 'Pending', 'not_required' => 'Not required'] as $value => $label)<option value="{{ $value }}" @selected($case->consent_status === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label class="label" for="comp_basis">Lawful basis</label><select class="input" id="comp_basis" name="lawful_basis"><option value="">Not set</option>@foreach (['contract' => 'Contract', 'legitimate_interest' => 'Legitimate interest', 'legal_obligation' => 'Legal obligation', 'consent' => 'Consent'] as $value => $label)<option value="{{ $value }}" @selected($case->lawful_basis === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label class="label" for="comp_source">Data source</label><input class="input" id="comp_source" name="data_source" value="{{ $case->data_source }}" maxlength="255"></div>
        <div><label class="label" for="comp_retention">Retention until</label><input class="input" id="comp_retention" name="retention_until" type="date" value="{{ $case->retention_until?->toDateString() }}"></div>
        <div class="sm:col-span-2 lg:col-span-3"><button class="btn-gold">Save compliance details</button></div>
    </form>
</section>
@endcan
