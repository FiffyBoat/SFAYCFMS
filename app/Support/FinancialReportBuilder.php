<?php

namespace App\Support;

use App\Models\BudgetItem;
use App\Models\DuesAssessment;
use App\Models\EventTransaction;
use App\Models\ExpenseDisbursement;
use App\Models\Income;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\WelfareDisbursement;
use App\Models\WelfareRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class FinancialReportBuilder
{
    /**
     * @return array{
     *     reportTitle: string,
     *     start: CarbonImmutable,
     *     end: CarbonImmutable,
     *     duesIncome: float,
     *     duesCashCollected: float,
     *     otherIncome: float,
     *     eventIncome: float,
     *     income: float,
     *     cashInflow: float,
     *     prepaidAdvanceHeld: float,
     *     generalExpenses: float,
     *     welfareDisbursed: float,
     *     eventExpenses: float,
     *     expenses: float,
     *     net: float,
     *     duesAssessed: float,
     *     duesPaid: float,
     *     arrears: float,
     *     collectionRate: float,
     *     budgetAllocated: float,
     *     budgetRemaining: float,
     *     monthly: array{labels: array<int, string>, income: array<int, float>, expenses: array<int, float>, net: array<int, float>},
     *     welfareByOccasion: array<int, array{occasion: string, count: int, total: float}>,
     *     arrearsMembers: array<int, array{membership_no: string, name: string, phone: ?string, unpaid_items: int, net_assessed: float, paid: float, balance: float}>
     * }
     */
    public function build(CarbonImmutable $start, CarbonImmutable $end, string $reportTitle = 'SFYC Financial Report'): array
    {
        $start = $start->startOfDay();
        $end = $end->endOfDay();
        if ($end->lt($start)) {
            $end = $start->endOfDay();
        }

        $duesIncome = (float) PaymentAllocation::query()
            ->whereHas('duesAssessment', fn (Builder $query): Builder => $query->whereBetween('period_start', [$start->toDateString(), $end->toDateString()]))
            ->whereHas('payment', fn (Builder $query): Builder => $query->where('status', 'verified'))
            ->sum('amount');
        $duesCashCollected = (float) Payment::query()
            ->where('status', 'verified')
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');
        $otherIncome = (float) Income::query()
            ->where('status', 'verified')
            ->whereBetween('received_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');
        $eventIncome = (float) EventTransaction::query()
            ->where('transaction_type', 'income')
            ->whereHas('event', fn (Builder $query): Builder => $query->whereBetween('event_date', [$start->toDateString(), $end->toDateString()]))
            ->sum('amount');
        $income = $duesIncome + $otherIncome + $eventIncome;
        $cashInflow = $duesCashCollected + $otherIncome + $eventIncome;

        $totalVerifiedPaymentsAsOfEnd = (float) Payment::query()
            ->where('status', 'verified')
            ->whereDate('payment_date', '<=', $end->toDateString())
            ->sum('amount');
        $allocatedThroughEnd = (float) PaymentAllocation::query()
            ->whereHas('duesAssessment', fn (Builder $query): Builder => $query->whereDate('period_start', '<=', $end->toDateString()))
            ->whereHas('payment', fn (Builder $query): Builder => $query->where('status', 'verified')->whereDate('payment_date', '<=', $end->toDateString()))
            ->sum('amount');
        $prepaidAdvanceHeld = max(round($totalVerifiedPaymentsAsOfEnd - $allocatedThroughEnd, 2), 0.0);

        $generalExpenses = (float) ExpenseDisbursement::query()
            ->whereBetween('disbursed_at', [$start, $end])
            ->sum('amount');
        $welfareDisbursed = (float) WelfareDisbursement::query()
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');
        $eventExpenses = (float) EventTransaction::query()
            ->where('transaction_type', 'expense')
            ->whereHas('event', fn (Builder $query): Builder => $query->whereBetween('event_date', [$start->toDateString(), $end->toDateString()]))
            ->sum('amount');
        $expenses = $generalExpenses + $welfareDisbursed + $eventExpenses;

        $duesQuery = DuesAssessment::query()
            ->whereBetween('period_start', [$start->toDateString(), $end->toDateString()])
            ->where('status', '!=', 'waived');
        $duesAssessed = max((float) $duesQuery->sum('amount_due') - (float) $duesQuery->sum('adjustment_amount'), 0.0);
        $duesPaid = $duesIncome;

        $budgetAllocated = (float) BudgetItem::query()
            ->whereHas('budget.financialYear', fn (Builder $query): Builder => $query->whereDate('start_date', '<=', $end->toDateString())->whereDate('end_date', '>=', $start->toDateString()))
            ->sum('allocated_amount');

        return [
            'reportTitle' => $reportTitle,
            'start' => $start,
            'end' => $end,
            'duesIncome' => $duesIncome,
            'duesCashCollected' => $duesCashCollected,
            'otherIncome' => $otherIncome,
            'eventIncome' => $eventIncome,
            'income' => $income,
            'cashInflow' => $cashInflow,
            'prepaidAdvanceHeld' => $prepaidAdvanceHeld,
            'generalExpenses' => $generalExpenses,
            'welfareDisbursed' => $welfareDisbursed,
            'eventExpenses' => $eventExpenses,
            'expenses' => $expenses,
            'net' => $income - $expenses,
            'duesAssessed' => $duesAssessed,
            'duesPaid' => $duesPaid,
            'arrears' => max($duesAssessed - $duesPaid, 0.0),
            'collectionRate' => $duesAssessed > 0 ? min(round(($duesPaid / $duesAssessed) * 100, 1), 100.0) : 0.0,
            'budgetAllocated' => $budgetAllocated,
            'budgetRemaining' => $budgetAllocated - $expenses,
            'monthly' => $this->monthlyCashFlow($start, $end),
            'welfareByOccasion' => $this->welfareByOccasion($start, $end),
            'arrearsMembers' => $this->arrearsMembers($end),
        ];
    }

    /**
     * @return array{labels: array<int, string>, income: array<int, float>, expenses: array<int, float>, net: array<int, float>}
     */
    private function monthlyCashFlow(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $cursor = $start->startOfMonth();
        $lastMonth = $end->startOfMonth();
        $labels = [];
        $income = [];
        $expenses = [];
        $net = [];

        while ($cursor <= $lastMonth) {
            $monthEnd = $cursor->endOfMonth();
            $rangeStart = $cursor->greaterThan($start) ? $cursor : $start;
            $rangeEnd = $monthEnd->lessThan($end) ? $monthEnd : $end;

            $monthIncome = (float) PaymentAllocation::query()
                ->whereHas('duesAssessment', fn (Builder $query): Builder => $query->whereBetween('period_start', [$rangeStart->toDateString(), $rangeEnd->toDateString()]))
                ->whereHas('payment', fn (Builder $query): Builder => $query->where('status', 'verified'))
                ->sum('amount')
                + (float) Income::query()
                    ->where('status', 'verified')
                    ->whereBetween('received_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
                    ->sum('amount')
                + (float) EventTransaction::query()
                    ->where('transaction_type', 'income')
                    ->whereHas('event', fn (Builder $query): Builder => $query->whereBetween('event_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()]))
                    ->sum('amount');

            $monthExpenses = (float) ExpenseDisbursement::query()
                ->whereBetween('disbursed_at', [$rangeStart, $rangeEnd])
                ->sum('amount')
                + (float) WelfareDisbursement::query()
                    ->whereBetween('paid_at', [$rangeStart, $rangeEnd])
                    ->sum('amount')
                + (float) EventTransaction::query()
                    ->where('transaction_type', 'expense')
                    ->whereHas('event', fn (Builder $query): Builder => $query->whereBetween('event_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()]))
                    ->sum('amount');

            $labels[] = $cursor->format('M Y');
            $income[] = $monthIncome;
            $expenses[] = $monthExpenses;
            $net[] = $monthIncome - $monthExpenses;
            $cursor = $cursor->addMonth();
        }

        return compact('labels', 'income', 'expenses', 'net');
    }

    /**
     * @return array<int, array{occasion: string, count: int, total: float}>
     */
    private function welfareByOccasion(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return WelfareRequest::query()
            ->where('status', 'paid')
            ->whereHas('disbursement', fn (Builder $query): Builder => $query->whereBetween('paid_at', [$start, $end]))
            ->with('disbursement')
            ->get()
            ->groupBy('request_type')
            ->map(fn ($group, string $occasion): array => [
                'occasion' => $occasion,
                'count' => $group->count(),
                'total' => round((float) $group->sum(fn (WelfareRequest $item): float => (float) ($item->disbursement?->amount ?? $item->effective_amount)), 2),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{membership_no: string, name: string, phone: ?string, unpaid_items: int, net_assessed: float, paid: float, balance: float}>
     */
    public function arrearsMembers(?CarbonImmutable $asOf = null): array
    {
        $endOfCurrentMonth = CarbonImmutable::now()->endOfMonth();
        $target = $asOf ?? CarbonImmutable::now();
        $cutoff = ($target->greaterThan($endOfCurrentMonth) ? $endOfCurrentMonth : $target)->toDateString();

        return Member::query()
            ->where('status', 'active')
            ->with(['duesAssessments' => function ($query) use ($cutoff): void {
                $query->whereDate('period_start', '<=', $cutoff)
                    ->where('status', '!=', 'waived')
                    ->withSum([
                        'paymentAllocations as paid_amount' => fn (Builder $q): Builder => $q->whereHas(
                            'payment',
                            fn (Builder $pq): Builder => $pq->where('status', 'verified'),
                        ),
                    ], 'amount');
            }])
            ->get()
            ->map(function (Member $member): array {
                $netAssessed = 0.0;
                $paid = 0.0;
                $unpaidItems = 0;

                foreach ($member->duesAssessments as $assessment) {
                    $due = $assessment->net_amount_due;
                    $allocated = (float) ($assessment->paid_amount ?? 0);
                    $netAssessed += $due;
                    $paid += $allocated;
                    if (round($due - $allocated, 2) > 0) {
                        $unpaidItems++;
                    }
                }

                $balance = max(round($netAssessed - $paid, 2), 0.0);

                return [
                    'membership_no' => $member->membership_no,
                    'name' => trim("{$member->first_name} {$member->last_name}"),
                    'phone' => $member->phone,
                    'unpaid_items' => $unpaidItems,
                    'net_assessed' => round($netAssessed, 2),
                    'paid' => round($paid, 2),
                    'balance' => $balance,
                ];
            })
            ->filter(fn (array $row): bool => $row['balance'] > 0)
            ->sortByDesc('balance')
            ->values()
            ->all();
    }
}
