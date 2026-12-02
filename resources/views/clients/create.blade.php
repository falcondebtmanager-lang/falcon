@extends('layouts.app')

@section('title', 'New client')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">New client</h1>
        <p class="text-sm text-slate-500">Create a client organisation.</p>
    </div>

    <form method="POST" action="{{ route('clients.store') }}" class="max-w-2xl rounded-sm border border-slate-200 bg-white p-5">
        @csrf
        @include('clients._form', ['submitLabel' => 'Create client'])
    </form>
@endsection
