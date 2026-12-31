@props(['kind', 'backgroundStyle' => '', 'fillStyle' => 'fill: var(--bg-secondary-color);', 'variant' => 'standard'])

@php
    $isLibrary = $variant === 'library';
@endphp

@if (in_array($kind, [\App\Enums\UserLibraryKind::Manga, \App\Enums\UserLibraryKind::Novel]))
    <x-book-cover {{ $attributes->merge(['style' => $isLibrary ? 'aspect-ratio: 2 / 3;' : 'aspect-ratio: 112 / 160;']) }} :fill-style="$fillStyle" :variant="$isLibrary ? 'tall' : 'standard'">
        {{ $slot }}
    </x-book-cover>
@elseif ($kind == \App\Enums\UserLibraryKind::LiveAction)
    <x-film-cover {{ $attributes->merge(['style' => $isLibrary ? 'aspect-ratio: 2 / 3;' : 'aspect-ratio: 112 / 160;']) }} :fill-style="$fillStyle" :variant="$isLibrary ? 'tall' : 'standard'">
        {{ $slot }}
    </x-film-cover>
@else
    @php
        $isGame = $kind == \App\Enums\UserLibraryKind::Game;
        $shapeStyle = match (true) {
            $isLibrary => 'aspect-ratio: ' . ($isGame ? '1 / 1' : '2 / 3') . '; border-radius: 22px;',
            $isGame => 'aspect-ratio: 1 / 1; border-radius: 21.4286%;',
            default => 'aspect-ratio: 112 / 160; border-radius: 7.1429% / 5%;',
        };
    @endphp

    <picture {{ $attributes->merge(['class' => 'relative block shrink-0 overflow-hidden', 'style' => trim($shapeStyle . ' ' . $backgroundStyle)]) }}>
        {{ $slot }}

        <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20" style="border-radius: inherit;"></div>
    </picture>
@endif
