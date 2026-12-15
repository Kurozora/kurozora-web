@props(['user' => null, 'lazy' => false, 'ring' => 'border'])

@php
    $profileImage = $user?->getFirstMedia(\App\Enums\MediaCollection::Profile);
    $imageUrl = $profileImage?->getFullUrl() ?: ($user?->getFallbackMediaUrl(\App\Enums\MediaCollection::Profile) ?: asset('images/placeholders/user_profile.webp'));
    $username = $user?->username ?? __('Guest');
@endphp

<picture
    {{ $attributes->merge(['class' => 'relative block shrink-0 aspect-square rounded-full overflow-hidden']) }}
    style="{{ $profileImage?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
>
    <img
        @class(['w-full h-full object-cover', 'lazyload' => $lazy])
        @if ($lazy)
            data-sizes="auto"
            data-src="{{ $imageUrl }}"
        @else
            src="{{ $imageUrl }}"
        @endif
        alt="{{ $username }} Profile Image"
        title="{{ $username }}"
        width="{{ $profileImage?->custom_properties['width'] ?? 96 }}"
        height="{{ $profileImage?->custom_properties['height'] ?? 96 }}"
    >

    <div class="absolute top-0 left-0 h-full w-full {{ $ring }} border-solid border-black/20 rounded-full"></div>
</picture>
