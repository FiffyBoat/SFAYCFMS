<?php

namespace App\Filament\Resources\FinancialSummaries\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FinancialSummaryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('financial_year_id')->relationship('financialYear', 'name')->required(),
                DatePicker::make('period_start')->required(),
                DatePicker::make('period_end')->required()->afterOrEqual('period_start'),
                TextInput::make('version')->numeric()->default(1)->required(),
                KeyValue::make('snapshot_data')->required()->columnSpanFull(),
                Select::make('status')->options(['draft' => 'Draft', 'approved' => 'Approved', 'published' => 'Published'])->default('draft')->required(),
            ]);
    }
}
