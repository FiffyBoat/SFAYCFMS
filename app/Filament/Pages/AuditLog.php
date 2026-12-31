<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

class AuditLog extends Page
{
    use WithPagination;

    protected string $view = 'filament.pages.audit-log';

    protected static ?string $navigationLabel = 'Audit Log';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration & Accounting';

    protected static ?int $navigationSort = 5;

    public string $search = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('audit.view') ?? false;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function getActivities(): LengthAwarePaginator
    {
        return Activity::query()
            ->with('causer')
            ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                $query->where('description', 'like', '%'.$this->search.'%')
                    ->orWhere('subject_type', 'like', '%'.$this->search.'%');
            }))
            ->latest()
            ->paginate(25);
    }
}
