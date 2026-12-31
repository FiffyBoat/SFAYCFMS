<?php

namespace App\Filament\Resources\DuesConfigurations\Pages;

use App\Filament\Resources\DuesConfigurations\DuesConfigurationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDuesConfiguration extends EditRecord
{
    protected static string $resource = DuesConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
