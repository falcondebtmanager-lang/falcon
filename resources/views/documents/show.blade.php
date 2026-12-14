@extends('layouts.app')

@section('title', $document->title)

@section('content')
    @php($user = auth()->user())
    @php($backRoute = $case ? ($user->isFalcon() ? route('cases.show', $case) : route('beneficiaries.show', $case)) : route('dashboard'))

    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold tracking-tight">{{ $document->title }}</h1>
                <span class="badge {{ $document->categoryBadgeTone() }}">{{ $document->categoryLabel() }}</span>
                @if ($user->isFalcon())
                    <span class="badge {{ $document->visibility === 'client' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $document->visibility === 'client' ? 'Client visible' : 'Internal only' }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-muted">
                {{ $document->original_filename }} &middot; {{ $document->humanSize() }}
                @if ($case)
                    &middot; {{ $case->debtor_name }} ({{ $case->reference }})
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ $backRoute }}" class="btn-outline">&larr; Back</a>
            <a href="{{ route('documents.download', $document) }}" class="btn-gold">Download</a>
            @can('manage-documents')
                <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn-outline text-rose-700 hover:bg-rose-50">Delete</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-4">
        <div class="card overflow-hidden lg:col-span-3">
            @if ($document->isImage())
                <div class="flex min-h-[65vh] items-center justify-center bg-brand-900/95 p-4">
                    <img src="{{ route('documents.view', $document) }}"
                         alt="{{ $document->title }}"
                         class="max-h-[78vh] max-w-full rounded-sm shadow-lg">
                </div>
            @elseif ($document->isViewableInline())
                <iframe src="{{ route('documents.view', $document) }}"
                        title="{{ $document->title }}"
                        class="h-[78vh] w-full border-0 bg-white"></iframe>
            @else
                <div class="flex min-h-[50vh] flex-col items-center justify-center p-8 text-center">
                    <div class="mb-3 rounded-full bg-soft px-4 py-2 text-xs font-bold uppercase tracking-wide text-muted">
                        {{ strtoupper($document->extension() ?: 'FILE') }}
                    </div>
                    <p class="text-base font-semibold text-ink">{{ $document->original_filename }}</p>
                    <p class="mt-2 max-w-md text-sm text-muted">
                        This file format cannot be previewed directly inside the browser. Download the file to open it locally.
                    </p>
                    <a href="{{ route('documents.download', $document) }}" class="btn-gold mt-4">Download document</a>
                </div>
            @endif
        </div>

        <div class="space-y-4">
            <div class="card p-4 text-sm">
                <h2 class="mb-3 text-sm font-semibold text-slate-700">Document details</h2>
                <dl class="space-y-2.5">
                    <div>
                        <dt class="text-xs text-muted">Document type</dt>
                        <dd class="font-medium">{{ $document->categoryLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Original filename</dt>
                        <dd class="break-all font-mono text-xs">{{ $document->original_filename }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">File size</dt>
                        <dd>{{ $document->humanSize() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">MIME type</dt>
                        <dd class="font-mono text-xs">{{ $document->mime_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Uploaded by</dt>
                        <dd>{{ $document->uploader?->name ?? 'System' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Uploaded on</dt>
                        <dd>{{ $document->created_at?->toDayDateTimeString() }}</dd>
                    </div>
                    @if ($document->notes)
                        <div>
                            <dt class="text-xs text-muted">Notes</dt>
                            <dd class="whitespace-pre-line">{{ $document->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
@endsection
