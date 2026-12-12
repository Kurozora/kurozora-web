<x-base-layout>
    <x-slot:title>
        {{ __('Logged Without a Date') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('The episodes you logged on :x without a date.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Logged Without a Date') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('The episodes you logged on :x without a date.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/placeholders/anime_poster.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('journal.undated') }}">
    </x-slot:meta>

    <x-slot:scripts>
        @vite(['resources/js/journal.js'])
    </x-slot:scripts>

    <main data-journal>
        <div class="pb-6">
            <x-back-link
                :url="route('journal.index')"
                :label="__('Journal')"
                :title="__('Logged Without a Date')"
            />

            @if ($isEmpty)
                <x-empty-state image="empty_anime_library.webp" :heading="__('No Viewings Without a Date')" :description="__('Episodes you log with “I don’t remember the date” show up here.')" />
            @else
                <livewire:components.journal-rows view-mode="undated" />
            @endif
        </div>
    </main>
</x-base-layout>
