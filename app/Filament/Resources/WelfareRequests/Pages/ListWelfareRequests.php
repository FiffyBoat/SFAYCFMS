<?php

namespace App\Filament\Resources\WelfareRequests\Pages;

use App\Filament\Resources\WelfareRequests\WelfareRequestResource;
use App\Filament\Resources\WelfareRequests\Widgets\WelfareFundStats;
use App\Models\WelfareBenefitSchedule;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListWelfareRequests extends ListRecords
{
    protected static string $resource = WelfareRequestResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            WelfareFundStats::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('benefitSchedule')
                ->label('Benefit rates')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('welfare.manage') ?? false)
                ->fillForm(fn (): array => [
                    'schedules' => WelfareBenefitSchedule::query()
                        ->orderBy('occasion')
                        ->get(['occasion', 'default_amount', 'description', 'is_active'])
                        ->toArray(),
                ])
                ->form([
                    Repeater::make('schedules')
                        ->label('Standard choir welfare benefit amounts')
                        ->columns(3)
                        ->schema([
                            TextInput::make('occasion')->required()->maxLength(100),
                            TextInput::make('default_amount')->label('Default amount')->prefix('GH₵')->numeric()->minValue(0.01)->required(),
                            Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                            TextInput::make('description')->maxLength(255)->columnSpanFull(),
                        ])
                        ->addActionLabel('Add occasion rate'),
                ])
                ->action(function (array $data): void {
                    $occasions = [];

                    foreach ($data['schedules'] ?? [] as $row) {
                        $occasion = trim((string) ($row['occasion'] ?? ''));
                        if ($occasion === '') {
                            continue;
                        }

                        $occasions[] = $occasion;
                        WelfareBenefitSchedule::query()->updateOrCreate(
                            ['occasion' => $occasion],
                            [
                                'default_amount' => (float) $row['default_amount'],
                                'description' => $row['description'] ?? null,
                                'is_active' => (bool) ($row['is_active'] ?? true),
                            ],
                        );
                    }

                    WelfareBenefitSchedule::query()->whereNotIn('occasion', $occasions)->delete();

                    Notification::make()
                        ->title('Welfare benefit rates updated')
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->label('Log welfare case'),
        ];
    }
}
