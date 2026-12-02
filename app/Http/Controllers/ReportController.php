<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\DebtCase;
use App\Models\FieldVisit;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\Task;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $cases = DebtCase::query();
        $payments = Payment::query()->whereNull('reversed_at');

        $totalOwed = (float) (clone $cases)->sum('amount_owed');
        $recovered = (float) (clone $payments)->sum('amount');
        $openCases = (clone $cases)->whereNotIn('status', ['paid', 'closed_unrecoverable', 'closed_withdrawn'])->count();

        $monthly = collect(range(5, 0))->map(function (int $monthsBack) use ($payments) {
            $start = now()->startOfMonth()->subMonths($monthsBack);
            $total = (float) (clone $payments)->whereBetween('paid_at', [$start, $start->copy()->endOfMonth()])->sum('amount');

            return ['label' => $start->format('M Y'), 'total' => $total];
        });

        $clientRows = collect();

        if ($user->isFalcon()) {
            $clientRows = Client::query()
                ->withCount(['debtCases'])
                ->orderBy('name')
                ->get()
                ->map(function (Client $client) {
                    $owed = (float) $client->debtCases()->sum('amount_owed');
                    $recovered = (float) Payment::withoutGlobalScopes()->where('client_id', $client->id)->whereNull('reversed_at')->sum('amount');

                    return [
                        'client' => $client,
                        'cases' => $client->debt_cases_count,
                        'owed' => $owed,
                        'recovered' => $recovered,
                        'rate' => $owed > 0 ? round($recovered / $owed * 100, 1) : 0,
                        'commission' => round($recovered * (float) $client->commission_rate / 100, 2),
                    ];
                });
        }

        return view('reports.index', [
            'totalOwed' => $totalOwed,
            'recovered' => $recovered,
            'recoveryRate' => $totalOwed > 0 ? round($recovered / $totalOwed * 100, 1) : 0,
            'openCases' => $openCases,
            'overdueTasks' => Task::query()->whereIn('status', ['open', 'in_progress'])->where('due_at', '<', now())->count(),
            'upcomingVisits' => FieldVisit::query()->where('status', 'scheduled')->where('scheduled_at', '>=', now())->count(),
            'activePlans' => PaymentPlan::query()->where('status', 'active')->count(),
            'monthly' => $monthly,
            'clientRows' => $clientRows,
            'recentPayments' => Payment::query()->with('debtCase')->whereNull('reversed_at')->latest('paid_at')->limit(10)->get(),
        ]);
    }

    public function exportCases(Request $request)
    {
        $cases = DebtCase::query()->with('client')->orderBy('reference')->get();

        return response()->streamDownload(function () use ($cases) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Client', 'Debtor', 'Amount owed', 'Currency', 'Status', 'Stage', 'Assigned', 'Recovered', 'Recovery %', 'Created']);

            foreach ($cases as $case) {
                fputcsv($out, [
                    $case->reference,
                    $case->client?->name,
                    $case->debtor_name,
                    $case->amount_owed,
                    $case->currency,
                    $case->status->value,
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
        $payments = Payment::query()->with(['debtCase', 'client'])->latest('paid_at')->get();

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Receipt', 'Date', 'Client', 'Case', 'Amount', 'Currency', 'Method', 'Reference', 'Status', 'Remitted']);

            foreach ($payments as $payment) {
                fputcsv($out, [
                    $payment->receipt_number,
                    $payment->paid_at?->toDateString(),
                    $payment->client?->name,
                    $payment->debtCase?->reference,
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
