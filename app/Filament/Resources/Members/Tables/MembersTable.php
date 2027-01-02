<?php

namespace App\Filament\Resources\Members\Tables;

use App\Models\Member;
use App\Support\MemberDuesSummary;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;

class MembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('membership_no')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'user',
                'duesAssessments' => fn ($q) => $q->withSum([
                    'paymentAllocations as paid_amount' => fn (Builder $pq): Builder => $pq->whereHas(
                        'payment',
                        fn (Builder $pmq): Builder => $pmq->where('status', 'verified'),
                    ),
                ], 'amount')->orderBy('period_start'),
            ])->withSum([
                'payments as verified_payments_total' => fn (Builder $pq): Builder => $pq->where('status', 'verified'),
            ], 'amount'))
            ->columns([
                TextColumn::make('membership_no')
                    ->label('Member no.')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('first_name')
                    ->label('Full name')
                    ->formatStateUsing(fn (Member $record): string => "{$record->first_name} {$record->last_name}")
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('date_joined')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'alumni' => 'info',
                        'suspended' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('dues_standing')
                    ->label('Dues standing')
                    ->state(function (Member $record): string {
                        $summary = app(MemberDuesSummary::class)->forMember($record);

                        if ($summary['overdue_balance'] > 0) {
                            return 'Owes GH₵ '.number_format($summary['overdue_balance'], 2)." ({$summary['overdue_count']})";
                        }

                        if ($summary['advance_credit'] > 0) {
                            return 'Paid ahead · GH₵ '.number_format($summary['advance_credit'], 2);
                        }

                        return 'Up to date';
                    })
                    ->badge()
                    ->color(function (Member $record): string {
                        $summary = app(MemberDuesSummary::class)->forMember($record);

                        if ($summary['overdue_balance'] > 0) {
                            return $summary['overdue_count'] >= 3 ? 'danger' : 'warning';
                        }

                        return $summary['advance_credit'] > 0 ? 'info' : 'success';
                    }),
                TextColumn::make('last_reminded_at')
                    ->label('Last reminded')
                    ->since()
                    ->placeholder('Never')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('emergency_contact')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'alumni' => 'Alumni',
                        'suspended' => 'Suspended',
                    ]),
                SelectFilter::make('dues_standing')
                    ->label('Dues standing')
                    ->options([
                        'overdue' => 'Overdue / In arrears',
                        'advance' => 'Paid in advance (credit)',
                        'uptodate' => 'Up to date',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $cutoffMonth = CarbonImmutable::now()->endOfMonth()->toDateString();

                        return match ($data['value'] ?? null) {
                            'overdue' => $query
                                ->where('status', 'active')
                                ->whereHas('duesAssessments', fn (Builder $dq): Builder => $dq
                                    ->whereDate('period_start', '<=', $cutoffMonth)
                                    ->whereIn('status', ['unpaid', 'partial'])),
                            'advance' => $query->where(function (Builder $q) use ($cutoffMonth): void {
                                $q->whereHas('duesAssessments', fn (Builder $dq): Builder => $dq
                                    ->whereDate('period_start', '>', $cutoffMonth)
                                    ->whereIn('status', ['paid', 'partial']))
                                    ->orWhereRaw(
                                        '(COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.member_id = members.id AND p.status = ?), 0) - COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa INNER JOIN payments p2 ON p2.id = pa.payment_id WHERE p2.member_id = members.id AND p2.status = ?), 0)) > 0',
                                        ['verified', 'verified'],
                                    );
                            }),
                            'uptodate' => $query->whereDoesntHave('duesAssessments', fn (Builder $dq): Builder => $dq
                                ->whereDate('period_start', '<=', $cutoffMonth)
                                ->whereIn('status', ['unpaid', 'partial'])),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                Action::make('sendEmailReminder')
                    ->label('Email reminder')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Member $record): string => 'Send an itemized overdue dues statement by email to '.($record->email ?: $record->user?->email ?: 'this member').'.')
                    ->visible(function (Member $record): bool {
                        if (! (auth()->user()?->can('dues.view') ?? false)) {
                            return false;
                        }

                        $email = filled($record->email) ? $record->email : $record->user?->email;

                        return filled($email) && app(MemberDuesSummary::class)->forMember($record)['overdue_balance'] > 0;
                    })
                    ->action(function (Member $record, MemberDuesSummary $duesSummary): void {
                        if ($duesSummary->sendEmailReminder($record)) {
                            Notification::make()
                                ->title('Overdue reminder emailed')
                                ->body("Sent reminder to {$record->first_name} {$record->last_name}.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Reminder not sent')
                                ->body('No email address or overdue balance found for this member.')
                                ->warning()
                                ->send();
                        }
                    }),
                Action::make('whatsappReminder')
                    ->label('WhatsApp')
                    ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->color('success')
                    ->visible(fn (Member $record): bool => (auth()->user()?->can('dues.view') ?? false)
                        && filled($record->phone)
                        && app(MemberDuesSummary::class)->forMember($record)['overdue_balance'] > 0)
                    ->url(fn (Member $record): string => app(MemberDuesSummary::class)->whatsappReminderUrl($record) ?? '#', shouldOpenInNewTab: true),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (Member $record): bool {
                        try {
                            return (bool) $record->delete();
                        } catch (QueryException) {
                            Notification::make()
                                ->title('Member cannot be deleted')
                                ->body('This member has linked dues, payments, or welfare records. Change their status to Inactive or Alumni instead.')
                                ->danger()
                                ->send();

                            return false;
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('emailOverdueReminders')
                        ->label('Send overdue email reminders')
                        ->icon(Heroicon::OutlinedBellAlert)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (): bool => auth()->user()?->can('dues.view') ?? false)
                        ->action(function (Collection $records, MemberDuesSummary $duesSummary): void {
                            $sent = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if ($duesSummary->sendEmailReminder($record)) {
                                    $sent++;
                                } else {
                                    $skipped++;
                                }
                            }

                            Notification::make()
                                ->title("Sent {$sent} overdue reminder(s)")
                                ->body($skipped > 0 ? "{$skipped} selected member(s) had no email or no overdue balance." : 'All selected overdue members were emailed.')
                                ->status($sent > 0 ? 'success' : 'warning')
                                ->send();
                        }),
                    DeleteBulkAction::make()
                        ->action(function (Collection $records): void {
                            $deleted = 0;
                            $blocked = 0;

                            foreach ($records as $record) {
                                try {
                                    $record->delete();
                                    $deleted++;
                                } catch (QueryException) {
                                    $blocked++;
                                }
                            }

                            if ($deleted > 0) {
                                Notification::make()
                                    ->title("Deleted {$deleted} member(s)")
                                    ->success()
                                    ->send();
                            }

                            if ($blocked > 0) {
                                Notification::make()
                                    ->title("{$blocked} member(s) kept")
                                    ->body('Members with existing dues, payments, or welfare records cannot be deleted.')
                                    ->warning()
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }
}
