<?php

namespace App\Filament\Resources\Budgets\Tables;

use App\Models\Budget;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BudgetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('financialYear.name')
                    ->label('Financial year')
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('items_sum_allocated_amount')
                    ->sum('items', 'allocated_amount')
                    ->label('Total allocated')
                    ->money('GHS')
                    ->placeholder('GH₵0.00'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'submitted' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'submitted' => 'Submitted', 'approved' => 'Approved']),
            ])
            ->recordActions([
                Action::make('submit')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Budget $record): bool => $record->status === 'draft' && (auth()->user()?->can('budgets.manage') ?? false))
                    ->requiresConfirmation()
                    ->action(function (Budget $record): void {
                        $record->update(['status' => 'submitted']);
                        Notification::make()->title('Budget submitted for approval')->success()->send();
                    }),
                Action::make('approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Budget $record): bool => $record->status === 'submitted' && (auth()->user()?->can('budgets.approve') ?? false))
                    ->requiresConfirmation()
                    ->action(function (Budget $record): void {
                        $record->update(['status' => 'approved']);
                        Notification::make()->title('Budget approved')->success()->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
