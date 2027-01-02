<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Models\Member;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('member_id')
                    ->relationship('member', 'membership_no')
                    ->getOptionLabelFromRecordUsing(fn (Member $record): string => "{$record->membership_no} — {$record->first_name} {$record->last_name}")
                    ->searchable(['membership_no', 'first_name', 'last_name'])
                    ->preload()
                    ->required()
                    ->disabledOn('edit'),
                DatePicker::make('payment_date')
                    ->default(today())
                    ->required(),
                TextInput::make('amount')
                    ->prefix('GH₵')
                    ->required()
                    ->numeric()
                    ->minValue(0.01),
                Select::make('method')
                    ->options(['cash' => 'Cash', 'momo' => 'Mobile Money'])
                    ->required(),
                TextInput::make('reference')
                    ->placeholder('MoMo transaction ID or cash book ref')
                    ->maxLength(255),
                Toggle::make('is_historical')
                    ->label('Historical / pre-cutover payment')
                    ->helperText('Turn ON for old paper-book payments from past years so they clear historical dues without inflating current cash balances.')
                    ->default(false),
                Hidden::make('recorded_by')
                    ->default(fn (): ?int => auth()->id())
                    ->dehydratedWhenHidden(),
                Hidden::make('status')
                    ->default('pending')
                    ->dehydratedWhenHidden(),
            ]);
    }
}
