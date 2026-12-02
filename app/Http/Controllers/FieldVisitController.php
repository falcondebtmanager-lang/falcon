<?php

namespace App\Http\Controllers;

use App\Models\FieldVisit;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class FieldVisitController extends Controller
{
    public function index(Request $request)
    {
        $visits = FieldVisit::query()
            ->with(['debtCase.client', 'agent'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('agent'), fn ($query) => $query->where('agent_id', $request->string('agent')))
            ->when($request->filled('date'), fn ($query) => $query->whereDate('scheduled_at', $request->date('date')))
            ->orderBy('scheduled_at')
            ->paginate(20)
            ->withQueryString();

        return view('visits.index', [
            'visits' => $visits,
            'staff' => User::query()->whereIn('role', ['falcon_admin', 'falcon_staff'])->orderBy('name')->get(),
        ]);
    }

    public function checkIn(Request $request, FieldVisit $visit, AuditLogger $audit)
    {
        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $visit->forceFill([
            'checked_in_at' => now(),
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'status' => 'in_progress',
        ])->save();

        $audit->log('field_visit.checked_in', $visit, ['case_id' => $visit->case_id]);

        return back()->with('status', 'Checked in.');
    }

    public function checkOut(Request $request, FieldVisit $visit, AuditLogger $audit)
    {
        $data = $request->validate([
            'outcome' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $visit->forceFill([
            'checked_out_at' => now(),
            'outcome' => $data['outcome'],
            'notes' => $data['notes'] ?? $visit->notes,
            'status' => 'completed',
        ])->save();

        $visit->debtCase?->events()->create([
            'type' => 'field_visit',
            'description' => 'Field visit completed: '.$data['outcome'],
            'is_internal' => true,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('field_visit.checked_out', $visit, ['case_id' => $visit->case_id, 'outcome' => $data['outcome']]);

        return back()->with('status', 'Visit completed.');
    }

    public function update(Request $request, FieldVisit $visit, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', 'in:scheduled,in_progress,completed,cancelled'],
            'scheduled_at' => ['required', 'date'],
            'agent_id' => ['nullable', 'uuid', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $visit->update($data);
        $audit->log('field_visit.updated', $visit, ['fields' => array_keys($data)]);

        return back()->with('status', 'Visit updated.');
    }
}
