@props(['statuses', 'status'])

<div class="fixed bottom-0 left-0 right-0 z-50 bg-blur backdrop-blur-sm border-t border-primary xl:safe-area-inset" aria-hidden="true" data-library-action-bar data-library-drop-bar hidden>
    <div class="flex gap-2 pt-2 pr-4 pb-2 pl-4" data-library-actions>
        @foreach ($statuses as $value => $title)
            <p
                class="flex flex-1 items-center justify-center min-w-0 pr-2 pl-2 rounded-lg text-sm font-semibold {{ $value === $status ? 'text-secondary opacity-50' : 'bg-secondary' }}"
                style="height: 48px;"
                data-library-drop="{{ $value }}"
            >
                <span class="truncate pointer-events-none">{{ __($title) }}</span>
            </p>
        @endforeach
    </div>
</div>
