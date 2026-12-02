@extends('layouts.app')

@section('title', 'Search')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Search</h1>
        <p class="text-sm text-muted">Search across cases, tasks, documents, payments and clients.</p>
    </div>

    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <input name="q" value="{{ $term }}" placeholder="Search term" class="input max-w-md" autofocus>
        <button class="btn-gold">Search</button>
    </form>

    @if (mb_strlen($term) < 2)
        <div class="card p-6 text-sm text-muted">Enter at least 2 characters.</div>
    @else
        @php($sections = [
            'cases' => ['label' => 'Cases', 'url' => fn ($item) => route('cases.show', $item), 'title' => fn ($item) => $item->reference.' — '.$item->debtor_name],
            'tasks' => ['label' => 'Tasks', 'url' => fn ($item) => route('tasks.index'), 'title' => fn ($item) => $item->title],
            'documents' => ['label' => 'Documents', 'url' => fn ($item) => $item->debtCase ? route('cases.show', $item->debtCase) : '#', 'title' => fn ($item) => $item->title],
            'payments' => ['label' => 'Payments', 'url' => fn ($item) => $item->debtCase ? route('cases.show', $item->debtCase) : '#', 'title' => fn ($item) => $item->receipt_number.' — '.$item->amount],
            'clients' => ['label' => 'Clients', 'url' => fn ($item) => route('clients.show', $item), 'title' => fn ($item) => $item->name],
        ])

        <div class="space-y-4">
            @foreach ($sections as $key => $section)
                @if (! empty($results[$key]) && $results[$key]->isNotEmpty())
                    <div class="card">
                        <div class="card-header"><h2 class="card-title">{{ $section['label'] }}</h2><span class="text-xs text-muted">{{ $results[$key]->count() }} result(s)</span></div>
                        <div class="divide-y divide-line">
                            @foreach ($results[$key] as $item)
                                <a href="{{ $section['url']($item) }}" class="block px-4 py-2.5 text-sm hover:bg-soft">{{ $section['title']($item) }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            @if (collect($results)->flatten(1)->isEmpty())
                <div class="card p-6 text-sm text-muted">No results for “{{ $term }}”.</div>
            @endif
        </div>
    @endif
@endsection
