<x-base-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Join :x and build your own anime, manga and game library for free. Keep track of the series you love, and the ones you will love next.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Join :x and build your own anime, manga and game library for free. Keep track of the series you love, and the ones you will love next.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
    </x-slot:meta>

    <main>
        <div class="pb-6" data-paginated="favorites">
            <x-page-header :title="$title">
                <x-library.kind-control :urls="$kindURLs" :kind="$kind" />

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
                listing="favorites"
                :parameters="['kind' => $kind]"
                :owner="$user"
            />
        </div>
    </main>
</x-base-layout>
