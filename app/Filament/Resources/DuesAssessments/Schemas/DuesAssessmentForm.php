<?php

namespace App\Filament\Resources\DuesAssessments\Schemas;

use App\Models\Member;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DuesAssessmentForm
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
                    ->required(),
                Select::make('financial_year_id')
                    ->relationship('financialYear', 'name')
                    ->preload()
                    ->required(),
                DatePicker::make('period_start')
                    ->label('Assessment month / date')
                    ->required(),
                Select::make('assessment_type')
                    ->options([
                        'dues' => 'Monthly dues',
                        'levy' => 'Special levy',
                    ])
                    ->required()
                    ->default('dues'),
                TextInput::make('amount_due')
                    ->prefix('GH₵')
                    ->numeric()
                    ->minValue(0)
                    ->required(),
                TextInput::make('adjustment_amount')
                    ->label('Approved exemption / adjustment')
                    ->prefix('GH₵')
                    ->numeric()
                    ->minValue(0)
                    ->default(0),
                Textarea::make('adjustment_reason')
                    ->label('Adjustment reason')
                    ->maxLength(1000)
                    ->columnSpanFull(),
                Select::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'partial' => 'Partially paid',
                        'paid' => 'Paid',
                        'waived' => 'Waived',
                        'open' => 'Open',
                    ])
                    ->default('unpaid')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
            ]);
    }
}
