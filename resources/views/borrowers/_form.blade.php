@php
    $editing = isset($case) && $case;
    $clients = $clients ?? collect();
    $defaultCurrency = $defaultCurrency ?? 'ZMW';
@endphp

<form method="POST" action="{{ $editing ? route('borrowers.update', $case) : route('borrowers.store') }}" class="space-y-6">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Borrower details</h2>
                <p class="text-xs text-muted">Personal and contact information used to trace the borrower.</p>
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
                <label class="label" for="debtor_name">Borrower name</label>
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
                <label class="label" for="borrower_category_id">Category</label>
                <select id="borrower_category_id" name="borrower_category_id" class="input">
                    <option value="">Uncategorised</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('borrower_category_id', $case->borrower_category_id ?? '') === $category->id)>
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

    <div class="flex flex-wrap items-center gap-3">
        <button class="btn-gold">{{ $editing ? 'Save changes' : 'Create borrower' }}</button>
        <a href="{{ $editing ? route('borrowers.show', $case) : route('borrowers.index') }}" class="btn-outline">Cancel</a>
    </div>
</form>
