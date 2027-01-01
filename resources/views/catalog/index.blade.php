<x-base-layout>
    <x-slot:title>
        {{ $heading }}
    </x-slot:title>

    <x-slot:description>
        {{ $description }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $heading }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $description }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url($canonicalUrl) }}">
    </x-slot:meta>

    <main>
        <div class="pt-4 pb-6" data-paginated="catalog">
            <section class="mb-4 xl:safe-area-inset">
                <div>
                    <div class="flex gap-1 pl-4 pr-4">
                        <div class="flex flex-wrap items-center w-full">
                            <h1 class="text-2xl font-bold">{{ $heading }}</h1>
                        </div>

                        <div class="flex flex-wrap flex-1 justify-end items-center w-full">
                            @can('contribute')
                                <x-simple-link class="whitespace-nowrap" href="{{ $newEntryUrl }}" wire:navigate>{{ $newEntryLabel }}</x-simple-link>
                            @endcan
                        </div>
                    </div>

                    @if ($adaptedUrl || $trailersUrl)
                        <div class="flex gap-2 mt-4 pl-4 pr-4 overflow-x-scroll no-scrollbar safe-area-inset-bleed">
                            @if ($adaptedUrl)
                                <x-link-button href="{{ $adaptedUrl }}" wire:navigate>{{ __('Adapted to Anime') }}</x-link-button>
                            @endif

                            @if ($trailersUrl)
                                <x-link-button href="{{ $trailersUrl }}" wire:navigate>{{ __('Trailers') }}</x-link-button>
                            @endif
                        </div>
                    @endif

                    <x-search-bar :criteria="$criteria" :action="$canonicalUrl">
                        <x-slot:rightBarButtonItems>
                            <x-square-link href="{{ $randomUrl }}" wire:navigate>
                                @svg('dice', 'fill-current', ['aria-labelledby' => $randomLabel, 'width' => '28'])
                            </x-square-link>
                        </x-slot:rightBarButtonItems>
                    </x-search-bar>
                </div>
            </section>

            <livewire:components.index-results
                :model="$model"
                :query="$query"
                :search-types="$searchTypes"
                :empty-state="['image' => $emptyImage, 'heading' => $emptyHeading, 'description' => $emptyDescription]"
                :parameters="$parameters"
            />
        </div>
    </main>
</x-base-layout>
