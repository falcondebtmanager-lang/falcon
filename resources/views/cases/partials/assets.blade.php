@can('manage-assets')
<section class="card">
    <div class="card-header">
        <h2 class="card-title">Assets &amp; recovery</h2>
        <div class="flex gap-2">
            <a href="{{ route('assets.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-800">All assets</a>
            <a href="{{ route('auctions.create', ['case' => $case->id]) }}" class="text-xs font-semibold text-brand-600 hover:text-brand-800">New auction</a>
        </div>
    </div>

    <div class="divide-y divide-line">
        @forelse ($case->assets as $asset)
            <div class="px-4 py-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-semibold">{{ $asset->type }} &middot; {{ $case->currency }} {{ number_format((float) $asset->valuation, 2) }}</p>
                    <span class="badge {{ $asset->status === 'held' ? 'bg-amber-100 text-amber-800' : ($asset->status === 'auctioned' ? 'bg-brand-100 text-brand-800' : 'bg-emerald-100 text-emerald-800') }}">{{ ucfirst($asset->status) }}</span>
                </div>
                <p class="text-xs text-muted">{{ $asset->description }}</p>
                <p class="text-xs text-muted">{{ $asset->custodian ?: 'No custodian' }}@if ($asset->location) &middot; {{ $asset->location }}@endif</p>
            </div>
        @empty
            <p class="p-4 text-sm text-muted">No assets recorded.</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('cases.assets.store', $case) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2 lg:grid-cols-3">
        @csrf
        <div><label class="label" for="asset_type">Type</label><input class="input" id="asset_type" name="type" required maxlength="255"></div>
        <div><label class="label" for="asset_value">Valuation</label><input class="input" id="asset_value" name="valuation" type="number" step="0.01" min="0"></div>
        <div><label class="label" for="asset_date">Valuation date</label><input class="input" id="asset_date" name="valuation_date" type="date"></div>
        <div class="sm:col-span-2"><label class="label" for="asset_description">Description</label><input class="input" id="asset_description" name="description" required maxlength="2000"></div>
        <div><label class="label" for="asset_custodian">Custodian</label><input class="input" id="asset_custodian" name="custodian" maxlength="255"></div>
        <div><label class="label" for="asset_location">Location</label><input class="input" id="asset_location" name="location" maxlength="255"></div>
        <div><label class="label" for="asset_status">Status</label><select class="input" id="asset_status" name="status"><option value="held">Held</option><option value="released">Released</option><option value="auctioned">Auctioned</option></select></div>
        <div><label class="label" for="asset_notes">Notes</label><input class="input" id="asset_notes" name="notes" maxlength="2000"></div>
        <div class="sm:col-span-2 lg:col-span-3"><button class="btn-gold">Record asset</button></div>
    </form>
</section>
@endcan
