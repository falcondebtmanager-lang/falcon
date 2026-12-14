@extends('layouts.app')

@section('title', 'Uploads')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ auth()->user()->isFalcon() ? route('cases.index') : route('beneficiaries.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">
                &larr; Back to {{ auth()->user()->isFalcon() ? 'cases' : 'beneficiaries' }}
            </a>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">Import history</h1>
            <p class="text-sm text-slate-500">CSV import batches and their status.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('batches.template') }}" class="btn-outline">Download CSV template</a>
            <a href="{{ route('batches.create') }}" class="rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">
                Upload file
            </a>
        </div>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="status" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        @if ($clients->isNotEmpty())
            <select name="client" class="rounded-sm border border-slate-300 px-3 py-2 text-sm">
                <option value="">All clients</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(request('client') === $client->id)>{{ $client->name }}</option>
                @endforeach
            </select>
        @endif
        <button class="rounded-sm border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">Filter</button>
    </form>

    <div class="overflow-hidden rounded-sm border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">File</th>
                    <th class="px-4 py-3">Client</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Rows</th>
                    <th class="px-4 py-3 text-right">Accepted</th>
                    <th class="px-4 py-3 text-right">Rejected</th>
                    <th class="px-4 py-3 text-right">Duplicates</th>
                    <th class="px-4 py-3">Uploaded</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($batches as $batch)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('batches.show', $batch) }}" class="font-medium text-brand-700 hover:text-brand-900">{{ $batch->original_filename }}</a>
                            <div class="text-xs text-slate-500">by {{ $batch->uploader?->name }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $batch->client?->name }}</td>
                        <td class="px-4 py-3">@include('partials.batch-status', ['status' => $batch->status])</td>
                        <td class="px-4 py-3 text-right">{{ number_format($batch->total_rows) }}</td>
                        <td class="px-4 py-3 text-right text-emerald-700">{{ number_format($batch->accepted_rows) }}</td>
                        <td class="px-4 py-3 text-right text-rose-700">{{ number_format($batch->rejected_rows) }}</td>
                        <td class="px-4 py-3 text-right text-amber-700">{{ number_format($batch->duplicate_rows) }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $batch->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No uploads yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $batches->links() }}</div>
@endsection
