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
        <div class="pb-6" data-paginated="catalog">
            <x-page-header :title="$heading">
                <x-search-bar :criteria="$criteria" :action="$canonicalUrl">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ $randomUrl }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => $randomLabel, 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-page-header>

            <livewire:components.index-results
                :model="$model"
                :query="$query"
                :empty-state="['image' => $emptyImage, 'heading' => $emptyHeading, 'description' => $emptyDescription]"
                listing="continuing"
                :parameters="$parameters"
            />
        </div>
    </main>
</x-base-layout>
