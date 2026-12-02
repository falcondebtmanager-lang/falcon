@extends('layouts.app')

@section('title', 'New auction')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">New auction</h1>
        <p class="text-sm text-muted">Create an auction event and add lots afterwards.</p>
    </div>

    <form method="POST" action="{{ route('auctions.store') }}" class="card grid max-w-3xl gap-4 p-5 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2"><label class="label" for="name">Auction name</label><input class="input" id="name" name="name" required maxlength="255"></div>
        <div><label class="label" for="client_id">Client</label><select class="input" id="client_id" name="client_id"><option value="">Portfolio-wide</option>@foreach ($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}</option>@endforeach</select></div>
        <div><label class="label" for="scheduled_at">Scheduled</label><input class="input" id="scheduled_at" name="scheduled_at" type="datetime-local"></div>
        <div><label class="label" for="location">Location</label><input class="input" id="location" name="location" maxlength="255"></div>
        <div><label class="label" for="status">Status</label><select class="input" id="status" name="status"><option value="planned">Planned</option><option value="open">Open</option><option value="closed">Closed</option><option value="cancelled">Cancelled</option></select></div>
        <div class="sm:col-span-2"><label class="label" for="notes">Notes</label><textarea class="input" id="notes" name="notes" rows="3" maxlength="2000"></textarea></div>
        <div class="sm:col-span-2 flex gap-3"><button class="btn-gold">Create auction</button><a href="{{ route('auctions.index') }}" class="btn-outline">Cancel</a></div>
    </form>
@endsection
