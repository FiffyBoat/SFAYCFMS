<?php

namespace App\Filament\Resources\Incomes\Pages;

use App\Filament\Resources\Incomes\IncomeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateIncome extends CreateRecord
{
    protected static string $resource = IncomeResource::class;

    /** @var array<int, string> */
    protected array $uploadedEvidence = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->uploadedEvidence = $data['evidence'] ?? [];
        unset($data['evidence']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $disk = Storage::disk('local');
        foreach ($this->uploadedEvidence as $path) {
            $this->record->attachments()->create(['file_path' => $path, 'file_name' => basename($path), 'mime_type' => $disk->mimeType($path), 'file_size' => $disk->size($path), 'uploaded_by' => auth()->id()]);
        }
    }
}
