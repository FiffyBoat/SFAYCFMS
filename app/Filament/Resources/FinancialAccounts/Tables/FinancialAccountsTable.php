<?php

namespace App\Filament\Resources\FinancialAccounts\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FinancialAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('account_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'cash' => 'Cash Box',
                        'bank' => 'Bank Account',
                        'momo' => 'Mobile Money',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'bank' => 'info',
                        'momo' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('opening_balance')
                    ->money('GHS')
                    ->sortable(),
                TextColumn::make('reconciled_balance')
                    ->money('GHS')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('reconciled_at')
                    ->date()
                    ->label('Last reconciled')
                    ->placeholder('Never')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
