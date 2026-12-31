<div class="space-y-3">
    @forelse ($attachments as $attachment)
        <div class="flex items-center justify-between gap-4 rounded-xl border border-gray-200 p-3 dark:border-white/10">
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $attachment->file_name }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ number_format(($attachment->file_size ?? 0) / 1024, 1) }} KB · {{ $attachment->mime_type ?? 'Document' }}
                </p>
            </div>
            <a
                class="inline-flex shrink-0 items-center rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-500"
                href="{{ route('attachments.download', $attachment) }}"
            >
                Download
            </a>
        </div>
    @empty
        <p class="text-sm text-gray-500 dark:text-gray-400">No supporting documents attached.</p>
    @endforelse
</div>
