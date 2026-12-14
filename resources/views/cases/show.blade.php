@extends('layouts.app')

@section('title', $case->reference)

@section('content')
    @php($user = auth()->user())

    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight">{{ $case->reference }}</h1>
                @include('partials.case-status', ['status' => $case->status])
                @include('partials.tracking-status', ['trackingStatus' => $case->tracking_status])
                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $case->stage->label() }} stage</span>
            </div>
            <p class="text-sm text-slate-500">{{ $case->debtor_name }} &middot; {{ $case->client?->name }}</p>
        </div>
        <div class="text-right">
            <p class="text-xs uppercase tracking-wide text-slate-500">Amount owed</p>
            <p class="text-2xl font-bold">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</p>
            <p class="mt-1 text-xs text-muted">Recovered {{ $case->currency }} {{ number_format($case->recoveredAmount(), 2) }} ({{ $case->recoveryRate() }}%)</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-sm border border-slate-200 bg-white p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-700">Debtor details</h2>
                <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div><dt class="text-slate-500">Name</dt><dd class="font-medium">{{ $case->debtor_name }}</dd></div>
                    <div><dt class="text-slate-500">Phone</dt><dd>{{ $case->debtor_phone ?: 'â€”' }}</dd></div>
                    <div><dt class="text-slate-500">Alternate phone</dt><dd>{{ $case->debtor_alt_phone ?: 'â€”' }}</dd></div>
                    <div><dt class="text-slate-500">Email</dt><dd>{{ $case->debtor_email ?: 'â€”' }}</dd></div>
                    <div><dt class="text-slate-500">National ID</dt><dd>{{ $case->debtor_national_id ?: 'â€”' }}</dd></div>
                    <div><dt class="text-slate-500">Due date</dt><dd>{{ $case->due_date?->toFormattedDateString() ?? 'â€”' }}</dd></div>
                    <div><dt class="text-slate-500">Date of default</dt><dd>{{ $case->date_of_default?->toFormattedDateString() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Assigned to</dt><dd>{{ $case->assignee?->name ?? '—' }}</dd></div>
                    @if ($case->institution)
                        <div><dt class="text-slate-500">Institution</dt><dd>{{ $case->institution }}</dd></div>
                    @endif
                    @if ($case->graduation_year)
                        <div><dt class="text-slate-500">Graduation year</dt><dd>{{ $case->graduation_year }} ({{ max(0, now()->year - $case->graduation_year) }} yrs ago)</dd></div>
                    @endif
                    <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd>{{ $case->debtor_address ?: 'â€”' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd class="whitespace-pre-line">{{ $case->notes ?: 'â€”' }}</dd></div>
                    @if ($user->isFalcon() && $case->batch)
                        <div class="sm:col-span-2">
                            <dt class="text-slate-500">Source batch</dt>
                            <dd>
                                @if ($user->canUpload())
                                    <a href="{{ route('batches.show', $case->batch) }}" class="text-brand-600 hover:text-brand-800">{{ $case->batch->original_filename }}</a>
                                @else
                                    {{ $case->batch->original_filename }}
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="rounded-sm border border-slate-200 bg-white">
                <div class="border-b border-slate-100 px-5 py-3"><h2 class="text-sm font-semibold text-slate-700">Timeline</h2></div>
                <div class="space-y-4 px-5 py-4">
                    @forelse ($events as $event)
                        <div class="flex gap-3">
                            <div class="mt-1 h-2 w-2 flex-none rounded-full bg-brand-400"></div>
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span class="font-medium text-slate-700">{{ ucwords(str_replace('_', ' ', $event->type)) }}</span>
                                    @if ($event->is_internal)
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-amber-800">Internal</span>
                                    @endif
                                    <span>&middot;</span>
                                    <span>{{ $event->creator?->name ?? 'System' }}</span>
                                    <span>&middot;</span>
                                    <span>{{ $event->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $event->description }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No activity yet.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('cases.events.store', $case) }}" class="border-t border-slate-100 px-5 py-4">
                    @csrf
                    <label for="description" class="mb-1 block text-sm font-medium">Add a note</label>
                    <textarea id="description" name="description" rows="2" required
                              class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">{{ old('description') }}</textarea>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        @if ($user->isFalcon())
                            <label class="flex items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" name="is_internal" value="1" class="rounded border-slate-300">
                                Internal only (hidden from client)
                            </label>
                        @else
                            <span></span>
                        @endif
                        <button type="submit" class="rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">
                            Add note
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="space-y-6">
            @can('act-on-cases')
                <div class="rounded-sm border border-slate-200 bg-white p-5">
                    <h2 class="mb-4 text-sm font-semibold text-slate-700">Manage case</h2>
                    <form method="POST" action="{{ route('cases.update', $case) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="status" class="mb-1 block text-sm font-medium">Status</label>
                            <select id="status" name="status" class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected($case->status->value === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="stage" class="mb-1 block text-sm font-medium">Stage</label>
                            <select id="stage" name="stage" class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($stages as $value => $label)
                                    <option value="{{ $value }}" @selected($case->stage->value === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="assigned_to" class="mb-1 block text-sm font-medium">Assigned to</label>
                            <select id="assigned_to" name="assigned_to" class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Unassigned</option>
                                @foreach ($staff as $member)
                                    <option value="{{ $member->id }}" @selected($case->assigned_to === $member->id)>{{ $member->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="w-full rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">
                            Save changes
                        </button>
                    </form>
                </div>

                <div class="rounded-sm border border-slate-200 bg-white p-5">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-slate-700">Beneficiary tracking</h2>
                        @include('partials.tracking-status', ['trackingStatus' => $case->tracking_status, 'short' => true])
                    </div>
                    <form method="POST" action="{{ route('cases.tracking.update', $case) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="tracking_status" class="mb-1 block text-sm font-medium">Tracking status</label>
                            <select id="tracking_status" name="tracking_status" class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($trackingStatuses as $value => $label)
                                    <option value="{{ $value }}" @selected(($case->tracking_status?->value ?? 'pending') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="tracking_notes" class="mb-1 block text-sm font-medium">Tracing / location notes</label>
                            <textarea id="tracking_notes" name="tracking_notes" rows="3"
                                      placeholder="Employer, current address, NAPSA/ZRA trace, field visit findings..."
                                      class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">{{ old('tracking_notes', $case->tracking_notes) }}</textarea>
                        </div>

                        @if ($case->tracked_at)
                            <p class="text-xs text-slate-500">
                                Last tracked {{ $case->tracked_at->diffForHumans() }}
                                @if ($case->tracker)
                                    by {{ $case->tracker->name }}
                                @endif
                            </p>
                        @endif

                        <button type="submit" class="w-full rounded-sm border border-brand-600 bg-brand-600 px-4 py-2 text-sm font-bold text-white hover:bg-brand-700">
                            Update tracking
                        </button>
                    </form>
                </div>
            @endcan

            <div class="rounded-sm border border-slate-200 bg-white p-5 text-sm">
                <h2 class="mb-3 text-sm font-semibold text-slate-700">Record</h2>
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt class="text-slate-500">Client</dt><dd>{{ $case->client?->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Created</dt><dd>{{ $case->created_at->toFormattedDateString() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Updated</dt><dd>{{ $case->updated_at->diffForHumans() }}</dd></div>
                </dl>
            </div>
        </div>
    </div>

    <div class="mt-6 space-y-4">
        @can('view-finance')
            @include('cases.partials.payments')
            @include('cases.partials.plans')
        @endcan

        @include('cases.partials.tasks')
        @include('cases.partials.documents')
        @include('cases.partials.communications')
        @include('cases.partials.legal')
        @include('cases.partials.visits')
        @include('cases.partials.assets')
        @include('cases.partials.compliance')
    </div>
@endsection
