<?php

namespace App\Filament\Resources\DuesAssessments\Pages;

use App\Filament\Resources\DuesAssessments\DuesAssessmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDuesAssessment extends EditRecord
{
    protected static string $resource = DuesAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
