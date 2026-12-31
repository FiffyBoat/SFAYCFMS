<?php

namespace App\Filament\Resources\Budgets;

use App\Filament\Resources\Budgets\Pages\CreateBudget;
use App\Filament\Resources\Budgets\Pages\EditBudget;
use App\Filament\Resources\Budgets\Pages\ListBudgets;
use App\Filament\Resources\Budgets\Schemas\BudgetForm;
use App\Filament\Resources\Budgets\Tables\BudgetsTable;
use App\Models\Budget;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BudgetResource extends Resource
{
    protected static ?string $model = Budget::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|\UnitEnum|null $navigationGroup = 'Welfare & Governance';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Budgets';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('budgets.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('budgets.manage') ?? false;
    }

    public static function canEdit(mixed $record): bool
    {
        return in_array($record->status, ['draft', 'submitted'], true) && (auth()->user()?->can('budgets.manage') ?? false);
    }

    public static function canDelete(mixed $record): bool
    {
        return $record->status === 'draft' && (auth()->user()?->can('budgets.manage') ?? false);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return BudgetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BudgetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBudgets::route('/'),
            'create' => CreateBudget::route('/create'),
            'edit' => EditBudget::route('/{record}/edit'),
        ];
    }
}
