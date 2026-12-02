@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Notifications</h1>
            <p class="text-sm text-muted">Payments, assignments and field visit activity.</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-outline">Mark all as read</button></form>
    </div>

    <div class="card">
        <div class="divide-y divide-line">
            @forelse ($notifications as $notification)
                <div class="flex flex-wrap items-start justify-between gap-3 px-4 py-3 {{ $notification->read_at ? '' : 'bg-gold-soft/40' }}">
                    <div>
                        <p class="text-sm font-semibold">{{ $notification->title }}</p>
                        @if ($notification->body)<p class="text-sm text-muted">{{ $notification->body }}</p>@endif
                        <p class="mt-1 text-xs text-muted">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    @if (! $notification->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf<button class="btn-outline btn-sm">Mark read</button></form>
                    @endif
                </div>
            @empty
                <p class="p-6 text-sm text-muted">No notifications.</p>
            @endforelse
        </div>
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
@endsection
