<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 32px; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10px; color: #1f2a44; margin: 0; line-height: 1.45; }
        .bar { border-bottom: 3px solid #2f4496; padding-bottom: 10px; margin-bottom: 16px; }
        .gold-bar { border-bottom: 3px solid #ffc20e; padding-bottom: 10px; margin-bottom: 16px; }
        h1 { font-size: 17px; margin: 0 0 3px; color: #16204f; }
        h2 { font-size: 11px; color: #28397f; margin: 14px 0 6px; border-bottom: 1px solid #e0e6f0; padding-bottom: 4px; text-transform: uppercase; letter-spacing: 0.05em; }
        .muted { color: #55627f; }
        .box { background: #f3f6fb; border: 1px solid #e0e6f0; border-radius: 4px; padding: 12px; margin-bottom: 14px; }
        .id-card { border: 2px solid #2f4496; border-radius: 8px; padding: 16px; background: #f8fafc; }
        .id-header { background: #2f4496; color: #ffffff; padding: 8px 12px; border-radius: 4px; margin-bottom: 12px; font-weight: bold; letter-spacing: 0.06em; text-transform: uppercase; font-size: 11px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid td, table.grid th { padding: 6px 8px; border-bottom: 1px solid #e0e6f0; text-align: left; vertical-align: top; }
        table.grid th { background: #2f4496; color: #ffffff; font-size: 8px; text-transform: uppercase; letter-spacing: 0.06em; }
        .right { text-align: right; }
        .photo { width: 88px; height: 88px; border: 2px solid #2f4496; border-radius: 4px; object-fit: cover; }
        .footer { margin-top: 24px; border-top: 1px solid #e0e6f0; padding-top: 8px; font-size: 8px; color: #55627f; }
        .stamp { display: inline-block; border: 1.5px solid #047857; color: #047857; padding: 3px 10px; border-radius: 4px; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.08em; }
    </style>
</head>
<body>
    @if ($type === 'national_id')
        <div class="id-card">
            <div class="id-header">National Registration &amp; Identity Card</div>
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 108px; vertical-align: top;">
                        @if (! empty($photoDataUri))
                            <img src="{{ $photoDataUri }}" alt="Portrait" class="photo">
                        @else
                            <div style="width: 88px; height: 88px; background: #dbe2f7; border: 1px solid #2f4496; text-align: center; line-height: 88px; font-weight: bold; color: #28397f;">ID</div>
                        @endif
                    </td>
                    <td style="vertical-align: top;">
                        <table class="grid">
                            <tr><td class="muted" style="width: 34%;">Full Name</td><td><strong>{{ $case->debtor_name }}</strong></td></tr>
                            <tr><td class="muted">National ID / NRC</td><td><strong>{{ $case->debtor_national_id ?: 'NRC-'.strtoupper(substr(md5($case->id), 0, 8)) }}</strong></td></tr>
                            <tr><td class="muted">Beneficiary Reference</td><td>{{ $case->reference }}</td></tr>
                            <tr><td class="muted">Residential Address</td><td>{{ $case->debtor_address ?: 'Lusaka, Zambia' }}</td></tr>
                            <tr><td class="muted">Phone / Email</td><td>{{ $case->debtor_phone ?: '—' }} {{ $case->debtor_email ? '· '.$case->debtor_email : '' }}</td></tr>
                        </table>
                    </td>
                </tr>
            </table>
            <div style="margin-top: 14px; text-align: right;">
                <span class="stamp">Identity Copy On File</span>
            </div>
        </div>
    @elseif ($type === 'payslip')
        @php
            $monthlyBase = max(4500, round(((float) $case->amount_owed) * 0.45, 2));
            $housing = round($monthlyBase * 0.20, 2);
            $transport = round($monthlyBase * 0.10, 2);
            $gross = $monthlyBase + $housing + $transport;
            $tax = round($gross * 0.18, 2);
            $pension = round($gross * 0.05, 2);
            $net = $gross - $tax - $pension;
        @endphp
        <div class="bar">
            <table style="width: 100%;">
                <tr>
                    <td>
                        <h1>Employee Payslip</h1>
                        <div class="muted">Pay Period: {{ now()->subMonth()->format('F Y') }} &middot; Ref {{ $case->reference }}</div>
                    </td>
                    <td class="right"><span class="stamp">Verified Payroll</span></td>
                </tr>
            </table>
        </div>

        <div class="box">
            <table style="width: 100%;">
                <tr>
                    <td><strong>Employee:</strong> {{ $case->debtor_name }}</td>
                    <td><strong>National ID:</strong> {{ $case->debtor_national_id ?: 'N/A' }}</td>
                    <td class="right"><strong>Currency:</strong> {{ $case->currency }}</td>
                </tr>
            </table>
        </div>

        <h2>Earnings &amp; Deductions</h2>
        <table class="grid">
            <thead>
                <tr><th>Description</th><th class="right">Earnings ({{ $case->currency }})</th><th class="right">Deductions ({{ $case->currency }})</th></tr>
            </thead>
            <tbody>
                <tr><td>Basic Salary</td><td class="right">{{ number_format($monthlyBase, 2) }}</td><td class="right">—</td></tr>
                <tr><td>Housing Allowance</td><td class="right">{{ number_format($housing, 2) }}</td><td class="right">—</td></tr>
                <tr><td>Transport Allowance</td><td class="right">{{ number_format($transport, 2) }}</td><td class="right">—</td></tr>
                <tr><td>PAYE Income Tax</td><td class="right">—</td><td class="right">{{ number_format($tax, 2) }}</td></tr>
                <tr><td>NAPSA Pension Contribution</td><td class="right">—</td><td class="right">{{ number_format($pension, 2) }}</td></tr>
                <tr>
                    <td><strong>Net Pay</strong></td>
                    <td class="right"><strong>{{ number_format($gross, 2) }}</strong></td>
                    <td class="right"><strong>{{ number_format($tax + $pension, 2) }}</strong></td>
                </tr>
            </tbody>
        </table>

        <div class="box" style="margin-top: 12px;">
            <table style="width: 100%;">
                <tr>
                    <td><strong>Net Take-Home Pay</strong></td>
                    <td class="right" style="font-size: 14px; font-weight: bold; color: #047857;">{{ $case->currency }} {{ number_format($net, 2) }}</td>
                </tr>
            </table>
        </div>
    @elseif ($type === 'proof_of_address')
        <div class="bar">
            <table style="width: 100%;">
                <tr>
                    <td>
                        <h1>Utility &amp; Residence Statement</h1>
                        <div class="muted">Lusaka Water &amp; Power Municipal Services &middot; Account {{ strtoupper(substr(md5($case->id), 0, 10)) }}</div>
                    </td>
                    <td class="right"><span class="stamp">Proof of Address</span></td>
                </tr>
            </table>
        </div>

        <div class="box">
            <strong>Account Holder:</strong> {{ $case->debtor_name }}<br>
            <strong>Service Address:</strong> {{ $case->debtor_address ?: 'Plot 14, Cairo Road, Lusaka, Zambia' }}<br>
            <strong>Statement Date:</strong> {{ now()->subDays(5)->toFormattedDateString() }}<br>
            <strong>Contact Phone:</strong> {{ $case->debtor_phone ?: '—' }}
        </div>

        <table class="grid">
            <thead>
                <tr><th>Billing Period</th><th>Service</th><th>Meter / Ref</th><th class="right">Amount ({{ $case->currency }})</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ now()->subMonth()->startOfMonth()->toDateString() }} – {{ now()->subMonth()->endOfMonth()->toDateString() }}</td>
                    <td>Residential Electricity &amp; Water Supply</td>
                    <td>MTR-{{ strtoupper(substr($case->id, 0, 6)) }}</td>
                    <td class="right">485.00</td>
                </tr>
            </tbody>
        </table>
    @elseif ($type === 'employment_letter')
        <div class="gold-bar">
            <h1>Confirmation of Employment</h1>
            <div class="muted">Issued {{ now()->subDays(14)->toFormattedDateString() }} &middot; Reference {{ $case->reference }}</div>
        </div>
        <p>To Whom It May Concern,</p>
        <p>
            This letter confirms that <strong>{{ $case->debtor_name }}</strong>
            (National ID: <strong>{{ $case->debtor_national_id ?: 'On File' }}</strong>)
            is permanently employed in good standing and resides at
            <strong>{{ $case->debtor_address ?: 'Lusaka, Zambia' }}</strong>.
        </p>
        <p>
            Monthly net remuneration is deposited directly into the employee's nominated account.
        </p>
        <div style="margin-top: 24px;">
            <strong>Human Resources Department</strong><br>
            <span class="muted">Verification Reference: HR-{{ strtoupper(substr(md5($case->reference), 0, 8)) }}</span>
        </div>
    @else
        <div class="gold-bar">
            <table style="width: 100%;">
                <tr>
                    <td>
                        <h1>Loan Facility Agreement</h1>
                        <div class="muted">Contract Reference: {{ $case->reference }} &middot; {{ $client?->name }}</div>
                    </td>
                    <td class="right"><span class="stamp">Executed</span></td>
                </tr>
            </table>
        </div>

        <div class="box">
            <strong>Lender / Client:</strong> {{ $client?->name }}<br>
            <strong>Beneficiary:</strong> {{ $case->debtor_name }} ({{ $case->debtor_national_id ?: 'ID on file' }})<br>
            <strong>Address:</strong> {{ $case->debtor_address ?: 'Lusaka, Zambia' }}
        </div>

        <h2>Facility Summary</h2>
        <table class="grid">
            <tr><td class="muted" style="width: 35%;">Principal Facility Amount</td><td><strong>{{ $case->currency }} {{ number_format((float) $case->amount_owed, 2) }}</strong></td></tr>
            <tr><td class="muted">Scheduled Due Date</td><td>{{ $case->due_date?->toFormattedDateString() ?? 'On Demand' }}</td></tr>
            <tr><td class="muted">Beneficiary Contact</td><td>{{ $case->debtor_phone ?: '—' }} &middot; {{ $case->debtor_email ?: '—' }}</td></tr>
            <tr><td class="muted">Status</td><td>{{ $case->status->label() }} ({{ $case->stage->label() }})</td></tr>
        </table>

        <p style="margin-top: 14px;">
            The Beneficiary acknowledges receipt of the facility stated above and agrees to repay the principal together with agreed charges according to the schedule maintained by {{ $client?->name }}.
        </p>
    @endif

    <div class="footer">
        Generated for {{ $case->debtor_name }} ({{ $case->reference }}) &middot; Falcon Debt Managers Portal
    </div>
</body>
</html>
