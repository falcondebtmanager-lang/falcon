@can('manage-tasks')
<section class="card">
    <div class="card-header">
        <h2 class="card-title">Tasks</h2>
        <a href="{{ route('tasks.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-800">All tasks</a>
    </div>

    <div class="divide-y divide-line">
        @forelse ($case->tasks as $task)
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold {{ $task->status === 'done' ? 'line-through text-muted' : '' }}">{{ $task->title }}</p>
                    <p class="text-xs text-muted">
                        {{ $task->assignee?->name ?? 'Unassigned' }}
                        @if ($task->due_at) &middot; due {{ $task->due_at->toFormattedDateString() }} @endif
                        &middot; {{ ucfirst($task->priority) }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="badge {{ $task->status === 'done' ? 'bg-emerald-100 text-emerald-800' : ($task->isOverdue() ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">{{ $task->isOverdue() ? 'Overdue' : ucwords(str_replace('_', ' ', $task->status)) }}</span>
                    @if ($task->status !== 'done')
                        <form method="POST" action="{{ route('tasks.complete', $task) }}">@csrf<button class="btn-outline btn-sm">Done</button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="p-4 text-sm text-muted">No tasks for this case.</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('cases.tasks.store', $case) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2"><label class="label" for="task_title">Task</label><input class="input" id="task_title" name="title" required maxlength="255"></div>
        <div><label class="label" for="task_assignee">Assign to</label><select class="input" id="task_assignee" name="assigned_to"><option value="">Unassigned</option>@foreach ($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select></div>
        <div><label class="label" for="task_due">Due</label><input class="input" id="task_due" name="due_at" type="date"></div>
        <div><label class="label" for="task_priority">Priority</label><select class="input" id="task_priority" name="priority"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
        <div><label class="label" for="task_description">Description</label><input class="input" id="task_description" name="description" maxlength="2000"></div>
        <div class="sm:col-span-2"><button class="btn-gold">Create task</button></div>
    </form>
</section>
@endcan
