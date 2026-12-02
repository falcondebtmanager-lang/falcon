@extends('layouts.app')

@section('title', 'Auctions')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Auctions</h1>
            <p class="text-sm text-muted">Auction events, lots and hammer results.</p>
        </div>
        <a href="{{ route('auctions.create') }}" class="btn-gold">New auction</a>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="status" class="input w-auto">
            <option value="">All statuses</option>
            @foreach (['planned' => 'Planned', 'open' => 'Open', 'closed' => 'Closed', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn-outline">Filter</button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($auctions as $auction)
            <a href="{{ route('auctions.show', $auction) }}" class="card p-4 transition hover:border-brand-300">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-serif text-lg font-bold">{{ $auction->name }}</h2>
                        <p class="text-xs text-muted">{{ $auction->client?->name ?? 'Portfolio-wide' }}</p>
                    </div>
                    <span class="badge {{ $auction->status === 'open' ? 'bg-emerald-100 text-emerald-800' : ($auction->status === 'closed' ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-800') }}">{{ ucfirst($auction->status) }}</span>
                </div>
                <p class="mt-2 text-sm">{{ $auction->scheduled_at?->toDayDateTimeString() ?? 'Date to be confirmed' }}</p>
                <p class="text-xs text-muted">{{ $auction->location ?: 'Location to be confirmed' }}</p>
                <p class="mt-2 text-xs font-semibold text-brand-700">{{ $auction->lots_count }} lot(s)</p>
            </a>
        @empty
            <div class="card p-6 text-sm text-muted sm:col-span-2 lg:col-span-3">No auctions yet.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $auctions->links() }}</div>
@endsection
