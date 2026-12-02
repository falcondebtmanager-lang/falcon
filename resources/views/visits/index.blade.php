@extends('layouts.app')

@section('title', 'Field visits')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Field visits</h1>
        <p class="text-sm text-muted">Scheduling, GPS check-in and visit outcomes.</p>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="status" class="input w-auto">
            <option value="">All statuses</option>
            @foreach (['scheduled' => 'Scheduled', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="agent" class="input w-auto">
            <option value="">Any agent</option>
            @foreach ($staff as $member)
                <option value="{{ $member->id }}" @selected(request('agent') === $member->id)>{{ $member->name }}</option>
            @endforeach
        </select>
        <input type="date" name="date" value="{{ request('date') }}" class="input w-auto">
        <button class="btn-outline">Filter</button>
        <a href="{{ route('visits.index') }}" class="px-3 py-2 text-sm text-muted hover:text-ink">Reset</a>
    </form>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead class="bg-soft"><tr><th class="th">Scheduled</th><th class="th">Case</th><th class="th">Agent</th><th class="th">Status</th><th class="th">Outcome</th><th class="th">Actions</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($visits as $visit)
                    <tr>
                        <td class="td">
                            <p class="font-semibold">{{ $visit->scheduled_at->toDayDateTimeString() }}</p>
                            @if ($visit->checked_in_at)<p class="text-xs text-muted">In {{ $visit->checked_in_at->format('H:i') }}@if ($visit->checked_out_at) &middot; Out {{ $visit->checked_out_at->format('H:i') }}@endif</p>@endif
                        </td>
                        <td class="td">
                            <a href="{{ route('cases.show', $visit->debtCase) }}" class="text-brand-700 hover:text-brand-900">{{ $visit->debtCase?->reference }}</a>
                            <p class="text-xs text-muted">{{ $visit->debtCase?->client?->name }}</p>
                        </td>
                        <td class="td">{{ $visit->agent?->name ?? 'Unassigned' }}</td>
                        <td class="td"><span class="badge {{ $visit->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($visit->status === 'in_progress' ? 'bg-brand-100 text-brand-800' : 'bg-amber-100 text-amber-800') }}">{{ ucwords(str_replace('_', ' ', $visit->status)) }}</span></td>
                        <td class="td text-sm">{{ $visit->outcome ?: '—' }}</td>
                        <td class="td">
                            @if ($visit->status === 'scheduled')
                                <form method="POST" action="{{ route('visits.check-in', $visit) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input name="latitude" placeholder="Lat" class="input w-20 py-1 text-xs">
                                    <input name="longitude" placeholder="Lng" class="input w-20 py-1 text-xs">
                                    <button class="btn-gold btn-sm">Check in</button>
                                </form>
                            @elseif ($visit->status === 'in_progress')
                                <form method="POST" action="{{ route('visits.check-out', $visit) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input name="outcome" placeholder="Outcome" required class="input w-32 py-1 text-xs">
                                    <button class="btn-gold btn-sm">Check out</button>
                                </form>
                            @else
                                <span class="text-xs text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td text-center text-muted">No field visits found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $visits->links() }}</div>
@endsection
