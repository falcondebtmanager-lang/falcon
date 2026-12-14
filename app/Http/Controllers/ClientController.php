<?php

namespace App\Http\Controllers;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Models\Asset;
use App\Models\CaseEvent;
use App\Models\Client;
use App\Models\Communication;
use App\Models\DebtCase;
use App\Models\FieldVisit;
use App\Models\LegalMatter;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::query()
            ->withCount(['users', 'debtCases', 'uploadBatches'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('registration_number', 'like', $term)
                        ->orWhere('contact_email', 'like', $term);
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('clients.index', compact('clients'));
    }

    public function create()
    {
        return view('clients.create');
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $this->validated($request);

        $client = Client::create($data);

        $audit->log('client.created', $client, ['name' => $client->name]);

        return redirect()->route('clients.show', $client)->with('status', 'Client created.');
    }

    public function show(Client $client)
    {
        $client->loadCount(['users', 'debtCases', 'uploadBatches']);
        $client->load(['users' => fn ($query) => $query->latest()->limit(10)]);

        $closedStatuses = ['paid', 'closed_unrecoverable', 'closed_withdrawn'];

        $caseQuery = DebtCase::withoutGlobalScopes()->where('client_id', $client->id);
        $paymentQuery = Payment::withoutGlobalScopes()->where('client_id', $client->id)->whereNull('reversed_at');

        $totalCases = (clone $caseQuery)->count();
        $openCases = (clone $caseQuery)->whereNotIn('status', $closedStatuses)->count();
        $owed = (float) (clone $caseQuery)->sum('amount_owed');
        $currency = (clone $caseQuery)->value('currency') ?? 'ZMW';

        $recovered = (float) (clone $paymentQuery)->sum('amount');
        $outstanding = max(0, $owed - $recovered);
        $recoveryRate = $owed > 0 ? round($recovered / $owed * 100, 1) : 0.0;
        $commissionEarned = round($recovered * (float) $client->commission_rate / 100, 2);

        // A beneficiary is considered "tracked" once Falcon has engaged with them
        // through outreach, a status change, a communication or a payment.
        $contacted = (clone $caseQuery)->whereNotNull('last_contacted_at')->count();
        $tracked = (clone $caseQuery)->where(function ($query) {
            $query->whereNotNull('last_contacted_at')
                ->orWhere('status', '!=', 'new')
                ->orWhereHas('payments')
                ->orWhereHas('communications');
        })->count();

        $neverContacted = max(0, $totalCases - $contacted);
        $contactRate = $totalCases > 0 ? round($contacted / $totalCases * 100, 1) : 0.0;
        $trackedRate = $totalCases > 0 ? round($tracked / $totalCases * 100, 1) : 0.0;

        $promiseCount = (clone $caseQuery)->where('status', 'promise_to_pay')->count();
        $partialCount = (clone $caseQuery)->where('status', 'partial_payment')->count();
        $paidCount = (clone $caseQuery)->where('status', 'paid')->count();
        $legalStatusCount = (clone $caseQuery)->whereIn('status', ['legal_action', 'enforcement'])->count();

        $staleCases = (clone $caseQuery)->whereNotIn('status', $closedStatuses)
            ->where(fn ($query) => $query->whereNull('last_contacted_at')->orWhere('last_contacted_at', '<', now()->subDays(30)))
            ->count();
        $followUpsDue = (clone $caseQuery)->whereNotIn('status', $closedStatuses)
            ->whereNotNull('next_action_at')->where('next_action_at', '<=', now())->count();
        $noActionScheduled = (clone $caseQuery)->whereNotIn('status', $closedStatuses)
            ->whereNull('next_action_at')->count();

        $missingPhone = (clone $caseQuery)->where(fn ($query) => $query->whereNull('debtor_phone')->orWhere('debtor_phone', ''))->count();
        $missingEmail = (clone $caseQuery)->where(fn ($query) => $query->whereNull('debtor_email')->orWhere('debtor_email', ''))->count();
        $dataCompleteness = $totalCases > 0 ? round((($totalCases - $missingPhone) / $totalCases) * 100, 1) : 0.0;

        $statusCounts = (clone $caseQuery)->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $stageCounts = (clone $caseQuery)->select('stage', DB::raw('count(*) as total'))->groupBy('stage')->pluck('total', 'stage');

        $activePlans = PaymentPlan::withoutGlobalScopes()->where('client_id', $client->id)->where('status', 'active')->count();
        $plansValue = (float) PaymentPlan::withoutGlobalScopes()->where('client_id', $client->id)->where('status', 'active')->sum('total_amount');

        $completedVisits = FieldVisit::withoutGlobalScopes()->where('client_id', $client->id)->where('status', 'completed')->count();
        $upcomingVisits = FieldVisit::withoutGlobalScopes()->where('client_id', $client->id)->where('status', 'scheduled')->where('scheduled_at', '>=', now())->count();

        $openLegal = LegalMatter::withoutGlobalScopes()->where('client_id', $client->id)->where('status', 'open')->count();

        $assetsHeld = Asset::withoutGlobalScopes()->where('client_id', $client->id)->where('status', 'held')->count();
        $assetValue = (float) Asset::withoutGlobalScopes()->where('client_id', $client->id)->where('status', 'held')->sum('valuation');

        $monthly = collect(range(5, 0))->map(function (int $back) use ($caseQuery, $paymentQuery) {
            $start = now()->startOfMonth()->subMonths($back);
            $end = $start->copy()->endOfMonth();

            return [
                'label' => $start->format('M Y'),
                'placed' => (clone $caseQuery)->whereBetween('created_at', [$start, $end])->count(),
                'placed_value' => (float) (clone $caseQuery)->whereBetween('created_at', [$start, $end])->sum('amount_owed'),
                'recovered' => (float) (clone $paymentQuery)->whereBetween('paid_at', [$start, $end])->sum('amount'),
            ];
        });

        $statusChart = collect(CaseStatus::cases())
            ->map(fn (CaseStatus $status) => [
                'label' => $status->label(),
                'value' => (int) ($statusCounts[$status->value] ?? 0),
            ])
            ->filter(fn (array $row) => $row['value'] > 0)
            ->values();

        $stageChart = collect(CaseStage::cases())
            ->map(fn (CaseStage $stage) => [
                'label' => $stage->label(),
                'value' => (int) ($stageCounts[$stage->value] ?? 0),
            ])
            ->values();

        // Outstanding balance aged by how long it has been overdue.
        $agingBuckets = [
            'not_due' => 0.0,
            '0_30' => 0.0,
            '31_60' => 0.0,
            '61_90' => 0.0,
            '90_plus' => 0.0,
            'no_due' => 0.0,
        ];

        $agingCases = (clone $caseQuery)
            ->whereNotIn('status', $closedStatuses)
            ->withSum(['payments as recovered_sum' => fn ($query) => $query->whereNull('reversed_at')], 'amount')
            ->get();

        foreach ($agingCases as $agingCase) {
            $remaining = max(0, (float) $agingCase->amount_owed - (float) ($agingCase->recovered_sum ?? 0));

            if ($remaining <= 0) {
                continue;
            }

            $due = $agingCase->due_date ?? $agingCase->date_of_default;

            if (! $due) {
                $agingBuckets['no_due'] += $remaining;
            } elseif (! $due->isPast()) {
                $agingBuckets['not_due'] += $remaining;
            } else {
                $overdueDays = (int) abs($due->startOfDay()->diffInDays(now()->startOfDay()));

                if ($overdueDays <= 30) {
                    $agingBuckets['0_30'] += $remaining;
                } elseif ($overdueDays <= 60) {
                    $agingBuckets['31_60'] += $remaining;
                } elseif ($overdueDays <= 90) {
                    $agingBuckets['61_90'] += $remaining;
                } else {
                    $agingBuckets['90_plus'] += $remaining;
                }
            }
        }

        $overdueBalance = $agingBuckets['0_30'] + $agingBuckets['31_60'] + $agingBuckets['61_90'] + $agingBuckets['90_plus'];

        // Performance of each collector (case assignee) working this client's book.
        $collectorTotals = (clone $caseQuery)
            ->select(
                'assigned_to',
                DB::raw('count(*) as beneficiaries'),
                DB::raw('sum(amount_owed) as owed'),
                DB::raw("sum(case when status in ('paid','closed_unrecoverable','closed_withdrawn') then 1 else 0 end) as resolved"),
            )
            ->groupBy('assigned_to')
            ->get();

        $recoveredByCollector = Payment::withoutGlobalScopes()
            ->join('debt_cases', 'payments.case_id', '=', 'debt_cases.id')
            ->where('payments.client_id', $client->id)
            ->whereNull('payments.reversed_at')
            ->select('debt_cases.assigned_to', DB::raw('sum(payments.amount) as recovered'))
            ->groupBy('debt_cases.assigned_to')
            ->pluck('recovered', 'assigned_to')
            ->mapWithKeys(function ($value, $key) {
                $key = ($key === null || $key === '') ? 'unassigned' : $key;

                return [$key => (float) $value];
            });

        $collectorNames = User::query()
            ->whereIn('id', $collectorTotals->pluck('assigned_to')->filter()->all())
            ->pluck('name', 'id');

        $collectors = $collectorTotals
            ->map(function ($row) use ($recoveredByCollector, $collectorNames) {
                $key = $row->assigned_to ?? 'unassigned';
                $owedForCollector = (float) $row->owed;
                $recoveredForCollector = (float) ($recoveredByCollector[$key] ?? 0);

                return [
                    'name' => $row->assigned_to ? ($collectorNames[$row->assigned_to] ?? 'Unknown') : 'Unassigned',
                    'beneficiaries' => (int) $row->beneficiaries,
                    'resolved' => (int) $row->resolved,
                    'owed' => $owedForCollector,
                    'recovered' => $recoveredForCollector,
                    'rate' => $owedForCollector > 0 ? round($recoveredForCollector / $owedForCollector * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('recovered')
            ->values();

        // Unified activity feed across cases, payments, uploads, visits and legal work.
        $timeline = collect();

        CaseEvent::query()
            ->whereHas('debtCase', fn ($query) => $query->where('client_id', $client->id))
            ->with(['debtCase:id,reference', 'creator:id,name'])
            ->latest()
            ->limit(15)
            ->get()
            ->each(function (CaseEvent $event) use ($timeline) {
                $timeline->push([
                    'date' => $event->created_at,
                    'type' => 'Case event',
                    'title' => $event->description ?: ucfirst(str_replace('_', ' ', $event->type)),
                    'meta' => trim(($event->debtCase?->reference ?? '').($event->creator ? ' · '.$event->creator->name : ''), ' ·'),
                    'url' => $event->debtCase ? route('cases.show', $event->debtCase) : null,
                    'internal' => (bool) $event->is_internal,
                ]);
            });

        (clone $paymentQuery)
            ->with('debtCase:id,reference')
            ->latest('paid_at')
            ->limit(10)
            ->get()
            ->each(function (Payment $payment) use ($timeline) {
                $timeline->push([
                    'date' => $payment->paid_at,
                    'type' => 'Payment',
                    'title' => 'Payment received: '.$payment->currency.' '.number_format((float) $payment->amount, 2),
                    'meta' => trim(($payment->debtCase?->reference ?? '').($payment->receipt_number ? ' · '.$payment->receipt_number : ''), ' ·'),
                    'url' => $payment->debtCase ? route('cases.show', $payment->debtCase) : null,
                    'internal' => false,
                ]);
            });

        $client->uploadBatches()
            ->with('uploader:id,name')
            ->latest()
            ->limit(8)
            ->get()
            ->each(function ($batch) use ($timeline) {
                $timeline->push([
                    'date' => $batch->created_at,
                    'type' => 'Upload',
                    'title' => $batch->original_filename,
                    'meta' => trim('Upload by '.($batch->uploader?->name ?? 'system').' · '.$batch->status->label(), ' ·'),
                    'url' => route('batches.show', $batch),
                    'internal' => false,
                ]);
            });

        FieldVisit::withoutGlobalScopes()
            ->where('client_id', $client->id)
            ->with(['debtCase:id,reference', 'agent:id,name'])
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->each(function (FieldVisit $visit) use ($timeline) {
                $timeline->push([
                    'date' => $visit->updated_at,
                    'type' => 'Field visit',
                    'title' => 'Visit '.ucfirst(str_replace('_', ' ', $visit->status)).($visit->outcome ? ': '.$visit->outcome : ''),
                    'meta' => trim(($visit->debtCase?->reference ?? '').($visit->agent ? ' · '.$visit->agent->name : ''), ' ·'),
                    'url' => $visit->debtCase ? route('cases.show', $visit->debtCase) : null,
                    'internal' => false,
                ]);
            });

        LegalMatter::withoutGlobalScopes()
            ->where('client_id', $client->id)
            ->with('debtCase:id,reference')
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->each(function (LegalMatter $matter) use ($timeline) {
                $timeline->push([
                    'date' => $matter->updated_at,
                    'type' => 'Legal',
                    'title' => ucfirst($matter->type).' matter · '.ucfirst(str_replace('_', ' ', $matter->status)),
                    'meta' => $matter->debtCase?->reference ?? '',
                    'url' => $matter->debtCase ? route('cases.show', $matter->debtCase) : null,
                    'internal' => false,
                ]);
            });

        Communication::withoutGlobalScopes()
            ->where('client_id', $client->id)
            ->with('debtCase:id,reference')
            ->latest()
            ->limit(8)
            ->get()
            ->each(function (Communication $communication) use ($timeline) {
                $timeline->push([
                    'date' => $communication->sent_at ?? $communication->created_at,
                    'type' => 'Communication',
                    'title' => ucfirst($communication->channel).' '.$communication->direction.($communication->subject ? ': '.$communication->subject : ''),
                    'meta' => $communication->debtCase?->reference ?? '',
                    'url' => $communication->debtCase ? route('cases.show', $communication->debtCase) : null,
                    'internal' => false,
                ]);
            });

        $timeline = $timeline
            ->filter(fn (array $item) => $item['date'] !== null)
            ->sortByDesc(fn (array $item) => $item['date']->timestamp)
            ->take(25)
            ->values();

        $charts = [
            'monthly' => [
                'labels' => $monthly->pluck('label'),
                'recovered' => $monthly->pluck('recovered'),
                'placedValue' => $monthly->pluck('placed_value'),
                'placed' => $monthly->pluck('placed'),
            ],
            'status' => [
                'labels' => $statusChart->pluck('label'),
                'values' => $statusChart->pluck('value'),
            ],
            'stage' => [
                'labels' => $stageChart->pluck('label'),
                'values' => $stageChart->pluck('value'),
            ],
            'tracking' => [
                'labels' => ['Placed', 'Tracked', 'Contacted', 'Promise to pay', 'Paid in full'],
                'values' => [$totalCases, $tracked, $contacted, $promiseCount, $paidCount],
            ],
            'aging' => [
                'labels' => ['Not due', '0-30 days', '31-60 days', '61-90 days', '90+ days', 'No due date'],
                'values' => [
                    $agingBuckets['not_due'],
                    $agingBuckets['0_30'],
                    $agingBuckets['31_60'],
                    $agingBuckets['61_90'],
                    $agingBuckets['90_plus'],
                    $agingBuckets['no_due'],
                ],
            ],
            'collectors' => [
                'labels' => $collectors->take(8)->pluck('name')->values(),
                'values' => $collectors->take(8)->pluck('recovered')->values(),
            ],
        ];

        $recentCases = (clone $caseQuery)
            ->with('assignee')
            ->withSum(['payments as recovered_sum' => fn ($query) => $query->whereNull('reversed_at')], 'amount')
            ->latest()
            ->limit(10)
            ->get();

        $recentPayments = (clone $paymentQuery)->with('debtCase')->latest('paid_at')->limit(8)->get();
        $recentBatches = $client->uploadBatches()->with('uploader')->latest()->limit(10)->get();

        return view('clients.show', [
            'client' => $client,
            'recentCases' => $recentCases,
            'recentBatches' => $recentBatches,
            'recentPayments' => $recentPayments,
            'currency' => $currency,
            'owed' => $owed,
            'recovered' => $recovered,
            'outstanding' => $outstanding,
            'recoveryRate' => $recoveryRate,
            'commissionEarned' => $commissionEarned,
            'totalCases' => $totalCases,
            'openCases' => $openCases,
            'tracked' => $tracked,
            'trackedRate' => $trackedRate,
            'contacted' => $contacted,
            'neverContacted' => $neverContacted,
            'contactRate' => $contactRate,
            'promiseCount' => $promiseCount,
            'partialCount' => $partialCount,
            'paidCount' => $paidCount,
            'legalStatusCount' => $legalStatusCount,
            'staleCases' => $staleCases,
            'followUpsDue' => $followUpsDue,
            'noActionScheduled' => $noActionScheduled,
            'missingPhone' => $missingPhone,
            'missingEmail' => $missingEmail,
            'dataCompleteness' => $dataCompleteness,
            'statusCounts' => $statusCounts,
            'activePlans' => $activePlans,
            'plansValue' => $plansValue,
            'completedVisits' => $completedVisits,
            'upcomingVisits' => $upcomingVisits,
            'openLegal' => $openLegal,
            'assetsHeld' => $assetsHeld,
            'assetValue' => $assetValue,
            'agingBuckets' => $agingBuckets,
            'overdueBalance' => $overdueBalance,
            'collectors' => $collectors,
            'timeline' => $timeline,
            'charts' => $charts,
        ]);
    }

    public function edit(Client $client)
    {
        return view('clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client, AuditLogger $audit)
    {
        $data = $this->validated($request);

        $client->update($data);

        $audit->log('client.updated', $client, ['fields' => array_keys($data)]);

        return redirect()->route('clients.show', $client)->with('status', 'Client updated.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,suspended'],
            'notes' => ['nullable', 'string'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'billing_email' => ['nullable', 'email', 'max:255'],
            'billing_address' => ['nullable', 'string', 'max:2000'],
            'retention_months' => ['nullable', 'integer', 'min:1', 'max:600'],
        ]);
    }
}
