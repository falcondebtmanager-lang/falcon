@extends('layouts.guest')

@section('title', 'Choose a new password')

@section('content')
    <h1 class="mb-1 text-2xl font-bold text-brand-800">Choose a new password</h1>
    <p class="mb-6 text-sm text-muted">Use at least 10 characters.</p>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="mb-1 block text-sm font-semibold text-ink">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username"
                   class="w-full rounded-sm border border-line px-3 py-2 text-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-semibold text-ink">New password</label>
            <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password"
                   class="w-full rounded-sm border border-line px-3 py-2 text-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-semibold text-ink">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password"
                   class="w-full rounded-sm border border-line px-3 py-2 text-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
        </div>
        <button type="submit" class="w-full rounded-sm bg-gold px-4 py-2.5 text-sm font-bold text-brand-900 hover:bg-gold-dark">
            Reset password
        </button>
    </form>

    <p class="mt-4 text-center text-xs"><a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-800">Back to sign in</a></p>
@endsection
