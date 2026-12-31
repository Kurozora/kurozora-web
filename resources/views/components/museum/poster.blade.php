@props(['kind' => \App\Enums\UserLibraryKind::Anime])

@php
    $isMasked = !in_array($kind, [\App\Enums\UserLibraryKind::Anime, \App\Enums\UserLibraryKind::Game]);
@endphp

<div class="relative w-28 {{ $kind == \App\Enums\UserLibraryKind::Game ? 'h-28' : 'h-40' }}">
    <x-media-artwork :kind="$kind" class="w-full h-full" :data-museum-poster-bg="!$isMasked">
        <img @if ($isMasked) data-museum-poster-bg @endif class="w-full h-full object-cover lazyload" data-sizes="auto" alt="">
    </x-media-artwork>

    <a data-museum-poster-link class="absolute top-0 left-0 w-full h-full" wire:navigate></a>
</div>
