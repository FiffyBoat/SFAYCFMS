<?php

namespace App\Filament\Resources\FinancialSummaries\Pages;

use App\Filament\Resources\FinancialSummaries\FinancialSummaryResource;
use App\Models\DuesAssessment;
use App\Models\ExpenseDisbursement;
use App\Models\FinancialSummary;
use App\Models\FinancialYear;
use App\Models\Income;
use App\Models\Payment;
use App\Models\WelfareDisbursement;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListFinancialSummaries extends ListRecords
{
    protected static string $resource = FinancialSummaryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateSummary')
                ->label('Generate period summary')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->can('reports.generate') ?? false)
                ->form([
                    Select::make('financial_year_id')
                        ->label('Financial year')
                        ->options(fn (): array => FinancialYear::query()->orderByDesc('start_date')->pluck('name', 'id')->all())
                        ->default(fn (): ?int => FinancialYear::query()->where('is_active', true)->value('id'))
                        ->required(),
                    DatePicker::make('period_start')
                        ->default(now()->startOfMonth())
                        ->required(),
                    DatePicker::make('period_end')
                        ->default(now()->endOfMonth())
                        ->afterOrEqual('period_start')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $year = FinancialYear::query()->findOrFail($data['financial_year_id']);
                    $start = CarbonImmutable::parse($data['period_start'])->startOfDay();
                    $end = CarbonImmutable::parse($data['period_end'])->endOfDay();

                    $verifiedPayments = (float) Payment::query()
                        ->where('status', 'verified')
                        ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
                        ->sum('amount');
                    $otherIncome = (float) Income::query()
                        ->where('status', 'verified')
                        ->whereBetween('received_date', [$start->toDateString(), $end->toDateString()])
                        ->sum('amount');
                    $totalIncome = $verifiedPayments + $otherIncome;

                    $expenses = (float) ExpenseDisbursement::query()
                        ->whereBetween('disbursed_at', [$start, $end])
                        ->sum('amount');
                    $welfare = (float) WelfareDisbursement::query()
                        ->whereBetween('paid_at', [$start, $end])
                        ->sum('amount');
                    $totalOutflow = $expenses + $welfare;

                    $duesQuery = DuesAssessment::query()
                        ->whereBetween('period_start', [$start->toDateString(), $end->toDateString()]);
                    $duesAssessed = max((float) $duesQuery->sum('amount_due') - (float) $duesQuery->sum('adjustment_amount'), 0);

                    $nextVersion = (int) FinancialSummary::query()
                        ->where('financial_year_id', $year->getKey())
                        ->whereDate('period_start', $start->toDateString())
                        ->whereDate('period_end', $end->toDateString())
                        ->max('version') + 1;

                    FinancialSummary::query()->create([
                        'financial_year_id' => $year->getKey(),
                        'period_start' => $start->toDateString(),
                        'period_end' => $end->toDateString(),
                        'version' => $nextVersion,
                        'status' => 'draft',
                        'snapshot_data' => [
                            'verified_income' => round($totalIncome, 2),
                            'disbursed_expenses' => round($expenses, 2),
                            'welfare_disbursed' => round($welfare, 2),
                            'net_movement' => round($totalIncome - $totalOutflow, 2),
                            'dues_assessed' => round($duesAssessed, 2),
                        ],
                    ]);

                    Notification::make()
                        ->title('Draft financial summary generated')
                        ->body("Version {$nextVersion} created for executive review and publishing.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
