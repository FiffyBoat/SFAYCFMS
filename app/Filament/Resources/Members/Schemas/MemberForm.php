<?php

namespace App\Filament\Resources\Members\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Choir Member Profile')
                    ->columns(2)
                    ->schema([
                        TextInput::make('membership_no')
                            ->label('Membership number')
                            ->placeholder('SFYC-001')
                            ->unique(ignoreRecord: true)
                            ->required()
                            ->maxLength(50),
                        DatePicker::make('date_joined')
                            ->default(today())
                            ->required(),
                        TextInput::make('first_name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('last_name')
                            ->required()
                            ->maxLength(100),
                    ]),
                Section::make('Contact & Membership Status')
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->maxLength(255),
                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                                'alumni' => 'Alumni',
                                'suspended' => 'Suspended',
                            ])
                            ->default('active')
                            ->required(),
                        TextInput::make('emergency_contact')
                            ->label('Emergency contact')
                            ->placeholder('Name & phone number')
                            ->maxLength(255),
                    ]),
            ]);
    }
}
