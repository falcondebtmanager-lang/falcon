@extends('layouts.app')

@section('title', 'Assets')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Assets</h1>
        <p class="text-sm text-muted">Repossessed and held assets across the portfolio.</p>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Search type or description" class="input w-56">
        <select name="status" class="input w-auto">
            <option value="">All statuses</option>
            @foreach (['held' => 'Held', 'released' => 'Released', 'auctioned' => 'Auctioned'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn-outline">Filter</button>
        <a href="{{ route('assets.index') }}" class="px-3 py-2 text-sm text-muted hover:text-ink">Reset</a>
    </form>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead class="bg-soft"><tr><th class="th">Asset</th><th class="th">Case</th><th class="th">Valuation</th><th class="th">Custodian</th><th class="th">Status</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($assets as $asset)
                    <tr>
                        <td class="td">
                            <p class="font-semibold">{{ $asset->type }}</p>
                            <p class="text-xs text-muted">{{ $asset->description }}</p>
                        </td>
                        <td class="td">
                            @if ($asset->debtCase)
                                <a href="{{ route('cases.show', $asset->debtCase) }}" class="text-brand-700 hover:text-brand-900">{{ $asset->debtCase->reference }}</a>
                                <p class="text-xs text-muted">{{ $asset->debtCase->client?->name }}</p>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="td font-semibold">{{ number_format((float) $asset->valuation, 2) }}</td>
                        <td class="td">{{ $asset->custodian ?: '—' }}<p class="text-xs text-muted">{{ $asset->location }}</p></td>
                        <td class="td">
                            <form method="POST" action="{{ route('assets.update', $asset) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="valuation" value="{{ $asset->valuation }}">
                                <input type="hidden" name="custodian" value="{{ $asset->custodian }}">
                                <input type="hidden" name="location" value="{{ $asset->location }}">
                                <input type="hidden" name="notes" value="{{ $asset->notes }}">
                                <select name="status" class="input w-auto py-1 text-xs" onchange="this.form.submit()">
                                    @foreach (['held' => 'Held', 'released' => 'Released', 'auctioned' => 'Auctioned'] as $value => $label)
                                        <option value="{{ $value }}" @selected($asset->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="td text-center text-muted">No assets found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $assets->links() }}</div>
@endsection
