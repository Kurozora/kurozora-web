@php
    $backgroundColor = match ($genre->color) {
        '#ffffff' => 'background: linear-gradient(-45deg, rgb(56, 62, 87) 22%, rgb(98, 112, 170) 88%)',
        default => 'background-color: ' . $genre->color
    };
@endphp

<x-base-layout>
    <x-slot:title>
        {{ $genre->name }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of :x anime only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $genre->name, 'y' => config('app.name')]) }} {{ $genre->description }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $genre->name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the extensive list of :x anime only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $genre->name, 'y' => config('app.name')]) }} {{ $genre->description }}" />
        <meta property="og:image" content="{{ $genre->getFirstMediaFullUrl(\App\Enums\MediaCollection::Symbol()) ?? asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('genres.details', $genre) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        genres/{{ $genre->id }}
    </x-slot:appArgument>

    <main>
        <div class="pt-4 pb-6">
            <section class="relative mb-8 ml-4 mr-4 rounded-lg shadow-md overflow-hidden" style="{{ $backgroundColor }}">
                <picture class="relative flex justify-center">
                    <img class="aspect-square lazyload" width="250px" data-sizes="auto" data-src="{{ $genre->getFirstMediaFullUrl(\App\Enums\MediaCollection::Symbol()) ?? asset('images/logos/logo.webp') }}" alt="{{ $genre->name }} Symbol" title="{{ $genre->name }}">

                    <div class="absolute top-0 left-0 h-full w-full"></div>
                </picture>

                <div class="pr-3 pl-3 pt-4 pb-4 bg-black/30 backdrop-blur-sm text-center">
                    <p class="text-white font-bold leading-tight line-clamp-1">{{ $genre->name }}</p>
                    <p class="text-sm text-white/90 leading-tight">{{ $genre->description }}</p>
                </div>

                <div class="absolute top-0 right-0 flex gap-2 mt-4 mr-4">
                    @can('edit-catalog')
                        <x-circle-link href="{{ route('genres.edit', $genre) }}" rel="nofollow" :title="__('Edit')" wire:navigate>
                            @svg('pencil', 'fill-current', ['width' => '44'])
                        </x-circle-link>

                        <x-circle-link href="{{ route('genres.history', $genre) }}" rel="nofollow" :title="__('History')" wire:navigate>
                            @svg('list_bullet_rectangle', 'fill-current', ['width' => '44'])
                        </x-circle-link>
                    @endcan

                    <x-catalog-more-button :model="$genre" is-inline />
                </div>
            </section>

            <section>
                @foreach ($exploreCategories as $index => $exploreCategory)
                    @switch($exploreCategory->type)
                    @case(\App\Enums\ExploreCategoryTypes::MostPopularShows)
                        <section class="pb-8">
                            <div class="flex flex-nowrap gap-4 mt-5 pl-4 pr-4 snap-mandatory snap-x overflow-x-scroll no-scrollbar xl:safe-area-inset-scroll">
                                @foreach ($exploreCategoryItems[$exploreCategory->id] ?? [] as $anime)
                                    <x-lockups.banner-lockup :anime="$anime" />
                                @endforeach
                            </div>
                        </section>
                        @break
                    @default
                        <x-explore-category-section :explore-category="$exploreCategory" :genre="$genre" :items="$exploreCategoryItems[$exploreCategory->id] ?? null" />
                    @endswitch
                @endforeach
            </section>
        </div>
    </main>
</x-base-layout>
