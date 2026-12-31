<?php

namespace App\Filament\Resources\FinancialSummaries\Tables;

use App\Models\FinancialSummary;
use App\Models\SummaryApproval;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FinancialSummariesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period_end', 'desc')
            ->columns([
                TextColumn::make('financialYear.name')->label('Financial year'),
                TextColumn::make('period_start')->date(),
                TextColumn::make('period_end')->date(),
                TextColumn::make('version'),
                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'approved' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'approved' => 'Approved', 'published' => 'Published']),
            ])
            ->recordActions([
                Action::make('approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('info')
                    ->visible(fn (FinancialSummary $record): bool => $record->status === 'draft' && (auth()->user()?->can('reports.approve') ?? false))
                    ->form([
                        Textarea::make('comments')->label('Approval note')->maxLength(1000),
                    ])
                    ->action(function (FinancialSummary $record, array $data): void {
                        SummaryApproval::query()->create([
                            'financial_summary_id' => $record->getKey(),
                            'approver_id' => auth()->id(),
                            'decision' => 'approved',
                            'comments' => $data['comments'] ?? null,
                            'decided_at' => now(),
                        ]);
                        $record->update(['status' => 'approved']);
                        Notification::make()->title('Financial summary approved')->success()->send();
                    }),
                Action::make('publish')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->color('success')
                    ->visible(fn (FinancialSummary $record): bool => $record->status === 'approved' && (auth()->user()?->can('reports.publish') ?? false))
                    ->requiresConfirmation()
                    ->modalDescription('Publishing makes this summary visible to all choir members in the Member Portal.')
                    ->action(function (FinancialSummary $record): void {
                        $record->update([
                            'status' => 'published',
                            'published_at' => now(),
                        ]);
                        Notification::make()->title('Summary published to Member Portal')->success()->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
