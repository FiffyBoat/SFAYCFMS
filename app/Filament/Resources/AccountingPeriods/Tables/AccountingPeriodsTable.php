<?php

namespace App\Filament\Resources\AccountingPeriods\Tables;

use App\Models\JournalEntry;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AccountingPeriodsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period_start', 'desc')
            ->columns([
                TextColumn::make('financialYear.name')
                    ->searchable(),
                TextColumn::make('period_start')
                    ->date()
                    ->sortable(),
                TextColumn::make('period_end')
                    ->date()
                    ->sortable(),
                IconColumn::make('is_closed')
                    ->label('Closed')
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
                Action::make('close')
                    ->label('Close period')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->visible(fn ($record): bool => ! $record->is_closed)
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $hasDrafts = JournalEntry::query()->whereBetween('transaction_date', [$record->period_start, $record->period_end])->where('status', 'draft')->exists();
                        if ($hasDrafts) {
                            Notification::make()->title('Period cannot be closed')->body('Post or remove all draft journal entries in this date range first.')->danger()->send();

                            return;
                        }
                        $record->update(['is_closed' => true]);
                        Notification::make()->title('Accounting period closed')->success()->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
