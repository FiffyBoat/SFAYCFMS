<?php

namespace App\Filament\Resources\Expenses\Tables;

use App\Actions\Expenses\ApproveExpense;
use App\Actions\Expenses\DisburseExpense;
use App\Actions\Expenses\SubmitExpense;
use App\Models\Expense;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('category.name')
                    ->label('Category')
                    ->searchable(),
                TextColumn::make('description')
                    ->limit(50)
                    ->searchable(),
                TextColumn::make('amount')
                    ->money('GHS')
                    ->sortable(),
                TextColumn::make('requestedBy.name')
                    ->label('Requester'),
                TextColumn::make('submitted_at')
                    ->dateTime()
                    ->placeholder('Draft')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved', 'disbursed' => 'success',
                        'rejected' => 'danger',
                        'submitted' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'submitted' => 'Submitted',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    'disbursed' => 'Disbursed',
                ]),
            ])
            ->recordActions([
                Action::make('submit')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Expense $record): bool => $record->status === 'draft' && (auth()->user()?->can('expenses.submit') ?? false))
                    ->requiresConfirmation()
                    ->action(function (Expense $record, SubmitExpense $submitExpense): void {
                        try {
                            $submitExpense->handle($record, auth()->user());
                            Notification::make()->title('Expense submitted for approval')->success()->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title('Unable to submit')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Expense $record): bool => $record->status === 'submitted' && $record->requested_by !== auth()->id() && (auth()->user()?->can('expenses.approve') ?? false))
                    ->requiresConfirmation()
                    ->action(function (Expense $record, ApproveExpense $approveExpense): void {
                        try {
                            $approveExpense->handle($record, auth()->user(), true);
                            Notification::make()->title('Expense approved')->success()->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title('Unable to approve')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Expense $record): bool => $record->status === 'submitted' && $record->requested_by !== auth()->id() && (auth()->user()?->can('expenses.reject') ?? false))
                    ->form([Textarea::make('notes')->required()])
                    ->action(function (Expense $record, array $data, ApproveExpense $approveExpense): void {
                        try {
                            $approveExpense->handle($record, auth()->user(), false, $data['notes']);
                            Notification::make()->title('Expense rejected')->warning()->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title('Unable to reject')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('disburse')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->visible(fn (Expense $record): bool => $record->status === 'approved' && (auth()->user()?->can('expenses.disburse') ?? false))
                    ->form([
                        Select::make('method')->options(['cash' => 'Cash', 'momo' => 'Mobile Money'])->required(),
                        TextInput::make('reference')->maxLength(255),
                    ])
                    ->action(function (Expense $record, array $data, DisburseExpense $disburseExpense): void {
                        try {
                            $disburseExpense->handle($record, auth()->user(), $data['method'], $data['reference'] ?? null);
                            Notification::make()->title('Expense disbursed and posted to ledger')->success()->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title('Disbursement failed')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('attachments')
                    ->label('Evidence')
                    ->icon(Heroicon::OutlinedPaperClip)
                    ->color('gray')
                    ->visible(fn (Expense $record): bool => $record->attachments()->exists())
                    ->modalHeading('Expense evidence documents')
                    ->modalContent(fn (Expense $record) => view('filament.components.attachments-list', [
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
