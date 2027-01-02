<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use App\Models\Member;
use App\Support\CsvImportService;
use App\Support\MemberDuesSummary;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class ListMembers extends ListRecords
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importOldMembers')
                ->label('Import old members')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('members.create') ?? false)
                ->modalDescription('Upload a CSV file or paste rows from Excel. Existing membership numbers will be updated without creating duplicates.')
                ->form([
                    FileUpload::make('csv_file')
                        ->label('CSV file (optional if pasting below)')
                        ->disk('local')
                        ->directory('imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']),
                    Textarea::make('csv_text')
                        ->label('Or paste CSV / Excel rows')
                        ->rows(6)
                        ->placeholder("membership_no,first_name,last_name,phone,email,date_joined,status\nSFYC-09001,Kofi,Mensah,0240000001,kofi@example.com,2021-03-14,alumni"),
                ])
                ->action(function (array $data, CsvImportService $importer): void {
                    $raw = '';
                    if (! empty($data['csv_file'])) {
                        $raw = (string) Storage::disk('local')->get($data['csv_file']);
                        Storage::disk('local')->delete($data['csv_file']);
                    } elseif (filled($data['csv_text'] ?? null)) {
                        $raw = (string) $data['csv_text'];
                    }

                    if (trim($raw) === '') {
                        Notification::make()->title('No CSV data provided')->warning()->send();

                        return;
                    }

                    $result = $importer->importMembers($raw);
                    $errorPreview = $result['errors'] !== [] ? ' Errors: '.implode(' | ', array_slice($result['errors'], 0, 3)) : '';

                    Notification::make()
                        ->title("Members processed: {$result['imported']} added, {$result['updated']} updated")
                        ->body("Skipped: {$result['skipped']}.{$errorPreview}")
                        ->status(($result['imported'] + $result['updated']) > 0 ? 'success' : 'warning')
                        ->send();
                }),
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
