@props(['viewMode'])

@php
    $viewModes = [
        'list' => ['title' => __('List'), 'icon' => 'list_bullet'],
        'graph' => ['title' => __('Graph'), 'icon' => 'arrow_triangle_branch'],
        'timeline' => ['title' => __('Timeline'), 'icon' => 'chart_bar_doc_horizontal'],
        'calendar' => ['title' => __('Calendar'), 'icon' => 'calendar'],
        'reading' => ['title' => __('Reading'), 'icon' => 'book'],
    ];
    $currentViewMode = $viewModes[$viewMode] ?? $viewModes['list'];
@endphp

<x-dropdown id="journal-view-menu" align="right" width="48">
    <x-slot:trigger>
        <x-square-button title="{{ __('View') }}" aria-haspopup="menu">
            @svg($currentViewMode['icon'], 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
            <span class="ml-2 mr-2 whitespace-nowrap">{{ $currentViewMode['title'] }}</span>
        </x-square-button>
    </x-slot:trigger>

    <x-slot:content>
        <div role="menu" aria-label="{{ __('View') }}">
            @foreach ($viewModes as $key => $mode)
                <a
                    class="flex items-center gap-2 pl-4 pr-4 pt-2 pb-2 text-sm hover:bg-tertiary focus:bg-tertiary"
                    href="{{ route('journal.index', ['view' => $key]) }}"
                    role="menuitemradio"
                    aria-checked="{{ $key === $viewMode ? 'true' : 'false' }}"
                    data-journal-view="{{ $key }}"
                    x-on:click="open = false"
                >
                    @svg($mode['icon'], 'fill-current shrink-0', ['width' => '16', 'aria-hidden' => 'true'])
                    <span class="flex-1">{{ $mode['title'] }}</span>

                    @if ($key === $viewMode)
                        @svg('checkmark', 'fill-current shrink-0 text-tint', ['width' => '14', 'aria-hidden' => 'true'])
                    @endif
                </a>
            @endforeach

            <x-hr />

            <a
                class="flex items-center gap-2 pl-4 pr-4 pt-2 pb-2 text-sm hover:bg-tertiary focus:bg-tertiary"
                href="{{ route('journal.undated') }}"
                role="menuitem"
                wire:navigate
            >
                @svg('clock_badge_questionmark', 'fill-current shrink-0', ['width' => '16', 'aria-hidden' => 'true'])
                <span class="flex-1">{{ __('Logged Without a Date') }}</span>
            </a>
        </div>
    </x-slot:content>
</x-dropdown>
