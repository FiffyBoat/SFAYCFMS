<?php

namespace App\Filament\Resources\AccountingPeriods\Schemas;

use App\Models\AccountingPeriod;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AccountingPeriodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('financial_year_id')
                    ->relationship('financialYear', 'name')
                    ->required(),
                DatePicker::make('period_start')
                    ->required(),
                DatePicker::make('period_end')
                    ->required(),
                Toggle::make('is_closed')
                    ->required()
                    ->disabled(fn (?AccountingPeriod $record): bool => $record?->is_closed ?? false)
                    ->helperText('Close periods from the list only after all journal entries are posted.'),
            ]);
    }
}
