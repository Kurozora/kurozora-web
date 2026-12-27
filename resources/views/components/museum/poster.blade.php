@props(['kind' => \App\Enums\UserLibraryKind::Anime])

@switch($kind)
@case(\App\Enums\UserLibraryKind::Manga)
    <div class="relative w-28 h-40">
        <x-book-cover class="w-full h-full">
            <img data-museum-poster-bg class="w-full h-full object-cover lazyload" data-sizes="auto" alt="">
        </x-book-cover>

        <a data-museum-poster-link class="absolute top-0 left-0 w-full h-full" wire:navigate></a>
    </div>
    @break
@case(\App\Enums\UserLibraryKind::Game)
    <div class="relative w-28 h-28">
        <picture data-museum-poster-bg class="relative block w-full h-full overflow-hidden rounded-3xl">
            <img class="w-full h-full object-cover lazyload" data-sizes="auto" alt="">

            <div class="pointer-events-none absolute top-0 left-0 w-full h-full border border-solid border-black/20 rounded-3xl"></div>
        </picture>

        <a data-museum-poster-link class="absolute top-0 left-0 w-full h-full" wire:navigate></a>
    </div>
    @break
@default
    <div class="relative w-28 h-40">
        <picture data-museum-poster-bg class="relative block w-full h-full overflow-hidden rounded-lg">
            <img class="w-full h-full object-cover lazyload" data-sizes="auto" alt="">

            <div class="pointer-events-none absolute top-0 left-0 w-full h-full border border-solid border-black/20 rounded-lg"></div>
        </picture>

        <a data-museum-poster-link class="absolute top-0 left-0 w-full h-full" wire:navigate></a>
    </div>
@endswitch
