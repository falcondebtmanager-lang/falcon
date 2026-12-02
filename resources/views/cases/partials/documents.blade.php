@php($visibleDocuments = auth()->user()->isFalcon() ? $case->documents : $case->documents->where('visibility', 'client'))

<section class="card">
    <div class="card-header">
        <h2 class="card-title">Documents</h2>
        <span class="text-xs text-muted">{{ $visibleDocuments->count() }} file(s)</span>
    </div>

    <div class="divide-y divide-line">
        @forelse ($visibleDocuments as $document)
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ $document->title }}</p>
                    <p class="text-xs text-muted">{{ $document->original_filename }} &middot; {{ number_format($document->size_bytes / 1024, 0) }} KB &middot; {{ ucwords(str_replace('_', ' ', $document->category)) }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('documents.download', $document) }}" class="btn-outline btn-sm">Download</a>
                    @can('manage-documents')
                        <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Delete this document?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-outline btn-sm text-rose-700">Delete</button>
                        </form>
                    @endcan
                </div>
            </div>
        @empty
            <p class="p-4 text-sm text-muted">No documents yet.</p>
        @endforelse
    </div>

    @can('upload')
        <form method="POST" action="{{ route('cases.documents.store', $case) }}" enctype="multipart/form-data" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2">
            @csrf
            <div><label class="label" for="document_title">Title</label><input class="input" id="document_title" name="title" required maxlength="255"></div>
            <div><label class="label" for="document_file">File</label><input class="input" id="document_file" name="file" type="file" required></div>
            <div><label class="label" for="document_category">Category</label><select class="input" id="document_category" name="category"><option value="general">General</option><option value="proof_of_debt">Proof of debt</option><option value="agreement">Agreement</option><option value="legal">Legal</option><option value="payment_plan">Payment plan</option><option value="correspondence">Correspondence</option></select></div>
            <div><label class="label" for="document_visibility">Visibility</label><select class="input" id="document_visibility" name="visibility"><option value="internal">Internal only</option><option value="client">Visible to client</option></select></div>
            <div class="sm:col-span-2"><button class="btn-gold">Upload document</button></div>
        </form>
    @endcan
</section>
