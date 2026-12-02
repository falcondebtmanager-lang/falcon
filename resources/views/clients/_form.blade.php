@php($client = $client ?? null)

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="mb-1 block text-sm font-medium">Client name</label>
        <input id="name" name="name" type="text" required value="{{ old('name', $client?->name) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>

    <div>
        <label for="registration_number" class="mb-1 block text-sm font-medium">Registration number</label>
        <input id="registration_number" name="registration_number" type="text" value="{{ old('registration_number', $client?->registration_number) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>

    <div>
        <label for="status" class="mb-1 block text-sm font-medium">Status</label>
        <select id="status" name="status"
                class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
            @foreach (['active' => 'Active', 'suspended' => 'Suspended'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $client?->status ?? 'active') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="contact_name" class="mb-1 block text-sm font-medium">Contact name</label>
        <input id="contact_name" name="contact_name" type="text" value="{{ old('contact_name', $client?->contact_name) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>

    <div>
        <label for="contact_email" class="mb-1 block text-sm font-medium">Contact email</label>
        <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $client?->contact_email) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>

    <div>
        <label for="contact_phone" class="mb-1 block text-sm font-medium">Contact phone</label>
        <input id="contact_phone" name="contact_phone" type="text" value="{{ old('contact_phone', $client?->contact_phone) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>

    <div class="sm:col-span-2">
        <label for="notes" class="mb-1 block text-sm font-medium">Notes</label>
        <textarea id="notes" name="notes" rows="3"
                  class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">{{ old('notes', $client?->notes) }}</textarea>
    </div>

    <div>
        <label for="commission_rate" class="mb-1 block text-sm font-medium">Commission rate (%)</label>
        <input id="commission_rate" name="commission_rate" type="number" step="0.01" min="0" max="100" value="{{ old('commission_rate', $client?->commission_rate ?? 0) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>

    <div>
        <label for="retention_months" class="mb-1 block text-sm font-medium">Retention period (months)</label>
        <input id="retention_months" name="retention_months" type="number" min="1" max="600" value="{{ old('retention_months', $client?->retention_months ?? 84) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>

    <div>
        <label for="billing_email" class="mb-1 block text-sm font-medium">Billing email</label>
        <input id="billing_email" name="billing_email" type="email" value="{{ old('billing_email', $client?->billing_email) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>

    <div>
        <label for="billing_address" class="mb-1 block text-sm font-medium">Billing address</label>
        <input id="billing_address" name="billing_address" type="text" value="{{ old('billing_address', $client?->billing_address) }}"
               class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
    </div>
</div>

<div class="mt-5 flex items-center gap-3">
    <button type="submit" class="rounded-sm bg-gold px-4 py-2 text-sm font-bold text-brand-900 hover:bg-gold-dark">
        {{ $submitLabel ?? 'Save client' }}
    </button>
    <a href="{{ route('clients.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Cancel</a>
</div>
