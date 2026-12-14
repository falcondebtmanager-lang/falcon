<?php

namespace App\Http\Controllers;

use App\Enums\TrackingStatus;
use App\Models\AuditLog;
use App\Models\BeneficiaryCategory;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\FieldVisit;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\PaymentPlanInstallment;
use App\Models\Task;
use App\Models\UploadBatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function home()
    {
        return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $statusCounts = DebtCase::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentCases = DebtCase::query()->with('client')->latest()->limit(6)->get();
        $recentBatches = UploadBatch::query()->with(['client', 'uploader'])->latest()->limit(6)->get();

        $terminalStatuses = ['paid', 'closed_unrecoverable', 'closed_withdrawn'];

        $recoveredThisMonthByCurrency = Payment::query()
            ->whereNull('reversed_at')
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('currency, COALESCE(SUM(amount), 0) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency')
            ->map(fn ($total) => (float) $total)
            ->all();

        $recoveredTotalByCurrency = Payment::query()
            ->whereNull('reversed_at')
            ->selectRaw('currency, COALESCE(SUM(amount), 0) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency')
            ->map(fn ($total) => (float) $total)
            ->all();

        $owedByCurrency = DebtCase::query()
            ->selectRaw('currency, COALESCE(SUM(amount_owed), 0) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency')
            ->map(fn ($total) => (float) $total)
            ->all();

        $outstandingByCurrency = collect(array_keys($owedByCurrency))
            ->merge(array_keys($recoveredTotalByCurrency))
            ->unique()
            ->sort()
            ->mapWithKeys(fn (string $ccy) => [
                $ccy => max(0.0, ($owedByCurrency[$ccy] ?? 0.0) - ($recoveredTotalByCurrency[$ccy] ?? 0.0)),
            ])
            ->all();

        $trackingRaw = DebtCase::query()
            ->selectRaw('tracking_status, count(*) as total')
            ->groupBy('tracking_status')
            ->pluck('total', 'tracking_status');

        $trackingPending = (int) ($trackingRaw[TrackingStatus::Pending->value] ?? 0);
        $trackingInProgress = (int) ($trackingRaw[TrackingStatus::InProgress->value] ?? 0);
        $trackingFound = (int) ($trackingRaw[TrackingStatus::Found->value] ?? 0);
        $trackingUnreachable = (int) ($trackingRaw[TrackingStatus::Unreachable->value] ?? 0);
        $trackingTracked = $trackingInProgress + $trackingFound + $trackingUnreachable;
        $trackingTotal = $trackingPending + $trackingTracked;

        $data = [
            'statusCounts' => $statusCounts,
            'trackingCounts' => [
                'total' => $trackingTotal,
                'tracked' => $trackingTracked,
                'found' => $trackingFound,
                'in_progress' => $trackingInProgress,
                'pending' => $trackingPending,
                'unreachable' => $trackingUnreachable,
                'tracked_rate' => $trackingTotal > 0 ? round($trackingTracked / $trackingTotal * 100, 1) : 0.0,
                'found_rate' => $trackingTotal > 0 ? round($trackingFound / $trackingTotal * 100, 1) : 0.0,
            ],
            'recentCases' => $recentCases,
            'recentBatches' => $recentBatches,
            'totalCases' => DebtCase::query()->count(),
            'openCases' => DebtCase::query()->whereNotIn('status', $terminalStatuses)->count(),
            'recoveredThisMonth' => (float) array_sum($recoveredThisMonthByCurrency),
            'recoveredTotal' => (float) array_sum($recoveredTotalByCurrency),
            'recoveredThisMonthByCurrency' => $recoveredThisMonthByCurrency,
            'recoveredTotalByCurrency' => $recoveredTotalByCurrency,
            'outstandingByCurrency' => $outstandingByCurrency,
            'overdueTasks' => Task::query()->whereIn('status', ['open', 'in_progress'])->where('due_at', '<', now())->count(),
            'myTasks' => Task::query()->where('assigned_to', $user->id)->whereIn('status', ['open', 'in_progress'])->count(),
            'upcomingVisits' => FieldVisit::query()->where('status', 'scheduled')->where('scheduled_at', '>=', now())->count(),
            'activePlans' => PaymentPlan::query()->where('status', 'active')->count(),
            'recentPayments' => Payment::query()->with('debtCase')->whereNull('reversed_at')->latest('paid_at')->limit(6)->get(),
        ];

        if ($user->isFalcon()) {
            $data['clientCount'] = Client::query()->count();
            $data['userCount'] = User::query()->count();
            $data['activeClientCount'] = Client::query()->where('status', 'active')->count();
            $data['recentAudit'] = AuditLog::query()->with('user')->latest('created_at')->limit(8)->get();
        } else {
            $data['client'] = $user->client;
            $today = now()->toDateString();
            $openQuery = DebtCase::query()->whereNotIn('status', $terminalStatuses);

            $data['inArrearsCount'] = (clone $openQuery)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today)
                ->count();

            $data['agingBreakdown'] = [
                'current' => (clone $openQuery)->where(fn ($q) => $q->whereNull('due_date')->orWhereDate('due_date', '>=', $today))->count(),
                '1-30' => (clone $openQuery)->whereDate('due_date', '<', $today)->whereDate('due_date', '>=', now()->subDays(30)->toDateString())->count(),
                '31-60' => (clone $openQuery)->whereDate('due_date', '<', now()->subDays(30)->toDateString())->whereDate('due_date', '>=', now()->subDays(60)->toDateString())->count(),
                '61-90' => (clone $openQuery)->whereDate('due_date', '<', now()->subDays(60)->toDateString())->whereDate('due_date', '>=', now()->subDays(90)->toDateString())->count(),
                '90+' => (clone $openQuery)->whereDate('due_date', '<', now()->subDays(90)->toDateString())->count(),
            ];

            $data['nextInstallments'] = PaymentPlanInstallment::query()
                ->with('plan.debtCase')
                ->where('status', 'pending')
                ->whereHas('plan', fn ($q) => $q->where('status', 'active'))
                ->orderBy('due_date')
                ->limit(5)
                ->get();
            $data['nextPaymentDue'] = $data['nextInstallments']->first();

            $data['recoveryTrend'] = collect(range(5, 0))->map(function (int $monthsBack) {
                $start = now()->startOfMonth()->subMonths($monthsBack);
                $byCurrency = Payment::query()
                    ->whereNull('reversed_at')
                    ->whereBetween('paid_at', [$start, $start->copy()->endOfMonth()])
                    ->selectRaw('currency, COALESCE(SUM(amount), 0) as total')
                    ->groupBy('currency')
                    ->pluck('total', 'currency')
                    ->map(fn ($total) => (float) $total)
                    ->all();

                return ['label' => $start->format('M Y'), 'byCurrency' => $byCurrency];
            });

            $data['topOverdueBeneficiaries'] = (clone $openQuery)
                ->with('beneficiaryCategory')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today)
                ->orderBy('due_date')
                ->orderByDesc('amount_owed')
                ->limit(5)
                ->get();

            $categories = $user->client
                ? BeneficiaryCategory::query()
                    ->availableTo($user->client_id)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                : collect();

            $categoryCounts = DebtCase::query()
                ->whereNotNull('beneficiary_category_id')
                ->selectRaw('beneficiary_category_id, count(*) as total')
                ->groupBy('beneficiary_category_id')
                ->pluck('total', 'beneficiary_category_id');

            $data['categoryBreakdown'] = $categories
                ->map(fn (BeneficiaryCategory $category) => [
                    'category' => $category,
                    'count' => (int) ($categoryCounts[$category->id] ?? 0),
                ])
                ->sortByDesc('count')
                ->values();

            $data['topOutstanding'] = (clone $openQuery)
                ->with('beneficiaryCategory')
                ->orderByDesc('amount_owed')
                ->limit(5)
                ->get();

            $data['outstandingTotal'] = (float) array_sum($outstandingByCurrency);
        }

        return view('dashboard', $data);
    }
}
