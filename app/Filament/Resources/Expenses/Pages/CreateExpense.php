<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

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
        foreach ($this->uploadedEvidence as $path) {
            $disk = Storage::disk('local');
            $this->record->attachments()->create([
                'file_path' => $path,
                'file_name' => basename($path),
                'mime_type' => $disk->mimeType($path),
                'file_size' => $disk->size($path),
                'uploaded_by' => auth()->id(),
            ]);
        }
    }
}
