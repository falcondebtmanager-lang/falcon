@php($visibleDocuments = auth()->user()->isFalcon() ? $case->documents : $case->documents->where('visibility', 'client'))

<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Beneficiary &amp; case documents</h2>
            <p class="text-xs text-muted">IDs, selfies, payslips, proof of address, and supporting recovery files.</p>
        </div>
        <span class="text-xs text-muted">{{ $visibleDocuments->count() }} file(s)</span>
    </div>

    @include('partials.document-checklist', ['documents' => $visibleDocuments])

    @include('partials.document-list', [
        'documents' => $visibleDocuments,
        'emptyMessage' => 'No documents yet.',
    ])

    @can('upload')
        @include('partials.document-upload-form', ['case' => $case, 'formId' => 'case-doc-upload'])
    @endcan
</section>

@include('partials.document-viewer-modal', ['documents' => $visibleDocuments])
