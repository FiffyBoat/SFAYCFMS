<?php

namespace App\Filament\Resources\FinancialYears\Tables;

use App\Actions\GenerateDuesAssessments;
use App\Models\FinancialYear;
use Carbon\CarbonImmutable;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\QueryException;

class FinancialYearsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('start_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->date()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('generateDues')
                    ->label('Generate dues')
                    ->color('success')
                    ->form([
                        DatePicker::make('period_start')
                            ->label('Month')
                            ->default(now()->startOfMonth())
                            ->required(),
                    ])
                    ->requiresConfirmation()
                    ->visible(fn (FinancialYear $record): bool => $record->is_active && (auth()->user()?->can('dues.generate') ?? false))
                    ->action(function (FinancialYear $record, array $data, GenerateDuesAssessments $generateDuesAssessments): void {
                        try {
                            $created = $generateDuesAssessments->handle($record, CarbonImmutable::parse($data['period_start']));
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('Dues could not be generated')
                                ->body($exception->getMessage())
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title('Monthly dues generated')
                            ->body("Created {$created} new assessment(s).")
                            ->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (FinancialYear $record): bool {
                        try {
                            return (bool) $record->delete();
                        } catch (QueryException) {
                            Notification::make()
                                ->title('Financial year cannot be deleted')
                                ->body('This financial year has linked dues, budgets, or accounting periods.')
                                ->danger()
                                ->send();

                            return false;
                        }
                    }),
            ])
            ->toolbarActions([]);
    }
}
