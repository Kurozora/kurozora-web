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
        <div class="pb-6" data-paginated="catalog">
            <x-page-header :title="$heading">
                <x-slot:actions>
                    @can('contribute')
                        <x-simple-link class="whitespace-nowrap" href="{{ $newEntryUrl }}" wire:navigate>{{ $newEntryLabel }}</x-simple-link>
                    @endcan
                </x-slot:actions>

                <x-search-bar :criteria="$criteria" :action="$canonicalUrl">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ $randomUrl }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => $randomLabel, 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-page-header>

            @if ($adaptedUrl || $trailersUrl)
                <section class="mb-4 xl:safe-area-inset">
                    <div class="flex gap-2 pl-4 pr-4 overflow-x-scroll no-scrollbar safe-area-inset-bleed">
                        @if ($adaptedUrl)
                            <x-link-button href="{{ $adaptedUrl }}" wire:navigate>{{ __('Adapted to Anime') }}</x-link-button>
                        @endif

                        @if ($trailersUrl)
                            <x-link-button href="{{ $trailersUrl }}" wire:navigate>{{ __('Trailers') }}</x-link-button>
                        @endif
                    </div>
                </section>
            @endif

            <livewire:components.index-results
                :model="$model"
                :query="$query"
                :empty-state="['image' => $emptyImage, 'heading' => $emptyHeading, 'description' => $emptyDescription]"
                :parameters="$parameters"
            />
        </div>
    </main>
</x-base-layout>
