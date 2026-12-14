@extends('layouts.app')

@section('title', $client->name)

@section('content')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-muted">
                <a href="{{ route('clients.index') }}" class="hover:text-brand-700">Clients</a>
                <span class="mx-1 text-slate-300">/</span> Portfolio overview
            </p>
            <div class="flex flex-wrap items-center gap-3">
                @if ($client->logoUrl())
                    <img src="{{ $client->logoUrl() }}" alt="{{ $client->name }}" class="h-11 w-auto rounded-sm border border-slate-200 bg-white p-1">
                @endif
                <h1 class="text-2xl font-bold tracking-tight">{{ $client->name }}</h1>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $client->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                    {{ ucfirst($client->status) }}
                </span>
            </div>
            <p class="text-sm text-slate-500">
                {{ $client->registration_number ?: 'No registration number' }}
                @if ($client->contact_name)
                    &middot; {{ $client->contact_name }}
                @endif
                @if ($client->contact_email)
                    &middot; {{ $client->contact_email }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.client', $client) }}" class="btn-outline">Statement</a>
            <a href="{{ route('reports.client.pdf', $client) }}" class="btn-outline">Download PDF</a>
            @can('upload')
                <a href="{{ route('batches.create') }}" class="btn-outline">Upload beneficiaries</a>
            @endcan
            <a href="{{ route('clients.edit', $client) }}" class="btn-outline">Edit client</a>
        </div>
    </div>

    @if ($totalCases === 0)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-sm border border-gold bg-gold-soft px-4 py-3 text-sm text-brand-900">
            <span>No beneficiaries have been placed for this client yet. Upload a file to start tracking their portfolio.</span>
            @can('upload')
                <a href="{{ route('batches.create') }}" class="btn-gold btn-sm">Upload beneficiaries</a>
            @endcan
        </div>
    @endif

    {{-- Primary KPIs --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-sm border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total beneficiaries</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($totalCases) }}</p>
            <p class="text-xs text-slate-400">{{ number_format($openCases) }} open &middot; {{ number_format($totalCases - $openCases) }} closed</p>
        </div>
        <div class="rounded-sm border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Tracked beneficiaries</p>
            <p class="mt-1 text-2xl font-bold text-brand-700">{{ number_format($tracked) }}</p>
            <p class="text-xs text-slate-400">{{ $trackedRate }}% of the portfolio engaged</p>
        </div>
        <div class="rounded-sm border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Amount placed</p>
            <p class="mt-1 text-2xl font-bold">{{ $currency }} {{ number_format($owed, 2) }}</p>
            <p class="text-xs text-slate-400">Across all uploaded beneficiaries</p>
        </div>
        <div class="rounded-sm border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Recovered</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $currency }} {{ number_format($recovered, 2) }}</p>
            <p class="text-xs text-slate-400">{{ $recoveryRate }}% recovery rate</p>
        </div>
    </div>

    {{-- Secondary KPIs --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Outstanding balance</p>
            <p class="mt-1 text-2xl font-bold">{{ $currency }} {{ number_format($outstanding, 2) }}</p>
            <p class="text-xs text-muted">Still to collect</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Commission earned</p>
            <p class="mt-1 text-2xl font-bold">{{ $currency }} {{ number_format($commissionEarned, 2) }}</p>
            <p class="text-xs text-muted">Rate {{ $client->commission_rate }}%</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Active payment plans</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($activePlans) }}</p>
            <p class="text-xs text-muted">{{ $currency }} {{ number_format($plansValue, 2) }} under arrangement</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Follow-ups due</p>
            <p class="mt-1 text-2xl font-bold {{ $followUpsDue > 0 ? 'text-rose-700' : '' }}">{{ number_format($followUpsDue) }}</p>
            <p class="text-xs text-muted">{{ number_format($staleCases) }} dormant 30+ days</p>
        </div>
    </div>

    {{-- Beneficiary tracking spotlight --}}
    <div class="mb-6 card p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="card-title">Beneficiary tracking</h2>
                <p class="text-xs text-muted">How many of this client's beneficiaries Falcon has been able to locate and engage.</p>
            </div>
            <span class="badge bg-brand-100 text-brand-800">{{ $trackedRate }}% tracked</span>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="space-y-4">
                <div>
                    <div class="mb-1 flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-700">Tracked beneficiaries</span>
                        <span class="text-slate-500">{{ number_format($tracked) }} / {{ number_format($totalCases) }}</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-2 rounded-full bg-brand-600" style="width: {{ $trackedRate }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="mb-1 flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-700">Contacted directly</span>
                        <span class="text-slate-500">{{ number_format($contacted) }} / {{ number_format($totalCases) }}</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-2 rounded-full bg-accent" style="width: {{ $contactRate }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="mb-1 flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-700">Never contacted</span>
                        <span class="text-slate-500">{{ number_format($neverContacted) }} / {{ number_format($totalCases) }}</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-2 rounded-full bg-rose-400" style="width: {{ $totalCases > 0 ? round($neverContacted / $totalCases * 100, 1) : 0 }}%"></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <div class="rounded-sm bg-slate-50 p-3">
                    <p class="text-xs uppercase tracking-wide text-slate-500">Contacted</p>
                    <p class="mt-1 text-lg font-bold text-slate-800">{{ number_format($contacted) }}</p>
                </div>
                <div class="rounded-sm bg-slate-50 p-3">
                    <p class="text-xs uppercase tracking-wide text-slate-500">Promise to pay</p>
                    <p class="mt-1 text-lg font-bold text-amber-700">{{ number_format($promiseCount) }}</p>
                </div>
                <div class="rounded-sm bg-slate-50 p-3">
                    <p class="text-xs uppercase tracking-wide text-slate-500">Part payments</p>
                    <p class="mt-1 text-lg font-bold text-sky-700">{{ number_format($partialCount) }}</p>
                </div>
                <div class="rounded-sm bg-slate-50 p-3">
                    <p class="text-xs uppercase tracking-wide text-slate-500">Paid in full</p>
                    <p class="mt-1 text-lg font-bold text-emerald-700">{{ number_format($paidCount) }}</p>
                </div>
                <div class="rounded-sm bg-slate-50 p-3">
                    <p class="text-xs uppercase tracking-wide text-slate-500">Legal / enforcement</p>
                    <p class="mt-1 text-lg font-bold text-rose-700">{{ number_format($legalStatusCount) }}</p>
                </div>
                <div class="rounded-sm bg-slate-50 p-3">
                    <p class="text-xs uppercase tracking-wide text-slate-500">No next action</p>
                    <p class="mt-1 text-lg font-bold text-slate-800">{{ number_format($noActionScheduled) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Trend and status charts --}}
    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Recovery trend</h2>
                    <p class="text-xs text-muted">Value placed vs recovered, last 6 months</p>
                </div>
            </div>
            <div class="p-4">
                <div class="h-72"><canvas id="chart-recovery-trend"></canvas></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Portfolio by status</h2>
                    <p class="text-xs text-muted">Current beneficiary lifecycle</p>
                </div>
            </div>
            <div class="p-4">
                <div class="h-72"><canvas id="chart-status"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Tracking and stage charts --}}
    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Beneficiary tracking pipeline</h2>
                    <p class="text-xs text-muted">Placed, tracked, contacted and resolved beneficiaries</p>
                </div>
            </div>
            <div class="p-4">
                <div class="h-64"><canvas id="chart-tracking"></canvas></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Beneficiaries by stage</h2>
                    <p class="text-xs text-muted">Soft, legal, hard and closed stages</p>
                </div>
            </div>
            <div class="p-4">
                <div class="h-64"><canvas id="chart-stage"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Aging and collector charts --}}
    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Portfolio aging</h2>
                    <p class="text-xs text-muted">Outstanding balance by days overdue</p>
                </div>
                <span class="badge {{ $overdueBalance > 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $currency }} {{ number_format($overdueBalance, 2) }} overdue
                </span>
            </div>
            <div class="p-4">
                <div class="h-64"><canvas id="chart-aging"></canvas></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Recovered by collector</h2>
                    <p class="text-xs text-muted">Top collectors on this book</p>
                </div>
            </div>
            <div class="p-4">
                <div class="h-64"><canvas id="chart-collectors"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Collector performance --}}
    <div class="mb-6 card">
        <div class="card-header">
            <h2 class="card-title">Collector performance</h2>
            <span class="text-xs text-muted">{{ $collectors->count() }} {{ Str::plural('collector', $collectors->count()) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">Collector</th>
                        <th class="th text-right">Beneficiaries</th>
                        <th class="th text-right">Resolved</th>
                        <th class="th text-right">Owed</th>
                        <th class="th text-right">Recovered</th>
                        <th class="th">Recovery rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($collectors as $collector)
                        <tr class="hover:bg-slate-50">
                            <td class="td font-medium text-slate-800">{{ $collector['name'] }}</td>
                            <td class="td text-right">{{ number_format($collector['beneficiaries']) }}</td>
                            <td class="td text-right">{{ number_format($collector['resolved']) }}</td>
                            <td class="td text-right">{{ $currency }} {{ number_format($collector['owed'], 2) }}</td>
                            <td class="td text-right text-emerald-700">{{ $currency }} {{ number_format($collector['recovered'], 2) }}</td>
                            <td class="td">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-2 rounded-full bg-brand-500" style="width: {{ min(100, $collector['rate']) }}%"></div>
                                    </div>
                                    <span class="text-xs text-slate-500">{{ $collector['rate'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">No beneficiaries assigned yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Operational snapshot --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Field visits completed</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($completedVisits) }}</p>
            <p class="text-xs text-muted">{{ number_format($upcomingVisits) }} scheduled</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Open legal matters</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($openLegal) }}</p>
            <p class="text-xs text-muted">Court / enforcement active</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Assets held</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($assetsHeld) }}</p>
            <p class="text-xs text-muted">{{ $currency }} {{ number_format($assetValue, 2) }} valuation</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-muted">Portal users</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($client->users_count) }}</p>
            <p class="text-xs text-muted">{{ number_format($client->upload_batches_count) }} uploads to date</p>
        </div>
    </div>

    {{-- Recent beneficiaries --}}
    <div class="mb-6 card">
        <div class="card-header">
            <h2 class="card-title">Recent beneficiaries</h2>
            <a href="{{ route('cases.index', ['client' => $client->id]) }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">View all cases</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">Beneficiary</th>
                        <th class="th">Stage</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Owed</th>
                        <th class="th text-right">Recovered</th>
                        <th class="th text-right">Outstanding</th>
                        <th class="th">Last contact</th>
                        <th class="th">Owner</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($recentCases as $case)
                        @php($caseRecovered = (float) ($case->recovered_sum ?? 0))
                        @php($caseOutstanding = max(0, (float) $case->amount_owed - $caseRecovered))
                        <tr class="hover:bg-slate-50">
                            <td class="td">
                                <a href="{{ route('cases.show', $case) }}" class="font-medium text-brand-700 hover:text-brand-900">{{ $case->reference }}</a>
                                <div class="text-xs text-slate-500">{{ $case->debtor_name }}</div>
                            </td>
                            <td class="td text-xs uppercase tracking-wide text-slate-500">{{ $case->stage->label() }}</td>
                            <td class="td">@include('partials.case-status', ['status' => $case->status])</td>
                            <td class="td text-right">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</td>
                            <td class="td text-right text-emerald-700">{{ number_format($caseRecovered, 2) }}</td>
                            <td class="td text-right">{{ number_format($caseOutstanding, 2) }}</td>
                            <td class="td text-xs text-slate-500">
                                @if ($case->last_contacted_at)
                                    {{ $case->last_contacted_at->diffForHumans() }}
                                @else
                                    <span class="text-rose-600">Never</span>
                                @endif
                            </td>
                            <td class="td text-xs text-slate-500">{{ $case->assignee?->name ?? 'Unassigned' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">No beneficiaries placed yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Payments and data quality --}}
    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">Recent payments</h2>
                <a href="{{ route('reports.client', $client) }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">Statement</a>
            </div>
            <div class="divide-y divide-line">
                @forelse ($recentPayments as $payment)
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                        <div>
                            <p class="font-medium text-slate-800">{{ $payment->receipt_number ?: 'Payment' }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $payment->paid_at?->toFormattedDateString() }}
                                @if ($payment->debtCase)
                                    &middot; {{ $payment->debtCase->reference }}
                                @endif
                                &middot; {{ ucfirst(str_replace('_', ' ', $payment->method)) }}
                            </p>
                        </div>
                        <span class="font-semibold text-emerald-700">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</span>
                    </div>
                @empty
                    <p class="px-4 py-6 text-sm text-slate-500">No payments recorded for this client.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Data quality &amp; risk</h2>
            </div>
            <div class="space-y-4 p-4">
                <div>
                    <div class="mb-1 flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-700">Contactability</span>
                        <span class="text-slate-500">{{ $dataCompleteness }}%</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-2 rounded-full bg-emerald-500" style="width: {{ $dataCompleteness }}%"></div>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Beneficiaries with a phone number on file.</p>
                </div>
                <dl class="space-y-2 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Missing phone</dt>
                        <dd class="font-semibold {{ $missingPhone > 0 ? 'text-rose-700' : 'text-slate-700' }}">{{ number_format($missingPhone) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Missing email</dt>
                        <dd class="font-semibold {{ $missingEmail > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ number_format($missingEmail) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Dormant 30+ days</dt>
                        <dd class="font-semibold {{ $staleCases > 0 ? 'text-rose-700' : 'text-slate-700' }}">{{ number_format($staleCases) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">No next action set</dt>
                        <dd class="font-semibold {{ $noActionScheduled > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ number_format($noActionScheduled) }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    {{-- Activity timeline --}}
    <div class="mb-6 card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Client activity timeline</h2>
                <p class="text-xs text-muted">Case events, payments, uploads, visits, legal work and communications.</p>
            </div>
        </div>
        @if ($timeline->isEmpty())
            <p class="px-4 py-8 text-sm text-slate-500">No activity recorded for this client yet.</p>
        @else
            <ol class="relative space-y-0 px-4 py-2">
                @foreach ($timeline as $item)
                    <li class="relative border-l border-slate-200 py-3 pl-5">
                        <span class="absolute -left-[5px] top-5 h-2.5 w-2.5 rounded-full bg-brand-500 ring-4 ring-white"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge bg-slate-100 text-slate-600">{{ $item['type'] }}</span>
                            @if ($item['internal'])
                                <span class="badge bg-amber-100 text-amber-800">Internal</span>
                            @endif
                            <span class="text-xs text-slate-400">{{ $item['date']->diffForHumans() }}</span>
                        </div>
                        <div class="mt-1 text-sm text-slate-800">
                            @if ($item['url'])
                                <a href="{{ $item['url'] }}" class="font-medium text-brand-700 hover:text-brand-900">{{ $item['title'] }}</a>
                            @else
                                <span class="font-medium">{{ $item['title'] }}</span>
                            @endif
                        </div>
                        @if ($item['meta'])
                            <p class="text-xs text-slate-500">{{ $item['meta'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

    {{-- Client details, users and uploads --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Client details</h2></div>
            <dl class="space-y-2 p-4 text-sm">
                <div><dt class="text-slate-500">Contact name</dt><dd>{{ $client->contact_name ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd>{{ $client->contact_email ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Phone</dt><dd>{{ $client->contact_phone ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Billing email</dt><dd>{{ $client->billing_email ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Retention</dt><dd>{{ $client->retention_months }} months</dd></div>
                <div><dt class="text-slate-500">Notes</dt><dd class="whitespace-pre-line">{{ $client->notes ?: '—' }}</dd></div>
            </dl>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Portal users</h2></div>
            <div class="divide-y divide-line">
                @forelse ($client->users as $member)
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <div>
                            <p class="font-medium text-slate-800">{{ $member->name }}</p>
                            <p class="text-xs text-slate-500">{{ $member->email }}</p>
                        </div>
                        <span class="text-xs text-slate-500">{{ $member->role->label() }}</span>
                    </div>
                @empty
                    <p class="px-4 py-6 text-sm text-slate-500">No users yet. Invite one from Invitations.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Recent uploads</h2></div>
            <div class="divide-y divide-line">
                @forelse ($recentBatches as $batch)
                    <a href="{{ route('batches.show', $batch) }}" class="flex items-center justify-between px-4 py-2.5 text-sm hover:bg-slate-50">
                        <span class="truncate text-slate-800">{{ $batch->original_filename }}</span>
                        @include('partials.batch-status', ['status' => $batch->status])
                    </a>
                @empty
                    <p class="px-4 py-6 text-sm text-slate-500">No uploads for this client.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="application/json" id="client-charts-data">@json($charts)</script>
    @vite('resources/js/client-dashboard.js')
@endpush
