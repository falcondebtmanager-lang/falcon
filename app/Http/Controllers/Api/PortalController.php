<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DebtCase;
use App\Models\Payment;
use App\Models\PortalNotification;
use App\Services\AuditLogger;
use App\Services\WebhookDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'client' => $user->client?->only(['id', 'name']),
            ],
        ]);
    }

    public function cases(Request $request)
    {
        $cases = DebtCase::query()
            ->with(['client', 'assignee'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($query) => $query->where('reference', 'like', $term)->orWhere('debtor_name', 'like', $term));
            })
            ->latest()
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return response()->json([
            'data' => $cases->getCollection()->map(fn (DebtCase $case) => [
                'id' => $case->id,
                'reference' => $case->reference,
                'debtor_name' => $case->debtor_name,
                'client' => $case->client?->name,
                'amount_owed' => $case->amount_owed,
                'currency' => $case->currency,
                'status' => $case->status->value,
                'stage' => $case->stage->value,
                'assigned_to' => $case->assignee?->name,
                'next_action_at' => $case->next_action_at?->toIso8601String(),
                'updated_at' => $case->updated_at?->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $cases->currentPage(),
                'last_page' => $cases->lastPage(),
                'total' => $cases->total(),
            ],
        ]);
    }

    public function showCase(Request $request, DebtCase $case)
    {
        $case->load(['client', 'assignee', 'payments', 'tasks', 'legalMatters']);

        return response()->json([
            'data' => [
                'id' => $case->id,
                'reference' => $case->reference,
                'debtor_name' => $case->debtor_name,
                'amount_owed' => $case->amount_owed,
                'currency' => $case->currency,
                'status' => $case->status->value,
                'stage' => $case->stage->value,
                'recovered' => $case->recoveredAmount(),
                'recovery_rate' => $case->recoveryRate(),
                'payments' => $case->payments->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'receipt_number' => $payment->receipt_number,
                    'amount' => $payment->amount,
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                    'method' => $payment->method,
                    'status' => $payment->status,
                ]),
                'tasks' => $case->tasks->map->only(['id', 'title', 'status', 'due_at']),
            ],
        ]);
    }

    public function payments(Request $request)
    {
        $payments = Payment::query()
            ->with('debtCase')
            ->latest('paid_at')
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return response()->json([
            'data' => $payments->getCollection()->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'receipt_number' => $payment->receipt_number,
                'case_reference' => $payment->debtCase?->reference,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'method' => $payment->method,
                'status' => $payment->status,
            ]),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function storePayment(Request $request, DebtCase $case, AuditLogger $audit, WebhookDispatcher $webhooks)
    {
        abort_unless($request->user()->hasPermission('finance.manage'), 403, 'Your account cannot record payments.');

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'in:cash,bank_transfer,mobile_money,cheque,card,other'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = Payment::create([
            'client_id' => $case->client_id,
            'case_id' => $case->id,
            'recorded_by' => $request->user()->id,
            'amount' => $data['amount'],
            'currency' => $case->currency,
            'paid_at' => $data['paid_at'],
            'method' => $data['method'],
            'reference' => $data['reference'] ?? null,
            'receipt_number' => 'RCPT-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
        ]);

        $case->events()->create([
            'type' => 'payment',
            'description' => sprintf('API payment of %s %s recorded (%s).', $case->currency, number_format((float) $payment->amount, 2), $payment->receipt_number),
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('payment.recorded_via_api', $payment, ['case_id' => $case->id, 'amount' => $payment->amount]);
        $webhooks->dispatch('payment.recorded', ['payment_id' => $payment->id, 'case_id' => $case->id, 'amount' => $payment->amount], $case->client_id);

        $case->client?->users()->whereIn('role', ['client_owner', 'client_uploader'])->get()
            ->each(fn ($user) => PortalNotification::send($user, 'payment', 'Payment received', 'A payment was recorded on case '.$case->reference.'.'));

        return response()->json(['data' => ['id' => $payment->id, 'receipt_number' => $payment->receipt_number]], 201);
    }
}
