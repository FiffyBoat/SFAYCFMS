<?php

namespace App\Filament\Resources\Incomes\Schemas;

use App\Models\IncomeCategory;
use App\Models\Member;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class IncomeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('income_category_id')
                    ->relationship('category', 'name', fn ($query) => $query->where('is_active', true))
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')->required()->maxLength(255),
                    ])
                    ->createOptionUsing(fn (array $data): int => IncomeCategory::query()->create([
                        'name' => $data['name'],
                        'is_active' => true,
                    ])->getKey())
                    ->required(),
                TextInput::make('amount')
                    ->prefix('GH₵')
                    ->numeric()
                    ->minValue(0.01)
                    ->required(),
                DatePicker::make('received_date')
                    ->default(today())
                    ->required(),
                Select::make('method')
                    ->options(['cash' => 'Cash', 'momo' => 'Mobile Money'])
                    ->required(),
                Select::make('member_id')
                    ->label('Member (optional)')
                    ->relationship('member', 'membership_no')
                    ->getOptionLabelFromRecordUsing(fn (Member $record): string => "{$record->membership_no} — {$record->first_name} {$record->last_name}")
                    ->searchable(['membership_no', 'first_name', 'last_name'])
                    ->preload(),
                TextInput::make('donor_name')
                    ->label('Donor / source name')
                    ->maxLength(255),
                TextInput::make('reference')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                FileUpload::make('evidence')
                    ->label('Supporting documents')
                    ->multiple()
                    ->disk('local')
                    ->directory('income-evidence')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->dehydrated(false)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->columnSpanFull(),
                Hidden::make('recorded_by')
                    ->default(fn (): ?int => auth()->id())
                    ->dehydratedWhenHidden(),
                Hidden::make('status')
                    ->default('pending')
                    ->dehydratedWhenHidden(),
            ]);
    }
}
