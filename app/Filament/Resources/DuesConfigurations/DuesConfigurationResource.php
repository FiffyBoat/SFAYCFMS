<?php

namespace App\Filament\Resources\DuesConfigurations;

use App\Filament\Resources\DuesConfigurations\Pages\CreateDuesConfiguration;
use App\Filament\Resources\DuesConfigurations\Pages\EditDuesConfiguration;
use App\Filament\Resources\DuesConfigurations\Pages\ListDuesConfigurations;
use App\Filament\Resources\DuesConfigurations\Schemas\DuesConfigurationForm;
use App\Filament\Resources\DuesConfigurations\Tables\DuesConfigurationsTable;
use App\Models\DuesConfiguration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DuesConfigurationResource extends Resource
{
    protected static ?string $model = DuesConfiguration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Choir & Membership';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Monthly Dues Rates';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('dues.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('dues.configure') ?? false;
    }

    public static function canEdit(mixed $record): bool
    {
        return auth()->user()?->can('dues.configure') ?? false;
    }

    public static function canDelete(mixed $record): bool
    {
        return auth()->user()?->can('dues.configure') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('dues.configure') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return DuesConfigurationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DuesConfigurationsTable::configure($table);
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
            'index' => ListDuesConfigurations::route('/'),
            'create' => CreateDuesConfiguration::route('/create'),
            'edit' => EditDuesConfiguration::route('/{record}/edit'),
        ];
    }
}
