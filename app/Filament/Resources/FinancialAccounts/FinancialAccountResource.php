<?php

namespace App\Filament\Resources\FinancialAccounts;

use App\Filament\Resources\FinancialAccounts\Pages\CreateFinancialAccount;
use App\Filament\Resources\FinancialAccounts\Pages\EditFinancialAccount;
use App\Filament\Resources\FinancialAccounts\Pages\ListFinancialAccounts;
use App\Filament\Resources\FinancialAccounts\Schemas\FinancialAccountForm;
use App\Filament\Resources\FinancialAccounts\Tables\FinancialAccountsTable;
use App\Models\FinancialAccount;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FinancialAccountResource extends Resource
{
    protected static ?string $model = FinancialAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration & Accounting';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Cash & Bank Accounts';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('accounting.close') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return FinancialAccountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FinancialAccountsTable::configure($table);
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
            'index' => ListFinancialAccounts::route('/'),
            'create' => CreateFinancialAccount::route('/create'),
            'edit' => EditFinancialAccount::route('/{record}/edit'),
        ];
    }
}
