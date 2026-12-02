@extends('layouts.guest')

@section('title', 'Accept invitation')

@section('content')
    <h1 class="mb-1 text-xl font-semibold">Accept your invitation</h1>
    <p class="mb-5 text-sm text-slate-500">
        You have been invited as <span class="font-medium text-slate-700">{{ $invitation->role->label() }}</span>
        @if ($invitation->client)
            for <span class="font-medium text-slate-700">{{ $invitation->client->name }}</span>
        @endif.
    </p>

    <form method="POST" action="{{ route('invitations.accept.store', ['token' => $token]) }}" class="space-y-4">
        @csrf

        <div>
            <label class="mb-1 block text-sm font-medium">Email</label>
            <input type="email" value="{{ $invitation->email }}" disabled
                   class="w-full rounded-sm border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500">
        </div>

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                   class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        </div>

        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-medium">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="w-full rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        </div>

        <button type="submit"
                class="w-full rounded-sm bg-gold px-4 py-2.5 text-sm font-bold text-brand-900 hover:bg-gold-dark">
            Create account
        </button>
    </form>
@endsection
