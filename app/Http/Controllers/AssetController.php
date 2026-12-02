<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $assets = Asset::query()
            ->with('debtCase.client')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($query) => $query->where('description', 'like', $term)->orWhere('type', 'like', $term));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('assets.index', compact('assets'));
    }

    public function update(Request $request, Asset $asset, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', 'in:held,released,auctioned'],
            'valuation' => ['nullable', 'numeric', 'min:0'],
            'custodian' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset->update($data);
        $audit->log('asset.updated', $asset, ['fields' => array_keys($data)]);

        return back()->with('status', 'Asset updated.');
    }
}
