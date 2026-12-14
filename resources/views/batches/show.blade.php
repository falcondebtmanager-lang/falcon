@extends('layouts.app')

@section('title', $batch->original_filename)

@section('content')
    @php
        $canReview = $batch->status === \App\Enums\BatchStatus::AwaitingConfirmation;
        $needsMapping = $batch->status === \App\Enums\BatchStatus::AwaitingMapping;
    @endphp

    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="mb-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <a href="{{ auth()->user()->isFalcon() ? route('cases.index') : route('beneficiaries.index') }}" class="font-medium text-brand-600 hover:text-brand-800">
                    &larr; Back to {{ auth()->user()->isFalcon() ? 'cases' : 'beneficiaries' }}
                </a>
                <span>&middot;</span>
                <a href="{{ route('batches.index') }}" class="font-medium text-slate-600 hover:text-slate-900">Import history</a>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight">{{ $batch->original_filename }}</h1>
                @include('partials.batch-status', ['status' => $batch->status])
            </div>
            <p class="text-sm text-slate-500">
                {{ $batch->client?->name }} &middot; uploaded by {{ $batch->uploader?->name }} &middot; {{ $batch->created_at->toDayDateTimeString() }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($batch->rejected_rows > 0)
                <a href="{{ route('batches.rejected', $batch) }}" class="rounded-sm border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                    Export rejected rows
                </a>
            @endif
            @if ($needsMapping || $canReview)
                <a href="{{ route('batches.mapping', $batch) }}" class="rounded-sm border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    {{ $needsMapping ? 'Map columns' : 'Re-map columns' }}
                </a>
            @endif
            @if ($batch->status !== \App\Enums\BatchStatus::Importing)
                <form method="POST" action="{{ route('batches.destroy', $batch) }}" onsubmit="return confirm('Delete this batch? Imported cases are kept.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-sm border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-sm border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-500">Total rows</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($batch->total_rows) }}</p>
        </div>
        <div class="rounded-sm border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-500">Ready to import</p>
            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ number_format($batch->accepted_rows) }}</p>
        </div>
        <div class="rounded-sm border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-500">Rejected</p>
            <p class="mt-1 text-2xl font-bold text-rose-600">{{ number_format($batch->rejected_rows) }}</p>
        </div>
        <div class="rounded-sm border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-500">Duplicates</p>
            <p class="mt-1 text-2xl font-bold text-amber-600">{{ number_format($batch->duplicate_rows) }}</p>
        </div>
    </div>

    @if ($batch->error_summary)
        <div class="mb-4 rounded-sm border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $batch->error_summary }}</div>
    @endif

    @if ($needsMapping)
        <div class="mb-4 rounded-sm border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Map your CSV columns to the standard fields, then review the rows.
        </div>
    @endif

    @if ($batch->status === \App\Enums\BatchStatus::Completed)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-sm border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <span>
                Import completed {{ $batch->confirmed_at?->diffForHumans() }}.
                Cases created or updated: {{ number_format($batch->accepted_rows) }}.
            </span>
            <a href="{{ auth()->user()->isFalcon() ? route('cases.index') : route('beneficiaries.index') }}" class="font-semibold text-emerald-900 underline hover:no-underline">
                Back to {{ auth()->user()->isFalcon() ? 'cases' : 'beneficiaries' }} &rarr;
            </a>
        </div>
    @endif

    @if ($canReview)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-sm border border-slate-200 bg-white px-4 py-3">
            <p class="text-sm text-slate-600">Uncheck rows you do not want to import, then confirm.</p>
            <form method="POST" action="{{ route('batches.confirm', $batch) }}">
                @csrf
                <button type="submit" class="rounded-sm bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    Confirm import
                </button>
            </form>
        </div>
    @endif

    @if ($canReview)
        <form method="POST" action="{{ route('batches.review', $batch) }}">
            @csrf
    @endif

    <div class="overflow-hidden rounded-sm border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Row</th>
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Debtor</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Result</th>
                    @if ($canReview)
                        <th class="px-4 py-3 text-center">Import</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    @php
                        $mapped = $row->mapped_data ?? [];
                        $raw = $row->raw_data ?? [];
                        $rowErrors = collect($row->validation_errors ?? [])->flatten();
                        $reference = $mapped['reference'] ?? ($mapped ? '—' : collect($raw)->take(1)->first());
                        $debtor = $mapped['debtor_name'] ?? '—';
                        $amount = $mapped['amount_owed'] ?? null;
                    @endphp
                    <tr class="{{ $row->is_excluded ? 'bg-slate-50 text-slate-400' : '' }}">
                        <td class="px-4 py-3 text-slate-500">{{ $row->row_number }}</td>
                        <td class="px-4 py-3 font-medium">{{ $reference ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $debtor }}</td>
                        <td class="px-4 py-3 text-right">{{ $amount !== null ? number_format((float) $amount, 2) : '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($rowErrors->isNotEmpty())
                                <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-800">Invalid</span>
                                <ul class="mt-1 list-inside list-disc text-xs text-rose-600">
                                    @foreach ($rowErrors as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @elseif ($row->is_duplicate)
                                <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Duplicate</span>
                            @elseif ($row->is_excluded)
                                <span class="inline-flex rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Excluded</span>
                            @elseif (! empty($mapped))
                                <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Ready</span>
                            @else
                                <span class="text-xs text-slate-500">Not mapped</span>
                            @endif
                        </td>
                        @if ($canReview)
                            <td class="px-4 py-3 text-center">
                                <input type="hidden" name="visible[]" value="{{ $row->id }}">
                                <input type="checkbox" name="excluded[]" value="{{ $row->id }}" @checked($row->is_excluded)
                                       class="rounded border-slate-300">
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canReview ? 6 : 5 }}" class="px-4 py-8 text-center text-slate-500">No rows parsed.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($canReview)
            <div class="mt-3">
                <button type="submit" class="rounded-sm border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    Save exclusions
                </button>
            </div>
        </form>
    @endif

    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
