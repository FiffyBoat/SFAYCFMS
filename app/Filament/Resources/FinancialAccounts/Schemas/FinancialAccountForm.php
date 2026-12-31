<?php

namespace App\Filament\Resources\FinancialAccounts\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class FinancialAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->placeholder('For example: Choir Main Bank Account')
                    ->required()
                    ->maxLength(255),
                Select::make('account_type')
                    ->options([
                        'cash' => 'Cash Box',
                        'bank' => 'Bank Account',
                        'momo' => 'Mobile Money Wallet',
                    ])
                    ->required(),
                TextInput::make('opening_balance')
                    ->prefix('GH₵')
                    ->numeric()
                    ->default(0)
                    ->required(),
                DatePicker::make('opening_balance_date'),
                TextInput::make('reconciled_balance')
                    ->prefix('GH₵')
                    ->numeric(),
                DatePicker::make('reconciled_at')
                    ->label('Last reconciled date'),
                Textarea::make('reconciliation_note')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->default(true)
                    ->required(),
            ]);
    }
}
