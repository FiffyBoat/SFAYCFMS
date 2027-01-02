<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use App\Support\CsvImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importOldPayments')
                ->label('Import old payments')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('payments.record') ?? false)
                ->modalDescription('Bulk-import historical cash/MoMo payments from paper records. Tip: create past Financial Years, Monthly Dues Rates, and generate old months first so payments auto-allocate cleanly.')
                ->form([
                    FileUpload::make('csv_file')
                        ->label('CSV file (optional if pasting below)')
                        ->disk('local')
                        ->directory('imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']),
                    Textarea::make('csv_text')
                        ->label('Or paste CSV / Excel rows')
                        ->rows(6)
                        ->placeholder("membership_no,payment_date,amount,method,reference\nSFYC-10001,2024-06-12,120.00,cash,BOOK-2024-018"),
                    Toggle::make('auto_verify_and_allocate')
                        ->label('Verify & auto-allocate (FIFO) immediately')
                        ->default(true)
                        ->visible(fn (): bool => auth()->user()?->can('payments.verify') ?? false),
                    Toggle::make('is_historical')
                        ->label('Mark as historical / pre-cutover records')
                        ->helperText('Keeps current Cash/Bank balances untouched while issuing receipts and clearing old member dues.')
                        ->default(true),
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

                    $result = $importer->importPayments(
                        $raw,
                        auth()->user(),
                        (bool) ($data['auto_verify_and_allocate'] ?? true),
                        (bool) ($data['is_historical'] ?? true),
                    );
                    $errorPreview = $result['errors'] !== [] ? ' Errors: '.implode(' | ', array_slice($result['errors'], 0, 3)) : '';

                    Notification::make()
                        ->title("Payments imported: {$result['imported']} ({$result['verified']} verified)")
                        ->body("Skipped: {$result['skipped']}.{$errorPreview}")
                        ->status($result['imported'] > 0 ? 'success' : 'warning')
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
