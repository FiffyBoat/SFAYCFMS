<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $reportTitle }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        body { font-family: system-ui, -apple-system, Arial, sans-serif; color: #0f172a; margin: 32px; line-height: 1.5; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #065f46; padding-bottom: 14px; }
        .brand { font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #047857; margin: 0; }
        h1 { margin: 4px 0 0; font-size: 24px; }
        .meta { color: #475569; margin: 4px 0 0; font-size: 14px; }
        .btn { background: #047857; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font-weight: 600; cursor: pointer; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin: 24px 0; }
        .card { border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px; background: #f8fafc; }
        .label { font-size: 12px; color: #64748b; }
        .value { font-size: 20px; font-weight: 700; margin-top: 6px; font-variant-numeric: tabular-nums; }
        .sub { font-size: 11px; color: #64748b; margin-top: 4px; }
        h2 { margin-top: 28px; font-size: 16px; color: #0f172a; page-break-after: avoid; }
        table { border-collapse: collapse; width: 100%; margin-top: 10px; font-variant-numeric: tabular-nums; }
        th, td { text-align: left; padding: 9px 10px; border-bottom: 1px solid #e2e8f0; font-size: 13px; }
        th { font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; background: #f8fafc; }
        .num { text-align: right; }
        tfoot td { font-weight: 700; border-top: 2px solid #cbd5e1; border-bottom: 0; }
        @media print {
            body { margin: 12px; }
            .no-print { display: none; }
            .grid { gap: 8px; }
            .card { padding: 10px; background: #fff; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <p class="brand">St. Francis of Assisi Youth Choir</p>
            <h1>{{ $reportTitle }}</h1>
            <p class="meta">{{ $start->format('d M Y') }} – {{ $end->format('d M Y') }}</p>
        </div>
        <div class="no-print">
            <button class="btn" onclick="window.print()" type="button">Print / Save as PDF</button>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="label">Total period income (earned)</div>
            <div class="value">GH₵ {{ number_format($income, 2) }}</div>
            <div class="sub">Dues: GH₵ {{ number_format($duesIncome, 2) }} · Other: GH₵ {{ number_format($otherIncome, 2) }} · Events: GH₵ {{ number_format($eventIncome, 2) }}<br>Cash collected: GH₵ {{ number_format($cashInflow, 2) }} · Advance held: GH₵ {{ number_format($prepaidAdvanceHeld, 2) }}</div>
        </div>
        <div class="card">
            <div class="label">Total disbursements</div>
            <div class="value">GH₵ {{ number_format($expenses, 2) }}</div>
            <div class="sub">Expenses: GH₵ {{ number_format($generalExpenses, 2) }} · Welfare: GH₵ {{ number_format($welfareDisbursed, 2) }} · Events: GH₵ {{ number_format($eventExpenses, 2) }}</div>
        </div>
        <div class="card">
            <div class="label">Net cash movement</div>
            <div class="value">{{ $net < 0 ? '-' : '' }}GH₵ {{ number_format(abs($net), 2) }}</div>
            <div class="sub">{{ $net >= 0 ? 'Period surplus' : 'Period deficit' }}</div>
        </div>
        <div class="card">
            <div class="label">Outstanding dues</div>
            <div class="value">GH₵ {{ number_format($arrears, 2) }}</div>
            <div class="sub">Collection rate: {{ number_format($collectionRate, 1) }}%</div>
        </div>
    </div>

    <h2>Monthly cash movement</h2>
    <table>
        <thead>
            <tr>
                <th>Month</th>
                <th class="num">Income</th>
                <th class="num">Disbursements</th>
                <th class="num">Net</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($months as $month)
                <tr>
                    <td>{{ $month['label'] }}</td>
                    <td class="num">GH₵ {{ number_format($month['income'], 2) }}</td>
                    <td class="num">GH₵ {{ number_format($month['expenses'], 2) }}</td>
                    <td class="num">{{ $month['net'] < 0 ? '-' : '' }}GH₵ {{ number_format(abs($month['net']), 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        @if (count($months) > 1)
            <tfoot>
                <tr>
                    <td>Period total</td>
                    <td class="num">GH₵ {{ number_format($income, 2) }}</td>
                    <td class="num">GH₵ {{ number_format($expenses, 2) }}</td>
                    <td class="num">{{ $net < 0 ? '-' : '' }}GH₵ {{ number_format(abs($net), 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <h2>Dues and budget position</h2>
    <table>
        <tbody>
            <tr><td>Net dues assessed</td><td class="num">GH₵ {{ number_format($duesAssessed, 2) }}</td></tr>
            <tr><td>Dues earned for this period</td><td class="num">GH₵ {{ number_format($duesPaid, 2) }} ({{ number_format($collectionRate, 1) }}%)</td></tr>
            <tr><td>Dues cash/MoMo collected in period</td><td class="num">GH₵ {{ number_format($duesCashCollected, 2) }}</td></tr>
            <tr><td>Advance dues held (for later months)</td><td class="num">GH₵ {{ number_format($prepaidAdvanceHeld, 2) }}</td></tr>
            <tr><td>Outstanding arrears (period)</td><td class="num">GH₵ {{ number_format($arrears, 2) }}</td></tr>
            <tr><td>Budget allocated</td><td class="num">GH₵ {{ number_format($budgetAllocated, 2) }}</td></tr>
            <tr><td>Remaining budget vs period outflows</td><td class="num">{{ $budgetRemaining < 0 ? '-' : '' }}GH₵ {{ number_format(abs($budgetRemaining), 2) }}</td></tr>
        </tbody>
    </table>

    @if (! empty($welfareByOccasion))
        <h2>Welfare support by occasion</h2>
        <table>
            <thead>
                <tr>
                    <th>Occasion</th>
                    <th class="num">Cases</th>
                    <th class="num">Total Disbursed</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($welfareByOccasion as $row)
                    <tr>
                        <td>{{ $row['occasion'] }}</td>
                        <td class="num">{{ $row['count'] }}</td>
                        <td class="num">GH₵ {{ number_format($row['total'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (! empty($arrearsMembers))
        <h2>Member dues arrears (as of {{ $end->format('d M Y') }})</h2>
        <table>
            <thead>
                <tr>
                    <th>Member No.</th>
                    <th>Name</th>
                    <th class="num">Open Items</th>
                    <th class="num">Paid</th>
                    <th class="num">Balance Owed</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($arrearsMembers as $row)
                    <tr>
                        <td>{{ $row['membership_no'] }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td class="num">{{ $row['unpaid_items'] }}</td>
                        <td class="num">GH₵ {{ number_format($row['paid'], 2) }}</td>
                        <td class="num">GH₵ {{ number_format($row['balance'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
