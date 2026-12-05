@props(['cast' => null, 'isRow' => true])

@php
    $containerWidth = $isRow ? 'lockup-cast' : 'lockup-cast-grid';
    /** @var \App\Models\MediaCast $cast */
@endphp

<div {{ $attributes->merge(['class' => $containerWidth]) }}>
    <div class="flex flex-nowrap gap-2">
        <section class="relative flex">
            <picture
                class="relative shrink-0 w-28 h-40 rounded-lg overflow-hidden"
                style="{{ $cast->character->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            >
                <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $cast->character->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/person_poster.webp') }}" alt="{{ $cast->character->name }} Profile Image" title="{{ $cast->character->name }}">

                <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
            </picture>

            <a class="absolute w-full h-full" href="{{ route('characters.details', $cast->character) }}" wire:navigate></a>
        </section>

        <section class="flex flex-col justify-between gap-2 flex-grow min-w-0">
            <div class="flex flex-col gap-1">
                <a class="leading-tight line-clamp-2" href="{{ route('characters.details', $cast->character) }}" wire:navigate>{{ $cast->character->name }}</a>
                <p class="text-xs leading-tight opacity-75 line-clamp-1">{{ $cast->castRole->name }}</p>
            </div>

            <div class="flex flex-col text-end gap-1">
                @if (!empty($cast->person))
                    <a class="leading-tight line-clamp-2" href="{{ route('people.details', $cast->person) }}" wire:navigate>{{ $cast->person->full_name }}</a>
                @else
                    <p class="leading-tight line-clamp-2">{{ __('Unknown') }}</p>
                @endif
                <p class="text-xs leading-tight opacity-75 line-clamp-1">{{ $cast->language?->name ?? __('Voice actor') }}</p>
            </div>
        </section>

        <section class="relative flex">
            <picture
                class="relative shrink-0 w-28 h-40 rounded-lg overflow-hidden"
                style="{{ $cast->person?->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            >
                <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $cast->person?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/person_poster.webp') }}" alt="{{ $cast->person?->full_name ?? __('Unknown') }} Profile Image" title="{{ $cast->person?->full_name ?? __('Unknown') }}">

                <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
            </picture>

            @if (!empty($cast->person))
                <a class="absolute w-full h-full" href="{{ route('people.details', $cast->person) }}" wire:navigate></a>
            @endif
        </section>
    </div>
</div>
