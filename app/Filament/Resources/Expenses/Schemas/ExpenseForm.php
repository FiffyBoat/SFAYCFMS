<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Models\ExpenseCategory;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('expense_category_id')
                    ->relationship('category', 'name', fn ($query) => $query->where('is_active', true))
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')->required()->maxLength(255),
                    ])
                    ->createOptionUsing(fn (array $data): int => ExpenseCategory::query()->create([
                        'name' => $data['name'],
                        'is_active' => true,
                    ])->getKey())
                    ->required(),
                Textarea::make('description')
                    ->required()
                    ->maxLength(1000)
                    ->columnSpanFull(),
                FileUpload::make('evidence')
                    ->label('Evidence documents')
                    ->multiple()
                    ->disk('local')
                    ->directory('expense-evidence')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->dehydrated(false)
                    ->columnSpanFull(),
                TextInput::make('amount')
                    ->prefix('GH₵')
                    ->numeric()
                    ->minValue(0.01)
                    ->required(),
                DatePicker::make('expense_date')
                    ->default(today()),
                Hidden::make('requested_by')
                    ->default(fn (): ?int => auth()->id())
                    ->dehydratedWhenHidden(),
                Hidden::make('status')
                    ->default('draft')
                    ->dehydratedWhenHidden(),
            ]);
    }
}
