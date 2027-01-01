<a
    class="relative flex items-center gap-2 h-8 w-full pr-2 pl-2 bg-blur border border-primary rounded-lg shadow-xs text-sm text-secondary transition duration-150 ease-in-out hover:text-primary"
    href="{{ route('search.index') }}"
    aria-keyshortcuts="Meta+K Control+K /"
    wire:navigate
    data-search-open
    data-needs-connection
>
    @svg('magnifyingglass', 'fill-current shrink-0', ['width' => '14'])

    <span class="grow">{{ __('Search') }}</span>

    <span class="text-xs" aria-hidden="true">⌘K</span>
</a>
