<?php

namespace App\Filament\Resources\Incomes\Pages;

use App\Filament\Resources\Incomes\IncomeResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditIncome extends EditRecord
{
    protected static string $resource = IncomeResource::class;

    /** @var array<int, string> */
    protected array $uploadedEvidence = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->uploadedEvidence = $data['evidence'] ?? [];
        unset($data['evidence']);

        return $data;
    }

    protected function afterSave(): void
    {
        $disk = Storage::disk('local');
        foreach ($this->uploadedEvidence as $path) {
            $this->record->attachments()->create(['file_path' => $path, 'file_name' => basename($path), 'mime_type' => $disk->mimeType($path), 'file_size' => $disk->size($path), 'uploaded_by' => auth()->id()]);
        }
    }
}
