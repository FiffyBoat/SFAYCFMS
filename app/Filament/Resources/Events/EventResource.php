<?php

namespace App\Filament\Resources\Events;

use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Events\RelationManagers\TransactionsRelationManager;
use App\Filament\Resources\Events\Schemas\EventForm;
use App\Filament\Resources\Events\Tables\EventsTable;
use App\Models\Event;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMusicalNote;

    protected static string|\UnitEnum|null $navigationGroup = 'Cash & Ledger';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Choir Events';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('expenses.create') ?? false;
    }

    public static function canEdit(mixed $record): bool
    {
        return $record->status !== 'completed' && (auth()->user()?->can('expenses.create') ?? false);
    }

    public static function canDelete(mixed $record): bool
    {
        return ! $record->transactions()->exists() && (auth()->user()?->can('expenses.create') ?? false);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return EventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EventsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            TransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }
}
