<x-filament-panels::page>
    <style>
        .sfyc-report-stack {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            min-width: 0;
        }
        .sfyc-report-stack > * {
            min-width: 0;
        }
        .sfyc-mode-tabs {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .sfyc-presets {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }
        .sfyc-filter-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
            align-items: end;
            margin-top: 1rem;
        }
        @media (min-width: 768px) {
            .sfyc-filter-grid {
                grid-template-columns: 1fr 1fr auto;
            }
        }
        .sfyc-field-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 0.375rem;
        }
        :where(.dark, .dark *) .sfyc-field-label {
            color: var(--gray-200);
        }
        .sfyc-select {
            width: 100%;
            border-radius: 0.5rem;
            border: 1px solid rgb(15 23 42 / 0.16);
            background: #fff;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            color: var(--gray-900);
        }
        :where(.dark, .dark *) .sfyc-select {
            background: var(--gray-800);
            border-color: rgb(255 255 255 / 0.15);
            color: #fff;
        }
        .sfyc-banner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            background: rgb(5 150 105 / 0.08);
            border: 1px solid rgb(5 150 105 / 0.25);
        }
        .sfyc-banner-title {
            font-size: 1rem;
            font-weight: 700;
            color: #065f46;
        }
        :where(.dark, .dark *) .sfyc-banner-title {
            color: #6ee7b7;
        }
        .sfyc-banner-dates {
            font-size: 0.8125rem;
            color: var(--gray-600);
        }
        :where(.dark, .dark *) .sfyc-banner-dates {
            color: var(--gray-300);
        }
        .sfyc-kpi-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        @media (min-width: 640px) {
            .sfyc-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1280px) {
            .sfyc-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .sfyc-kpi-card {
            border-radius: 0.75rem;
            background: #fff;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            border: 1px solid rgb(15 23 42 / 0.08);
        }
        :where(.dark, .dark *) .sfyc-kpi-card {
            background: var(--gray-900);
            border-color: rgb(255 255 255 / 0.1);
        }
        .sfyc-kpi-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--gray-500);
        }
        :where(.dark, .dark *) .sfyc-kpi-label {
            color: var(--gray-400);
        }
        .sfyc-kpi-value {
            margin-top: 0.5rem;
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.025em;
            font-variant-numeric: tabular-nums;
        }
        .sfyc-kpi-sub {
            margin-top: 0.375rem;
            font-size: 0.75rem;
            color: var(--gray-500);
        }
        :where(.dark, .dark *) .sfyc-kpi-sub {
            color: var(--gray-400);
        }
        .sfyc-two-col {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        .sfyc-two-col > * {
            min-width: 0;
        }
        @media (min-width: 1024px) {
            .sfyc-two-col {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .sfyc-table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .sfyc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.875rem;
            font-variant-numeric: tabular-nums;
        }
        .sfyc-table th {
            padding: 0.625rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--gray-500);
            border-bottom: 1px solid rgb(15 23 42 / 0.1);
        }
        .sfyc-table td {
            padding: 0.75rem;
            border-bottom: 1px solid rgb(15 23 42 / 0.06);
        }
        .sfyc-table tfoot td {
            font-weight: 700;
            border-top: 2px solid rgb(15 23 42 / 0.12);
            border-bottom: 0;
        }
        :where(.dark, .dark *) .sfyc-table th {
            color: var(--gray-400);
            border-bottom-color: rgb(255 255 255 / 0.12);
        }
        :where(.dark, .dark *) .sfyc-table td {
            border-bottom-color: rgb(255 255 255 / 0.06);
        }
        :where(.dark, .dark *) .sfyc-table tfoot td {
            border-top-color: rgb(255 255 255 / 0.14);
        }
        .sfyc-num {
            text-align: right;
            white-space: nowrap;
        }
        .sfyc-dl {
            display: flex;
            flex-direction: column;
        }
        .sfyc-dl-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid rgb(15 23 42 / 0.06);
            font-size: 0.875rem;
        }
        .sfyc-dl-row:last-child {
            border-bottom: 0;
        }
        :where(.dark, .dark *) .sfyc-dl-row {
            border-bottom-color: rgb(255 255 255 / 0.06);
        }
        .sfyc-dl-label {
            color: var(--gray-500);
        }
        :where(.dark, .dark *) .sfyc-dl-label {
            color: var(--gray-400);
        }
        .sfyc-dl-val {
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }
        .sfyc-text-success { color: #059669; }
        .sfyc-text-warning { color: #d97706; }
        .sfyc-text-danger { color: #dc2626; }
        .sfyc-text-primary { color: #047857; }
        :where(.dark, .dark *) .sfyc-text-success { color: #34d399; }
        :where(.dark, .dark *) .sfyc-text-warning { color: #fbbf24; }
        :where(.dark, .dark *) .sfyc-text-danger { color: #f87171; }
        :where(.dark, .dark *) .sfyc-text-primary { color: #34d399; }
        .sfyc-error {
            margin-top: 0.375rem;
            font-size: 0.8125rem;
            color: #dc2626;
        }
    </style>

    @php($report = $this->getReportData())
    @php($availableYears = $this->getAvailableYears())
    @php($financialYears = $this->getFinancialYears())

    <div class="sfyc-report-stack">
        <x-filament::section
            heading="Reporting period"
            description="Generate Quarterly reports (Q1–Q4), Annual reports, or custom date statements. Print / PDF and CSV exports match the active report."
            :icon="\Filament\Support\Icons\Heroicon::OutlinedCalendarDateRange"
        >
            <div class="sfyc-mode-tabs">
                <div class="sfyc-presets">
                    <x-filament::button
                        :color="$reportMode === 'quarterly' ? 'primary' : 'gray'"
                        :outlined="$reportMode !== 'quarterly'"
                        size="sm"
                        wire:click="setMode('quarterly')"
                    >
                        Quarterly Report
                    </x-filament::button>
                    <x-filament::button
                        :color="$reportMode === 'annual' ? 'primary' : 'gray'"
                        :outlined="$reportMode !== 'annual'"
                        size="sm"
                        wire:click="setMode('annual')"
                    >
                        Annual Report
                    </x-filament::button>
                    <x-filament::button
                        :color="$reportMode === 'custom' ? 'primary' : 'gray'"
                        :outlined="$reportMode !== 'custom'"
                        size="sm"
                        wire:click="setMode('custom')"
                    >
                        Custom Range
                    </x-filament::button>
                </div>

                <div class="sfyc-presets">
                    <x-filament::button color="gray" outlined size="xs" wire:click="applyPreset('month')">This month</x-filament::button>
                    <x-filament::button color="gray" outlined size="xs" wire:click="applyPreset('last_month')">Last month</x-filament::button>
                </div>
            </div>

            @if ($reportMode === 'quarterly')
                <div class="sfyc-filter-grid">
                    <div>
                        <label class="sfyc-field-label" for="report-quarter-year">Year</label>
                        <select class="sfyc-select" id="report-quarter-year" wire:model="reportYear" wire:change="applyQuarterly">
                            @foreach ($availableYears as $yr)
                                <option value="{{ $yr }}">{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <span class="sfyc-field-label">Quarter</span>
                        <div class="sfyc-presets">
                            @foreach ([1 => 'Q1 (Jan–Mar)', 2 => 'Q2 (Apr–Jun)', 3 => 'Q3 (Jul–Sep)', 4 => 'Q4 (Oct–Dec)'] as $q => $qLabel)
                                <x-filament::button
                                    :color="$reportQuarter === $q ? 'primary' : 'gray'"
                                    :outlined="$reportQuarter !== $q"
                                    size="sm"
                                    wire:click="selectQuarter({{ $q }})"
                                >
                                    {{ $qLabel }}
                                </x-filament::button>
                            @endforeach
                        </div>
                    </div>
                </div>
            @elseif ($reportMode === 'annual')
                <div class="sfyc-filter-grid">
                    <div>
                        <label class="sfyc-field-label" for="report-fy">Financial Year</label>
                        <select class="sfyc-select" id="report-fy" wire:model="financialYearId" wire:change="applyAnnual">
                            <option value="">Calendar Year ({{ $reportYear }})</option>
                            @foreach ($financialYears as $fy)
                                <option value="{{ $fy->getKey() }}">{{ $fy->name }} ({{ $fy->start_date->format('M Y') }} – {{ $fy->end_date->format('M Y') }})</option>
                            @endforeach
                        </select>
                    </div>
                    @if (! $financialYearId)
                        <div>
                            <label class="sfyc-field-label" for="report-cal-year">Calendar Year</label>
                            <select class="sfyc-select" id="report-cal-year" wire:model="reportYear" wire:change="applyAnnual">
                                @foreach ($availableYears as $yr)
                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            @else
                <form class="sfyc-filter-grid" wire:submit="applyFilters">
                    <div>
                        <label class="sfyc-field-label" for="report-start-date">Start date</label>
                        <x-filament::input.wrapper :valid="! $errors->has('startDate')">
                            <x-filament::input id="report-start-date" type="date" wire:model="startDate" />
                        </x-filament::input.wrapper>
                        @error('startDate') <p class="sfyc-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="sfyc-field-label" for="report-end-date">End date</label>
                        <x-filament::input.wrapper :valid="! $errors->has('endDate')">
                            <x-filament::input id="report-end-date" type="date" wire:model="endDate" />
                        </x-filament::input.wrapper>
                        @error('endDate') <p class="sfyc-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-filament::button type="submit" icon="heroicon-o-funnel">
                            Apply range
                        </x-filament::button>
                    </div>
                </form>
            @endif
        </x-filament::section>

        <div class="sfyc-banner">
            <div>
                <p class="sfyc-banner-title">{{ $report['reportTitle'] }}</p>
                <p class="sfyc-banner-dates">{{ $report['start']->format('d M Y') }} – {{ $report['end']->format('d M Y') }}</p>
            </div>
            <x-filament::badge color="primary">
                {{ strtoupper($reportMode) }} STATEMENT
            </x-filament::badge>
        </div>

        <div class="sfyc-kpi-grid">
            <article class="sfyc-kpi-card">
                <p class="sfyc-kpi-label">Total period income (earned)</p>
                <p class="sfyc-kpi-value sfyc-text-success">GH₵ {{ number_format($report['income'], 2) }}</p>
                <p class="sfyc-kpi-sub">
                    Dues: GH₵ {{ number_format($report['duesIncome'], 2) }} · Other: GH₵ {{ number_format($report['otherIncome'], 2) }} · Events: GH₵ {{ number_format($report['eventIncome'], 2) }}
                    <br>Cash collected: GH₵ {{ number_format($report['cashInflow'], 2) }} · Advance held: GH₵ {{ number_format($report['prepaidAdvanceHeld'], 2) }}
                </p>
            </article>

            <article class="sfyc-kpi-card">
                <p class="sfyc-kpi-label">Total disbursements</p>
                <p class="sfyc-kpi-value sfyc-text-warning">GH₵ {{ number_format($report['expenses'], 2) }}</p>
                <p class="sfyc-kpi-sub">
                    Expenses: GH₵ {{ number_format($report['generalExpenses'], 2) }} · Welfare: GH₵ {{ number_format($report['welfareDisbursed'], 2) }} · Events: GH₵ {{ number_format($report['eventExpenses'], 2) }}
                </p>
            </article>

            <article class="sfyc-kpi-card">
                <p class="sfyc-kpi-label">Net cash movement</p>
                <p class="sfyc-kpi-value {{ $report['net'] >= 0 ? 'sfyc-text-primary' : 'sfyc-text-danger' }}">
                    {{ $report['net'] < 0 ? '-' : '' }}GH₵ {{ number_format(abs($report['net']), 2) }}
                </p>
                <p class="sfyc-kpi-sub">
                    {{ $report['net'] >= 0 ? 'Net surplus for selected period' : 'Net deficit for selected period' }}
                </p>
            </article>

            <article class="sfyc-kpi-card">
                <p class="sfyc-kpi-label">Outstanding dues</p>
                <p class="sfyc-kpi-value {{ $report['arrears'] > 0 ? 'sfyc-text-danger' : 'sfyc-text-success' }}">
                    GH₵ {{ number_format($report['arrears'], 2) }}
                </p>
                <p class="sfyc-kpi-sub">
                    Collection rate: {{ number_format($report['collectionRate'], 1) }}% · {{ count($report['arrearsMembers']) }} member(s) owing
                </p>
            </article>
        </div>

        <div class="sfyc-two-col">
            <x-filament::section
                heading="Monthly performance &amp; cash flow"
                description="Period-earned dues, other income &amp; events vs outflows"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedBanknotes"
            >
                <div class="sfyc-table-wrap">
                    <table class="sfyc-table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="sfyc-num">Income</th>
                                <th class="sfyc-num">Outflows</th>
                                <th class="sfyc-num">Net</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['monthly']['labels'] as $index => $label)
                                @php($rowNet = $report['monthly']['net'][$index])
                                <tr>
                                    <td><strong>{{ $label }}</strong></td>
                                    <td class="sfyc-num sfyc-text-success">GH₵ {{ number_format($report['monthly']['income'][$index], 2) }}</td>
                                    <td class="sfyc-num sfyc-text-warning">GH₵ {{ number_format($report['monthly']['expenses'][$index], 2) }}</td>
                                    <td class="sfyc-num {{ $rowNet >= 0 ? 'sfyc-text-primary' : 'sfyc-text-danger' }}">
                                        {{ $rowNet < 0 ? '-' : '' }}GH₵ {{ number_format(abs($rowNet), 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 2rem; color: var(--gray-500);">
                                        No months fall within the selected range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if (count($report['monthly']['labels']) > 1)
                            <tfoot>
                                <tr>
                                    <td>Period total</td>
                                    <td class="sfyc-num sfyc-text-success">GH₵ {{ number_format($report['income'], 2) }}</td>
                                    <td class="sfyc-num sfyc-text-warning">GH₵ {{ number_format($report['expenses'], 2) }}</td>
                                    <td class="sfyc-num {{ $report['net'] >= 0 ? 'sfyc-text-primary' : 'sfyc-text-danger' }}">
                                        {{ $report['net'] < 0 ? '-' : '' }}GH₵ {{ number_format(abs($report['net']), 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </x-filament::section>

            <div class="sfyc-report-stack">
                <x-filament::section
                    heading="Dues & budget position"
                    description="Member contribution compliance and annual budget headroom"
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedClipboardDocumentCheck"
                >
                    <dl class="sfyc-dl">
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Net dues assessed</dt>
                            <dd class="sfyc-dl-val">GH₵ {{ number_format($report['duesAssessed'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Dues earned for this period</dt>
                            <dd class="sfyc-dl-val sfyc-text-success">
                                GH₵ {{ number_format($report['duesPaid'], 2) }}
                                ({{ number_format($report['collectionRate'], 1) }}%)
                            </dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Dues cash/MoMo collected in period</dt>
                            <dd class="sfyc-dl-val">GH₵ {{ number_format($report['duesCashCollected'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Advance dues held (for later months)</dt>
                            <dd class="sfyc-dl-val">GH₵ {{ number_format($report['prepaidAdvanceHeld'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Outstanding arrears (period)</dt>
                            <dd class="sfyc-dl-val {{ $report['arrears'] > 0 ? 'sfyc-text-danger' : 'sfyc-text-success' }}">
                                GH₵ {{ number_format($report['arrears'], 2) }}
                            </dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Budget allocated (overlapping years)</dt>
                            <dd class="sfyc-dl-val">GH₵ {{ number_format($report['budgetAllocated'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Remaining budget vs period outflows</dt>
                            <dd class="sfyc-dl-val {{ $report['budgetRemaining'] >= 0 ? 'sfyc-text-primary' : 'sfyc-text-danger' }}">
                                {{ $report['budgetRemaining'] < 0 ? '-' : '' }}GH₵ {{ number_format(abs($report['budgetRemaining']), 2) }}
                            </dd>
                        </div>
                    </dl>
                </x-filament::section>

                <x-filament::section
                    heading="Income & outflow mix"
                    description="Breakdown by choir revenue and disbursement channel"
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedCalculator"
                >
                    <dl class="sfyc-dl">
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Member dues &amp; levies (period share)</dt>
                            <dd class="sfyc-dl-val sfyc-text-success">GH₵ {{ number_format($report['duesIncome'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Other verified choir income</dt>
                            <dd class="sfyc-dl-val sfyc-text-success">GH₵ {{ number_format($report['otherIncome'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Choir event income</dt>
                            <dd class="sfyc-dl-val sfyc-text-success">GH₵ {{ number_format($report['eventIncome'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Operational expenses disbursed</dt>
                            <dd class="sfyc-dl-val sfyc-text-warning">GH₵ {{ number_format($report['generalExpenses'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Choir event costs</dt>
                            <dd class="sfyc-dl-val sfyc-text-warning">GH₵ {{ number_format($report['eventExpenses'], 2) }}</dd>
                        </div>
                        <div class="sfyc-dl-row">
                            <dt class="sfyc-dl-label">Member welfare support paid</dt>
                            <dd class="sfyc-dl-val sfyc-text-warning">GH₵ {{ number_format($report['welfareDisbursed'], 2) }}</dd>
                        </div>
                    </dl>
                </x-filament::section>
            </div>
        </div>

        <div class="sfyc-two-col">
            <x-filament::section
                heading="Welfare support by occasion"
                description="Aggregate welfare disbursements without exposing confidential notes"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedHeart"
            >
                <div class="sfyc-table-wrap">
                    <table class="sfyc-table">
                        <thead>
                            <tr>
                                <th>Occasion</th>
                                <th class="sfyc-num">Cases</th>
                                <th class="sfyc-num">Total Disbursed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['welfareByOccasion'] as $welfareRow)
                                <tr>
                                    <td><strong>{{ $welfareRow['occasion'] }}</strong></td>
                                    <td class="sfyc-num">{{ $welfareRow['count'] }}</td>
                                    <td class="sfyc-num sfyc-text-warning">GH₵ {{ number_format($welfareRow['total'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 1.5rem; color: var(--gray-500);">
                                        No welfare disbursements in this period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <x-filament::section
                heading="Member dues arrears (as of {{ $report['end']->format('d M Y') }})"
                description="Active choir members with unpaid dues or levies"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedUsers"
            >
                <div class="sfyc-table-wrap">
                    <table class="sfyc-table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th class="sfyc-num">Open items</th>
                                <th class="sfyc-num">Paid</th>
                                <th class="sfyc-num">Balance owed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (array_slice($report['arrearsMembers'], 0, 15) as $arrearsRow)
                                <tr>
                                    <td>
                                        <strong>{{ $arrearsRow['name'] }}</strong>
                                        <span style="display: block; font-size: 0.75rem; color: var(--gray-500);">{{ $arrearsRow['membership_no'] }}{{ $arrearsRow['phone'] ? ' · '.$arrearsRow['phone'] : '' }}</span>
                                    </td>
                                    <td class="sfyc-num">{{ $arrearsRow['unpaid_items'] }}</td>
                                    <td class="sfyc-num sfyc-text-success">GH₵ {{ number_format($arrearsRow['paid'], 2) }}</td>
                                    <td class="sfyc-num sfyc-text-danger"><strong>GH₵ {{ number_format($arrearsRow['balance'], 2) }}</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 1.5rem; color: var(--gray-500);">
                                        All active members are up to date as of {{ $report['end']->format('d M Y') }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (count($report['arrearsMembers']) > 15)
                    <p class="sfyc-kpi-sub" style="margin-top: 0.75rem;">
                        Showing top 15 of {{ count($report['arrearsMembers']) }} members owing. Use <strong>Arrears CSV</strong> above for the complete list.
                    </p>
                @endif
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
