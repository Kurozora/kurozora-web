@props(['cast' => null, 'role' => null, 'isRow' => true])

@php
    $containerWidth = $isRow ? 'lockup-cast' : 'lockup-cast-grid';
    /** @var \App\Models\MediaCast $cast */
    $character = $cast->character;
    $characterName = $character->name;
    $characterUrl = route('characters.details', $character);
    $characterMedia = $character->getFirstMedia(\App\Enums\MediaCollection::Profile);
    $characterImageUrl = $characterMedia === null
        ? $character->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile())
        : ($characterMedia->getFullUrl() ?: null);
    $person = $cast->person;
    $personName = $person?->full_name ?? __('Unknown');
    $personUrl = empty($person) ? null : route('people.details', $person);
    $personMedia = $person?->getFirstMedia(\App\Enums\MediaCollection::Profile);
    $personImageUrl = $personMedia === null
        ? $person?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile())
        : ($personMedia->getFullUrl() ?: null);
@endphp

<div {{ $attributes->merge(['class' => $containerWidth]) }}>
    <div class="flex flex-nowrap gap-2">
        <section class="relative flex">
            <picture
                class="relative shrink-0 w-28 h-40 rounded-lg overflow-hidden"
                style="{{ $characterMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            >
                <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $characterImageUrl ?? asset('images/placeholders/person_poster.webp') }}" alt="{{ $characterName }} Profile Image" title="{{ $characterName }}">

                <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
            </picture>

            <x-catalog-link class="absolute w-full h-full" :model="$character" />
        </section>

        <section class="flex flex-col justify-between gap-2 grow min-w-0">
            <div class="flex flex-col gap-1">
                <a class="leading-tight line-clamp-2" href="{{ $characterUrl }}" wire:navigate>{{ $characterName }}</a>
                <p class="text-xs leading-tight opacity-75 line-clamp-1">{{ $role ?? $cast->castRole->name }}</p>
            </div>

            <div class="flex flex-col text-end gap-1">
                @if (!empty($person))
                    <a class="leading-tight line-clamp-2" href="{{ $personUrl }}" wire:navigate>{{ $personName }}</a>
                @else
                    <p class="leading-tight line-clamp-2">{{ __('Unknown') }}</p>
                @endif
                <p class="text-xs leading-tight opacity-75 line-clamp-1">{{ $cast->model_type === \App\Models\LiveAction::class ? __('Actor') : ($cast->language?->name ?? __('Voice actor')) }}</p>
            </div>
        </section>

        <section class="relative flex">
            <picture
                class="relative shrink-0 w-28 h-40 rounded-lg overflow-hidden"
                style="{{ $personMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            >
                <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $personImageUrl ?? asset('images/placeholders/person_poster.webp') }}" alt="{{ $personName }} Profile Image" title="{{ $personName }}">

                <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
            </picture>

            @if (!empty($person))
                <x-catalog-link class="absolute w-full h-full" :model="$person" />
            @endif
        </section>
    </div>
</div>
