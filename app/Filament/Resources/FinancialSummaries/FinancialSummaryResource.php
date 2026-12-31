<?php

namespace App\Filament\Resources\FinancialSummaries;

use App\Filament\Resources\FinancialSummaries\Pages\CreateFinancialSummary;
use App\Filament\Resources\FinancialSummaries\Pages\EditFinancialSummary;
use App\Filament\Resources\FinancialSummaries\Pages\ListFinancialSummaries;
use App\Filament\Resources\FinancialSummaries\Schemas\FinancialSummaryForm;
use App\Filament\Resources\FinancialSummaries\Tables\FinancialSummariesTable;
use App\Models\FinancialSummary;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FinancialSummaryResource extends Resource
{
    protected static ?string $model = FinancialSummary::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Welfare & Governance';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Published Summaries';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('reports.generate') ?? false;
    }

    public static function canEdit(mixed $record): bool
    {
        return $record->status === 'draft' && (auth()->user()?->can('reports.generate') ?? false);
    }

    public static function canDelete(mixed $record): bool
    {
        return $record->status === 'draft' && (auth()->user()?->can('reports.generate') ?? false);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return FinancialSummaryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FinancialSummariesTable::configure($table);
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
            'index' => ListFinancialSummaries::route('/'),
            'create' => CreateFinancialSummary::route('/create'),
            'edit' => EditFinancialSummary::route('/{record}/edit'),
        ];
    }
}
