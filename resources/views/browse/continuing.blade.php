<x-base-layout>
    <x-slot:title>
        {{ __('Continuing this Season') }} | {{ $noun }}
    </x-slot:title>

    <x-slot:description>
        {{ $description }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Continuing this Season') }} | {{ $noun }} — {{ config('app.name') }}" />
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
                        </div>
                    </div>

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
                listing="continuing"
                :parameters="$parameters"
            />
        </div>
    </main>
</x-base-layout>
