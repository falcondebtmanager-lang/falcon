@php
    $user = auth()->user();
    $emptyMessage = $emptyMessage ?? 'No documents collected yet.';
@endphp

<div class="divide-y divide-line">
    @forelse ($documents as $document)
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                @if ($document->isImage())
                    <button type="button"
                            data-doc-view-trigger
                            data-doc-id="{{ $document->id }}"
                            class="h-11 w-11 flex-none overflow-hidden rounded-sm border border-line bg-soft transition hover:opacity-85"
                            title="View {{ $document->title }}">
                        <img src="{{ route('documents.view', $document) }}"
                             alt="{{ $document->title }}"
                             loading="lazy"
                             class="h-full w-full object-cover">
                    </button>
                @else
                    <button type="button"
                            data-doc-view-trigger
                            data-doc-id="{{ $document->id }}"
                            class="flex h-11 w-11 flex-none items-center justify-center rounded-sm border border-line bg-soft text-[11px] font-bold uppercase text-brand-700 transition hover:bg-brand-50"
                            title="Open {{ $document->title }}">
                        {{ strtoupper($document->extension() ?: 'DOC') }}
                    </button>
                @endif

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                data-doc-view-trigger
                                data-doc-id="{{ $document->id }}"
                                class="truncate text-left text-sm font-semibold text-ink hover:text-brand-600 hover:underline">
                            {{ $document->title }}
                        </button>
                        <span class="badge {{ $document->categoryBadgeTone() }}">{{ $document->categoryShortLabel() }}</span>
                        @if ($user->isFalcon())
                            <span class="badge {{ $document->visibility === 'client' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $document->visibility === 'client' ? 'Client visible' : 'Internal' }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-0.5 truncate text-xs text-muted">
                        {{ $document->original_filename }}
                        &middot; {{ $document->humanSize() }}
                        &middot; {{ $document->uploader?->name ?? 'System' }}
                        &middot; {{ $document->created_at?->diffForHumans() }}
                    </p>
                    @if ($document->notes)
                        <p class="mt-0.5 truncate text-xs text-slate-600">{{ $document->notes }}</p>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        data-doc-view-trigger
                        data-doc-id="{{ $document->id }}"
                        class="btn-gold btn-sm">
                    View
                </button>
                <a href="{{ route('documents.open', $document) }}" class="btn-outline btn-sm">Open</a>
                <a href="{{ route('documents.download', $document) }}" class="btn-outline btn-sm">Download</a>
                @can('manage-documents')
                    <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-outline btn-sm text-rose-700 hover:bg-rose-50">Delete</button>
                    </form>
                @endcan
            </div>
        </div>
    @empty
        <p class="p-4 text-sm text-muted">{{ $emptyMessage }}</p>
    @endforelse
</div>
