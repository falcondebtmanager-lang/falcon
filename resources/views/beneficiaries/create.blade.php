@extends('layouts.app')

@section('title', 'Add beneficiary')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Add beneficiary</h1>
        <p class="text-sm text-slate-500">Capture a new beneficiary directly in your portfolio.</p>
    </div>

    @include('beneficiaries._form')
@endsection
