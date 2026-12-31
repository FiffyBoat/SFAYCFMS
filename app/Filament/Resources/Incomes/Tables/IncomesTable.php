<?php

namespace App\Filament\Resources\Incomes\Tables;

use App\Actions\VerifyIncome;
use App\Models\Income;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class IncomesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('received_date', 'desc')
            ->columns([
                TextColumn::make('category.name')
                    ->label('Category')
                    ->searchable(),
                TextColumn::make('received_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('donor_name')
                    ->label('Donor / source')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('amount')
                    ->money('GHS')
                    ->sortable(),
                TextColumn::make('method')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'momo' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state): string => $state === 'momo' ? 'Mobile Money' : 'Cash'),
                TextColumn::make('reference')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected']),
            ])
            ->recordActions([
                Action::make('verify')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Income $record): bool => $record->status === 'pending' && (auth()->user()?->can('payments.verify') ?? false))
                    ->action(function (Income $record, VerifyIncome $verify): void {
                        try {
                            $verify->handle($record, auth()->user());
                            Notification::make()
                                ->title('Income verified')
                                ->body('Income entry has been verified and posted.')
                                ->success()
                                ->send();
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->title('Verification failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Income $record): bool => $record->status === 'pending' && (auth()->user()?->can('payments.verify') ?? false))
                    ->action(function (Income $record): void {
                        $record->update([
                            'status' => 'rejected',
                            'verified_by' => auth()->id(),
                            'verified_at' => now(),
                        ]);
                        Notification::make()->title('Income rejected')->warning()->send();
                    }),
                Action::make('viewReceipt')
                    ->label('Receipt')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('gray')
                    ->visible(fn (Income $record): bool => $record->status === 'verified' && $record->receipt !== null)
                    ->url(fn (Income $record): string => route('receipts.show', $record->receipt), shouldOpenInNewTab: true),
                Action::make('shareReceipt')
                    ->label('Share')
                    ->icon(Heroicon::OutlinedShare)
                    ->color('success')
                    ->visible(fn (Income $record): bool => $record->status === 'verified' && $record->receipt !== null)
                    ->url(fn (Income $record): string => $record->receipt->whatsappShareUrl(), shouldOpenInNewTab: true),
                Action::make('attachments')
                    ->label('Evidence')
                    ->icon(Heroicon::OutlinedPaperClip)
                    ->color('gray')
                    ->visible(fn (Income $record): bool => $record->attachments()->exists())
                    ->modalHeading('Supporting documents')
                    ->modalContent(fn (Income $record) => view('filament.components.attachments-list', [
                        'attachments' => $record->attachments()->get(),
                    ]))
                    ->modalSubmitAction(false),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
