<?php

namespace App\Filament\Resources\DuesAssessments;

use App\Filament\Resources\DuesAssessments\Pages\CreateDuesAssessment;
use App\Filament\Resources\DuesAssessments\Pages\EditDuesAssessment;
use App\Filament\Resources\DuesAssessments\Pages\ListDuesAssessments;
use App\Filament\Resources\DuesAssessments\Schemas\DuesAssessmentForm;
use App\Filament\Resources\DuesAssessments\Tables\DuesAssessmentsTable;
use App\Models\DuesAssessment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DuesAssessmentResource extends Resource
{
    protected static ?string $model = DuesAssessment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Choir & Membership';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Dues & Levies';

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
        return (auth()->user()?->can('dues.configure') ?? false)
            && in_array($record->status, ['unpaid', 'open'], true)
            && ! $record->paymentAllocations()->exists();
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('dues.configure') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return DuesAssessmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DuesAssessmentsTable::configure($table);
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
            'index' => ListDuesAssessments::route('/'),
            'create' => CreateDuesAssessment::route('/create'),
            'edit' => EditDuesAssessment::route('/{record}/edit'),
        ];
    }
}
