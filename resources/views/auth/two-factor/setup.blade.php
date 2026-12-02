@extends('layouts.guest')

@section('title', 'Set up two-factor authentication')

@section('content')
    <h1 class="mb-1 text-xl font-semibold">Set up two-factor authentication</h1>
    <p class="mb-5 text-sm text-slate-500">
        Two-factor authentication is required. Add this account to your authenticator app
        (Google Authenticator, Authy, 1Password, etc.), then enter the 6-digit code.
    </p>

    <div class="mb-5 rounded-sm border border-slate-200 bg-slate-50 p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Manual setup key</p>
        <p class="mt-1 break-all font-mono text-lg font-semibold tracking-widest text-slate-800">{{ $secret }}</p>
        <p class="mt-3 text-xs text-slate-500">Or paste this URI into your app:</p>
        <p class="mt-1 break-all font-mono text-[11px] text-slate-500">{{ $uri }}</p>
    </div>

    <form method="POST" action="{{ route('two-factor.enable') }}" class="space-y-4">
        @csrf

        <div>
            <label for="code" class="mb-1 block text-sm font-medium">Authenticator code</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   maxlength="6" required autofocus placeholder="000000"
                   class="w-full rounded-sm border border-slate-300 px-3 py-2 text-center font-mono text-lg tracking-[0.4em] focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
        </div>

        <button type="submit"
                class="w-full rounded-sm bg-gold px-4 py-2.5 text-sm font-bold text-brand-900 hover:bg-gold-dark">
            Enable two-factor authentication
        </button>
    </form>
@endsection
