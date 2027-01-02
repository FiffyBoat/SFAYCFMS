<?php

namespace App\Filament\Resources\WelfareRequests\Widgets;

use App\Models\EventTransaction;
use App\Models\ExpenseDisbursement;
use App\Models\FinancialAccount;
use App\Models\Income;
use App\Models\Payment;
use App\Models\WelfareDisbursement;
use App\Models\WelfareRequest;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WelfareFundStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $yearStart = now()->startOfYear();
        $ytdDisbursed = (float) WelfareDisbursement::query()
            ->where('paid_at', '>=', $yearStart)
            ->sum('amount');

        $awaitingPayout = WelfareRequest::query()->where('status', 'approved')->get();
        $awaitingTotal = $awaitingPayout->sum(fn (WelfareRequest $item): float => $item->effective_amount);
        $pendingCount = WelfareRequest::query()->where('status', 'submitted')->count();

        $totalInflows = (float) FinancialAccount::query()->where('is_active', true)->sum('opening_balance')
            + (float) Payment::query()->where('status', 'verified')->where('is_historical', false)->sum('amount')
            + (float) Income::query()->where('status', 'verified')->sum('amount')
            + (float) EventTransaction::query()->where('transaction_type', 'income')->sum('amount');

        $totalOutflows = (float) ExpenseDisbursement::query()->sum('amount')
            + (float) WelfareDisbursement::query()->sum('amount')
            + (float) EventTransaction::query()->where('transaction_type', 'expense')->sum('amount');

        $availableCash = $totalInflows - $totalOutflows;

        return [
            Stat::make('Available choir cash', 'GH₵ '.number_format($availableCash, 2))
                ->description('Cash & bank position across active accounts')
                ->descriptionIcon(Heroicon::OutlinedBuildingLibrary)
                ->color($availableCash > 0 ? 'primary' : 'danger'),
            Stat::make('Welfare disbursed (YTD)', 'GH₵ '.number_format($ytdDisbursed, 2))
                ->description('Total paid to members this year')
                ->descriptionIcon(Heroicon::OutlinedHeart)
                ->color('success'),
            Stat::make('Approved awaiting payout', 'GH₵ '.number_format($awaitingTotal, 2))
                ->description($awaitingPayout->count().' approved case(s) ready to disburse')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color($awaitingPayout->isNotEmpty() ? 'warning' : 'gray'),
            Stat::make('Pending committee review', $pendingCount)
                ->description('Cases awaiting committee decision')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pendingCount > 0 ? 'warning' : 'gray'),
        ];
    }
}
