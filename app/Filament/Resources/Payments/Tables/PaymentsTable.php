<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Actions\AllocatePayment;
use App\Actions\VerifyPayment;
use App\Models\DuesAssessment;
use App\Models\Payment;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('payment_date', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->withSum('paymentAllocations as allocated_total', 'amount'))
            ->columns([
                TextColumn::make('member.membership_no')
                    ->label('Member no.')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('member.first_name')
                    ->label('Member')
                    ->formatStateUsing(fn (Payment $record): string => $record->member->first_name.' '.$record->member->last_name)
                    ->searchable(['member.first_name', 'member.last_name']),
                TextColumn::make('payment_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('amount')
                    ->money('GHS')
                    ->sortable(),
                TextColumn::make('allocated_total')
                    ->label('Allocated')
                    ->money('GHS')
                    ->placeholder('GH₵0.00')
                    ->toggleable(),
                TextColumn::make('method')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'momo' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state): string => $state === 'momo' ? 'Mobile Money' : 'Cash'),
                TextColumn::make('reference')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('receipt.receipt_number')
                    ->label('Receipt')
                    ->placeholder('Pending')
                    ->toggleable(),
                TextColumn::make('recordedBy.name')
                    ->label('Recorded by')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('verifiedBy.name')
                    ->label('Verified by')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('verified_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'rejected', 'reversed' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'verified' => 'Verified',
                        'rejected' => 'Rejected',
                        'reversed' => 'Reversed',
                    ]),
                SelectFilter::make('method')
                    ->options(['cash' => 'Cash', 'momo' => 'Mobile Money']),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Verify')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Payment $record): bool => $record->status === 'pending' && (auth()->user()?->can('payments.verify') ?? false))
                    ->action(function (Payment $record, VerifyPayment $verifyPayment): void {
                        try {
                            $receipt = $verifyPayment->handle($record, auth()->user());
                            Notification::make()
                                ->title('Payment verified')
                                ->body("Receipt {$receipt->receipt_number} issued and posted to ledger.")
                                ->success()
                                ->send();
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->title('Cannot verify payment')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Payment $record): bool => $record->status === 'pending' && (auth()->user()?->can('payments.verify') ?? false))
                    ->action(function (Payment $record): void {
                        $record->update([
                            'status' => 'rejected',
                            'verified_by' => auth()->id(),
                            'verified_at' => now(),
                        ]);
                        Notification::make()->title('Payment rejected')->warning()->send();
                    }),
                Action::make('autoAllocate')
                    ->label('Auto-allocate')
                    ->icon(Heroicon::OutlinedBolt)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalDescription('Automatically apply this payment to the member\'s oldest unpaid dues and levies.')
                    ->visible(function (Payment $record): bool {
                        if ($record->status !== 'verified' || ! (auth()->user()?->can('payments.record') ?? false)) {
                            return false;
                        }

                        $remaining = round((float) $record->amount - (float) ($record->allocated_total ?? $record->paymentAllocations()->sum('amount')), 2);

                        return $remaining > 0;
                    })
                    ->action(function (Payment $record, AllocatePayment $allocatePayment): void {
                        try {
                            $count = $allocatePayment->allocateFifo($record);
                            Notification::make()
                                ->title($count > 0 ? 'Payment allocated' : 'No unpaid dues found')
                                ->body($count > 0
                                    ? "Applied payment across {$count} unpaid assessment(s)."
                                    : 'This member has no open dues or levies remaining to allocate.')
                                ->status($count > 0 ? 'success' : 'warning')
                                ->send();
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->title('Auto-allocation failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('allocate')
                    ->label('Allocate dues')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->visible(function (Payment $record): bool {
                        if ($record->status !== 'verified' || ! (auth()->user()?->can('payments.record') ?? false)) {
                            return false;
                        }

                        $remaining = round((float) $record->amount - (float) ($record->allocated_total ?? $record->paymentAllocations()->sum('amount')), 2);

                        return $remaining > 0;
                    })
                    ->form(fn (Payment $record): array => [
                        Select::make('dues_assessment_id')
                            ->label('Dues assessment')
                            ->options(function () use ($record): array {
                                return DuesAssessment::query()
                                    ->where('member_id', $record->member_id)
                                    ->whereNotIn('status', ['paid', 'waived'])
                                    ->whereDoesntHave('paymentAllocations', fn ($query) => $query->where('payment_id', $record->getKey()))
                                    ->withSum('paymentAllocations as allocated_total', 'amount')
                                    ->orderBy('period_start')
                                    ->get()
                                    ->mapWithKeys(function (DuesAssessment $assessment): array {
                                        $remaining = max($assessment->net_amount_due - (float) ($assessment->allocated_total ?? 0), 0);
                                        $type = $assessment->assessment_type === 'levy' ? 'Levy' : 'Dues';

                                        return [
                                            $assessment->id => $assessment->period_start->format('M Y')." ({$type}) — Balance GH₵ ".number_format($remaining, 2),
                                        ];
                                    })
                                    ->all();
                            })
                            ->searchable()
                            ->required(),
                        TextInput::make('amount')
                            ->prefix('GH₵')
                            ->numeric()
                            ->minValue(0.01)
                            ->default(fn (): float => max((float) $record->amount - (float) $record->paymentAllocations()->sum('amount'), 0))
                            ->helperText('Remaining unallocated payment: GH₵ '.number_format(max((float) $record->amount - (float) $record->paymentAllocations()->sum('amount'), 0), 2))
                            ->required(),
                    ])
                    ->action(function (Payment $record, array $data, AllocatePayment $allocatePayment): void {
                        try {
                            $allocatePayment->handle($record, DuesAssessment::query()->findOrFail($data['dues_assessment_id']), (float) $data['amount']);
                            Notification::make()
                                ->title('Payment allocated')
                                ->body('Dues allocation recorded and assessment status updated.')
                                ->success()
                                ->send();
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->title('Allocation failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('viewReceipt')
                    ->label('Receipt')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('gray')
                    ->visible(fn (Payment $record): bool => $record->status === 'verified' && $record->receipt !== null)
                    ->url(fn (Payment $record): string => route('receipts.show', $record->receipt), shouldOpenInNewTab: true),
                Action::make('shareReceipt')
                    ->label('Share')
                    ->icon(Heroicon::OutlinedShare)
                    ->color('success')
                    ->visible(fn (Payment $record): bool => $record->status === 'verified' && $record->receipt !== null)
                    ->url(fn (Payment $record): string => $record->receipt->whatsappShareUrl(), shouldOpenInNewTab: true),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
