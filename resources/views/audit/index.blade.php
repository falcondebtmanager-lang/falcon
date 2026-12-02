@extends('layouts.app')

@section('title', 'Audit log')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Audit log</h1>
        <p class="text-sm text-slate-500">Append-only record of actions across the portal.</p>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Action</label>
            <input type="text" name="action" value="{{ request('action') }}" placeholder="e.g. case.updated"
                   class="w-48 rounded-sm border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">User</label>
            <select name="user" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                <option value="">Anyone</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected(request('user') === $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">From</label>
            <input type="date" name="from" value="{{ request('from') }}" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">To</label>
            <input type="date" name="to" value="{{ request('to') }}" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button class="rounded-sm border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">Filter</button>
        @if (request()->hasAny(['action', 'user', 'from', 'to']))
            <a href="{{ route('audit.index') }}" class="px-2 py-2 text-sm text-slate-500 hover:text-slate-700">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-sm border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">When</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Subject</th>
                    <th class="px-4 py-3">IP</th>
                    <th class="px-4 py-3">Metadata</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3 text-slate-500">
                            <div>{{ $log->created_at?->toDayDateTimeString() }}</div>
                            <div class="text-xs text-slate-400">{{ $log->created_at?->diffForHumans() }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $log->action }}</td>
                        <td class="px-4 py-3">
                            <div class="text-slate-800">{{ $log->user?->name ?? 'System' }}</div>
                            <div class="text-xs text-slate-500">{{ $log->user?->email }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            @if ($log->auditable_type)
                                <div class="text-xs">{{ class_basename($log->auditable_type) }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ \Illuminate\Support\Str::limit($log->auditable_id, 8) }}</div>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $log->ip_address }}</td>
                        <td class="px-4 py-3">
                            @if ($log->metadata)
                                <code class="block max-w-xs truncate text-[11px] text-slate-500" title="{{ json_encode($log->metadata) }}">{{ json_encode($log->metadata) }}</code>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No audit entries found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
