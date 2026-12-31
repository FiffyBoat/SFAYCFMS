<?php

namespace App\Filament\Resources\WelfareRequests\Pages;

use App\Filament\Resources\WelfareRequests\WelfareRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWelfareRequest extends EditRecord
{
    protected static string $resource = WelfareRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
