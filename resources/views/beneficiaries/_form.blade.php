@php
    $editing = isset($case) && $case;
    $clients = $clients ?? collect();
    $defaultCurrency = $defaultCurrency ?? config('falcon.default_currency');
    $documentCategories = $documentCategories ?? \App\Enums\DocumentCategory::grouped();
    $categoryMeta = $categoryMeta ?? \App\Enums\DocumentCategory::frontendMeta();
    $maxUploadMb = $maxUploadMb ?? 20;
    $existingDocuments = $existingDocuments ?? collect();
@endphp

<form method="POST"
      action="{{ $editing ? route('beneficiaries.update', $case) : route('beneficiaries.store') }}"
      enctype="multipart/form-data"
      class="space-y-6">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Beneficiary details</h2>
                <p class="text-xs text-muted">Personal and contact information used to trace the beneficiary.</p>
            </div>
        </div>
        <div class="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3">
            @if (! $editing && $clients->isNotEmpty())
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="label" for="client_id">Client</label>
                    <select id="client_id" name="client_id" class="input" required>
                        <option value="">Select a client</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected(old('client_id') === $client->id)>{{ $client->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="label" for="debtor_name">Beneficiary name</label>
                <input id="debtor_name" name="debtor_name" class="input" required maxlength="255"
                       value="{{ old('debtor_name', $case->debtor_name ?? '') }}">
            </div>
            <div>
                <label class="label" for="reference">Reference</label>
                <input id="reference" name="reference" class="input" maxlength="100"
                       value="{{ old('reference', $case->reference ?? '') }}"
                       placeholder="Leave blank to generate">
            </div>
            <div>
                <label class="label" for="beneficiary_category_id">Category</label>
                <select id="beneficiary_category_id" name="beneficiary_category_id" class="input">
                    <option value="">Uncategorised</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('beneficiary_category_id', $case->beneficiary_category_id ?? '') === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="debtor_phone">Phone</label>
                <input id="debtor_phone" name="debtor_phone" class="input" maxlength="40"
                       value="{{ old('debtor_phone', $case->debtor_phone ?? '') }}">
            </div>
            <div>
                <label class="label" for="debtor_alt_phone">Alternate phone</label>
                <input id="debtor_alt_phone" name="debtor_alt_phone" class="input" maxlength="40"
                       value="{{ old('debtor_alt_phone', $case->debtor_alt_phone ?? '') }}">
            </div>
            <div>
                <label class="label" for="debtor_email">Email</label>
                <input id="debtor_email" name="debtor_email" type="email" class="input" maxlength="255"
                       value="{{ old('debtor_email', $case->debtor_email ?? '') }}">
            </div>

            <div>
                <label class="label" for="debtor_national_id">National ID</label>
                <input id="debtor_national_id" name="debtor_national_id" class="input" maxlength="60"
                       value="{{ old('debtor_national_id', $case->debtor_national_id ?? '') }}">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="debtor_address">Address</label>
                <input id="debtor_address" name="debtor_address" class="input" maxlength="1000"
                       value="{{ old('debtor_address', $case->debtor_address ?? '') }}">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Loan details</h2>
                <p class="text-xs text-muted">What is owed and when it fell due.</p>
            </div>
        </div>
        <div class="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label" for="amount_owed">Amount owed</label>
                <input id="amount_owed" name="amount_owed" type="number" step="0.01" min="0.01" class="input" required
                       value="{{ old('amount_owed', $case->amount_owed ?? '') }}">
            </div>
            <div>
                <label class="label" for="currency">Currency</label>
                <select id="currency" name="currency" class="input" required>
                    @foreach ($currencies as $code => $label)
                        <option value="{{ $code }}" @selected(old('currency', $case->currency ?? $defaultCurrency) === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="due_date">Due date</label>
                <input id="due_date" name="due_date" type="date" class="input"
                       value="{{ old('due_date', isset($case) && $case->due_date ? $case->due_date->toDateString() : '') }}">
            </div>
            <div>
                <label class="label" for="date_of_default">Date of default</label>
                <input id="date_of_default" name="date_of_default" type="date" class="input"
                       value="{{ old('date_of_default', isset($case) && $case->date_of_default ? $case->date_of_default->toDateString() : '') }}">
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="label" for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3" class="input" maxlength="5000">{{ old('notes', $case->notes ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <div class="card" id="beneficiary-documents-section" data-category-meta='@json($categoryMeta)'>
        <div class="card-header">
            <div>
                <h2 class="card-title">Beneficiary documents</h2>
                <p class="text-xs text-muted">
                    Collect KYC and financial verification documents (max {{ $maxUploadMb }} MB per file). You can also add or view files later on the beneficiary profile.
                </p>
            </div>
            @if ($existingDocuments->isNotEmpty())
                <span class="badge bg-emerald-100 text-emerald-800">{{ $existingDocuments->count() }} already uploaded</span>
            @endif
        </div>

        @if ($existingDocuments->isNotEmpty())
            <div class="border-b border-line bg-soft/40 px-4 py-3">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted">Currently attached</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($existingDocuments as $doc)
                        <a href="{{ route('documents.open', $doc) }}"
                           target="_blank"
                           class="inline-flex items-center gap-1.5 rounded-sm border border-line bg-white px-2.5 py-1 text-xs font-medium text-ink hover:bg-soft">
                            <span class="badge {{ $doc->categoryBadgeTone() }}">{{ $doc->categoryShortLabel() }}</span>
                            <span>{{ $doc->original_filename }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid gap-4 p-4 sm:grid-cols-2">
            <div class="rounded-sm border border-line bg-soft/30 p-3">
                <label class="label" for="doc_national_id">National ID / Passport</label>
                <input id="doc_national_id"
                       name="doc_national_id"
                       type="file"
                       accept="{{ \App\Enums\DocumentCategory::NationalId->acceptAttribute() }}"
                       class="input bg-white">
                <p class="mt-1 text-xs text-muted">Accepted: PDF, JPG, JPEG, or PNG</p>
            </div>

            <div class="rounded-sm border border-line bg-soft/30 p-3">
                <label class="label" for="doc_selfie">Selfie image of beneficiary</label>
                <input id="doc_selfie"
                       name="doc_selfie"
                       type="file"
                       accept="{{ \App\Enums\DocumentCategory::Selfie->acceptAttribute() }}"
                       class="input bg-white"
                       data-selfie-input>
                <p class="mt-1 text-xs text-muted">Accepted: PNG, JPG, or JPEG image</p>
                <div id="selfie-preview-box" class="mt-2 hidden items-center gap-2.5">
                    <img id="selfie-preview-img" src="" alt="Selfie preview" class="h-12 w-12 rounded-full border border-gold object-cover">
                    <span id="selfie-preview-name" class="truncate text-xs font-medium text-ink"></span>
                </div>
            </div>

            <div class="rounded-sm border border-line bg-soft/30 p-3">
                <label class="label" for="doc_payslip">Payslip / Proof of income</label>
                <input id="doc_payslip"
                       name="doc_payslip"
                       type="file"
                       accept="{{ \App\Enums\DocumentCategory::Payslip->acceptAttribute() }}"
                       class="input bg-white">
                <p class="mt-1 text-xs text-muted">Accepted: Any common format (PDF, image, Word, Excel, CSV, TXT)</p>
            </div>

            <div class="rounded-sm border border-line bg-soft/30 p-3">
                <label class="label" for="doc_proof_of_address">Proof of address</label>
                <input id="doc_proof_of_address"
                       name="doc_proof_of_address"
                       type="file"
                       accept="{{ \App\Enums\DocumentCategory::ProofOfAddress->acceptAttribute() }}"
                       class="input bg-white">
                <p class="mt-1 text-xs text-muted">Accepted: Any common format (utility bill, lease, council letter)</p>
            </div>

            <div class="rounded-sm border border-line bg-soft/30 p-3 sm:col-span-2">
                <label class="label" for="doc_agreement">Loan agreement / contract <span class="font-normal lowercase text-muted">(optional)</span></label>
                <input id="doc_agreement"
                       name="doc_agreement"
                       type="file"
                       accept="{{ \App\Enums\DocumentCategory::Agreement->acceptAttribute() }}"
                       class="input bg-white">
                <p class="mt-1 text-xs text-muted">Accepted: Any common format (PDF, image, Word, Excel, CSV, TXT)</p>
            </div>
        </div>

        <div class="border-t border-line p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-muted">Additional supporting documents</p>
                    <p class="text-xs text-muted">Bank statements, employment letters, guarantor IDs, collateral titles, etc.</p>
                </div>
                <button type="button" id="add-extra-doc-btn" class="btn-outline btn-sm">+ Add document</button>
            </div>

            <div id="extra-docs-container" class="space-y-3"></div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button class="btn-gold">{{ $editing ? 'Save changes' : 'Create beneficiary' }}</button>
        <a href="{{ $editing ? route('beneficiaries.show', $case) : route('beneficiaries.index') }}" class="btn-outline">Cancel</a>
    </div>
</form>

<template id="extra-doc-row-template">
    <div class="grid gap-3 rounded-sm border border-line bg-soft/30 p-3 sm:grid-cols-12" data-extra-doc-row>
        <div class="sm:col-span-3">
            <label class="label">Document type</label>
            <select class="input bg-white" data-field="category">
                @foreach ($documentCategories as $group => $items)
                    <optgroup label="{{ $group }}">
                        @foreach ($items as $item)
                            <option value="{{ $item->value }}" @selected($item === \App\Enums\DocumentCategory::BankStatement)>{{ $item->label() }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <label class="label">Title <span class="font-normal lowercase text-muted">(optional)</span></label>
            <input type="text" class="input bg-white" maxlength="255" placeholder="e.g. 3-month statement" data-field="title">
        </div>
        <div class="sm:col-span-4">
            <label class="label">File</label>
            <input type="file" class="input bg-white" data-field="file">
            <p class="mt-1 text-[11px] text-muted" data-extra-hint></p>
        </div>
        <div class="flex items-end sm:col-span-2">
            <button type="button" class="btn-outline btn-sm w-full text-rose-700 hover:bg-rose-50" data-remove-extra-doc>Remove</button>
        </div>
    </div>
</template>

@once
    @push('scripts')
        <script>
            (function () {
                const selfieInput = document.querySelector('[data-selfie-input]');
                const selfieBox = document.getElementById('selfie-preview-box');
                const selfieImg = document.getElementById('selfie-preview-img');
                const selfieName = document.getElementById('selfie-preview-name');

                selfieInput?.addEventListener('change', () => {
                    const file = selfieInput.files?.[0];
                    if (file && file.type.startsWith('image/')) {
                        selfieImg.src = URL.createObjectURL(file);
                        selfieName.textContent = file.name;
                        selfieBox.classList.remove('hidden');
                        selfieBox.classList.add('flex');
                    } else {
                        selfieBox.classList.add('hidden');
                        selfieBox.classList.remove('flex');
                    }
                });

                const section = document.getElementById('beneficiary-documents-section');
                const meta = JSON.parse(section?.dataset.categoryMeta || '{}');
                const container = document.getElementById('extra-docs-container');
                const addBtn = document.getElementById('add-extra-doc-btn');
                const tpl = document.getElementById('extra-doc-row-template');
                let rowIndex = 0;

                const syncRow = (row) => {
                    const select = row.querySelector('[data-field="category"]');
                    const file = row.querySelector('[data-field="file"]');
                    const hint = row.querySelector('[data-extra-hint]');
                    const info = meta[select.value];
                    if (!info) return;
                    file.setAttribute('accept', info.accept);
                    hint.textContent = `Accepted: ${info.hint}`;
                };

                addBtn?.addEventListener('click', () => {
                    const fragment = tpl.content.cloneNode(true);
                    const row = fragment.querySelector('[data-extra-doc-row]');
                    const idx = rowIndex++;

                    row.querySelector('[data-field="category"]').name = `extra_documents[${idx}][category]`;
                    row.querySelector('[data-field="title"]').name = `extra_documents[${idx}][title]`;
                    row.querySelector('[data-field="file"]').name = `extra_documents[${idx}][file]`;

                    row.querySelector('[data-field="category"]').addEventListener('change', () => syncRow(row));
                    row.querySelector('[data-remove-extra-doc]').addEventListener('click', () => row.remove());

                    syncRow(row);
                    container.appendChild(fragment);
                });
            })();
        </script>
    @endpush
@endonce
