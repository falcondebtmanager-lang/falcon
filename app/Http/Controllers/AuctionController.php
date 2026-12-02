<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Auction;
use App\Models\AuctionLot;
use App\Models\Client;
use App\Models\DebtCase;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class AuctionController extends Controller
{
    public function index(Request $request)
    {
        $auctions = Auction::query()
            ->withCount('lots')
            ->with('client')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('scheduled_at')
            ->paginate(20)
            ->withQueryString();

        return view('auctions.index', compact('auctions'));
    }

    public function create(Request $request)
    {
        return view('auctions.create', [
            'clients' => Client::query()->orderBy('name')->get(),
            'caseId' => $request->query('case'),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'uuid', 'exists:clients,id'],
            'scheduled_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:planned,open,closed,cancelled'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $auction = Auction::create($data + ['created_by' => $request->user()->id]);
        $audit->log('auction.created', $auction, ['name' => $auction->name]);

        return redirect()->route('auctions.show', $auction)->with('status', 'Auction created.');
    }

    public function show(Auction $auction)
    {
        $auction->load(['lots.asset', 'lots.debtCase', 'client']);

        return view('auctions.show', [
            'auction' => $auction,
            'assets' => Asset::query()->whereIn('status', ['held'])->with('debtCase')->orderBy('description')->get(),
            'cases' => DebtCase::query()->orderBy('reference')->limit(200)->get(),
        ]);
    }

    public function update(Request $request, Auction $auction, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', 'in:planned,open,closed,cancelled'],
            'scheduled_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $auction->update($data);
        $audit->log('auction.updated', $auction, ['fields' => array_keys($data)]);

        return back()->with('status', 'Auction updated.');
    }

    public function storeLot(Request $request, Auction $auction, AuditLogger $audit)
    {
        $data = $request->validate([
            'lot_number' => ['required', 'string', 'max:50'],
            'asset_id' => ['nullable', 'uuid', 'exists:assets,id'],
            'case_id' => ['nullable', 'uuid', 'exists:debt_cases,id'],
            'reserve_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset = ! empty($data['asset_id']) ? Asset::find($data['asset_id']) : null;
        $case = ! empty($data['case_id']) ? DebtCase::find($data['case_id']) : null;

        $lot = $auction->lots()->create([
            'asset_id' => $asset?->id,
            'case_id' => $case?->id,
            'client_id' => $asset?->client_id ?? $case?->client_id ?? $auction->client_id,
            'lot_number' => $data['lot_number'],
            'reserve_price' => $data['reserve_price'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);

        $audit->log('auction.lot_created', $lot, ['auction_id' => $auction->id]);

        return back()->with('status', 'Lot added.');
    }

    public function updateLot(Request $request, AuctionLot $lot, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,sold,unsold,withdrawn'],
            'hammer_price' => ['nullable', 'numeric', 'min:0'],
            'buyer_name' => ['nullable', 'string', 'max:255'],
        ]);

        $lot->update([
            'status' => $data['status'],
            'hammer_price' => $data['hammer_price'] ?? null,
            'buyer_name' => $data['buyer_name'] ?? null,
            'sold_at' => $data['status'] === 'sold' ? now() : null,
        ]);

        if ($lot->status === 'sold' && $lot->asset_id) {
            Asset::query()->whereKey($lot->asset_id)->update(['status' => 'auctioned']);
        }

        $audit->log('auction.lot_updated', $lot, ['fields' => array_keys($data), 'status' => $lot->status]);

        return back()->with('status', 'Lot updated.');
    }
}
