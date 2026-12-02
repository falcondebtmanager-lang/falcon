@php
    $viewerPayload = $documents->values()->map(fn ($doc) => [
        'id' => $doc->id,
        'title' => $doc->title,
        'filename' => $doc->original_filename,
        'category' => $doc->categoryLabel(),
        'size' => $doc->humanSize(),
        'uploader' => $doc->uploader?->name ?? 'System',
        'uploaded_at' => $doc->created_at?->toDayDateTimeString() ?? '',
        'notes' => $doc->notes,
        'visibility' => $doc->visibility,
        'is_image' => $doc->isImage(),
        'is_pdf' => $doc->isPdf(),
        'is_text' => $doc->isTextPreviewable(),
        'is_inline' => $doc->isViewableInline(),
        'view_url' => route('documents.view', $doc),
        'open_url' => route('documents.open', $doc),
        'download_url' => route('documents.download', $doc),
    ]);
@endphp

<div id="doc-viewer-modal"
     class="fixed inset-0 z-50 hidden flex-col bg-brand-900/85 backdrop-blur-xs"
     role="dialog"
     aria-modal="true"
     aria-labelledby="doc-viewer-title"
     data-documents='@json($viewerPayload)'>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 bg-brand-900 px-4 py-3 text-white">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h3 id="doc-viewer-title" class="truncate text-base font-bold text-white">Document</h3>
                <span id="doc-viewer-category" class="badge bg-gold text-brand-900"></span>
            </div>
            <p id="doc-viewer-meta" class="mt-0.5 truncate text-xs text-brand-100"></p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div id="doc-viewer-image-controls" class="hidden items-center gap-1 rounded-sm border border-white/20 bg-white/5 px-1.5 py-1">
                <button type="button" id="doc-zoom-out" class="rounded-sm px-2 py-0.5 text-xs font-semibold hover:bg-white/15" title="Zoom out">&minus;</button>
                <button type="button" id="doc-zoom-reset" class="rounded-sm px-2 py-0.5 text-xs font-semibold hover:bg-white/15" title="Reset view">100%</button>
                <button type="button" id="doc-zoom-in" class="rounded-sm px-2 py-0.5 text-xs font-semibold hover:bg-white/15" title="Zoom in">+</button>
                <button type="button" id="doc-rotate" class="rounded-sm px-2 py-0.5 text-xs font-semibold hover:bg-white/15" title="Rotate 90 degrees">Rotate</button>
            </div>

            <div class="flex items-center gap-1">
                <button type="button" id="doc-prev-btn" class="rounded-sm border border-white/25 px-2.5 py-1 text-xs font-semibold hover:bg-white/10">&larr; Prev</button>
                <button type="button" id="doc-next-btn" class="rounded-sm border border-white/25 px-2.5 py-1 text-xs font-semibold hover:bg-white/10">Next &rarr;</button>
            </div>

            <a id="doc-viewer-open-page" href="#" class="rounded-sm border border-white/25 px-3 py-1 text-xs font-semibold hover:bg-white/10">Full page</a>
            <a id="doc-viewer-download" href="#" class="rounded-sm bg-gold px-3 py-1 text-xs font-bold text-brand-900 hover:bg-gold-dark">Download</a>
            <button type="button" id="doc-viewer-close" class="rounded-sm border border-white/25 px-2.5 py-1 text-xs font-semibold hover:bg-white/10" aria-label="Close viewer">Close &times;</button>
        </div>
    </div>

    <div class="relative flex flex-1 items-center justify-center overflow-auto p-4">
        <div id="doc-viewer-loading" class="hidden text-sm text-brand-100">Loading document...</div>

        <div id="doc-viewer-image-stage" class="hidden max-h-full max-w-full overflow-auto p-2">
            <img id="doc-viewer-img" src="" alt="" class="mx-auto max-h-[78vh] max-w-full rounded-sm bg-white/5 shadow-lg transition-transform duration-150">
        </div>

        <iframe id="doc-viewer-frame"
                title="Document preview"
                class="hidden h-[80vh] w-full max-w-5xl rounded-sm border border-white/15 bg-white shadow-xl"></iframe>

        <div id="doc-viewer-fallback" class="hidden max-w-md rounded-sm border border-white/15 bg-white p-6 text-center text-ink shadow-xl">
            <p class="text-base font-bold" id="doc-fallback-filename"></p>
            <p class="mt-2 text-sm text-muted">
                This file format cannot be rendered directly inside the browser. Download the file to open it in its native application.
            </p>
            <a id="doc-fallback-download" href="#" class="btn-gold mt-4">Download file</a>
        </div>
    </div>

    <div id="doc-viewer-notes-bar" class="hidden border-t border-white/10 bg-brand-900 px-4 py-2 text-xs text-brand-100"></div>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                const modal = document.getElementById('doc-viewer-modal');
                if (!modal) return;

                const docs = JSON.parse(modal.dataset.documents || '[]');
                const byId = new Map(docs.map((d, i) => [d.id, i]));

                const titleEl = document.getElementById('doc-viewer-title');
                const catEl = document.getElementById('doc-viewer-category');
                const metaEl = document.getElementById('doc-viewer-meta');
                const notesEl = document.getElementById('doc-viewer-notes-bar');
                const openPageBtn = document.getElementById('doc-viewer-open-page');
                const downloadBtn = document.getElementById('doc-viewer-download');
                const closeBtn = document.getElementById('doc-viewer-close');
                const prevBtn = document.getElementById('doc-prev-btn');
                const nextBtn = document.getElementById('doc-next-btn');

                const imgControls = document.getElementById('doc-viewer-image-controls');
                const imgStage = document.getElementById('doc-viewer-image-stage');
                const imgEl = document.getElementById('doc-viewer-img');
                const frameEl = document.getElementById('doc-viewer-frame');
                const fallbackEl = document.getElementById('doc-viewer-fallback');
                const fallbackNameEl = document.getElementById('doc-fallback-filename');
                const fallbackDownloadEl = document.getElementById('doc-fallback-download');
                const loadingEl = document.getElementById('doc-viewer-loading');

                const zoomOutBtn = document.getElementById('doc-zoom-out');
                const zoomResetBtn = document.getElementById('doc-zoom-reset');
                const zoomInBtn = document.getElementById('doc-zoom-in');
                const rotateBtn = document.getElementById('doc-rotate');

                let currentIndex = -1;
                let zoom = 1;
                let rotation = 0;

                const applyImageTransform = () => {
                    imgEl.style.transform = `scale(${zoom}) rotate(${rotation}deg)`;
                    zoomResetBtn.textContent = `${Math.round(zoom * 100)}%`;
                };

                const resetStages = () => {
                    imgControls.classList.add('hidden');
                    imgControls.classList.remove('flex');
                    imgStage.classList.add('hidden');
                    frameEl.classList.add('hidden');
                    frameEl.removeAttribute('src');
                    imgEl.removeAttribute('src');
                    fallbackEl.classList.add('hidden');
                    loadingEl.classList.add('hidden');
                };

                const renderIndex = (index) => {
                    if (index < 0 || index >= docs.length) return;
                    currentIndex = index;
                    const doc = docs[index];
                    zoom = 1;
                    rotation = 0;
                    resetStages();

                    titleEl.textContent = doc.title;
                    catEl.textContent = doc.category;
                    metaEl.textContent = `${doc.filename} · ${doc.size} · Uploaded by ${doc.uploader}${doc.uploaded_at ? ' · ' + doc.uploaded_at : ''}`;
                    openPageBtn.href = doc.open_url;
                    downloadBtn.href = doc.download_url;

                    if (doc.notes) {
                        notesEl.textContent = `Notes: ${doc.notes}`;
                        notesEl.classList.remove('hidden');
                    } else {
                        notesEl.classList.add('hidden');
                    }

                    prevBtn.disabled = index === 0;
                    nextBtn.disabled = index === docs.length - 1;
                    prevBtn.classList.toggle('opacity-40', prevBtn.disabled);
                    nextBtn.classList.toggle('opacity-40', nextBtn.disabled);

                    if (doc.is_image) {
                        loadingEl.classList.remove('hidden');
                        imgControls.classList.remove('hidden');
                        imgControls.classList.add('flex');
                        imgEl.onload = () => {
                            loadingEl.classList.add('hidden');
                            imgStage.classList.remove('hidden');
                            applyImageTransform();
                        };
                        imgEl.alt = doc.title;
                        imgEl.src = doc.view_url;
                    } else if (doc.is_inline) {
                        loadingEl.classList.remove('hidden');
                        frameEl.onload = () => loadingEl.classList.add('hidden');
                        frameEl.src = doc.view_url;
                        frameEl.classList.remove('hidden');
                    } else {
                        fallbackNameEl.textContent = doc.filename;
                        fallbackDownloadEl.href = doc.download_url;
                        fallbackEl.classList.remove('hidden');
                    }
                };

                const openDoc = (id) => {
                    const index = byId.get(id);
                    if (index === undefined) return;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    document.body.classList.add('overflow-hidden');
                    renderIndex(index);
                };

                const closeModal = () => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    document.body.classList.remove('overflow-hidden');
                    resetStages();
                };

                document.addEventListener('click', (event) => {
                    const trigger = event.target.closest('[data-doc-view-trigger]');
                    if (!trigger) return;
                    event.preventDefault();
                    openDoc(trigger.dataset.docId);
                });

                closeBtn?.addEventListener('click', closeModal);
                modal.addEventListener('click', (event) => {
                    if (event.target === modal) closeModal();
                });

                prevBtn?.addEventListener('click', () => renderIndex(currentIndex - 1));
                nextBtn?.addEventListener('click', () => renderIndex(currentIndex + 1));

                zoomInBtn?.addEventListener('click', () => {
                    zoom = Math.min(3, +(zoom + 0.25).toFixed(2));
                    applyImageTransform();
                });
                zoomOutBtn?.addEventListener('click', () => {
                    zoom = Math.max(0.5, +(zoom - 0.25).toFixed(2));
                    applyImageTransform();
                });
                zoomResetBtn?.addEventListener('click', () => {
                    zoom = 1;
                    rotation = 0;
                    applyImageTransform();
                });
                rotateBtn?.addEventListener('click', () => {
                    rotation = (rotation + 90) % 360;
                    applyImageTransform();
                });

                document.addEventListener('keydown', (event) => {
                    if (modal.classList.contains('hidden')) return;
                    if (event.key === 'Escape') closeModal();
                    if (event.key === 'ArrowLeft' && currentIndex > 0) renderIndex(currentIndex - 1);
                    if (event.key === 'ArrowRight' && currentIndex < docs.length - 1) renderIndex(currentIndex + 1);
                });
            })();
        </script>
    @endpush
@endonce
