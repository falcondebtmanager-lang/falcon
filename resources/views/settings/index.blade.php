@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Settings</h1>
        <p class="text-sm text-muted">Account security, integrations and compliance tools.</p>
    </div>

    <nav class="mb-5 flex flex-wrap gap-2 text-sm font-semibold">
        @php($tabs = [
            'security' => ['label' => 'Security', 'route' => 'settings.index', 'show' => true],
            'api' => ['label' => 'API tokens', 'route' => 'settings.api', 'show' => true],
            'webhooks' => ['label' => 'Webhooks', 'route' => 'settings.webhooks', 'show' => auth()->user()->can('manage-settings')],
            'saved' => ['label' => 'Saved views', 'route' => 'settings.saved', 'show' => true],
            'data' => ['label' => 'Data requests', 'route' => 'settings.data', 'show' => true],
            'billing' => ['label' => 'Billing', 'route' => 'settings.billing', 'show' => auth()->user()->can('manage-clients')],
        ])
        @foreach ($tabs as $key => $info)
            @if ($info['show'])
                <a href="{{ route($info['route']) }}" class="rounded-sm px-3 py-2 {{ $tab === $key ? 'bg-brand-600 text-white' : 'border border-line bg-white text-ink hover:bg-soft' }}">{{ $info['label'] }}</a>
            @endif
        @endforeach
    </nav>

    @if (session('plain_token'))
        <div class="mb-5 rounded-sm border border-amber-300 bg-amber-50 p-4 text-sm">
            <p class="font-semibold text-amber-900">Copy your new API token now — it will not be shown again.</p>
            <code class="mt-2 block break-all rounded-sm bg-white p-2 font-mono text-xs">{{ session('plain_token') }}</code>
        </div>
    @endif

    @if ($tab === 'security')
        <div class="grid gap-6 lg:grid-cols-2">
            <form method="POST" action="{{ route('settings.password') }}" class="card space-y-3 p-4">
                @csrf
                <h2 class="card-title">Change password</h2>
                <div><label class="label" for="current_password">Current password</label><input class="input" id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
                <div><label class="label" for="password">New password</label><input class="input" id="password" name="password" type="password" required minlength="10" autocomplete="new-password"></div>
                <div><label class="label" for="password_confirmation">Confirm new password</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password"></div>
                <button class="btn-gold">Update password</button>
            </form>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Active sessions</h2>
                    <form method="POST" action="{{ route('settings.sessions.revoke-others') }}">@csrf<button class="btn-outline btn-sm">Sign out other sessions</button></form>
                </div>
                <div class="divide-y divide-line">
                    @forelse ($sessions as $session)
                        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $session->ip_address ?: 'Unknown IP' }}</p>
                                <p class="truncate text-xs text-muted">{{ $session->user_agent ?: 'Unknown device' }} &middot; {{ $session->last_activity->diffForHumans() }}</p>
                            </div>
                            <form method="POST" action="{{ route('settings.sessions.destroy', $session->id) }}">@csrf @method('DELETE')<button class="btn-outline btn-sm">Revoke</button></form>
                        </div>
                    @empty
                        <p class="p-4 text-sm text-muted">Session tracking is not enabled.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if ($tab === 'api')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-header"><h2 class="card-title">Your API tokens</h2></div>
                <div class="divide-y divide-line">
                    @forelse ($tokens as $token)
                        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                            <div>
                                <p class="font-semibold">{{ $token->name }}</p>
                                <p class="text-xs text-muted">{{ implode(', ', $token->abilities ?? []) }} &middot; last used {{ $token->last_used_at?->diffForHumans() ?? 'never' }} @if ($token->expires_at) &middot; expires {{ $token->expires_at->toFormattedDateString() }} @endif</p>
                            </div>
                            <form method="POST" action="{{ route('settings.api.destroy', $token) }}" onsubmit="return confirm('Revoke this token?')">@csrf @method('DELETE')<button class="btn-outline btn-sm text-rose-700">Revoke</button></form>
                        </div>
                    @empty
                        <p class="p-4 text-sm text-muted">No API tokens yet.</p>
                    @endforelse
                </div>
                <div class="border-t border-line p-4 text-xs text-muted">
                    Use <code class="font-mono">Authorization: Bearer &lt;token&gt;</code> against <code class="font-mono">/api/v1</code>. Endpoints: <code class="font-mono">/cases</code>, <code class="font-mono">/cases/{id}</code>, <code class="font-mono">/payments</code>.
                </div>
            </div>

            <form method="POST" action="{{ route('settings.api.store') }}" class="card space-y-3 p-4">
                @csrf
                <h2 class="card-title">New API token</h2>
                <div><label class="label" for="token_name">Name</label><input class="input" id="token_name" name="name" required maxlength="255"></div>
                <div>
                    <span class="label">Abilities</span>
                    <div class="space-y-1 text-sm">
                        @foreach ($abilityOptions as $value => $label)
                            <label class="flex items-center gap-2"><input type="checkbox" name="abilities[]" value="{{ $value }}" class="rounded border-line"> {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div><label class="label" for="token_expiry">Expires in days</label><input class="input" id="token_expiry" name="expires_in_days" type="number" min="1" max="365"></div>
                <button class="btn-gold w-full">Create token</button>
            </form>
        </div>
    @endif

    @if ($tab === 'webhooks' && auth()->user()->can('manage-settings'))
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-header"><h2 class="card-title">Webhooks</h2></div>
                <div class="divide-y divide-line">
                    @forelse ($webhooks as $webhook)
                        <div class="px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-semibold">{{ $webhook->name }} @unless ($webhook->is_active)<span class="badge bg-slate-100 text-slate-700">Inactive</span>@endunless</p>
                                    <p class="break-all text-xs text-muted">{{ $webhook->url }}</p>
                                    <p class="text-xs text-muted">{{ implode(', ', $webhook->events ?? []) }} &middot; last fired {{ $webhook->last_fired_at?->diffForHumans() ?? 'never' }}</p>
                                </div>
                                <form method="POST" action="{{ route('settings.webhooks.destroy', $webhook) }}" onsubmit="return confirm('Delete this webhook?')">@csrf @method('DELETE')<button class="btn-outline btn-sm text-rose-700">Delete</button></form>
                            </div>
                            <p class="mt-1 text-xs text-muted">Secret: <code class="break-all font-mono">{{ $webhook->secret }}</code></p>
                        </div>
                    @empty
                        <p class="p-4 text-sm text-muted">No webhooks configured.</p>
                    @endforelse
                </div>
            </div>

            <form method="POST" action="{{ route('settings.webhooks.store') }}" class="card space-y-3 p-4">
                @csrf
                <h2 class="card-title">New webhook</h2>
                <div><label class="label" for="webhook_name">Name</label><input class="input" id="webhook_name" name="name" required maxlength="255"></div>
                <div><label class="label" for="webhook_url">URL</label><input class="input" id="webhook_url" name="url" type="url" required maxlength="255"></div>
                @if ($clients->isNotEmpty())
                    <div><label class="label" for="webhook_client">Client</label><select class="input" id="webhook_client" name="client_id"><option value="">All clients</option>@foreach ($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}</option>@endforeach</select></div>
                @endif
                <div>
                    <span class="label">Events</span>
                    <div class="space-y-1 text-sm">
                        @foreach ($webhookEvents as $value => $label)
                            <label class="flex items-center gap-2"><input type="checkbox" name="events[]" value="{{ $value }}" class="rounded border-line"> {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <button class="btn-gold w-full">Create webhook</button>
            </form>
        </div>
    @endif

    @if ($tab === 'saved')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-header"><h2 class="card-title">Saved views</h2></div>
                <div class="divide-y divide-line">
                    @forelse ($savedViews as $view)
                        <div class="flex items-center justify-between gap-2 px-4 py-3 text-sm">
                            <div>
                                <a href="{{ $view->url() }}" class="font-semibold text-brand-700 hover:text-brand-900">{{ $view->name }}</a>
                                <p class="text-xs text-muted">{{ $view->route }} &middot; {{ $view->is_shared ? 'Shared' : 'Private' }}</p>
                            </div>
                            @if ($view->user_id === auth()->id())
                                <form method="POST" action="{{ route('settings.saved.destroy', $view) }}">@csrf @method('DELETE')<button class="btn-outline btn-sm">Remove</button></form>
                            @endif
                        </div>
                    @empty
                        <p class="p-4 text-sm text-muted">No saved views.</p>
                    @endforelse
                </div>
            </div>

            <form method="POST" action="{{ route('settings.saved.store') }}" class="card space-y-3 p-4">
                @csrf
                <h2 class="card-title">New saved view</h2>
                <div><label class="label" for="view_name">Name</label><input class="input" id="view_name" name="name" required maxlength="255"></div>
                <div><label class="label" for="view_route">Page</label><select class="input" id="view_route" name="route">@foreach ($savedRoutes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                <div><label class="label" for="view_query">Query string</label><input class="input" id="view_query" name="query" placeholder="status=open&priority=high" maxlength="2000"></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_shared" value="1" class="rounded border-line"> Share with team</label>
                <button class="btn-gold w-full">Save view</button>
            </form>
        </div>
    @endif

    @if ($tab === 'data')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-header"><h2 class="card-title">Data subject requests</h2></div>
                <div class="divide-y divide-line">
                    @forelse ($dataRequests as $dsr)
                        <div class="px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-semibold">{{ ucfirst($dsr->type) }} &middot; {{ $dsr->client?->name }}</p>
                                    <p class="text-xs text-muted">{{ $dsr->debtCase?->reference ?? 'All data' }} &middot; raised {{ $dsr->requested_at?->toFormattedDateString() }} by {{ $dsr->requester?->name ?? 'System' }}</p>
                                </div>
                                <span class="badge {{ $dsr->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucwords(str_replace('_', ' ', $dsr->status)) }}</span>
                            </div>
                            @if ($dsr->notes)<p class="mt-1 text-xs text-muted">{{ $dsr->notes }}</p>@endif
                            @can('act-on-cases')
                                <form method="POST" action="{{ route('settings.data.update', $dsr) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="input w-auto py-1 text-xs">@foreach (['open' => 'Open', 'in_progress' => 'In progress', 'completed' => 'Completed', 'rejected' => 'Rejected'] as $value => $label)<option value="{{ $value }}" @selected($dsr->status === $value)>{{ $label }}</option>@endforeach</select>
                                    <input name="notes" value="{{ $dsr->notes }}" placeholder="Notes" class="input w-56 py-1 text-xs">
                                    <button class="btn-outline btn-sm">Update</button>
                                </form>
                            @endcan
                        </div>
                    @empty
                        <p class="p-4 text-sm text-muted">No data subject requests.</p>
                    @endforelse
                </div>
            </div>

            @can('raise-data-requests')
                <form method="POST" action="{{ route('settings.data.store') }}" class="card space-y-3 p-4">
                    @csrf
                    <h2 class="card-title">Raise a request</h2>
                    @if (auth()->user()->isFalcon())
                        <div><label class="label" for="dsr_client">Client</label><select class="input" id="dsr_client" name="client_id" required><option value="">Select client</option>@foreach ($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}</option>@endforeach</select></div>
                    @endif
                    <div><label class="label" for="dsr_case">Case (optional)</label><select class="input" id="dsr_case" name="case_id"><option value="">All client data</option>@foreach ($cases as $case)<option value="{{ $case->id }}">{{ $case->reference }}</option>@endforeach</select></div>
                    <div><label class="label" for="dsr_type">Type</label><select class="input" id="dsr_type" name="type">@foreach (['access' => 'Access', 'erasure' => 'Erasure', 'rectification' => 'Rectification', 'restriction' => 'Restriction', 'portability' => 'Portability'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label class="label" for="dsr_notes">Notes</label><textarea class="input" id="dsr_notes" name="notes" rows="3" maxlength="2000"></textarea></div>
                    <button class="btn-gold w-full">Log request</button>
                </form>
            @endcan
        </div>
    @endif

    @if ($tab === 'billing' && auth()->user()->can('manage-clients'))
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-header"><h2 class="card-title">Invoices</h2></div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead class="bg-soft"><tr><th class="th">Client</th><th class="th">Period</th><th class="th">Rate</th><th class="th">Commission</th><th class="th">Status</th><th class="th"></th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($invoices as $invoice)
                                <tr>
                                    <td class="td font-semibold">{{ $invoice->client?->name }}</td>
                                    <td class="td">{{ $invoice->period_start?->toFormattedDateString() }} – {{ $invoice->period_end?->toFormattedDateString() }}</td>
                                    <td class="td">{{ $invoice->commission_rate }}%</td>
                                    <td class="td">{{ number_format((float) $invoice->commission_amount, 2) }}</td>
                                    <td class="td">
                                        <form method="POST" action="{{ route('settings.invoices.update', $invoice) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="input w-auto py-1 text-xs" onchange="this.form.submit()">@foreach (['draft' => 'Draft', 'issued' => 'Issued', 'paid' => 'Paid', 'void' => 'Void'] as $value => $label)<option value="{{ $value }}" @selected($invoice->status === $value)>{{ $label }}</option>@endforeach</select>
                                        </form>
                                    </td>
                                    <td class="td text-xs text-muted">{{ $invoice->issued_at?->toFormattedDateString() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="td text-muted">No invoices generated.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.invoices.store') }}" class="card space-y-3 p-4">
                @csrf
                <h2 class="card-title">Generate invoice</h2>
                <div><label class="label" for="inv_client">Client</label><select class="input" id="inv_client" name="client_id" required><option value="">Select client</option>@foreach ($clients as $client)<option value="{{ $client->id }}">{{ $client->name }} ({{ $client->commission_rate }}%)</option>@endforeach</select></div>
                <div><label class="label" for="inv_start">Period start</label><input class="input" id="inv_start" name="period_start" type="date" required value="{{ now()->startOfMonth()->toDateString() }}"></div>
                <div><label class="label" for="inv_end">Period end</label><input class="input" id="inv_end" name="period_end" type="date" required value="{{ now()->endOfMonth()->toDateString() }}"></div>
                <div><label class="label" for="inv_rate">Commission rate % (optional)</label><input class="input" id="inv_rate" name="commission_rate" type="number" step="0.01" min="0" max="100"></div>
                <button class="btn-gold w-full">Generate invoice</button>
            </form>
        </div>
    @endif
@endsection
