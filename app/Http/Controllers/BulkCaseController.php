<?php

namespace App\Http\Controllers;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Models\DebtCase;
use App\Services\AuditLogger;
use App\Services\WebhookDispatcher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BulkCaseController extends Controller
{
    public function update(Request $request, AuditLogger $audit, WebhookDispatcher $webhooks)
    {
        $data = $request->validate([
            'case_ids' => ['required', 'array', 'min:1'],
            'case_ids.*' => ['uuid', 'exists:debt_cases,id'],
            'status' => ['required', Rule::enum(CaseStatus::class)],
            'stage' => ['required', Rule::enum(CaseStage::class)],
            'assigned_to' => ['nullable', 'uuid', 'exists:users,id'],
        ]);

        $cases = DebtCase::query()->whereIn('id', $data['case_ids'])->get();

        foreach ($cases as $case) {
            $before = ['status' => $case->status->value, 'stage' => $case->stage->value, 'assigned_to' => $case->assigned_to];

            $case->update([
                'status' => $data['status'],
                'stage' => $data['stage'],
                'assigned_to' => $data['assigned_to'] ?? null,
                'closed_at' => in_array($data['status'], ['paid', 'closed_unrecoverable', 'closed_withdrawn'], true) ? ($case->closed_at ?? now()) : null,
            ]);

            $case->events()->create([
                'type' => 'status_changed',
                'description' => 'Bulk update by '.$request->user()->name.'.',
                'is_internal' => true,
                'created_by' => $request->user()->id,
            ]);

            $audit->log('case.bulk_updated', $case, ['before' => $before, 'status' => $data['status'], 'stage' => $data['stage']]);
            $webhooks->dispatch('case.updated', ['case_id' => $case->id, 'status' => $data['status'], 'stage' => $data['stage']], $case->client_id);
        }

        return back()->with('status', $cases->count().' case(s) updated.');
    }
}
