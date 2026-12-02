@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
    <h1 class="mb-1 text-2xl font-bold text-brand-800">Reset your password</h1>
    <p class="mb-6 text-sm text-muted">Enter your email and we will send a reset link.</p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-semibold text-ink">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-sm border border-line px-3 py-2 text-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30">
        </div>
        <button type="submit" class="w-full rounded-sm bg-gold px-4 py-2.5 text-sm font-bold text-brand-900 hover:bg-gold-dark">
            Send reset link
        </button>
    </form>

    <p class="mt-4 text-center text-xs"><a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-800">Back to sign in</a></p>
@endsection
