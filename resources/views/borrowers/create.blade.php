@extends('layouts.app')

@section('title', 'Add borrower')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Add borrower</h1>
        <p class="text-sm text-slate-500">Capture a new borrower directly in your portfolio.</p>
    </div>

    @include('borrowers._form')
@endsection
