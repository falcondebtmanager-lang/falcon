<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\DebtCase;
use App\Models\Document;
use App\Models\Payment;
use App\Models\Task;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $term = trim((string) $request->query('q', ''));
        $results = collect();

        if (mb_strlen($term) >= 2) {
            $like = '%'.$term.'%';

            $results['cases'] = DebtCase::query()
                ->with('client')
                ->where(fn ($query) => $query->where('reference', 'like', $like)->orWhere('debtor_name', 'like', $like))
                ->limit(20)
                ->get();

            $results['tasks'] = Task::query()
                ->with('debtCase')
                ->where('title', 'like', $like)
                ->limit(20)
                ->get();

            $results['documents'] = Document::query()
                ->with('debtCase')
                ->where('title', 'like', $like)
                ->limit(20)
                ->get();

            $results['payments'] = Payment::query()
                ->with('debtCase')
                ->where(fn ($query) => $query->where('receipt_number', 'like', $like)->orWhere('reference', 'like', $like))
                ->limit(20)
                ->get();

            $results['clients'] = $user->isFalcon()
                ? Client::query()->where('name', 'like', $like)->limit(20)->get()
                : collect();
        }

        return view('search.index', ['term' => $term, 'results' => $results]);
    }
}
