<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Falcon Portfolio Report ({{ ucfirst($period) }})</title>
    <style>
        @page { margin: 28px 32px; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 9.5px; color: #1f2a44; margin: 0; line-height: 1.4; }
        .header { border-bottom: 3px solid #2f4496; padding-bottom: 10px; margin-bottom: 16px; }
        h1 { font-size: 16px; margin: 0 0 3px; color: #16204f; }
        h2 { font-size: 11px; color: #28397f; margin: 16px 0 6px; border-bottom: 1px solid #e0e6f0; padding-bottom: 3px; text-transform: uppercase; letter-spacing: 0.05em; }
        .muted { color: #55627f; }
        table.kpis { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.kpis td { width: 25%; border: 1px solid #e0e6f0; background: #f8fafc; padding: 8px; vertical-align: top; }
        .kpi-lbl { font-size: 7.5px; text-transform: uppercase; color: #55627f; font-weight: bold; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #16204f; margin-top: 2px; }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.grid th { background: #2f4496; color: #ffffff; padding: 6px 8px; text-align: left; font-size: 8px; text-transform: uppercase; letter-spacing: 0.04em; }
        table.grid td { padding: 5px 8px; border-bottom: 1px solid #e0e6f0; }
        .right { text-align: right; }
        .footer { margin-top: 20px; border-top: 1px solid #e0e6f0; padding-top: 8px; font-size: 8px; color: #55627f; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $activeClient?->name ?? 'Falcon Portfolio' }} &mdash; {{ ucfirst($period) }} Recovery &amp; Tracking Report</h1>
        <div class="muted">
            Period: {{ $from->toFormattedDateString() }} to {{ $to->toFormattedDateString() }}
            &middot; Generated {{ now()->toDayDateTimeString() }}
        </div>
    </div>

    <table class="kpis">
        <tr>
            <td><div class="kpi-lbl">Total Portfolio Owed</div><div class="kpi-val">{{ $currency }} {{ number_format($totalOwed, 2) }}</div></td>
            <td><div class="kpi-lbl">Recovered (Period)</div><div class="kpi-val">{{ $currency }} {{ number_format($recoveredInPeriod, 2) }}</div></td>
            <td><div class="kpi-lbl">Recovered (All-Time)</div><div class="kpi-val">{{ $currency }} {{ number_format($recovered, 2) }} ({{ $recoveryRate }}%)</div></td>
            <td><div class="kpi-lbl">Outstanding Balance</div><div class="kpi-val">{{ $currency }} {{ number_format($outstanding, 2) }}</div></td>
        </tr>
        <tr>
            <td><div class="kpi-lbl">Total Beneficiaries</div><div class="kpi-val">{{ number_format($totalCases) }} ({{ number_format($openCases) }} open)</div></td>
            <td><div class="kpi-lbl">Tracked Beneficiaries</div><div class="kpi-val">{{ number_format($trackingReport['tracked']) }} ({{ $trackingReport['tracked_rate'] }}%)</div></td>
            <td><div class="kpi-lbl">Found / Located</div><div class="kpi-val">{{ number_format($trackingReport['found']) }} ({{ $trackingReport['found_rate'] }}%)</div></td>
            <td><div class="kpi-lbl">Pending / Unreachable</div><div class="kpi-val">{{ number_format($trackingReport['pending']) }} / {{ number_format($trackingReport['unreachable']) }}</div></td>
        </tr>
    </table>

    <h2>{{ ucfirst($period) }} Recovery &amp; Activity Breakdown</h2>
    <table class="grid">
        <thead>
            <tr>
                <th>Period</th>
                <th class="right">Recovered ({{ $currency }})</th>
                <th class="right">Payments</th>
                <th class="right">Placed</th>
                <th class="right">Tracked</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($timeSeries as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="right">{{ number_format($row['total'], 2) }}</td>
                    <td class="right">{{ number_format($row['payment_count']) }}</td>
                    <td class="right">{{ number_format($row['placed']) }}</td>
                    <td class="right">{{ number_format($row['tracked']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Beneficiary Tracking Summary</h2>
    <table class="grid">
        <thead>
            <tr>
                <th>Tracking Status</th>
                <th class="right">Beneficiaries</th>
                <th class="right">Share</th>
                <th class="right">Amount Owed ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($trackingReport['byStatus'] as $row)
                <tr>
                    <td>{{ $row['status']->label() }}</td>
                    <td class="right">{{ number_format($row['count']) }}</td>
                    <td class="right">{{ $row['percent'] }}%</td>
                    <td class="right">{{ number_format($row['owed'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Portfolio Ageing</h2>
    <table class="grid">
        <thead>
            <tr>
                <th>Ageing Bucket</th>
                <th class="right">Open Beneficiaries</th>
                <th class="right">Exposure ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($agingReport['buckets'] as $bucket)
                <tr>
                    <td>{{ $bucket['label'] }}</td>
                    <td class="right">{{ number_format($bucket['count']) }}</td>
                    <td class="right">{{ number_format($bucket['owed'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Falcon Debt Managers Portal &middot; Confidential Client Report
    </div>
</body>
</html>
