<?php

namespace App\Http\Controllers;

use App\Models\DebtCase;
use App\Models\Document;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\PaymentPlanInstallment;
use App\Models\PortalNotification;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CommunicationService;
use App\Services\WebhookDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CaseWorkspaceController extends Controller
{
    public function storePayment(Request $request, DebtCase $case, AuditLogger $audit, WebhookDispatcher $webhooks)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'in:cash,bank_transfer,mobile_money,cheque,card,other'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'allocation_principal' => ['nullable', 'numeric', 'min:0'],
            'allocation_interest' => ['nullable', 'numeric', 'min:0'],
            'allocation_costs' => ['nullable', 'numeric', 'min:0'],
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
            'allocation_principal' => $data['allocation_principal'] ?? 0,
            'allocation_interest' => $data['allocation_interest'] ?? 0,
            'allocation_costs' => $data['allocation_costs'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);

        $case->events()->create([
            'type' => 'payment',
            'description' => sprintf('Payment of %s %s recorded (%s).', $case->currency, number_format((float) $payment->amount, 2), $payment->receipt_number),
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $this->notifyClientUsers($case, 'payment', 'Payment received', 'A payment of '.$case->currency.' '.number_format((float) $payment->amount, 2).' was recorded on case '.$case->reference.'.');

        $audit->log('payment.recorded', $payment, ['case_id' => $case->id, 'amount' => $payment->amount, 'method' => $payment->method]);
        $webhooks->dispatch('payment.recorded', ['payment_id' => $payment->id, 'case_id' => $case->id, 'amount' => $payment->amount], $case->client_id);

        return back()->with('status', 'Payment recorded.');
    }

    public function reversePayment(Request $request, Payment $payment, AuditLogger $audit, WebhookDispatcher $webhooks)
    {
        if ($payment->isReversed()) {
            return back()->withErrors(['payment' => 'This payment has already been reversed.']);
        }

        $payment->forceFill([
            'status' => 'reversed',
            'reversed_at' => now(),
            'reversed_by' => $request->user()->id,
        ])->save();

        $payment->debtCase?->events()->create([
            'type' => 'payment_reversed',
            'description' => 'Payment '.$payment->receipt_number.' was reversed.',
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('payment.reversed', $payment, ['case_id' => $payment->case_id, 'amount' => $payment->amount]);
        $webhooks->dispatch('payment.reversed', ['payment_id' => $payment->id, 'case_id' => $payment->case_id], $payment->client_id);

        return back()->with('status', 'Payment reversed.');
    }

    public function storePlan(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'total_amount' => ['required', 'numeric', 'min:0.01'],
            'installment_amount' => ['required', 'numeric', 'min:0.01'],
            'frequency' => ['required', 'in:weekly,biweekly,monthly'],
            'start_date' => ['required', 'date'],
            'installments_count' => ['nullable', 'integer', 'min:1', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $count = $data['installments_count'] ?? max(1, (int) ceil($data['total_amount'] / $data['installment_amount']));
        $count = min($count, 120);

        $plan = PaymentPlan::create([
            'client_id' => $case->client_id,
            'case_id' => $case->id,
            'created_by' => $request->user()->id,
            'total_amount' => $data['total_amount'],
            'installment_amount' => $data['installment_amount'],
            'frequency' => $data['frequency'],
            'start_date' => $data['start_date'],
            'notes' => $data['notes'] ?? null,
        ]);

        $due = Carbon::parse($data['start_date']);
        $remaining = (float) $data['total_amount'];

        for ($i = 0; $i < $count; $i++) {
            $amount = min((float) $data['installment_amount'], $remaining);
            $plan->installments()->create([
                'due_date' => $due->copy(),
                'amount' => $amount,
            ]);
            $remaining = round($remaining - $amount, 2);
            $due = match ($data['frequency']) {
                'weekly' => $due->addWeek(),
                'biweekly' => $due->addWeeks(2),
                default => $due->addMonth(),
            };

            if ($remaining <= 0) {
                break;
            }
        }

        $case->events()->create([
            'type' => 'payment_plan',
            'description' => 'Payment plan created: '.$count.' instalments of '.$case->currency.' '.number_format((float) $data['installment_amount'], 2).' '.$data['frequency'].'.',
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('payment_plan.created', $plan, ['case_id' => $case->id, 'installments' => $count]);
        $this->notifyClientUsers($case, 'payment_plan', 'Payment plan created', 'A payment plan was added to case '.$case->reference.'.');

        return back()->with('status', 'Payment plan created.');
    }

    public function payInstallment(Request $request, PaymentPlanInstallment $installment, AuditLogger $audit, WebhookDispatcher $webhooks)
    {
        if ($installment->status === 'paid') {
            return back()->withErrors(['installment' => 'This instalment is already paid.']);
        }

        $plan = $installment->plan;
        $case = $plan->debtCase;

        $data = $request->validate([
            'method' => ['required', 'in:cash,bank_transfer,mobile_money,cheque,card,other'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $amount = (float) $installment->amount - (float) $installment->paid_amount;

        $payment = Payment::create([
            'client_id' => $case->client_id,
            'case_id' => $case->id,
            'recorded_by' => $request->user()->id,
            'amount' => $amount,
            'currency' => $case->currency,
            'paid_at' => now(),
            'method' => $data['method'],
            'reference' => $data['reference'] ?? null,
            'receipt_number' => 'RCPT-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
            'notes' => 'Instalment payment',
        ]);

        $installment->forceFill([
            'paid_amount' => $installment->amount,
            'status' => 'paid',
            'paid_at' => now(),
            'payment_id' => $payment->id,
        ])->save();

        $remaining = $plan->installments()->where('status', '!=', 'paid')->count();
        if ($remaining === 0) {
            $plan->forceFill(['status' => 'completed'])->save();
        }

        $case->events()->create([
            'type' => 'payment',
            'description' => 'Instalment paid: '.$case->currency.' '.number_format($amount, 2).'.',
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('payment_plan.installment_paid', $installment, ['payment_id' => $payment->id, 'amount' => $amount]);
        $webhooks->dispatch('payment.recorded', ['payment_id' => $payment->id, 'case_id' => $case->id, 'amount' => $amount], $case->client_id);
        $this->notifyClientUsers($case, 'payment', 'Instalment paid', 'An instalment was paid on case '.$case->reference.'.');

        return back()->with('status', 'Instalment recorded.');
    }

    public function storeTask(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assigned_to' => ['nullable', 'uuid', 'exists:users,id'],
            'due_at' => ['nullable', 'date'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
        ]);

        $task = Task::create([
            'client_id' => $case->client_id,
            'case_id' => $case->id,
            'assigned_to' => $data['assigned_to'] ?? null,
            'created_by' => $request->user()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'],
            'due_at' => $data['due_at'] ?? null,
        ]);

        if ($task->assigned_to) {
            PortalNotification::send($task->assigned_to, 'task', 'New task: '.$task->title, 'Case '.$case->reference, ['task_id' => $task->id, 'case_id' => $case->id]);
        }

        $case->events()->create([
            'type' => 'task_created',
            'description' => 'Task created: '.$task->title,
            'is_internal' => true,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('task.created', $task, ['case_id' => $case->id]);

        return back()->with('status', 'Task created.');
    }

    public function storeCommunication(Request $request, DebtCase $case, CommunicationService $comms, AuditLogger $audit)
    {
        $data = $request->validate([
            'channel' => ['required', 'in:email,sms,note,call,letter'],
            'contact' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $communication = $comms->send($case, $request->user(), $data);

        $audit->log('communication.sent', $communication, ['case_id' => $case->id, 'channel' => $communication->channel, 'status' => $communication->status]);

        return back()->with('status', 'Communication logged'.($communication->status === 'sent' ? ' and sent.' : '.'));
    }

    public function storeLegalMatter(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'type' => ['required', 'in:court,writ,judgment,mediation,enforcement'],
            'court' => ['nullable', 'string', 'max:255'],
            'case_number' => ['nullable', 'string', 'max:255'],
            'writ_number' => ['nullable', 'string', 'max:255'],
            'hearing_date' => ['nullable', 'date'],
            'next_step' => ['nullable', 'string', 'max:255'],
            'assigned_to' => ['nullable', 'uuid', 'exists:users,id'],
            'status' => ['required', 'in:open,pending,hearing,won,lost,closed'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $matter = $case->legalMatters()->create($data + ['client_id' => $case->client_id]);

        $case->events()->create([
            'type' => 'legal',
            'description' => ucfirst($data['type']).' legal matter recorded'.($data['case_number'] ? ' ('.$data['case_number'].')' : '').'.',
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('legal_matter.created', $matter, ['case_id' => $case->id, 'type' => $matter->type]);

        return back()->with('status', 'Legal matter recorded.');
    }

    public function storeFieldVisit(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'agent_id' => ['nullable', 'uuid', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $visit = $case->fieldVisits()->create($data + ['client_id' => $case->client_id]);

        if ($visit->agent_id) {
            PortalNotification::send($visit->agent_id, 'field_visit', 'Field visit scheduled', 'Case '.$case->reference.' on '.$visit->scheduled_at->toDayDateTimeString(), ['visit_id' => $visit->id, 'case_id' => $case->id]);
        }

        $case->events()->create([
            'type' => 'field_visit',
            'description' => 'Field visit scheduled for '.$visit->scheduled_at->toDayDateTimeString().'.',
            'is_internal' => true,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('field_visit.created', $visit, ['case_id' => $case->id]);

        return back()->with('status', 'Field visit scheduled.');
    }

    public function storeAsset(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'valuation' => ['nullable', 'numeric', 'min:0'],
            'valuation_date' => ['nullable', 'date'],
            'custodian' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:held,released,auctioned'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset = $case->assets()->create($data + ['client_id' => $case->client_id]);

        $case->events()->create([
            'type' => 'asset',
            'description' => 'Asset recorded: '.$asset->type.' ('.$case->currency.' '.number_format((float) $asset->valuation, 2).').',
            'is_internal' => true,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('asset.created', $asset, ['case_id' => $case->id, 'type' => $asset->type]);

        return back()->with('status', 'Asset recorded.');
    }

    public function storeDocument(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv'],
            'category' => ['required', 'in:general,proof_of_debt,agreement,legal,payment_plan,correspondence'],
            'visibility' => ['required', 'in:internal,client'],
        ]);

        $file = $request->file('file');
        $path = $file->store('documents/'.$case->client_id, 'local');

        $document = Document::create([
            'client_id' => $case->client_id,
            'case_id' => $case->id,
            'uploaded_by' => $request->user()->id,
            'title' => $data['title'],
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'category' => $data['category'],
            'visibility' => $data['visibility'],
        ]);

        $case->events()->create([
            'type' => 'document',
            'description' => 'Document uploaded: '.$document->title,
            'is_internal' => $document->visibility === 'internal',
            'created_by' => $request->user()->id,
        ]);

        $audit->log('document.uploaded', $document, ['case_id' => $case->id, 'category' => $document->category, 'visibility' => $document->visibility]);

        return back()->with('status', 'Document uploaded.');
    }

    public function downloadDocument(Document $document)
    {
        abort_unless(Storage::disk('local')->exists($document->stored_path), 404);

        return Storage::disk('local')->download($document->stored_path, $document->original_filename);
    }

    public function deleteDocument(Request $request, Document $document, AuditLogger $audit)
    {
        Storage::disk('local')->delete($document->stored_path);
        $document->delete();
        $audit->log('document.deleted', $document, ['case_id' => $document->case_id]);

        return back()->with('status', 'Document deleted.');
    }

    public function updateCompliance(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'next_action_at' => ['nullable', 'date'],
            'consent_status' => ['nullable', 'in:granted,withdrawn,pending,not_required'],
            'lawful_basis' => ['nullable', 'in:contract,legitimate_interest,legal_obligation,consent'],
            'data_source' => ['nullable', 'string', 'max:255'],
            'retention_until' => ['nullable', 'date'],
        ]);

        $case->update($data);

        $case->events()->create([
            'type' => 'compliance_updated',
            'description' => 'Compliance and priority details updated.',
            'is_internal' => true,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('case.compliance_updated', $case, ['fields' => array_keys($data)]);

        return back()->with('status', 'Case compliance details updated.');
    }

    private function notifyClientUsers(DebtCase $case, string $type, string $title, string $body): void
    {
        User::query()
            ->where('client_id', $case->client_id)
            ->whereIn('role', ['client_owner', 'client_uploader'])
            ->get()
            ->each(fn (User $user) => PortalNotification::send($user, $type, $title, $body, ['case_id' => $case->id]));
    }
}
