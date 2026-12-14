@extends('layouts.app')

@section('title', 'Bulk upload beneficiaries')

@section('content')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ auth()->user()->isFalcon() ? route('cases.index') : route('beneficiaries.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-800">
                &larr; Back to {{ auth()->user()->isFalcon() ? 'cases' : 'beneficiaries' }}
            </a>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">Bulk upload beneficiaries</h1>
            <p class="text-sm text-slate-500">Upload a CSV of beneficiaries. You will map columns before importing.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('batches.template') }}" class="btn-outline">Download CSV template</a>
            <a href="{{ route('batches.index') }}" class="btn-outline">Import history</a>
        </div>
    </div>

    <form method="POST" action="{{ route('batches.store') }}" enctype="multipart/form-data" class="max-w-2xl rounded-sm border border-slate-200 bg-white p-5">
        @csrf

        <div class="space-y-4">
            @if ($clients->isNotEmpty())
                <div>
                    <label for="client_id" class="mb-1 block text-sm font-medium">Client</label>
                    <select id="client_id" name="client_id" required
                            class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
                        <option value="">Select a client</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected(old('client_id') === $client->id)>{{ $client->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <p class="rounded-sm bg-slate-50 px-3 py-2 text-sm text-slate-600">
                    Uploading for <span class="font-medium">{{ auth()->user()->client?->name }}</span>.
                </p>
            @endif

            <div>
                <label for="file" class="mb-1 block text-sm font-medium">CSV file</label>
                <input id="file" name="file" type="file" accept=".csv,.txt,text/csv" required
                       class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm">
                <p class="mt-1 text-xs text-slate-500">Maximum {{ $maxMb }} MB. First row should contain column headers.</p>
            </div>

            <div>
                <label for="header_row" class="mb-1 block text-sm font-medium">Header row</label>
                <input id="header_row" name="header_row" type="number" min="1" value="{{ old('header_row', 1) }}"
                       class="w-32 rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
            </div>
        </div>

        <div class="mt-5 flex items-center gap-3">
            <button type="submit" class="rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">Upload</button>
            <a href="{{ auth()->user()->isFalcon() ? route('cases.index') : route('beneficiaries.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Cancel</a>
        </div>
    </form>
@endsection
