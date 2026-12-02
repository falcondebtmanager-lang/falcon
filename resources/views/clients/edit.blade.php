@extends('layouts.app')

@section('title', 'Edit client')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Edit {{ $client->name }}</h1>
        <p class="text-sm text-slate-500">Update client details and status.</p>
    </div>

    <form method="POST" action="{{ route('clients.update', $client) }}" class="max-w-2xl rounded-sm border border-slate-200 bg-white p-5">
        @csrf
        @method('PATCH')
        @include('clients._form', ['submitLabel' => 'Save changes'])
    </form>
@endsection
