@extends('layouts.guest')

@section('title', 'Two-factor verification')

@section('content')
    <h1 class="mb-1 text-xl font-semibold">Two-factor verification</h1>
    <p class="mb-6 text-sm text-slate-500">
        Enter the 6-digit code from your authenticator app, or one of your recovery codes.
    </p>

    <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
        @csrf

        <div>
            <label for="code" class="mb-1 block text-sm font-medium">Verification code</label>
            <input id="code" name="code" type="text" autocomplete="one-time-code" required autofocus
                   placeholder="000000 or recovery code"
                   class="w-full rounded-sm border border-slate-300 px-3 py-2 text-center font-mono text-lg tracking-widest focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        </div>

        <button type="submit"
                class="w-full rounded-sm bg-gold px-4 py-2.5 text-sm font-bold text-brand-900 hover:bg-gold-dark">
            Verify
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-sm text-slate-500 hover:text-slate-700">Cancel and sign out</button>
    </form>
@endsection
