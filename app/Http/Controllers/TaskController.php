<?php

namespace App\Http\Controllers;

use App\Models\PortalNotification;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $tasks = Task::query()
            ->with(['debtCase', 'assignee'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('assigned'), fn ($query) => $query->where('assigned_to', $request->string('assigned')))
            ->when($request->boolean('overdue'), fn ($query) => $query->whereIn('status', ['open', 'in_progress'])->where('due_at', '<', now()))
            ->orderByRaw("case when status = 'open' then 0 when status = 'in_progress' then 1 else 2 end")
            ->orderBy('due_at')
            ->paginate(20)
            ->withQueryString();

        return view('tasks.index', [
            'tasks' => $tasks,
            'staff' => $user->isFalcon() ? User::query()->whereIn('role', ['falcon_admin', 'falcon_staff'])->orderBy('name')->get() : collect(),
        ]);
    }

    public function update(Request $request, Task $task, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,done,cancelled'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'assigned_to' => ['nullable', 'uuid', 'exists:users,id'],
            'due_at' => ['nullable', 'date'],
        ]);

        $before = $task->only(['status', 'assigned_to']);

        $task->update([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'completed_at' => $data['status'] === 'done' ? ($task->completed_at ?? now()) : null,
        ]);

        if ($task->assigned_to && $task->assigned_to !== $before['assigned_to']) {
            PortalNotification::send($task->assigned_to, 'task', 'Task assigned: '.$task->title, null, ['task_id' => $task->id]);
        }

        $audit->log('task.updated', $task, ['before' => $before, 'after' => $task->only(['status', 'assigned_to'])]);

        return back()->with('status', 'Task updated.');
    }

    public function complete(Task $task, AuditLogger $audit)
    {
        $task->forceFill(['status' => 'done', 'completed_at' => now()])->save();
        $audit->log('task.completed', $task);

        return back()->with('status', 'Task completed.');
    }

    public function destroy(Task $task, AuditLogger $audit)
    {
        $audit->log('task.deleted', $task, ['title' => $task->title]);
        $task->delete();

        return back()->with('status', 'Task deleted.');
    }
}
