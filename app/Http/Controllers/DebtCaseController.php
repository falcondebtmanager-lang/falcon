<?php

namespace App\Http\Controllers;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Enums\DocumentCategory;
use App\Enums\TrackingStatus;
use App\Models\Client;
use App\Models\CommunicationTemplate;
use App\Models\DebtCase;
use App\Models\SavedView;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DebtCaseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $cases = DebtCase::query()
            ->with(['client', 'assignee', 'tracker'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($query) => $query->where('reference', 'like', $term)->orWhere('debtor_name', 'like', $term));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('stage'), fn ($query) => $query->where('stage', $request->string('stage')))
            ->when($request->filled('tracking_status'), fn ($query) => $query->where('tracking_status', $request->string('tracking_status')))
            ->when($request->filled('assigned'), fn ($query) => $query->where('assigned_to', $request->string('assigned')))
            ->when($user->isFalcon() && $request->filled('client'), fn ($query) => $query->where('client_id', $request->string('client')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $trackingRaw = DebtCase::query()
            ->when($user->isFalcon() && $request->filled('client'), fn ($query) => $query->where('client_id', $request->string('client')))
            ->selectRaw('tracking_status, count(*) as total')
            ->groupBy('tracking_status')
            ->pluck('total', 'tracking_status');

        $trackingCounts = [
            'pending' => (int) ($trackingRaw[TrackingStatus::Pending->value] ?? 0),
            'in_progress' => (int) ($trackingRaw[TrackingStatus::InProgress->value] ?? 0),
            'found' => (int) ($trackingRaw[TrackingStatus::Found->value] ?? 0),
            'unreachable' => (int) ($trackingRaw[TrackingStatus::Unreachable->value] ?? 0),
        ];
        $trackingCounts['tracked'] = $trackingCounts['in_progress'] + $trackingCounts['found'] + $trackingCounts['unreachable'];
        $trackingCounts['total'] = $trackingCounts['pending'] + $trackingCounts['tracked'];

        return view('cases.index', [
            'cases' => $cases,
            'statuses' => CaseStatus::options(),
            'stages' => CaseStage::options(),
            'trackingStatuses' => TrackingStatus::options(),
            'trackingStatuses' => TrackingStatus::options(),
            'trackingCounts' => $trackingCounts,
            'clients' => $user->isFalcon() ? Client::query()->orderBy('name')->get() : collect(),
            'staff' => $user->isFalcon() ? User::query()->whereIn('role', ['falcon_admin', 'falcon_staff'])->orderBy('name')->get() : collect(),
            'savedViews' => SavedView::query()
                ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('is_shared', true))
                ->where('route', 'cases.index')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function show(Request $request, DebtCase $case, DocumentService $documents)
    {
        $user = $request->user();
        $case->load([
            'client', 'batch', 'assignee', 'tracker', 'beneficiaryCategory',
            'confirmedPayments.recorder',
            'paymentPlans.installments',
            'documents.uploader',
            'tasks.assignee',
        ]);

        if ($user->isFalcon()) {
            $case->load(['communications.user', 'legalMatters.assignee', 'fieldVisits.agent', 'assets']);
        }

        $events = $user->isFalcon()
            ? $case->events()->with('creator')->get()
            : $case->clientVisibleEvents()->with('creator')->get();

        return view('cases.show', [
            'case' => $case,
            'events' => $events,
            'statuses' => CaseStatus::options(),
            'stages' => CaseStage::options(),
            'trackingStatuses' => TrackingStatus::options(),
            'staff' => $user->isFalcon() ? User::query()->whereIn('role', ['falcon_admin', 'falcon_staff'])->orderBy('name')->get() : collect(),
            'templates' => CommunicationTemplate::query()
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('client_id')->orWhere('client_id', $case->client_id))
                ->orderBy('name')
                ->get(),
            'documentCategories' => DocumentCategory::grouped(),
            'checklistTypes' => DocumentCategory::checklistTypes(),
            'categoryMeta' => DocumentCategory::frontendMeta(),
            'maxUploadMb' => (int) ($documents->maxFileSizeKb() / 1024),
        ]);
    }

    public function update(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(CaseStatus::class)],
            'stage' => ['required', Rule::enum(CaseStage::class)],
            'assigned_to' => ['nullable', 'uuid', 'exists:users,id'],
        ]);

        $before = ['status' => $case->status->value, 'stage' => $case->stage->value, 'assigned_to' => $case->assigned_to];

        $case->update([
            'status' => $data['status'],
            'stage' => $data['stage'],
            'assigned_to' => $data['assigned_to'] ?? null,
        ]);

        $case->events()->create([
            'type' => 'status_changed',
            'description' => sprintf(
                'Status: %s to %s. Stage: %s to %s.',
                ucwords(str_replace('_', ' ', $before['status'])),
                CaseStatus::from($data['status'])->label(),
                ucfirst($before['stage']),
                CaseStage::from($data['stage'])->label(),
            ),
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('case.updated', $case, [
            'before' => $before,
            'after' => ['status' => $data['status'], 'stage' => $data['stage'], 'assigned_to' => $data['assigned_to'] ?? null],
        ]);

        return redirect()->route('cases.show', $case)->with('status', 'Case updated.');
    }

    public function updateTracking(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $data = $request->validate([
            'tracking_status' => ['required', Rule::enum(TrackingStatus::class)],
            'tracking_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $before = $case->tracking_status?->value ?? TrackingStatus::Pending->value;
        $newStatus = TrackingStatus::from($data['tracking_status']);

        $case->update([
            'tracking_status' => $newStatus->value,
            'tracking_notes' => $data['tracking_notes'] ?? null,
            'tracked_at' => now(),
            'tracked_by' => $request->user()->id,
        ]);

        $description = sprintf('Beneficiary tracking updated to %s.', $newStatus->label());
        if (! empty($data['tracking_notes'])) {
            $description .= ' '.$data['tracking_notes'];
        }

        $case->events()->create([
            'type' => 'tracking_updated',
            'description' => $description,
            'is_internal' => false,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('case.tracking_updated', $case, [
            'before' => $before,
            'after' => $newStatus->value,
        ]);

        return redirect()->route('cases.show', $case)->with('status', 'Beneficiary tracking updated.');
    }

    public function storeEvent(Request $request, DebtCase $case, AuditLogger $audit)
    {
        $user = $request->user();

        $data = $request->validate([
            'description' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        $isInternal = $user->isFalcon() && $request->boolean('is_internal');

        $event = $case->events()->create([
            'type' => $isInternal ? 'internal_note' : 'note',
            'description' => $data['description'],
            'is_internal' => $isInternal,
            'created_by' => $user->id,
        ]);

        $audit->log('case.event_created', $case, ['event_id' => $event->id, 'internal' => $isInternal]);

        return redirect()->route('cases.show', $case)->with('status', 'Timeline updated.');
    }
}
