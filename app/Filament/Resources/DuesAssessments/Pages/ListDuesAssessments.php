<?php

namespace App\Filament\Resources\DuesAssessments\Pages;

use App\Actions\AllocatePayment;
use App\Actions\GenerateDuesAssessments;
use App\Filament\Resources\DuesAssessments\DuesAssessmentResource;
use App\Models\DuesAssessment;
use App\Models\FinancialYear;
use App\Models\Member;
use Carbon\CarbonImmutable;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class ListDuesAssessments extends ListRecords
{
    protected static string $resource = DuesAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateMonthlyDues')
                ->label('Generate monthly dues')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->can('dues.generate') ?? false)
                ->form([
                    Select::make('financial_year_id')
                        ->label('Financial year')
                        ->options(fn (): array => FinancialYear::query()->orderByDesc('start_date')->pluck('name', 'id')->all())
                        ->default(fn (): ?int => FinancialYear::query()->where('is_active', true)->value('id'))
                        ->required(),
                    DatePicker::make('period_start')
                        ->label('Month to assess')
                        ->default(now()->startOfMonth())
                        ->helperText('Any date in the target month will generate dues for the 1st of that month.')
                        ->required(),
                    Toggle::make('respect_date_joined')
                        ->label('Skip members who joined after this month')
                        ->helperText('Recommended when generating dues for past years so newer members are not billed before they joined.')
                        ->default(false),
                    Toggle::make('sync_existing_unpaid')
                        ->label('Update existing unpaid rows to the configured rate')
                        ->helperText('Turn ON if you corrected the Monthly Dues Rate after generating this month.')
                        ->default(false),
                ])
                ->action(function (array $data, GenerateDuesAssessments $generator): void {
                    $financialYear = FinancialYear::query()->findOrFail($data['financial_year_id']);
                    $period = CarbonImmutable::parse($data['period_start']);

                    try {
                        $created = $generator->handle($financialYear, $period, (bool) ($data['respect_date_joined'] ?? false));
                        $synced = (bool) ($data['sync_existing_unpaid'] ?? false)
                            ? $generator->syncRateRange($financialYear, $period, $period)
                            : 0;

                        Notification::make()
                            ->title('Monthly dues updated')
                            ->body("{$created} created · {$synced} unpaid row(s) updated to current rate.")
                            ->success()
                            ->send();
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->title('Unable to generate dues')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('generateFullYearDues')
                ->label('Generate full year dues')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('dues.generate') ?? false)
                ->form(function (): array {
                    $activeYear = FinancialYear::query()->where('is_active', true)->first();

                    return [
                        Select::make('financial_year_id')
                            ->label('Financial year')
                            ->options(fn (): array => FinancialYear::query()->orderByDesc('start_date')->pluck('name', 'id')->all())
                            ->default($activeYear?->getKey())
                            ->required(),
                        DatePicker::make('from_month')
                            ->label('From month')
                            ->default($activeYear?->start_date ?? now()->startOfYear())
                            ->required(),
                        DatePicker::make('to_month')
                            ->label('To month')
                            ->default($activeYear?->end_date ?? now()->endOfYear())
                            ->helperText('Generates every month in the range so members paying upfront can have their full-year dues allocated across all months.')
                            ->required(),
                        Toggle::make('respect_date_joined')
                            ->label('Skip members who joined after each target month')
                            ->helperText('Prevents new members from being billed for past months/years before their Date Joined.')
                            ->default(false),
                        Toggle::make('sync_existing_unpaid')
                            ->label('Also update existing unpaid rows to the configured rates')
                            ->default(false),
                    ];
                })
                ->action(function (array $data, GenerateDuesAssessments $generator): void {
                    $financialYear = FinancialYear::query()->findOrFail($data['financial_year_id']);
                    $fromMonth = CarbonImmutable::parse($data['from_month']);
                    $toMonth = CarbonImmutable::parse($data['to_month']);

                    try {
                        $result = $generator->handleRange(
                            $financialYear,
                            $fromMonth,
                            $toMonth,
                            (bool) ($data['respect_date_joined'] ?? false),
                        );
                        $synced = (bool) ($data['sync_existing_unpaid'] ?? false)
                            ? $generator->syncRateRange($financialYear, $fromMonth, $toMonth)
                            : 0;

                        Notification::make()
                            ->title('Multi-month dues processed')
                            ->body("{$result['created']} created · {$synced} unpaid row(s) updated to current rate.")
                            ->success()
                            ->send();
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->title('Unable to generate range dues')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('assessSpecialLevy')
                ->label('Assess special levy')
                ->icon(Heroicon::OutlinedMegaphone)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('dues.configure') ?? false)
                ->form([
                    Select::make('financial_year_id')
                        ->label('Financial year')
                        ->options(fn (): array => FinancialYear::query()->orderByDesc('start_date')->pluck('name', 'id')->all())
                        ->default(fn (): ?int => FinancialYear::query()->where('is_active', true)->value('id'))
                        ->required(),
                    DatePicker::make('period_start')
                        ->label('Levy date')
                        ->default(today())
                        ->required(),
                    TextInput::make('amount_due')
                        ->label('Levy amount per member')
                        ->prefix('GH₵')
                        ->numeric()
                        ->minValue(0.01)
                        ->required(),
                    TextInput::make('description')
                        ->label('Levy purpose')
                        ->placeholder('For example: Choir Robes or Concert Levy')
                        ->required()
                        ->maxLength(255),
                ])
                ->action(function (array $data): void {
                    $year = FinancialYear::query()->findOrFail($data['financial_year_id']);
                    $date = CarbonImmutable::parse($data['period_start']);

                    if ($date->isBefore($year->start_date) || $date->isAfter($year->end_date)) {
                        Notification::make()
                            ->title('Invalid levy date')
                            ->body('The levy date must fall within the selected financial year.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $created = DB::transaction(function () use ($year, $date, $data): int {
                        $now = now();
                        $rows = Member::query()
                            ->where('status', 'active')
                            ->orderBy('id')
                            ->pluck('id')
                            ->map(fn (int $memberId): array => [
                                'member_id' => $memberId,
                                'financial_year_id' => $year->getKey(),
                                'period_start' => $date->toDateString(),
                                'assessment_type' => 'levy',
                                'description' => $data['description'],
                                'amount_due' => (float) $data['amount_due'],
                                'status' => 'unpaid',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ])
                            ->all();

                        return $rows === [] ? 0 : DuesAssessment::query()->insertOrIgnore($rows);
                    });

                    if ($created > 0) {
                        app(AllocatePayment::class)->allocateAllOpenCredits();
                    }

                    Notification::make()
                        ->title('Special levy assessed')
                        ->body("{$created} active member(s) assessed for {$data['description']}.")
                        ->success()
                        ->send();
                }),
            Action::make('syncUnpaidRates')
                ->label('Fix unpaid rates')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('dues.configure') ?? false)
                ->form(function (): array {
                    $activeYear = FinancialYear::query()->where('is_active', true)->first();

                    return [
                        Select::make('financial_year_id')
                            ->label('Financial year')
                            ->options(fn (): array => FinancialYear::query()->orderByDesc('start_date')->pluck('name', 'id')->all())
                            ->default($activeYear?->getKey())
                            ->required(),
                        DatePicker::make('from_month')
                            ->label('From month')
                            ->default($activeYear?->start_date ?? now()->startOfYear())
                            ->required(),
                        DatePicker::make('to_month')
                            ->label('To month')
                            ->default($activeYear?->end_date ?? now()->endOfYear())
                            ->helperText('Updates already-generated UNPAID monthly dues to match your current Monthly Dues Rates (rows with payments are protected).')
                            ->required(),
                    ];
                })
                ->action(function (array $data, GenerateDuesAssessments $generator): void {
                    $year = FinancialYear::query()->findOrFail($data['financial_year_id']);
                    try {
                        $updated = $generator->syncRateRange(
                            $year,
                            CarbonImmutable::parse($data['from_month']),
                            CarbonImmutable::parse($data['to_month']),
                        );
                        Notification::make()
                            ->title("Updated {$updated} unpaid assessment(s)")
                            ->body('Unpaid monthly dues now match the configured rate.')
                            ->success()
                            ->send();
                    } catch (DomainException $exception) {
                        Notification::make()->title('Sync failed')->body($exception->getMessage())->danger()->send();
                    }
                }),
            Action::make('clearUnpaidBatch')
                ->label('Clear unpaid batch')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->can('dues.configure') ?? false)
                ->form(function (): array {
                    $activeYear = FinancialYear::query()->where('is_active', true)->first();

                    return [
                        Select::make('financial_year_id')
                            ->label('Financial year')
                            ->options(fn (): array => FinancialYear::query()->orderByDesc('start_date')->pluck('name', 'id')->all())
                            ->default($activeYear?->getKey())
                            ->required(),
                        Select::make('assessment_type')
                            ->label('Type to clear')
                            ->options(['dues' => 'Monthly dues', 'levy' => 'Special levy'])
                            ->default('dues')
                            ->required(),
                        DatePicker::make('from_date')
                            ->label('From date')
                            ->default(now()->startOfMonth())
                            ->required(),
                        DatePicker::make('to_date')
                            ->label('To date')
                            ->default(now()->endOfMonth())
                            ->helperText('Only removes UNPAID rows with zero payments allocated — paid or partial assessments are preserved.')
                            ->required(),
                    ];
                })
                ->action(function (array $data, GenerateDuesAssessments $generator): void {
                    $year = FinancialYear::query()->findOrFail($data['financial_year_id']);
                    try {
                        $deleted = $generator->clearUnpaidBatch(
                            $year,
                            CarbonImmutable::parse($data['from_date']),
                            CarbonImmutable::parse($data['to_date']),
                            $data['assessment_type'],
                        );
                        Notification::make()
                            ->title("Cleared {$deleted} unpaid assessment(s)")
                            ->status($deleted > 0 ? 'success' : 'warning')
                            ->send();
                    } catch (DomainException $exception) {
                        Notification::make()->title('Clear failed')->body($exception->getMessage())->danger()->send();
                    }
                }),
            CreateAction::make()
                ->label('Add dues / levy'),
        ];
    }
}
