<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $case->debtor_name }} statement</title>
    <style>
        @page { margin: 32px 34px; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10px; color: #1f2a44; margin: 0; }
        .header { width: 100%; border-bottom: 3px solid #ffc20e; padding-bottom: 12px; margin-bottom: 16px; }
        .header td { vertical-align: middle; }
        .logo { height: 46px; }
        .company { text-align: right; color: #55627f; line-height: 1.5; }
        .company strong { display: block; color: #2f4496; font-size: 15px; }
        h1 { font-size: 20px; margin: 0 0 2px; color: #16204f; }
        .muted { color: #55627f; }
        .badge { display: inline-block; padding: 2px 9px; border-radius: 20px; font-size: 8px; text-transform: uppercase; letter-spacing: 0.08em; background: #dbe2f7; color: #28397f; }
        .meta { margin: 14px 0 18px; }
        .meta td { padding: 2px 12px 2px 0; vertical-align: top; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 18px; }
        .kpis td { width: 25%; background: #f3f6fb; border: 1px solid #e0e6f0; border-radius: 4px; padding: 10px; vertical-align: top; }
        .kpis .label { font-size: 8px; text-transform: uppercase; letter-spacing: 0.08em; color: #55627f; }
        .kpis .value { font-size: 15px; font-weight: bold; margin-top: 3px; }
        .value.green { color: #047857; }
        h2 { font-size: 12px; color: #28397f; margin: 18px 0 8px; border-bottom: 1px solid #e0e6f0; padding-bottom: 5px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #2f4496; color: #ffffff; font-size: 8px; text-transform: uppercase; letter-spacing: 0.06em; text-align: left; padding: 6px 7px; }
        table.data td { padding: 6px 7px; border-bottom: 1px solid #e0e6f0; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .right { text-align: right; }
        .green { color: #047857; }
        .red { color: #be123c; }
        .footer { margin-top: 22px; border-top: 1px solid #e0e6f0; padding-top: 8px; color: #55627f; font-size: 8px; }
        .empty { color: #55627f; padding: 10px 0; }
    </style>
</head>
<body>
    @php($logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/falcon-logo.png'))))

    <table class="header">
        <tr>
            <td style="width: 55%;"><img src="{{ $logo }}" alt="{{ config('falcon.company.name') }}" class="logo"></td>
            <td class="company">
                <strong>{{ config('falcon.company.name') }}</strong>
                {{ config('falcon.company.legal') }}<br>
                {{ config('falcon.company.location') }}<br>
                {{ config('falcon.company.email') }}
            </td>
        </tr>
    </table>

    <table style="width: 100%;">
        <tr>
            <td>
                <h1>{{ $case->debtor_name }}</h1>
                <div class="muted">Beneficiary statement &middot; {{ $case->reference }} &middot; generated {{ $generatedAt->toDayDateTimeString() }}</div>
            </td>
            <td class="right">
                <span class="badge">{{ $case->beneficiaryCategory?->name ?? 'Uncategorised' }}</span>
                <span class="badge">{{ $case->status->label() }}</span>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td><strong>Client</strong><br><span class="muted">{{ $client?->name }}</span></td>
            <td><strong>Phone</strong><br><span class="muted">{{ $case->debtor_phone ?: '—' }}</span></td>
            <td><strong>Email</strong><br><span class="muted">{{ $case->debtor_email ?: '—' }}</span></td>
            <td><strong>National ID</strong><br><span class="muted">{{ $case->debtor_national_id ?: '—' }}</span></td>
            <td><strong>Due date</strong><br><span class="muted">{{ $case->due_date?->toFormattedDateString() ?? '—' }}</span></td>
        </tr>
    </table>

    <table class="kpis">
        <tr>
            <td>
                <div class="label">Amount owed</div>
                <div class="value">{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</div>
            </td>
            <td>
                <div class="label">Recovered</div>
                <div class="value green">{{ $case->currency }} {{ number_format($recovered, 2) }}</div>
                <div class="muted">{{ $recoveryRate }}% recovery rate</div>
            </td>
            <td>
                <div class="label">Outstanding</div>
                <div class="value">{{ $case->currency }} {{ number_format($outstanding, 2) }}</div>
            </td>
            <td>
                <div class="label">Ageing</div>
                <div class="value">{{ $case->agingLabel() }}</div>
                <div class="muted">{{ $case->daysOverdue() > 0 ? $case->daysOverdue().' days overdue' : 'Not overdue' }}</div>
            </td>
        </tr>
    </table>

    <h2>Beneficiary details</h2>
    <table class="data">
        <tr><th style="width: 18%;">Address</th><td>{{ $case->debtor_address ?: '—' }}</td></tr>
        <tr><th>Notes</th><td>{{ $case->notes ?: '—' }}</td></tr>
        <tr><th>Date of default</th><td>{{ $case->date_of_default?->toFormattedDateString() ?? '—' }}</td></tr>
    </table>

    <h2>Payment history</h2>
    @if ($payments->isEmpty())
        <p class="empty">No payments have been recorded against this beneficiary yet.</p>
    @else
        <table class="data">
            <thead>
                <tr><th>Date</th><th>Receipt</th><th>Method</th><th class="right">Amount</th></tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ $payment->paid_at?->toFormattedDateString() }}</td>
                        <td>{{ $payment->receipt_number }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $payment->method)) }}</td>
                        <td class="right green">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($plan)
        <h2>Payment plan</h2>
        <p class="muted">
            {{ $case->currency }} {{ number_format((float) $plan->installment_amount, 2) }} per {{ $plan->frequency }}
            from {{ $plan->start_date?->toFormattedDateString() }} &middot; {{ ucfirst($plan->status) }}
        </p>
        <table class="data">
            <thead><tr><th>Due</th><th>Status</th><th class="right">Amount</th></tr></thead>
            <tbody>
                @foreach ($plan->installments as $installment)
                    <tr>
                        <td>{{ $installment->due_date?->toFormattedDateString() }}</td>
                        <td>{{ ucfirst($installment->status) }}</td>
                        <td class="right">{{ $case->currency }} {{ number_format((float) $installment->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        This statement was generated from the {{ config('falcon.company.name') }} portal on {{ $generatedAt->toDayDateTimeString() }}.
        Figures reflect records available at that time and may exclude transactions still being processed.
    </div>
</body>
</html>
