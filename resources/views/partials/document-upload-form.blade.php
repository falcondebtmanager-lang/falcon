@php
    $documentCategories = $documentCategories ?? \App\Enums\DocumentCategory::grouped();
    $categoryMeta = $categoryMeta ?? \App\Enums\DocumentCategory::frontendMeta();
    $maxUploadMb = $maxUploadMb ?? 20;
    $showVisibility = $showVisibility ?? auth()->user()->isFalcon();
    $formId = $formId ?? 'doc-upload-form';
@endphp

<form id="{{ $formId }}"
      method="POST"
      action="{{ route('cases.documents.store', $case) }}"
      enctype="multipart/form-data"
      class="grid gap-3 border-t border-line bg-soft/30 p-4 sm:grid-cols-2"
      data-doc-upload-form
      data-category-meta='@json($categoryMeta)'>
    @csrf
    <div>
        <label class="label" for="{{ $formId }}_category">Document type</label>
        <select class="input" id="{{ $formId }}_category" name="category" required data-doc-category-select>
            @foreach ($documentCategories as $group => $items)
                <optgroup label="{{ $group }}">
                    @foreach ($items as $item)
                        <option value="{{ $item->value }}" @selected(old('category', 'national_id') === $item->value)>
                            {{ $item->label() }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>

    <div>
        <label class="label" for="{{ $formId }}_file">File</label>
        <input class="input"
               id="{{ $formId }}_file"
               name="file"
               type="file"
               accept="{{ \App\Enums\DocumentCategory::NationalId->acceptAttribute() }}"
               required
               data-doc-file-input>
        <p class="mt-1 text-xs text-muted" data-doc-format-hint>
            Accepted: {{ \App\Enums\DocumentCategory::NationalId->formatHint() }} &middot; Max {{ $maxUploadMb }} MB
        </p>
    </div>

    <div>
        <label class="label" for="{{ $formId }}_title">Title <span class="font-normal lowercase text-muted">(optional)</span></label>
        <input class="input" id="{{ $formId }}_title" name="title" maxlength="255" value="{{ old('title') }}" placeholder="Defaults to document type">
    </div>

    @if ($showVisibility)
        <div>
            <label class="label" for="{{ $formId }}_visibility">Visibility</label>
            <select class="input" id="{{ $formId }}_visibility" name="visibility">
                <option value="client">Visible to client</option>
                <option value="internal">Internal only</option>
            </select>
        </div>
    @endif

    <div class="{{ $showVisibility ? 'sm:col-span-2' : '' }}">
        <label class="label" for="{{ $formId }}_notes">Notes <span class="font-normal lowercase text-muted">(optional)</span></label>
        <input class="input" id="{{ $formId }}_notes" name="notes" maxlength="1000" value="{{ old('notes') }}" placeholder="e.g. Front &amp; back scan, March payslip">
    </div>

    <div class="hidden sm:col-span-2" data-doc-preview-wrap>
        <div class="flex items-center gap-3 rounded-sm border border-line bg-white p-2.5">
            <img src="" alt="Selected preview" class="h-14 w-14 rounded-sm border border-line object-cover" data-doc-preview-img>
            <div class="min-w-0 text-xs">
                <p class="truncate font-semibold text-ink" data-doc-preview-name></p>
                <p class="text-muted">Ready to upload</p>
            </div>
        </div>
    </div>

    <div class="sm:col-span-2 flex items-center justify-between gap-3">
        <span class="text-xs text-muted">Stored securely in encrypted object storage.</span>
        <button type="submit" class="btn-gold">Upload document</button>
    </div>
</form>

@once
    @push('scripts')
        <script>
            (function () {
                document.querySelectorAll('[data-doc-upload-form]').forEach((form) => {
                    const meta = JSON.parse(form.dataset.categoryMeta || '{}');
                    const select = form.querySelector('[data-doc-category-select]');
                    const fileInput = form.querySelector('[data-doc-file-input]');
                    const hint = form.querySelector('[data-doc-format-hint]');
                    const previewWrap = form.querySelector('[data-doc-preview-wrap]');
                    const previewImg = form.querySelector('[data-doc-preview-img]');
                    const previewName = form.querySelector('[data-doc-preview-name]');

                    const syncCategory = () => {
                        const info = meta[select.value];
                        if (!info) return;
                        if (fileInput) fileInput.setAttribute('accept', info.accept);
                        if (hint) {
                            const maxText = hint.textContent.split('·').pop()?.trim() || '';
                            hint.textContent = `Accepted: ${info.hint}${maxText ? ' · ' + maxText : ''}`;
                        }
                    };

                    select?.addEventListener('change', syncCategory);
                    syncCategory();

                    fileInput?.addEventListener('change', () => {
                        const file = fileInput.files?.[0];
                        if (!previewWrap || !previewImg || !previewName) return;

                        if (file && file.type.startsWith('image/')) {
                            previewImg.src = URL.createObjectURL(file);
                            previewName.textContent = `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
                            previewWrap.classList.remove('hidden');
                        } else {
                            previewWrap.classList.add('hidden');
                            previewImg.removeAttribute('src');
                        }
                    });
                });
            })();
        </script>
    @endpush
@endonce
