@extends('layouts.app')

@section('title', 'Beneficiary categories')

@section('content')
    @php($user = auth()->user())

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Beneficiary categories</h1>
            <p class="text-sm text-slate-500">Segment beneficiaries by loan type, employment or portfolio.</p>
        </div>
        <a href="{{ route('beneficiaries.index') }}" class="btn-outline">&larr; Beneficiaries</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @forelse ($categories as $category)
                @php($editable = $user->isFalcon() || (! $category->isGlobal() && $category->client_id === $user->client_id))
                <details class="card group">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="flex items-center gap-3">
                            @include('partials.category-badge', ['category' => $category])
                            @if ($category->isGlobal())
                                <span class="badge bg-slate-100 text-slate-600">Shared</span>
                            @endif
                            @unless ($category->is_active)
                                <span class="badge bg-rose-100 text-rose-800">Inactive</span>
                            @endunless
                        </div>
                        <div class="flex items-center gap-3 text-xs text-muted">
                            <span>{{ number_format($category->debt_cases_count) }} beneficiary(s)</span>
                            <span class="text-brand-700 group-open:hidden">Manage</span>
                            <span class="hidden text-brand-700 group-open:inline">Close</span>
                        </div>
                    </summary>

                    <div class="border-t border-line p-4">
                        @if ($category->description)
                            <p class="mb-3 text-sm text-slate-600">{{ $category->description }}</p>
                        @endif

                        @if ($editable)
                            <form method="POST" action="{{ route('beneficiaries.categories.update', $category) }}" class="grid gap-3 sm:grid-cols-2">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label class="label" for="name-{{ $category->id }}">Name</label>
                                    <input id="name-{{ $category->id }}" name="name" class="input" required maxlength="60" value="{{ $category->name }}">
                                </div>
                                <div>
                                    <label class="label" for="color-{{ $category->id }}">Colour</label>
                                    <select id="color-{{ $category->id }}" name="color" class="input">
                                        @foreach ($colors as $color)
                                            <option value="{{ $color }}" @selected($category->color === $color)>{{ ucfirst($color) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="label" for="description-{{ $category->id }}">Description</label>
                                    <input id="description-{{ $category->id }}" name="description" class="input" maxlength="500" value="{{ $category->description }}">
                                </div>
                                <div>
                                    <label class="label" for="sort-{{ $category->id }}">Sort order</label>
                                    <input id="sort-{{ $category->id }}" name="sort_order" type="number" min="0" max="999" class="input" value="{{ $category->sort_order }}">
                                </div>
                                <label class="flex items-end gap-2 pb-2 text-sm">
                                    <input type="checkbox" name="is_active" value="1" class="rounded border-line" @checked($category->is_active)>
                                    Active
                                </label>
                                <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                                    <button class="btn-gold btn-sm">Save category</button>
                                </div>
                            </form>

                            @if ($category->debt_cases_count === 0)
                                <form method="POST" action="{{ route('beneficiaries.categories.destroy', $category) }}" class="mt-3 border-t border-line pt-3"
                                      onsubmit="return confirm('Delete this category?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn-outline btn-sm text-rose-700 hover:bg-rose-50">Delete category</button>
                                </form>
                            @else
                                <p class="mt-3 border-t border-line pt-3 text-xs text-muted">Reassign beneficiaries before deleting this category.</p>
                            @endif
                        @else
                            <p class="text-xs text-muted">Shared categories are maintained by {{ config('falcon.company.name') }} and cannot be edited here.</p>
                        @endif
                    </div>
                </details>
            @empty
                <div class="card p-8 text-center text-sm text-slate-500">No categories yet.</div>
            @endforelse
        </div>

        <div class="space-y-4">
            <div class="card p-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-700">Add a category</h2>
                <p class="mb-3 text-xs text-muted">
                    {{ $user->isFalcon() ? config('falcon.company.name').' admins create shared categories for every client.' : 'Create a category that only your organisation can use.' }}
                </p>
                <form method="POST" action="{{ route('beneficiaries.categories.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="label" for="new_name">Name</label>
                        <input id="new_name" name="name" class="input" required maxlength="60" value="{{ old('name') }}" placeholder="e.g. Civil servants">
                    </div>
                    <div>
                        <label class="label" for="new_color">Colour</label>
                        <select id="new_color" name="color" class="input">
                            @foreach ($colors as $color)
                                <option value="{{ $color }}" @selected(old('color') === $color)>{{ ucfirst($color) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="new_description">Description</label>
                        <input id="new_description" name="description" class="input" maxlength="500" value="{{ old('description') }}">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label" for="new_sort">Sort order</label>
                            <input id="new_sort" name="sort_order" type="number" min="0" max="999" class="input" value="{{ old('sort_order', 0) }}">
                        </div>
                        <label class="flex items-end gap-2 pb-2 text-sm">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-line" checked>
                            Active
                        </label>
                    </div>
                    <button class="btn-gold w-full">Create category</button>
                </form>
            </div>

            <div class="card p-4 text-sm">
                <h2 class="mb-2 text-sm font-semibold text-slate-700">Why categorise?</h2>
                <ul class="list-inside list-disc space-y-1 text-xs text-muted">
                    <li>Filter and export segments of your portfolio.</li>
                    <li>Compare recovery performance across loan types.</li>
                    <li>Assign different collection strategies per segment.</li>
                    <li>Imported CSV files can map a category column automatically.</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
