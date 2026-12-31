<?php

namespace App\Filament\Resources\DuesConfigurations\Pages;

use App\Filament\Resources\DuesConfigurations\DuesConfigurationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDuesConfigurations extends ListRecords
{
    protected static string $resource = DuesConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
