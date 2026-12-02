@extends('layouts.guest')

@section('title', 'Recovery codes')

@section('content')
    <h1 class="mb-1 text-xl font-bold text-brand-800">Save your recovery codes</h1>
    <p class="mb-5 text-sm text-muted">
        Each code can be used once if you lose access to your authenticator app.
        Store them somewhere safe &mdash; they will not be shown again.
    </p>

    <div class="mb-5 grid grid-cols-2 gap-2 rounded-sm border border-line bg-soft p-4 font-mono text-sm">
        @foreach ($codes as $code)
            <div class="rounded-sm bg-white px-3 py-2 text-center tracking-widest text-ink">{{ $code }}</div>
        @endforeach
    </div>

    <a href="{{ route('dashboard') }}"
       class="block w-full rounded-sm bg-gold px-4 py-2.5 text-center text-sm font-bold text-brand-900 hover:bg-gold-dark">
        I have saved my codes &mdash; continue
    </a>
@endsection
