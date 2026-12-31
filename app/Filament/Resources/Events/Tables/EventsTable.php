<?php

namespace App\Filament\Resources\Events\Tables;

use App\Actions\Events\RecordEventTransaction;
use App\Models\Event;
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

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('event_date', 'desc')
            ->modifyQueryUsing(fn ($query) => $query
                ->withSum(['transactions as income_total' => fn ($query) => $query->where('transaction_type', 'income')], 'amount')
                ->withSum(['transactions as expense_total' => fn ($query) => $query->where('transaction_type', 'expense')], 'amount'))
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('event_date')->date()->sortable(),
                TextColumn::make('income_total')
                    ->label('Income')
                    ->money('GHS')
                    ->placeholder('GH₵0.00'),
                TextColumn::make('expense_total')
                    ->label('Expenses')
                    ->money('GHS')
                    ->placeholder('GH₵0.00'),
                TextColumn::make('net_balance')
                    ->label('Net surplus')
                    ->state(fn (Event $record): float => (float) ($record->income_total ?? 0) - (float) ($record->expense_total ?? 0))
                    ->money('GHS')
                    ->color(fn (float $state): string => $state >= 0 ? 'success' : 'danger'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'active' => 'info',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options(['planned' => 'Planned', 'active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled']),
            ])
            ->recordActions([
                Action::make('recordTransaction')
                    ->label('Record transaction')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->visible(fn (Event $record): bool => in_array($record->status, ['planned', 'active'], true) && ((auth()->user()?->can('payments.record') ?? false) || (auth()->user()?->can('expenses.create') ?? false)))
                    ->form([
                        Select::make('transaction_type')->options(['income' => 'Income', 'expense' => 'Expense'])->required(),
                        TextInput::make('amount')->prefix('GH₵')->numeric()->minValue(0.01)->required(),
                        Select::make('method')->options(['cash' => 'Cash', 'momo' => 'Mobile Money'])->required(),
                        Textarea::make('description'),
                    ])
                    ->action(function (Event $record, array $data, RecordEventTransaction $recordTransaction): void {
                        try {
                            $recordTransaction->handle($record, auth()->user(), $data['transaction_type'], (float) $data['amount'], $data['method'], $data['description'] ?? null);
                            Notification::make()->title('Event transaction recorded')->success()->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title('Unable to record transaction')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
