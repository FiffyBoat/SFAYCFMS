<x-filament-panels::page>
    <style>
        .sfyc-audit-stack {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            min-width: 0;
        }
        .sfyc-audit-stack > * {
            min-width: 0;
        }
        .sfyc-audit-search {
            width: 100%;
            max-width: 28rem;
        }
        .sfyc-audit-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 0.375rem;
        }
        :where(.dark, .dark *) .sfyc-audit-label {
            color: var(--gray-200);
        }
        .sfyc-audit-table-wrap {
            overflow-x: auto;
        }
        .sfyc-audit-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.875rem;
        }
        .sfyc-audit-table th {
            padding: 0.75rem 1rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--gray-500);
            border-bottom: 1px solid rgb(15 23 42 / 0.1);
        }
        .sfyc-audit-table td {
            padding: 0.875rem 1rem;
            border-bottom: 1px solid rgb(15 23 42 / 0.06);
        }
        :where(.dark, .dark *) .sfyc-audit-table th {
            color: var(--gray-400);
            border-bottom-color: rgb(255 255 255 / 0.12);
        }
        :where(.dark, .dark *) .sfyc-audit-table td {
            border-bottom-color: rgb(255 255 255 / 0.06);
        }
        .sfyc-audit-pagination {
            margin-top: 1rem;
        }
    </style>

    <div class="sfyc-audit-stack">
        <div class="sfyc-audit-search">
            <label class="sfyc-audit-label" for="audit-search">Search activity</label>
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input
                    id="audit-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Action description or record type"
                />
            </x-filament::input.wrapper>
        </div>

        <x-filament::section
            heading="Activity log"
            description="Immutable audit trail of financial and membership actions"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedClipboardDocumentList"
        >
            <div class="sfyc-audit-table-wrap">
                <table class="sfyc-audit-table">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Record</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->getActivities() as $activity)
                            <tr>
                                <td style="white-space: nowrap; color: var(--gray-500);">{{ $activity->created_at?->format('d M Y H:i') }}</td>
                                <td>{{ $activity->causer?->name ?? 'System' }}</td>
                                <td><strong>{{ $activity->description }}</strong></td>
                                <td>
                                    <x-filament::badge color="gray">
                                        {{ class_basename($activity->subject_type ?? 'Unknown') }} #{{ $activity->subject_id ?? '—' }}
                                    </x-filament::badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 2rem; color: var(--gray-500);">
                                    No activity has been recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sfyc-audit-pagination">
                {{ $this->getActivities()->links() }}
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
