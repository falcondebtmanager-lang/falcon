<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $client->name }} statement</title>
    <style>
        @page { margin: 32px 34px; }
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 10px;
            color: #1f2a44;
            margin: 0;
        }
        .header { width: 100%; border-bottom: 3px solid #ffc20e; padding-bottom: 12px; margin-bottom: 16px; }
        .header td { vertical-align: middle; }
        .logo { height: 46px; }
        .company { text-align: right; color: #55627f; line-height: 1.5; }
        .company strong { display: block; color: #2f4496; font-size: 15px; }
        h1 { font-size: 20px; margin: 0 0 2px; color: #16204f; }
        .muted { color: #55627f; }
        .badge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 20px;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            background: #dbe2f7;
            color: #28397f;
        }
        .meta { margin: 14px 0 18px; }
        .meta td { padding: 2px 12px 2px 0; vertical-align: top; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 18px; }
        .kpis td {
            width: 25%;
            background: #f3f6fb;
            border: 1px solid #e0e6f0;
            border-radius: 4px;
            padding: 10px;
            vertical-align: top;
        }
        .kpis .label { font-size: 8px; text-transform: uppercase; letter-spacing: 0.08em; color: #55627f; }
        .kpis .value { font-size: 15px; font-weight: bold; margin-top: 3px; }
        .value.green { color: #047857; }
        h2 { font-size: 12px; color: #28397f; margin: 18px 0 8px; border-bottom: 1px solid #e0e6f0; padding-bottom: 5px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th {
            background: #2f4496;
            color: #ffffff;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            text-align: left;
            padding: 6px 7px;
        }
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
            <td style="width: 55%;">
                <img src="{{ $logo }}" alt="Falcon" class="logo">
            </td>
            <td class="company">
                <strong>Falcon Debt Managers</strong>
                Bailiffs &amp; Auctioneers Limited<br>
                Lusaka, Zambia<br>
                noreply@falcondebtmanagers.com
            </td>
        </tr>
    </table>

    <table style="width: 100%;">
        <tr>
            <td>
                <h1>{{ $client->name }}</h1>
                <div class="muted">Client statement &middot; generated {{ now()->toDayDateTimeString() }}</div>
            </td>
            <td class="right"><span class="badge">{{ ucfirst($client->status) }}</span></td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td><strong>Registration</strong><br><span class="muted">{{ $client->registration_number ?: '—' }}</span></td>
            <td><strong>Contact</strong><br><span class="muted">{{ $client->contact_name ?: '—' }}</span></td>
            <td><strong>Email</strong><br><span class="muted">{{ $client->contact_email ?: '—' }}</span></td>
            <td><strong>Phone</strong><br><span class="muted">{{ $client->contact_phone ?: '—' }}</span></td>
            <td><strong>Commission rate</strong><br><span class="muted">{{ $client->commission_rate }}%</span></td>
        </tr>
    </table>

    <table class="kpis">
        <tr>
            <td>
                <div class="label">Beneficiaries</div>
                <div class="value">{{ number_format($cases->count()) }}</div>
            </td>
            <td>
                <div class="label">Amount placed</div>
                <div class="value">{{ $currency }} {{ number_format($owed, 2) }}</div>
            </td>
            <td>
                <div class="label">Recovered</div>
                <div class="value green">{{ $currency }} {{ number_format($recovered, 2) }}</div>
                <div class="muted">{{ $recoveryRate }}% recovery rate</div>
            </td>
            <td>
                <div class="label">Outstanding</div>
                <div class="value">{{ $currency }} {{ number_format($outstanding, 2) }}</div>
            </td>
        </tr>
    </table>

    <h2>Beneficiary cases</h2>
    @if ($cases->isEmpty())
        <p class="empty">No beneficiaries placed for this client.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Beneficiary</th>
                    <th>Stage</th>
                    <th>Status</th>
                    <th class="right">Owed</th>
                    <th class="right">Recovered</th>
                    <th class="right">Outstanding</th>
                    <th>Owner</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cases as $case)
                    @php($caseRecovered = (float) ($case->recovered_sum ?? 0))
                    @php($caseOutstanding = max(0, (float) $case->amount_owed - $caseRecovered))
                    <tr>
                        <td>{{ $case->reference }}</td>
                        <td>{{ $case->debtor_name }}</td>
                        <td>{{ $case->stage->label() }}</td>
                        <td>{{ $case->status->label() }}</td>
                        <td class="right">{{ number_format((float) $case->amount_owed, 2) }}</td>
                        <td class="right green">{{ number_format($caseRecovered, 2) }}</td>
                        <td class="right">{{ number_format($caseOutstanding, 2) }}</td>
                        <td>{{ $case->assignee?->name ?? 'Unassigned' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Payment history</h2>
    @if ($payments->isEmpty())
        <p class="empty">No payments recorded for this client.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>Receipt</th>
                    <th>Date</th>
                    <th>Case</th>
                    <th>Method</th>
                    <th class="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ $payment->receipt_number ?: '—' }}</td>
                        <td>{{ $payment->paid_at?->toFormattedDateString() }}</td>
                        <td>{{ $payment->debtCase?->reference ?: '—' }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $payment->method)) }}</td>
                        <td class="right green">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Commission earned at {{ $client->commission_rate }}%: {{ $currency }} {{ number_format($commission, 2) }}
        &middot; Statement generated for {{ $client->name }} on {{ now()->toDayDateTimeString() }}.
    </div>
</body>
</html>
