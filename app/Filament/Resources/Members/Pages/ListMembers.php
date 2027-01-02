<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use App\Models\Member;
use App\Support\MemberDuesSummary;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListMembers extends ListRecords
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('remindAllOverdue')
                ->label('Remind overdue members')
                ->icon(Heroicon::OutlinedBellAlert)
                ->color('warning')
                ->visible(fn (): bool => auth()->user()?->can('dues.view') ?? false)
                ->form([
                    Toggle::make('include_recent')
                        ->label('Include members already reminded within the last 24 hours')
                        ->default(false),
                ])
                ->modalDescription('Emails an itemized overdue dues reminder via Brevo to all active members who owe dues as of this month and have an email on file.')
                ->action(function (array $data, MemberDuesSummary $duesSummary): void {
                    $includeRecent = (bool) ($data['include_recent'] ?? false);
                    $sent = 0;
                    $noEmail = 0;
                    $recentSkipped = 0;

                    Member::query()
                        ->where('status', 'active')
                        ->with('user')
                        ->orderBy('membership_no')
                        ->each(function (Member $member) use ($duesSummary, $includeRecent, &$sent, &$noEmail, &$recentSkipped): void {
                            $summary = $duesSummary->forMember($member);
                            if ($summary['overdue_balance'] <= 0) {
                                return;
                            }

                            if (! $includeRecent && $member->last_reminded_at !== null && $member->last_reminded_at->greaterThan(now()->subDay())) {
                                $recentSkipped++;

                                return;
                            }

                            if ($duesSummary->sendEmailReminder($member)) {
                                $sent++;
                            } else {
                                $noEmail++;
                            }
                        });

                    Notification::make()
                        ->title("Overdue reminders sent: {$sent}")
                        ->body("Missing email: {$noEmail} · Skipped (recently reminded): {$recentSkipped}. Use the WhatsApp action in the table for members without email.")
                        ->status($sent > 0 ? 'success' : 'warning')
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
