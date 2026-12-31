<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use App\Models\ExpenseDisbursement;
use App\Models\Member;
use App\Models\Payment;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinancialOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $pendingVerifications = Payment::query()->where('status', 'pending')->count();
        $pendingExpenses = Expense::query()->where('status', 'submitted')->count();

        return [
            Stat::make('Active choir members', Member::query()->where('status', 'active')->count())
                ->description('Currently active members')
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('primary'),
            Stat::make('Verified member income', 'GH₵ '.number_format((float) Payment::query()->where('status', 'verified')->sum('amount'), 2))
                ->description($pendingVerifications > 0 ? "{$pendingVerifications} payment(s) awaiting verification" : 'All payments verified')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Disbursed expenses', 'GH₵ '.number_format((float) ExpenseDisbursement::query()->sum('amount'), 2))
                ->description('Approved choir expenses paid')
                ->descriptionIcon(Heroicon::OutlinedReceiptPercent)
                ->color('warning'),
            Stat::make('Pending approvals', $pendingExpenses)
                ->description('Expenses awaiting executive decision')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pendingExpenses > 0 ? 'danger' : 'gray'),
        ];
    }
}
