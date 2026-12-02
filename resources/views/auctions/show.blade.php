@extends('layouts.app')

@section('title', $auction->name)

@section('content')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight">{{ $auction->name }}</h1>
                <span class="badge {{ $auction->status === 'open' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($auction->status) }}</span>
            </div>
            <p class="text-sm text-muted">{{ $auction->client?->name ?? 'Portfolio-wide' }} &middot; {{ $auction->scheduled_at?->toDayDateTimeString() ?? 'Date TBC' }} &middot; {{ $auction->location ?: 'Location TBC' }}</p>
        </div>
        <a href="{{ route('auctions.index') }}" class="btn-outline">Back to auctions</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Lots</h2></div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead class="bg-soft"><tr><th class="th">Lot</th><th class="th">Asset / case</th><th class="th">Reserve</th><th class="th">Hammer</th><th class="th">Status</th><th class="th">Update</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($auction->lots as $lot)
                            <tr>
                                <td class="td font-semibold">{{ $lot->lot_number }}</td>
                                <td class="td">
                                    {{ $lot->asset?->description ?? $lot->debtCase?->reference ?? '—' }}
                                    @if ($lot->asset)<p class="text-xs text-muted">{{ $lot->asset->type }}</p>@endif
                                </td>
                                <td class="td">{{ number_format((float) $lot->reserve_price, 2) }}</td>
                                <td class="td">{{ $lot->hammer_price !== null ? number_format((float) $lot->hammer_price, 2) : '—' }}</td>
                                <td class="td"><span class="badge {{ $lot->status === 'sold' ? 'bg-emerald-100 text-emerald-800' : 'bg-soft text-ink' }}">{{ ucfirst($lot->status) }}</span></td>
                                <td class="td">
                                    <form method="POST" action="{{ route('auctions.lots.update', $lot) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="input w-auto py-1 text-xs">
                                            @foreach (['open' => 'Open', 'sold' => 'Sold', 'unsold' => 'Unsold', 'withdrawn' => 'Withdrawn'] as $value => $label)
                                                <option value="{{ $value }}" @selected($lot->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input name="hammer_price" type="number" step="0.01" min="0" value="{{ $lot->hammer_price }}" placeholder="Hammer" class="input w-24 py-1 text-xs">
                                        <input name="buyer_name" value="{{ $lot->buyer_name }}" placeholder="Buyer" class="input w-24 py-1 text-xs">
                                        <button class="btn-outline btn-sm">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="td text-muted">No lots yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('auctions.lots.store', $auction) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2">
                @csrf
                <div><label class="label" for="lot_number">Lot number</label><input class="input" id="lot_number" name="lot_number" required maxlength="50"></div>
                <div><label class="label" for="reserve_price">Reserve price</label><input class="input" id="reserve_price" name="reserve_price" type="number" step="0.01" min="0"></div>
                <div><label class="label" for="asset_id">Asset</label><select class="input" id="asset_id" name="asset_id"><option value="">None</option>@foreach ($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->type }} — {{ $asset->description }}</option>@endforeach</select></div>
                <div><label class="label" for="case_id">Case (optional)</label><select class="input" id="case_id" name="case_id"><option value="">None</option>@foreach ($cases as $case)<option value="{{ $case->id }}">{{ $case->reference }}</option>@endforeach</select></div>
                <div class="sm:col-span-2"><label class="label" for="lot_notes">Notes</label><input class="input" id="lot_notes" name="notes" maxlength="2000"></div>
                <div class="sm:col-span-2"><button class="btn-gold">Add lot</button></div>
            </form>
        </div>

        <div class="space-y-6">
            <div class="card p-4">
                <h2 class="mb-3 card-title">Update auction</h2>
                <form method="POST" action="{{ route('auctions.update', $auction) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div><label class="label" for="auction_status">Status</label><select class="input" id="auction_status" name="status">@foreach (['planned' => 'Planned', 'open' => 'Open', 'closed' => 'Closed', 'cancelled' => 'Cancelled'] as $value => $label)<option value="{{ $value }}" @selected($auction->status === $value)>{{ $label }}</option>@endforeach</select></div>
                    <div><label class="label" for="auction_scheduled">Scheduled</label><input class="input" id="auction_scheduled" name="scheduled_at" type="datetime-local" value="{{ $auction->scheduled_at?->format('Y-m-d\TH:i') }}"></div>
                    <div><label class="label" for="auction_location">Location</label><input class="input" id="auction_location" name="location" value="{{ $auction->location }}" maxlength="255"></div>
                    <div><label class="label" for="auction_notes">Notes</label><textarea class="input" id="auction_notes" name="notes" rows="2" maxlength="2000">{{ $auction->notes }}</textarea></div>
                    <button class="btn-gold w-full">Save auction</button>
                </form>
            </div>

            <div class="card p-4 text-sm">
                <h2 class="mb-2 card-title">Summary</h2>
                <p class="flex justify-between"><span class="text-muted">Lots</span><span>{{ $auction->lots->count() }}</span></p>
                <p class="flex justify-between"><span class="text-muted">Sold</span><span>{{ $auction->lots->where('status', 'sold')->count() }}</span></p>
                <p class="flex justify-between"><span class="text-muted">Hammer total</span><span>{{ number_format((float) $auction->lots->sum('hammer_price'), 2) }}</span></p>
            </div>
        </div>
    </div>
@endsection
