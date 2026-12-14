@extends('layouts.app')

@section('title', 'Edit '.$case->debtor_name)

@section('content')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Edit beneficiary</h1>
            <p class="text-sm text-slate-500">{{ $case->debtor_name }} &middot; {{ $case->reference }}</p>
        </div>
        <a href="{{ route('beneficiaries.show', $case) }}" class="btn-outline">View beneficiary</a>
    </div>

    @include('beneficiaries._form')
@endsection
