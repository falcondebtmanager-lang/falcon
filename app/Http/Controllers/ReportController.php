<?php

namespace App\Http\Controllers;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Enums\DocumentCategory;
use App\Enums\TrackingStatus;
use App\Models\BeneficiaryCategory;
use App\Models\Client;
use App\Models\Communication;
use App\Models\DebtCase;
use App\Models\Document;
use App\Models\FieldVisit;
use App\Models\LegalMatter;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\PaymentPlanInstallment;
use App\Models\Task;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    private const TERMINAL_STATUSES = ['paid', 'closed_unrecoverable', 'closed_withdrawn'];

    public function index(Request $request)
    {
        return view('reports.index', $this->buildReportData($request));
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildReportData($request);
        $pdf = Pdf::loadView('reports.summary-pdf', $data)->setPaper('a4');

        return $pdf->download('falcon-report-'.$data['period'].'-'.now()->format('Ymd').'.pdf');
    }

    public function exportCases(Request $request)
    {
        [$from, $to] = $this->resolveDateRange($request);
        $clientFilter = $this->resolveClientFilter($request);

        $cases = DebtCase::query()
            ->with(['client', 'assignee', 'beneficiaryCategory'])
            ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
            ->when($request->filled('from') || $request->filled('to'), fn ($q) => $q->whereBetween('created_at', [$from, $to]))
            ->orderBy('reference')
            ->get();

        return response()->streamDownload(function () use ($cases) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Client', 'Debtor', 'Category', 'Institution', 'Graduation Year', 'Amount owed', 'Currency', 'Status', 'Tracking', 'Stage', 'Assigned', 'Recovered', 'Recovery %', 'Created']);

            foreach ($cases as $case) {
                fputcsv($out, [
                    $case->reference,
                    $case->client?->name,
                    $case->debtor_name,
                    $case->beneficiaryCategory?->name,
                    $case->institution,
                    $case->graduation_year,
                    $case->amount_owed,
                    $case->currency,
                    $case->status->value,
                    $case->tracking_status?->value ?? 'pending',
                    $case->stage->value,
                    $case->assignee?->name,
                    number_format($case->recoveredAmount(), 2, '.', ''),
                    $case->recoveryRate(),
                    $case->created_at?->toDateString(),
                ]);
            }

            fclose($out);
        }, 'falcon-cases-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportPayments(Request $request)
    {
        [$from, $to] = $this->resolveDateRange($request);
        $clientFilter = $this->resolveClientFilter($request);

        $payments = Payment::query()
            ->with(['debtCase', 'client'])
            ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
            ->when($request->filled('from') || $request->filled('to'), fn ($q) => $q->whereBetween('paid_at', [$from, $to]))
            ->latest('paid_at')
            ->get();

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Receipt', 'Date', 'Client', 'Case', 'Debtor', 'Amount', 'Currency', 'Method', 'Reference', 'Status', 'Remitted']);

            foreach ($payments as $payment) {
                fputcsv($out, [
                    $payment->receipt_number,
                    $payment->paid_at?->toDateString(),
                    $payment->client?->name,
                    $payment->debtCase?->reference,
                    $payment->debtCase?->debtor_name,
                    $payment->amount,
                    $payment->currency,
                    $payment->method,
                    $payment->reference,
                    $payment->status,
                    $payment->remitted_at?->toDateString(),
                ]);
            }

            fclose($out);
        }, 'falcon-payments-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportTracking(Request $request)
    {
        $clientFilter = $this->resolveClientFilter($request);

        $cases = DebtCase::query()
            ->with(['client', 'tracker', 'beneficiaryCategory'])
            ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
            ->orderBy('reference')
            ->get();

        return response()->streamDownload(function () use ($cases) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Beneficiary', 'National ID', 'Institution', 'Graduation Year', 'Category', 'Tracking Status', 'Tracked At', 'Tracked By', 'Tracking Notes', 'Case Status', 'Outstanding']);

            foreach ($cases as $case) {
                fputcsv($out, [
                    $case->reference,
                    $case->debtor_name,
                    $case->debtor_national_id,
                    $case->institution,
                    $case->graduation_year,
                    $case->beneficiaryCategory?->name,
                    $case->tracking_status?->label() ?? 'Pending Tracking',
                    $case->tracked_at?->toDateTimeString(),
                    $case->tracker?->name,
                    $case->tracking_notes,
                    $case->status->label(),
                    number_format($case->outstandingAmount(), 2, '.', ''),
                ]);
            }

            fclose($out);
        }, 'falcon-tracking-report-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function clientStatement(Request $request, Client $client)
    {
        return view('reports.client', $this->statementData($client));
    }

    public function clientStatementPdf(Request $request, Client $client)
    {
        $pdf = Pdf::loadView('reports.client-pdf', $this->statementData($client))
            ->setPaper('a4');

        return $pdf->download('falcon-statement-'.str($client->name)->slug().'-'.now()->format('Ymd').'.pdf');
    }

    /** @return array<string, mixed> */
    private function buildReportData(Request $request): array
    {
        $user = $request->user();
        $period = in_array($request->string('period')->toString(), ['daily', 'weekly', 'monthly', 'yearly'], true)
            ? $request->string('period')->toString()
            : 'monthly';

        $reportType = in_array($request->string('report_type')->toString(), ['overview', 'collections', 'tracking', 'aging', 'operations'], true)
            ? $request->string('report_type')->toString()
            : 'overview';

        [$from, $to] = $this->resolveDateRange($request, $period);
        $clientFilter = $this->resolveClientFilter($request);

        $casesQuery = DebtCase::query()->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter));
        $paymentsAllQuery = Payment::query()->whereNull('reversed_at')->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter));
        $paymentsPeriodQuery = (clone $paymentsAllQuery)->whereBetween('paid_at', [$from, $to]);

        $totalOwed = (float) (clone $casesQuery)->sum('amount_owed');
        $recovered = (float) (clone $paymentsAllQuery)->sum('amount');
        $recoveredInPeriod = (float) (clone $paymentsPeriodQuery)->sum('amount');
        $paymentsInPeriodCount = (clone $paymentsPeriodQuery)->count();
        $totalCases = (clone $casesQuery)->count();
        $openCases = (clone $casesQuery)->whereNotIn('status', self::TERMINAL_STATUSES)->count();
        $casesPlacedInPeriod = (clone $casesQuery)->whereBetween('created_at', [$from, $to])->count();
        $currency = (clone $casesQuery)->value('currency') ?? 'ZMW';

        $timeSeries = $this->buildTimeSeries($period, $from, $to, $clientFilter);
        $trackingReport = $this->buildTrackingReport($casesQuery, $from, $to);
        $agingReport = $this->buildAgingReport($casesQuery);
        $collectionsReport = $this->buildCollectionsReport($paymentsPeriodQuery, $clientFilter);
        $operationsReport = $this->buildOperationsReport($from, $to, $clientFilter);

        $clientRows = collect();
        if ($user->isFalcon()) {
            $clientRows = Client::query()
                ->withCount(['debtCases'])
                ->orderBy('name')
                ->get()
                ->map(function (Client $client) {
                    $owed = (float) $client->debtCases()->sum('amount_owed');
                    $clientRecovered = (float) Payment::withoutGlobalScopes()
                        ->where('client_id', $client->id)
                        ->whereNull('reversed_at')
                        ->sum('amount');

                    return [
                        'client' => $client,
                        'cases' => $client->debt_cases_count,
                        'owed' => $owed,
                        'recovered' => $clientRecovered,
                        'rate' => $owed > 0 ? round($clientRecovered / $owed * 100, 1) : 0,
                        'commission' => round($clientRecovered * (float) $client->commission_rate / 100, 2),
                    ];
                });
        }

        return [
            'period' => $period,
            'reportType' => $reportType,
            'from' => $from,
            'to' => $to,
            'clientFilter' => $clientFilter,
            'clients' => $user->isFalcon() ? Client::query()->orderBy('name')->get() : collect(),
            'activeClient' => $user->isFalcon()
                ? ($clientFilter ? Client::find($clientFilter) : null)
                : $user->client,
            'currency' => $currency,
            'totalOwed' => $totalOwed,
            'recovered' => $recovered,
            'recoveredInPeriod' => $recoveredInPeriod,
            'paymentsInPeriodCount' => $paymentsInPeriodCount,
            'outstanding' => max(0.0, $totalOwed - $recovered),
            'recoveryRate' => $totalOwed > 0 ? round($recovered / $totalOwed * 100, 1) : 0.0,
            'totalCases' => $totalCases,
            'openCases' => $openCases,
            'casesPlacedInPeriod' => $casesPlacedInPeriod,
            'overdueTasks' => Task::query()
                ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
                ->whereIn('status', ['open', 'in_progress'])
                ->where('due_at', '<', now())
                ->count(),
            'upcomingVisits' => FieldVisit::query()
                ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
                ->where('status', 'scheduled')
                ->where('scheduled_at', '>=', now())
                ->count(),
            'activePlans' => PaymentPlan::query()
                ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
                ->where('status', 'active')
                ->count(),
            'timeSeries' => $timeSeries,
            'monthly' => $timeSeries,
            'trackingReport' => $trackingReport,
            'agingReport' => $agingReport,
            'collectionsReport' => $collectionsReport,
            'operationsReport' => $operationsReport,
            'clientRows' => $clientRows,
            'recentPayments' => (clone $paymentsPeriodQuery)->with('debtCase')->latest('paid_at')->limit(15)->get(),
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function resolveDateRange(Request $request, string $period = 'monthly'): array
    {
        $defaultFrom = match ($period) {
            'daily' => now()->subDays(13)->startOfDay(),
            'weekly' => now()->subWeeks(11)->startOfWeek(),
            'yearly' => now()->subYears(4)->startOfYear(),
            default => now()->subMonths(5)->startOfMonth(),
        };

        $from = $request->filled('from')
            ? Carbon::parse($request->string('from')->toString())->startOfDay()
            : $defaultFrom;

        $to = $request->filled('to')
            ? Carbon::parse($request->string('to')->toString())->endOfDay()
            : now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    private function resolveClientFilter(Request $request): ?string
    {
        $user = $request->user();

        if (! $user->isFalcon()) {
            return null;
        }

        return $request->filled('client') ? $request->string('client')->toString() : null;
    }

    /** @return Collection<int, array<string, mixed>> */
    private function buildTimeSeries(string $period, Carbon $from, Carbon $to, ?string $clientFilter): Collection
    {
        $buckets = collect();
        $cursor = match ($period) {
            'daily' => $from->copy()->startOfDay(),
            'weekly' => $from->copy()->startOfWeek(),
            'yearly' => $from->copy()->startOfYear(),
            default => $from->copy()->startOfMonth(),
        };

        $maxBuckets = 60;
        $count = 0;

        while ($cursor->lte($to) && $count < $maxBuckets) {
            $bucketStart = $cursor->copy();
            $bucketEnd = match ($period) {
                'daily' => $cursor->copy()->endOfDay(),
                'weekly' => $cursor->copy()->endOfWeek(),
                'yearly' => $cursor->copy()->endOfYear(),
                default => $cursor->copy()->endOfMonth(),
            };

            $label = match ($period) {
                'daily' => $bucketStart->format('d M Y'),
                'weekly' => 'Wk '.$bucketStart->format('d M').' – '.$bucketEnd->format('d M'),
                'yearly' => $bucketStart->format('Y'),
                default => $bucketStart->format('M Y'),
            };

            $paymentsInBucket = Payment::query()
                ->whereNull('reversed_at')
                ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
                ->whereBetween('paid_at', [$bucketStart, $bucketEnd]);

            $recovered = (float) (clone $paymentsInBucket)->sum('amount');
            $paymentCount = (clone $paymentsInBucket)->count();
            $placed = DebtCase::query()
                ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
                ->whereBetween('created_at', [$bucketStart, $bucketEnd])
                ->count();
            $tracked = DebtCase::query()
                ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
                ->whereNotNull('tracked_at')
                ->whereBetween('tracked_at', [$bucketStart, $bucketEnd])
                ->count();

            $buckets->push([
                'label' => $label,
                'total' => $recovered,
                'payment_count' => $paymentCount,
                'placed' => $placed,
                'tracked' => $tracked,
            ]);

            $cursor = match ($period) {
                'daily' => $cursor->addDay(),
                'weekly' => $cursor->addWeek(),
                'yearly' => $cursor->addYear(),
                default => $cursor->addMonth(),
            };
            $count++;
        }

        return $buckets;
    }

    /** @return array<string, mixed> */
    private function buildTrackingReport($casesQuery, Carbon $from, Carbon $to): array
    {
        $total = (clone $casesQuery)->count();

        $byStatus = collect(TrackingStatus::cases())->map(function (TrackingStatus $status) use ($casesQuery, $total) {
            $q = (clone $casesQuery)->where('tracking_status', $status->value);
            $count = $q->count();
            $owed = (float) $q->sum('amount_owed');

            return [
                'status' => $status,
                'count' => $count,
                'owed' => $owed,
                'percent' => $total > 0 ? round($count / $total * 100, 1) : 0.0,
            ];
        });

        $found = $byStatus->firstWhere('status', TrackingStatus::Found)['count'] ?? 0;
        $inProgress = $byStatus->firstWhere('status', TrackingStatus::InProgress)['count'] ?? 0;
        $pending = $byStatus->firstWhere('status', TrackingStatus::Pending)['count'] ?? 0;
        $unreachable = $byStatus->firstWhere('status', TrackingStatus::Unreachable)['count'] ?? 0;
        $tracked = $found + $inProgress + $unreachable;

        $byInstitution = (clone $casesQuery)
            ->whereNotNull('institution')
            ->selectRaw('institution, count(*) as total, SUM(amount_owed) as owed')
            ->groupBy('institution')
            ->orderByDesc('total')
            ->get();

        $byGraduationYear = (clone $casesQuery)
            ->whereNotNull('graduation_year')
            ->selectRaw('graduation_year, count(*) as total, SUM(amount_owed) as owed')
            ->groupBy('graduation_year')
            ->orderBy('graduation_year')
            ->get();

        $recentTracked = (clone $casesQuery)
            ->with(['tracker', 'beneficiaryCategory'])
            ->whereNotNull('tracked_at')
            ->whereBetween('tracked_at', [$from, $to])
            ->latest('tracked_at')
            ->limit(15)
            ->get();

        return [
            'total' => $total,
            'tracked' => $tracked,
            'found' => $found,
            'in_progress' => $inProgress,
            'pending' => $pending,
            'unreachable' => $unreachable,
            'tracked_rate' => $total > 0 ? round($tracked / $total * 100, 1) : 0.0,
            'found_rate' => $total > 0 ? round($found / $total * 100, 1) : 0.0,
            'byStatus' => $byStatus,
            'byInstitution' => $byInstitution,
            'byGraduationYear' => $byGraduationYear,
            'recentTracked' => $recentTracked,
        ];
    }

    /** @return array<string, mixed> */
    private function buildAgingReport($casesQuery): array
    {
        $today = now()->toDateString();
        $open = (clone $casesQuery)->whereNotIn('status', self::TERMINAL_STATUSES);

        $buckets = collect([
            ['key' => 'current', 'label' => 'Current / Not Yet Due', 'query' => (clone $open)->where(fn ($q) => $q->whereNull('due_date')->orWhereDate('due_date', '>=', $today))],
            ['key' => '1-30', 'label' => '1–30 Days Overdue', 'query' => (clone $open)->whereDate('due_date', '<', $today)->whereDate('due_date', '>=', now()->subDays(30)->toDateString())],
            ['key' => '31-60', 'label' => '31–60 Days Overdue', 'query' => (clone $open)->whereDate('due_date', '<', now()->subDays(30)->toDateString())->whereDate('due_date', '>=', now()->subDays(60)->toDateString())],
            ['key' => '61-90', 'label' => '61–90 Days Overdue', 'query' => (clone $open)->whereDate('due_date', '<', now()->subDays(60)->toDateString())->whereDate('due_date', '>=', now()->subDays(90)->toDateString())],
            ['key' => '90+', 'label' => '90+ Days Overdue (Long-Term)', 'query' => (clone $open)->whereDate('due_date', '<', now()->subDays(90)->toDateString())],
        ])->map(fn (array $b) => [
            'key' => $b['key'],
            'label' => $b['label'],
            'count' => (clone $b['query'])->count(),
            'owed' => (float) (clone $b['query'])->sum('amount_owed'),
        ]);

        $byStatus = collect(CaseStatus::cases())->map(fn (CaseStatus $status) => [
            'status' => $status,
            'count' => (clone $casesQuery)->where('status', $status->value)->count(),
            'owed' => (float) (clone $casesQuery)->where('status', $status->value)->sum('amount_owed'),
        ])->filter(fn (array $row) => $row['count'] > 0)->values();

        $byStage = collect(CaseStage::cases())->map(fn (CaseStage $stage) => [
            'stage' => $stage,
            'count' => (clone $casesQuery)->where('stage', $stage->value)->count(),
            'owed' => (float) (clone $casesQuery)->where('stage', $stage->value)->sum('amount_owed'),
        ]);

        $categories = BeneficiaryCategory::query()->orderBy('sort_order')->get()->keyBy('id');
        $byCategory = (clone $casesQuery)
            ->selectRaw('beneficiary_category_id, count(*) as total, SUM(amount_owed) as owed')
            ->groupBy('beneficiary_category_id')
            ->get()
            ->map(fn ($row) => [
                'name' => $categories[$row->beneficiary_category_id]?->name ?? 'Uncategorised',
                'count' => (int) $row->total,
                'owed' => (float) $row->owed,
            ]);

        return [
            'buckets' => $buckets,
            'byStatus' => $byStatus,
            'byStage' => $byStage,
            'byCategory' => $byCategory,
        ];
    }

    /** @return array<string, mixed> */
    private function buildCollectionsReport($paymentsPeriodQuery, ?string $clientFilter): array
    {
        $byMethod = (clone $paymentsPeriodQuery)
            ->selectRaw('method, count(*) as total, SUM(amount) as amount')
            ->groupBy('method')
            ->orderByDesc('amount')
            ->get()
            ->map(fn ($row) => [
                'method' => ucwords(str_replace('_', ' ', (string) $row->method)),
                'count' => (int) $row->total,
                'amount' => (float) $row->amount,
            ]);

        $plansQuery = PaymentPlan::query()->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter));
        $installmentsQuery = PaymentPlanInstallment::query()
            ->whereHas('plan', fn ($q) => $q->when($clientFilter, fn ($pq) => $pq->where('client_id', $clientFilter)));

        return [
            'byMethod' => $byMethod,
            'activePlansCount' => (clone $plansQuery)->where('status', 'active')->count(),
            'activePlansValue' => (float) (clone $plansQuery)->where('status', 'active')->sum('total_amount'),
            'completedPlansCount' => (clone $plansQuery)->where('status', 'completed')->count(),
            'pendingInstallmentsCount' => (clone $installmentsQuery)->where('status', 'pending')->count(),
            'pendingInstallmentsValue' => (float) (clone $installmentsQuery)->where('status', 'pending')->sum('amount'),
        ];
    }

    /** @return array<string, mixed> */
    private function buildOperationsReport(Carbon $from, Carbon $to, ?string $clientFilter): array
    {
        $commsByChannel = Communication::query()
            ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('channel, count(*) as total')
            ->groupBy('channel')
            ->pluck('total', 'channel');

        $visits = FieldVisit::query()
            ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
            ->whereBetween('scheduled_at', [$from, $to]);

        $tasks = Task::query()
            ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter));

        $legal = LegalMatter::query()
            ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter));

        $docsCount = Document::query()
            ->when($clientFilter, fn ($q) => $q->where('client_id', $clientFilter))
            ->whereIn('category', [
                DocumentCategory::NationalId->value,
                DocumentCategory::Selfie->value,
                DocumentCategory::Agreement->value,
            ])
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return [
            'commsByChannel' => $commsByChannel,
            'commsTotal' => (int) $commsByChannel->sum(),
            'visitsScheduled' => (clone $visits)->where('status', 'scheduled')->count(),
            'visitsCompleted' => (clone $visits)->where('status', 'completed')->count(),
            'visitsTotal' => (clone $visits)->count(),
            'tasksOpen' => (clone $tasks)->whereIn('status', ['open', 'in_progress'])->count(),
            'tasksCompleted' => (clone $tasks)->where('status', 'completed')->count(),
            'tasksOverdue' => (clone $tasks)->whereIn('status', ['open', 'in_progress'])->where('due_at', '<', now())->count(),
            'legalOpen' => (clone $legal)->where('status', 'open')->count(),
            'legalTotal' => (clone $legal)->count(),
            'docsNationalId' => (int) ($docsCount[DocumentCategory::NationalId->value] ?? 0),
            'docsSelfie' => (int) ($docsCount[DocumentCategory::Selfie->value] ?? 0),
            'docsAgreement' => (int) ($docsCount[DocumentCategory::Agreement->value] ?? 0),
        ];
    }

    /** @return array<string, mixed> */
    private function statementData(Client $client): array
    {
        $payments = Payment::withoutGlobalScopes()->where('client_id', $client->id)->whereNull('reversed_at')->latest('paid_at')->get();
        $cases = $client->debtCases()
            ->with('assignee')
            ->withSum(['payments as recovered_sum' => fn ($query) => $query->whereNull('reversed_at')], 'amount')
            ->latest()
            ->get();
        $recovered = (float) $payments->sum('amount');
        $owed = (float) $cases->sum('amount_owed');
        $currency = $cases->first()->currency ?? 'ZMW';

        return [
            'client' => $client,
            'payments' => $payments,
            'cases' => $cases,
            'currency' => $currency,
            'recovered' => $recovered,
            'owed' => $owed,
            'outstanding' => max(0, $owed - $recovered),
            'recoveryRate' => $owed > 0 ? round($recovered / $owed * 100, 1) : 0.0,
            'commission' => round($recovered * (float) $client->commission_rate / 100, 2),
            'monthly' => $payments->groupBy(fn (Payment $payment) => $payment->paid_at?->format('M Y') ?? 'Unknown')
                ->map(fn ($group) => (float) $group->sum('amount')),
        ];
    }
}
