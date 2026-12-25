<x-base-layout>
    <x-slot:title>
        {{ __('Journal') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Every episode you watched on :x, by day, by anime, and by month.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Journal') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Every episode you watched on :x, by day, by anime, and by month.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/placeholders/anime_poster.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('journal.index') }}">
    </x-slot:meta>

    <x-slot:scripts>
        @vite(['resources/js/journal.js'])
    </x-slot:scripts>

    <main data-journal>
        <div class="pb-6" data-paginated="journal">
            <x-page-header :title="__('Journal')">
                <x-slot:actions>
                    <x-journal.view-menu :view-mode="$viewMode" />
                </x-slot:actions>

                @if ($viewMode === 'timeline' && !$isEmpty)
                    @include('journal.partials.timeline-axis', ['scale' => $arrangement->timelineScale()])
                @endif
            </x-page-header>

            @if ($isEmpty && $viewMode === 'reading')
                <x-empty-state image="empty_manga_library.webp" :heading="__('No Reading Yet')" :description="__('Chapters you mark as read show up here.')" />
            @elseif ($isEmpty)
                <x-empty-state image="empty_anime_library.webp" :heading="__('No Journal Entries')" :description="__('Episodes you watch show up here.')" />
            @elseif ($viewMode === 'calendar')
                @include('journal.partials.calendar')
            @else
                <livewire:components.journal-rows :view-mode="$viewMode" />
            @endif
        </div>
    </main>
</x-base-layout>
