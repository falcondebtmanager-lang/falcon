@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Tasks</h1>
            <p class="text-sm text-muted">Assignments, reminders and follow-ups across cases.</p>
        </div>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="status" class="input w-auto">
            <option value="">All statuses</option>
            @foreach (['open' => 'Open', 'in_progress' => 'In progress', 'done' => 'Done', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="assigned" class="input w-auto">
            <option value="">Anyone</option>
            @foreach ($staff as $member)
                <option value="{{ $member->id }}" @selected(request('assigned') === $member->id)>{{ $member->name }}</option>
            @endforeach
        </select>
        <label class="flex items-center gap-2 rounded-sm border border-line bg-white px-3 py-2 text-sm">
            <input type="checkbox" name="overdue" value="1" @checked(request('overdue')) class="rounded border-line"> Overdue only
        </label>
        <button class="btn-outline">Filter</button>
        <a href="{{ route('tasks.index') }}" class="px-3 py-2 text-sm text-muted hover:text-ink">Reset</a>
    </form>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead class="bg-soft"><tr><th class="th">Task</th><th class="th">Case</th><th class="th">Assignee</th><th class="th">Due</th><th class="th">Priority</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($tasks as $task)
                    <tr>
                        <td class="td">
                            <p class="font-semibold {{ $task->status === 'done' ? 'line-through text-muted' : '' }}">{{ $task->title }}</p>
                            @if ($task->description)<p class="text-xs text-muted">{{ $task->description }}</p>@endif
                        </td>
                        <td class="td">
                            @if ($task->debtCase)
                                <a href="{{ route('cases.show', $task->debtCase) }}" class="text-brand-700 hover:text-brand-900">{{ $task->debtCase->reference }}</a>
                            @else
                                <span class="text-muted">General</span>
                            @endif
                        </td>
                        <td class="td">{{ $task->assignee?->name ?? 'Unassigned' }}</td>
                        <td class="td">
                            @if ($task->due_at)
                                <span class="{{ $task->isOverdue() ? 'font-semibold text-rose-700' : '' }}">{{ $task->due_at->toFormattedDateString() }}</span>
                            @else
                                <span class="text-muted">No due date</span>
                            @endif
                        </td>
                        <td class="td"><span class="badge bg-soft text-ink">{{ ucfirst($task->priority) }}</span></td>
                        <td class="td">
                            <form method="POST" action="{{ route('tasks.update', $task) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="priority" value="{{ $task->priority }}">
                                <input type="hidden" name="assigned_to" value="{{ $task->assigned_to }}">
                                <input type="hidden" name="due_at" value="{{ $task->due_at?->format('Y-m-d\TH:i') }}">
                                <select name="status" class="input w-auto py-1 text-xs" onchange="this.form.submit()">
                                    @foreach (['open' => 'Open', 'in_progress' => 'In progress', 'done' => 'Done', 'cancelled' => 'Cancelled'] as $value => $label)
                                        <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="td text-right">
                            @if ($task->status !== 'done')
                                <form method="POST" action="{{ route('tasks.complete', $task) }}">@csrf<button class="btn-outline btn-sm">Done</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="td text-center text-muted">No tasks found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $tasks->links() }}</div>
@endsection
