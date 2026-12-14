@extends('layouts.app')

@section('title', 'Map columns')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="mb-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <a href="{{ auth()->user()->isFalcon() ? route('cases.index') : route('beneficiaries.index') }}" class="font-medium text-brand-600 hover:text-brand-800">
                    &larr; Back to {{ auth()->user()->isFalcon() ? 'cases' : 'beneficiaries' }}
                </a>
                <span>&middot;</span>
                <a href="{{ route('batches.show', $batch) }}" class="font-medium text-slate-600 hover:text-slate-900">Batch</a>
            </div>
            <h1 class="text-2xl font-bold tracking-tight">Map columns</h1>
            <p class="text-sm text-slate-500">{{ $batch->original_filename }} &middot; {{ $batch->client?->name }}</p>
        </div>
        <a href="{{ route('batches.show', $batch) }}" class="text-sm text-slate-500 hover:text-slate-700">Back to batch</a>
    </div>

    @if ($savedMappings->isNotEmpty())
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-sm border border-slate-200 bg-white px-4 py-3 text-sm">
            <span class="text-slate-600">Load saved mapping:</span>
            @foreach ($savedMappings as $saved)
                <a href="{{ route('batches.mapping', ['batch' => $batch, 'mapping' => $saved->id]) }}"
                   class="rounded-full border px-3 py-1 text-xs font-medium {{ $selectedMapping === $saved->id ? 'border-brand-300 bg-brand-50 text-brand-700' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    {{ $saved->name }}
                </a>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('batches.mapping.apply', $batch) }}" class="rounded-sm border border-slate-200 bg-white p-5">
        @csrf

        <div class="overflow-hidden rounded-sm border border-slate-100">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Standard field</th>
                        <th class="px-4 py-3">CSV column</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($fields as $field => $config)
                        @php($required = in_array($field, ['reference', 'debtor_name', 'amount_owed'], true))
                        <tr>
                            <td class="px-4 py-2.5">
                                <span class="font-medium text-slate-700">{{ $config['label'] }}</span>
                                @if ($required)
                                    <span class="text-rose-500">*</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5">
                                <select name="mapping[{{ $field }}]"
                                        class="w-full max-w-sm rounded-sm border border-slate-300 px-3 py-1.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                                    <option value="">— Not imported —</option>
                                    @foreach ($headers as $header)
                                        <option value="{{ $header }}" @selected(($mapping[$field] ?? null) === $header)>{{ $header }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 max-w-sm">
            <label for="save_name" class="mb-1 block text-sm font-medium">Save this mapping as (optional)</label>
            <input id="save_name" name="save_name" type="text" placeholder="e.g. Standard loan export"
                   class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        </div>

        <div class="mt-5 flex items-center gap-3">
            <button type="submit" class="rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">
                Apply mapping
            </button>
            <a href="{{ route('batches.show', $batch) }}" class="text-sm text-slate-500 hover:text-slate-700">Cancel</a>
        </div>
    </form>
@endsection
