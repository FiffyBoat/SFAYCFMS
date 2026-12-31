<?php

namespace App\Filament\Resources\Budgets\Schemas;

use App\Models\ExpenseCategory;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BudgetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Budget Overview')
                    ->columns(2)
                    ->schema([
                        Select::make('financial_year_id')
                            ->relationship('financialYear', 'name')
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->placeholder('For example: 2026 Annual Choir Budget')
                            ->required()
                            ->maxLength(255),
                        Select::make('status')
                            ->options(['draft' => 'Draft', 'submitted' => 'Submitted', 'approved' => 'Approved'])
                            ->default('draft')
                            ->required(),
                        Textarea::make('description')
                            ->columnSpanFull(),
                    ]),
                Section::make('Budget Line Items')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->columns(2)
                            ->addActionLabel('Add budget line')
                            ->schema([
                                Select::make('expense_category_id')
                                    ->label('Expense category')
                                    ->relationship('expenseCategory', 'name', fn ($query) => $query->where('is_active', true))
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
                                TextInput::make('allocated_amount')
                                    ->label('Allocated amount')
                                    ->prefix('GH₵')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->required(),
                            ])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
