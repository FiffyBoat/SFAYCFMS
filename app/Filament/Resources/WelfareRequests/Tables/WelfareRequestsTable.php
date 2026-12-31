<?php

namespace App\Filament\Resources\WelfareRequests\Tables;

use App\Actions\Welfare\DecideWelfareRequest;
use App\Actions\Welfare\DisburseWelfareRequest;
use App\Models\WelfareRequest;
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

class WelfareRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('member.membership_no')
                    ->label('Member')
                    ->formatStateUsing(fn (WelfareRequest $record): string => "{$record->member->membership_no} · {$record->member->first_name} {$record->member->last_name}")
                    ->searchable(['member.membership_no', 'member.first_name', 'member.last_name']),
                TextColumn::make('request_type')
                    ->label('Occasion')
                    ->searchable(),
                TextColumn::make('urgency')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'emergency' => 'danger',
                        'urgent' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('amount_requested')
                    ->label('Proposed')
                    ->money('GHS')
                    ->sortable(),
                TextColumn::make('approved_amount')
                    ->label('Approved')
                    ->money('GHS')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('disbursement.paid_at')
                    ->label('Paid on')
                    ->date()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'approved' => 'info',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'submitted' => 'Submitted',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    'paid' => 'Paid',
                ]),
                SelectFilter::make('urgency')->options([
                    'normal' => 'Normal',
                    'urgent' => 'Urgent',
                    'emergency' => 'Emergency',
                ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (WelfareRequest $record): bool => $record->status === 'submitted'
                        && (auth()->user()?->can('welfare.manage') ?? false)
                        && (auth()->user()?->member_id !== $record->member_id))
                    ->form(fn (WelfareRequest $record): array => [
                        TextInput::make('approved_amount')
                            ->label('Approved benefit amount')
                            ->prefix('GH₵')
                            ->numeric()
                            ->minValue(0.01)
                            ->default((float) $record->amount_requested)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Committee notes (internal only)')
                            ->maxLength(1000),
                    ])
                    ->action(function (WelfareRequest $record, array $data, DecideWelfareRequest $decide): void {
                        try {
                            $decide->handle(
                                $record,
                                auth()->user(),
                                true,
                                $data['notes'] ?? null,
                                (float) $data['approved_amount'],
                            );
                            Notification::make()->title('Welfare case approved')->success()->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title('Unable to approve')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (WelfareRequest $record): bool => $record->status === 'submitted'
                        && (auth()->user()?->can('welfare.manage') ?? false)
                        && (auth()->user()?->member_id !== $record->member_id))
                    ->form([Textarea::make('notes')->label('Reason (internal only)')->required()])
                    ->action(function (WelfareRequest $record, array $data, DecideWelfareRequest $decide): void {
                        try {
                            $decide->handle($record, auth()->user(), false, $data['notes']);
                            Notification::make()->title('Welfare case declined')->warning()->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title('Unable to decline')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('disburse')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->visible(fn (WelfareRequest $record): bool => $record->status === 'approved' && (auth()->user()?->can('welfare.disburse') ?? false))
                    ->form([
                        Select::make('method')->options(['cash' => 'Cash', 'momo' => 'Mobile Money'])->required(),
                        TextInput::make('reference')->label('Payment reference')->placeholder('MoMo transaction ID or voucher no.')->maxLength(255),
                    ])
                    ->action(function (WelfareRequest $record, array $data, DisburseWelfareRequest $disburse): void {
                        try {
                            $disburse->handle($record, auth()->user(), $data['method'], $data['reference'] ?? null);
                            Notification::make()
                                ->title('Welfare benefit disbursed')
                                ->body('Payment posted to ledger and reflected on the member\'s portal.')
                                ->success()
                                ->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title('Disbursement failed')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
