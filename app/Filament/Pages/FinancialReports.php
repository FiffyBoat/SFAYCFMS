<?php

namespace App\Filament\Pages;

use App\Models\FinancialSummary;
use App\Models\FinancialYear;
use App\Support\FinancialReportBuilder;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class FinancialReports extends Page
{
    protected string $view = 'filament.pages.financial-reports';

    protected static ?string $navigationLabel = 'Financial Reports';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup = 'Welfare & Governance';

    protected static ?int $navigationSort = 4;

    public string $reportMode = 'annual';

    public int $reportYear;

    public int $reportQuarter = 1;

    public ?int $financialYearId = null;

    public string $startDate;

    public string $endDate;

    public string $reportTitle = 'SFYC Annual Financial Report';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public function mount(): void
    {
        $now = CarbonImmutable::now();
        $this->reportYear = $now->year;
        $this->reportQuarter = $now->quarter;
        $activeYear = FinancialYear::query()->where('is_active', true)->first();
        $this->financialYearId = $activeYear?->getKey();

        if ($activeYear !== null) {
            $this->startDate = $activeYear->start_date->toDateString();
            $this->endDate = $activeYear->end_date->toDateString();
            $this->reportTitle = "{$activeYear->name} Annual Financial Report";
        } else {
            $this->startDate = $now->startOfYear()->toDateString();
            $this->endDate = $now->endOfYear()->toDateString();
            $this->reportTitle = "{$now->year} Annual Financial Report";
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveSummary')
                ->label('Save as draft summary')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('reports.generate') ?? false)
                ->requiresConfirmation()
                ->modalDescription('Create a draft Financial Summary snapshot from this report so executives can approve and publish it to members.')
                ->action(function (): void {
                    $data = $this->getReportData();
                    $year = $this->financialYearId !== null
                        ? FinancialYear::query()->find($this->financialYearId)
                        : FinancialYear::query()->where('is_active', true)->first() ?? FinancialYear::query()->latest('start_date')->first();

                    if ($year === null) {
                        Notification::make()->title('No financial year found')->body('Create a Financial Year first.')->danger()->send();

                        return;
                    }

                    $nextVersion = (int) FinancialSummary::query()
                        ->where('financial_year_id', $year->getKey())
                        ->whereDate('period_start', $data['start']->toDateString())
                        ->whereDate('period_end', $data['end']->toDateString())
                        ->max('version') + 1;

                    FinancialSummary::query()->create([
                        'financial_year_id' => $year->getKey(),
                        'period_start' => $data['start']->toDateString(),
                        'period_end' => $data['end']->toDateString(),
                        'version' => $nextVersion,
                        'status' => 'draft',
                        'snapshot_data' => [
                            'report_title' => $this->reportTitle,
                            'verified_income' => round($data['income'], 2),
                            'cash_collected' => round($data['cashInflow'], 2),
                            'prepaid_dues_held' => round($data['prepaidAdvanceHeld'], 2),
                            'disbursed_expenses' => round($data['generalExpenses'] + $data['eventExpenses'], 2),
                            'welfare_disbursed' => round($data['welfareDisbursed'], 2),
                            'net_movement' => round($data['net'], 2),
                            'dues_assessed' => round($data['duesAssessed'], 2),
                            'dues_collected' => round($data['duesPaid'], 2),
                            'outstanding_arrears' => round($data['arrears'], 2),
                        ],
                    ]);

                    Notification::make()
                        ->title('Draft summary saved')
                        ->body("{$this->reportTitle} (v{$nextVersion}) is ready for approval under Published Summaries.")
                        ->success()
                        ->send();
                }),
            Action::make('exportArrears')
                ->label('Arrears CSV')
                ->icon(Heroicon::OutlinedUsers)
                ->color('gray')
                ->url(fn (): string => route('reports.arrears.export', [
                    'as_of' => $this->endDate,
                ])),
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(fn (): string => route('reports.financial.export', [
                    'start_date' => $this->startDate,
                    'end_date' => $this->endDate,
                    'report_title' => $this->reportTitle,
                ])),
            Action::make('printReport')
                ->label('Print / PDF')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->url(fn (): string => route('reports.financial.print', [
                    'start_date' => $this->startDate,
                    'end_date' => $this->endDate,
                    'report_title' => $this->reportTitle,
                ]), shouldOpenInNewTab: true),
        ];
    }

    public function setMode(string $mode): void
    {
        $this->reportMode = $mode;

        if ($mode === 'quarterly') {
            $this->applyQuarterly();
        } elseif ($mode === 'annual') {
            $this->applyAnnual();
        }
    }

    public function selectQuarter(int $quarter): void
    {
        $this->reportMode = 'quarterly';
        $this->reportQuarter = max(1, min(4, $quarter));
        $this->applyQuarterly();
    }

    public function applyQuarterly(): void
    {
        $this->reportMode = 'quarterly';
        $startMonth = (($this->reportQuarter - 1) * 3) + 1;
        $start = CarbonImmutable::create($this->reportYear, $startMonth, 1)->startOfMonth();
        $end = $start->addMonths(2)->endOfMonth();

        $this->startDate = $start->toDateString();
        $this->endDate = $end->toDateString();
        $this->reportTitle = "Q{$this->reportQuarter} {$this->reportYear} Quarterly Financial Report";
        $this->resetValidation();
    }

    public function applyAnnual(): void
    {
        $this->reportMode = 'annual';

        if ($this->financialYearId !== null) {
            $year = FinancialYear::query()->find($this->financialYearId);
            if ($year !== null) {
                $this->startDate = $year->start_date->toDateString();
                $this->endDate = $year->end_date->toDateString();
                $this->reportTitle = "{$year->name} Annual Financial Report";
                $this->resetValidation();

                return;
            }
        }

        $start = CarbonImmutable::create($this->reportYear, 1, 1)->startOfYear();
        $this->startDate = $start->toDateString();
        $this->endDate = $start->endOfYear()->toDateString();
        $this->reportTitle = "{$this->reportYear} Annual Financial Report";
        $this->resetValidation();
    }

    public function applyPreset(string $preset): void
    {
        $now = CarbonImmutable::now();

        [$start, $end, $title] = match ($preset) {
            'month' => [$now->startOfMonth(), $now->endOfMonth(), $now->format('F Y').' Monthly Financial Report'],
            'last_month' => [$now->subMonth()->startOfMonth(), $now->subMonth()->endOfMonth(), $now->subMonth()->format('F Y').' Monthly Financial Report'],
            'quarter' => [$now->startOfQuarter(), $now->endOfQuarter(), "Q{$now->quarter} {$now->year} Quarterly Financial Report"],
            default => [$now->startOfYear(), $now->endOfYear(), "{$now->year} Annual Financial Report"],
        };

        $this->reportMode = $preset === 'quarter' ? 'quarterly' : ($preset === 'year' ? 'annual' : 'custom');
        $this->startDate = $start->toDateString();
        $this->endDate = $end->toDateString();
        $this->reportTitle = $title;
        $this->resetValidation();
    }

    public function applyFilters(): void
    {
        $this->reportMode = 'custom';
        $this->validate([
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after_or_equal:startDate'],
        ]);

        $start = CarbonImmutable::parse($this->startDate);
        $end = CarbonImmutable::parse($this->endDate);
        $this->reportTitle = 'SFYC Financial Report ('.$start->format('d M Y').' – '.$end->format('d M Y').')';
    }

    /**
     * @return array<int, int>
     */
    public function getAvailableYears(): array
    {
        $nowYear = CarbonImmutable::now()->year;
        $fromDb = FinancialYear::query()
            ->get()
            ->flatMap(fn (FinancialYear $year): array => [$year->start_date->year, $year->end_date->year])
            ->all();

        $years = array_unique(array_merge(range($nowYear - 2, $nowYear + 1), $fromDb));
        rsort($years);

        return array_values($years);
    }

    public function getFinancialYears(): Collection
    {
        return FinancialYear::query()->orderByDesc('start_date')->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportData(): array
    {
        $start = CarbonImmutable::parse($this->startDate)->startOfDay();
        $end = CarbonImmutable::parse($this->endDate)->endOfDay();

        return app(FinancialReportBuilder::class)->build($start, $end, $this->reportTitle);
    }
}
