<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Member;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                Select::make('member_id')
                    ->label('Linked choir member')
                    ->relationship('member', 'membership_no')
                    ->getOptionLabelFromRecordUsing(fn (Member $record): string => "{$record->membership_no} — {$record->first_name} {$record->last_name}")
                    ->searchable(['membership_no', 'first_name', 'last_name'])
                    ->preload(),
                Select::make('roles')
                    ->label('Roles')
                    ->multiple()
                    ->options([
                        'President' => 'President',
                        'Treasurer' => 'Treasurer',
                        'Financial Secretary' => 'Financial Secretary',
                        'Auditor' => 'Auditor',
                        'Welfare Officer' => 'Welfare Officer',
                        'Welfare Committee' => 'Welfare Committee',
                        'Member' => 'Member',
                    ])
                    ->default(fn (?User $record): array => $record?->getRoleNames()->all() ?? [])
                    ->helperText('You can assign multiple roles to one person (e.g. Financial Secretary + Treasurer) and separate them later.')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(false),
                Toggle::make('is_active')
                    ->label('Account active')
                    ->default(true)
                    ->required(),
            ]);
    }
}
