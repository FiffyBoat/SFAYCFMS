<?php

namespace App\Filament\Resources\WelfareRequests\Schemas;

use App\Models\Member;
use App\Models\WelfareBenefitSchedule;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class WelfareRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('member_id')
                    ->relationship('member', 'membership_no')
                    ->getOptionLabelFromRecordUsing(fn (Member $record): string => "{$record->membership_no} — {$record->first_name} {$record->last_name}")
                    ->searchable(['membership_no', 'first_name', 'last_name'])
                    ->preload()
                    ->required(),
                Select::make('request_type')
                    ->label('Welfare occasion / category')
                    ->options(function (): array {
                        $scheduled = WelfareBenefitSchedule::query()
                            ->where('is_active', true)
                            ->orderBy('occasion')
                            ->pluck('occasion', 'occasion')
                            ->all();

                        $defaults = [
                            'Childbirth' => 'Childbirth',
                            'Wedding / Marriage' => 'Wedding / Marriage',
                            'Funeral / Bereavement' => 'Funeral / Bereavement',
                            'Sickness / Hospitalization' => 'Sickness / Hospitalization',
                            'Emergency Support' => 'Emergency Support',
                            'Other' => 'Other',
                        ];

                        return $scheduled + $defaults;
                    })
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if ($state === null) {
                            return;
                        }

                        $defaultAmount = WelfareBenefitSchedule::query()
                            ->where('occasion', $state)
                            ->where('is_active', true)
                            ->value('default_amount');

                        if ($defaultAmount !== null) {
                            $set('amount_requested', (float) $defaultAmount);
                        }
                    })
                    ->required(),
                Select::make('urgency')
                    ->options([
                        'normal' => 'Normal',
                        'urgent' => 'Urgent',
                        'emergency' => 'Emergency',
                    ])
                    ->default('normal')
                    ->required(),
                TextInput::make('amount_requested')
                    ->label('Proposed benefit amount')
                    ->prefix('GH₵')
                    ->numeric()
                    ->minValue(0.01)
                    ->required(),
                TextInput::make('approved_amount')
                    ->label('Approved payout amount')
                    ->prefix('GH₵')
                    ->numeric()
                    ->minValue(0.01)
                    ->helperText('Leave blank until approved; defaults to proposed amount on approval.'),
                Select::make('status')
                    ->options(['submitted' => 'Submitted', 'approved' => 'Approved', 'rejected' => 'Rejected', 'paid' => 'Paid'])
                    ->default('submitted')
                    ->required(),
                Textarea::make('description')
                    ->label('Case summary')
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('confidential_notes')
                    ->label('Confidential committee notes')
                    ->helperText('Visible only to authorized welfare officers and never shown on the member portal.')
                    ->columnSpanFull(),
            ]);
    }
}
