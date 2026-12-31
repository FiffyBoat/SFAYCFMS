<?php

namespace App\Filament\Widgets;

use App\Models\ExpenseDisbursement;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class MonthlyCashFlow extends ChartWidget
{
    protected ?string $heading = 'Monthly Cash Flow';

    protected function getData(): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(11);
        $labels = [];
        $income = [];
        $expenses = [];

        for ($month = $start; $month <= CarbonImmutable::now()->startOfMonth(); $month = $month->addMonth()) {
            $labels[] = $month->format('M Y');
            $end = $month->endOfMonth();
            $income[] = (float) Payment::query()
                ->where('status', 'verified')
                ->whereBetween('payment_date', [$month->toDateString(), $end->toDateString()])
                ->sum('amount');
            $expenses[] = (float) ExpenseDisbursement::query()
                ->whereBetween('disbursed_at', [$month->startOfMonth(), $end])
                ->sum('amount');
        }

        return [
            'datasets' => [
                ['label' => 'Verified income', 'data' => $income, 'borderColor' => '#059669', 'backgroundColor' => '#059669'],
                ['label' => 'Disbursed expenses', 'data' => $expenses, 'borderColor' => '#d97706', 'backgroundColor' => '#d97706'],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
