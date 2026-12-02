<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\Client;
use App\Models\DataSubjectRequest;
use App\Models\DebtCase;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SavedView;
use App\Models\Webhook;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        return $this->render($request, 'security');
    }

    public function apiTokens(Request $request)
    {
        return $this->render($request, 'api');
    }

    public function webhooks(Request $request)
    {
        return $this->render($request, 'webhooks');
    }

    public function savedViews(Request $request)
    {
        return $this->render($request, 'saved');
    }

    public function dataRequests(Request $request)
    {
        return $this->render($request, 'data');
    }

    public function billing(Request $request)
    {
        return $this->render($request, 'billing');
    }

    public function changePassword(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'Your current password is incorrect.']);
        }

        $request->user()->forceFill([
            'password' => $data['password'],
            'password_changed_at' => now(),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        $audit->log('account.password_changed', $request->user());

        return back()->with('status', 'Password updated.');
    }

    public function revokeSession(Request $request, string $session)
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $request->user()->id)->where('id', $session)->delete();
        }

        return back()->with('status', 'Session revoked.');
    }

    public function revokeOtherSessions(Request $request)
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('status', 'Other sessions revoked.');
    }

    public function storeApiToken(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['in:cases.read,payments.read,payments.write,*'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $plain = Str::random(64);

        $token = ApiToken::create([
            'user_id' => $request->user()->id,
            'name' => $data['name'],
            'token_hash' => hash('sha256', $plain),
            'abilities' => $data['abilities'],
            'expires_at' => isset($data['expires_in_days']) ? now()->addDays($data['expires_in_days']) : null,
        ]);

        $audit->log('api_token.created', $token, ['name' => $token->name, 'abilities' => $token->abilities]);

        return back()->with('status', 'API token created. Copy it now, it will not be shown again.')->with('plain_token', $plain);
    }

    public function destroyApiToken(Request $request, ApiToken $token, AuditLogger $audit)
    {
        abort_unless($token->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $audit->log('api_token.revoked', $token, ['name' => $token->name]);
        $token->delete();

        return back()->with('status', 'API token revoked.');
    }

    public function storeWebhook(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['in:payment.recorded,payment.reversed,case.updated,task.completed,*'],
            'client_id' => ['nullable', 'uuid', 'exists:clients,id'],
        ]);

        $webhook = Webhook::create($data + ['secret' => Str::random(40)]);
        $audit->log('webhook.created', $webhook, ['events' => $webhook->events]);

        return back()->with('status', 'Webhook created.');
    }

    public function destroyWebhook(Webhook $webhook, AuditLogger $audit)
    {
        $audit->log('webhook.deleted', $webhook, ['name' => $webhook->name]);
        $webhook->delete();

        return back()->with('status', 'Webhook deleted.');
    }

    public function storeSavedView(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'route' => ['required', 'in:cases.index,tasks.index,visits.index,assets.index,auctions.index,reports.index'],
            'query' => ['nullable', 'string', 'max:2000'],
            'is_shared' => ['nullable', 'boolean'],
        ]);

        parse_str((string) ($data['query'] ?? ''), $query);

        SavedView::create([
            'user_id' => $request->user()->id,
            'name' => $data['name'],
            'route' => $data['route'],
            'query' => $query,
            'is_shared' => $request->boolean('is_shared'),
        ]);

        return back()->with('status', 'Saved view created.');
    }

    public function destroySavedView(Request $request, SavedView $view)
    {
        abort_unless($view->user_id === $request->user()->id, 403);
        $view->delete();

        return back()->with('status', 'Saved view removed.');
    }

    public function storeDataRequest(Request $request, AuditLogger $audit)
    {
        $user = $request->user();

        $data = $request->validate([
            'client_id' => ['nullable', 'uuid', 'exists:clients,id'],
            'case_id' => ['nullable', 'uuid', 'exists:debt_cases,id'],
            'type' => ['required', 'in:access,erasure,rectification,restriction,portability'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $clientId = $user->isFalcon() ? ($data['client_id'] ?? null) : $user->client_id;

        if (! $clientId) {
            throw ValidationException::withMessages(['client_id' => 'Select a client.']);
        }

        if (! empty($data['case_id'])) {
            $belongs = DebtCase::withoutGlobalScopes()->whereKey($data['case_id'])->where('client_id', $clientId)->exists();
            if (! $belongs) {
                throw ValidationException::withMessages(['case_id' => 'The selected case does not belong to this client.']);
            }
        }

        $dsr = DataSubjectRequest::create([
            'client_id' => $clientId,
            'case_id' => $data['case_id'] ?? null,
            'requested_by' => $user->id,
            'type' => $data['type'],
            'status' => 'open',
            'requested_at' => now(),
            'notes' => $data['notes'] ?? null,
        ]);

        $audit->log('data_request.created', $dsr, ['type' => $dsr->type]);

        return back()->with('status', 'Data subject request logged.');
    }

    public function completeDataRequest(Request $request, DataSubjectRequest $dataRequest, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,completed,rejected'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $dataRequest->update([
            'status' => $data['status'],
            'completed_at' => $data['status'] === 'completed' ? now() : null,
            'notes' => $data['notes'] ?? $dataRequest->notes,
        ]);

        $audit->log('data_request.updated', $dataRequest, ['status' => $dataRequest->status]);

        return back()->with('status', 'Data subject request updated.');
    }

    public function generateInvoice(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'client_id' => ['required', 'uuid', 'exists:clients,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $client = Client::findOrFail($data['client_id']);
        $rate = (float) ($data['commission_rate'] ?? $client->commission_rate);
        $recovered = (float) Payment::withoutGlobalScopes()
            ->where('client_id', $client->id)
            ->whereNull('reversed_at')
            ->whereBetween('paid_at', [$data['period_start'].' 00:00:00', $data['period_end'].' 23:59:59'])
            ->sum('amount');

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'period_start' => $data['period_start'],
            'period_end' => $data['period_end'],
            'commission_rate' => $rate,
            'commission_amount' => round($recovered * $rate / 100, 2),
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        $audit->log('invoice.generated', $invoice, ['client_id' => $client->id, 'amount' => $invoice->commission_amount]);

        return back()->with('status', 'Invoice generated for '.$client->name.'.');
    }

    public function updateInvoice(Request $request, Invoice $invoice, AuditLogger $audit)
    {
        $data = $request->validate(['status' => ['required', 'in:draft,issued,paid,void']]);

        $invoice->update([
            'status' => $data['status'],
            'issued_at' => in_array($data['status'], ['issued', 'paid'], true) ? ($invoice->issued_at ?? now()) : $invoice->issued_at,
            'paid_at' => $data['status'] === 'paid' ? ($invoice->paid_at ?? now()) : null,
        ]);

        $audit->log('invoice.updated', $invoice, ['status' => $invoice->status]);

        return back()->with('status', 'Invoice updated.');
    }

    private function render(Request $request, string $tab)
    {
        $user = $request->user();

        $sessions = collect();

        if (Schema::hasTable('sessions')) {
            $sessions = DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get()
                ->map(fn ($session) => (object) [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'last_activity' => Carbon::createFromTimestamp($session->last_activity),
                ]);
        }

        $dataRequests = DataSubjectRequest::query()
            ->with(['debtCase', 'requester', 'client'])
            ->latest()
            ->limit(100)
            ->get();

        return view('settings.index', [
            'tab' => $tab,
            'sessions' => $sessions,
            'tokens' => $user->apiTokens()->latest()->get(),
            'webhooks' => $user->isFalcon() ? Webhook::query()->with('client')->latest()->get() : collect(),
            'savedViews' => SavedView::query()->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('is_shared', true))->latest()->get(),
            'dataRequests' => $dataRequests,
            'invoices' => Invoice::query()->with('client')->latest()->limit(100)->get(),
            'clients' => $user->isFalcon() ? Client::query()->orderBy('name')->get() : collect(),
            'cases' => DebtCase::query()->orderBy('reference')->limit(500)->get(),
            'abilityOptions' => ['cases.read' => 'Read cases', 'payments.read' => 'Read payments', 'payments.write' => 'Create payments', '*' => 'Full access'],
            'webhookEvents' => ['payment.recorded' => 'Payment recorded', 'payment.reversed' => 'Payment reversed', 'case.updated' => 'Case updated', 'task.completed' => 'Task completed', '*' => 'All events'],
            'savedRoutes' => ['cases.index' => 'Cases', 'tasks.index' => 'Tasks', 'visits.index' => 'Field visits', 'assets.index' => 'Assets', 'auctions.index' => 'Auctions', 'reports.index' => 'Reports'],
        ]);
    }
}
