<?php

namespace App\Filament\Resources\WelfareRequests;

use App\Filament\Resources\WelfareRequests\Pages\CreateWelfareRequest;
use App\Filament\Resources\WelfareRequests\Pages\EditWelfareRequest;
use App\Filament\Resources\WelfareRequests\Pages\ListWelfareRequests;
use App\Filament\Resources\WelfareRequests\Schemas\WelfareRequestForm;
use App\Filament\Resources\WelfareRequests\Tables\WelfareRequestsTable;
use App\Models\WelfareRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WelfareRequestResource extends Resource
{
    protected static ?string $model = WelfareRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|\UnitEnum|null $navigationGroup = 'Welfare & Governance';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Welfare Cases';

    protected static ?string $modelLabel = 'Welfare Case';

    protected static ?string $pluralModelLabel = 'Welfare Cases';

    public static function getNavigationBadge(): ?string
    {
        $count = WelfareRequest::query()->where('status', 'submitted')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('welfare.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('welfare.manage') ?? false;
    }

    public static function canEdit(mixed $record): bool
    {
        return $record->status === 'submitted' && (auth()->user()?->can('welfare.manage') ?? false);
    }

    public static function canDelete(mixed $record): bool
    {
        return $record->status === 'submitted' && ! $record->disbursement()->exists() && (auth()->user()?->can('welfare.manage') ?? false);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return WelfareRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WelfareRequestsTable::configure($table);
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
            'index' => ListWelfareRequests::route('/'),
            'create' => CreateWelfareRequest::route('/create'),
            'edit' => EditWelfareRequest::route('/{record}/edit'),
        ];
    }
}
