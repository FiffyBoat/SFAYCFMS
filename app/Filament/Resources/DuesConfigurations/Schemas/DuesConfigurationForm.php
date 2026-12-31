<?php

namespace App\Filament\Resources\DuesConfigurations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DuesConfigurationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('financial_year_id')
                    ->relationship('financialYear', 'name')
                    ->preload()
                    ->required(),
                TextInput::make('amount')
                    ->label('Monthly dues rate')
                    ->prefix('GH₵')
                    ->numeric()
                    ->minValue(0.01)
                    ->required(),
                DatePicker::make('effective_from')
                    ->required(),
                DatePicker::make('effective_to')
                    ->afterOrEqual('effective_from'),
            ]);
    }
}
