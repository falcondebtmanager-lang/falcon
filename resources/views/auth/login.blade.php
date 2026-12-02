@extends('layouts.guest')

@section('title', $portal === 'falcon' ? 'Falcon staff sign in' : 'Client sign in')

@section('content')
    <h1 class="mb-1 text-2xl font-bold text-brand-800">
        {{ $portal === 'falcon' ? 'Falcon staff sign in' : 'Client sign in' }}
    </h1>
    <p class="mb-6 text-sm text-muted">
        {{ $portal === 'falcon'
            ? 'Internal access for Falcon Debt Managers staff.'
            : 'Access your organisation\'s debt recovery workspace.' }}
    </p>

    <form method="POST" action="{{ $action }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-sm font-semibold text-ink">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   autocomplete="username"
                   class="w-full rounded-sm border border-line px-3 py-2 text-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-semibold text-ink">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="w-full rounded-sm border border-line px-3 py-2 text-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
        </div>

        <label class="flex items-center gap-2 text-sm text-muted">
            <input type="checkbox" name="remember" value="1" class="rounded border-line">
            Remember me
        </label>

        <button type="submit"
                class="w-full rounded-sm bg-gold px-4 py-2.5 text-sm font-bold text-brand-900 hover:bg-gold-dark">
            Sign in
        </button>
    </form>

    <div class="mt-4 space-y-2 text-center text-xs">
        <a href="{{ route('password.request') }}" class="font-semibold text-brand-600 hover:text-brand-800">Forgot password?</a>
        <div><a href="{{ $switchUrl }}" class="font-semibold text-brand-600 hover:text-brand-800">{{ $switchLabel }}</a></div>
        <p class="text-muted">Access is invitation-only. Contact your administrator if you need an account.</p>
    </div>
@endsection
