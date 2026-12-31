<?php

namespace App\Filament\Resources\DuesAssessments\Tables;

use App\Models\DuesAssessment;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DuesAssessmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period_start', 'desc')
            ->columns([
                TextColumn::make('member.membership_no')
                    ->label('Member')
                    ->formatStateUsing(fn (DuesAssessment $record): string => "{$record->member->membership_no} · {$record->member->first_name} {$record->member->last_name}")
                    ->searchable(['member.membership_no', 'member.first_name', 'member.last_name']),
                TextColumn::make('financialYear.name')
                    ->label('Year')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('period_start')
                    ->label('Period')
                    ->date('M Y')
                    ->sortable(),
                TextColumn::make('assessment_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'levy' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state): string => $state === 'levy' ? 'Special levy' : 'Monthly dues'),
                TextColumn::make('amount_due')
                    ->label('Assessed')
                    ->money('GHS')
                    ->sortable(),
                TextColumn::make('adjustment_amount')
                    ->label('Adjustment')
                    ->money('GHS')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('net_amount_due')
                    ->label('Net due')
                    ->money('GHS'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partial' => 'info',
                        'waived' => 'gray',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('assessment_type')
                    ->options(['dues' => 'Monthly dues', 'levy' => 'Special levy']),
                SelectFilter::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'partial' => 'Partially paid',
                        'paid' => 'Paid',
                        'waived' => 'Waived',
                        'open' => 'Open',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
