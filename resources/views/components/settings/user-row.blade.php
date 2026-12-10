@props(['user', 'href', 'subtitle' => null])

@php
    $profileMedia = $user->getFirstMedia(\App\Enums\MediaCollection::Profile);
@endphp

<a
    {{ $attributes->merge(['class' => 'flex items-center gap-3 pt-2 pb-2 pl-4 pr-4 transition duration-150 ease-in-out hover:bg-tertiary']) }}
    href="{{ $href }}"
    wire:navigate
>
    <picture
        class="relative shrink-0 w-12 h-12 border-2 border-black/5 rounded-full overflow-hidden"
        style="{{ $profileMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-tertiary-color);' }}"
    >
        <img
            class="w-full h-full object-cover"
            src="{{ $user->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/user_profile.webp') }}"
            alt=""
            width="48"
            height="48"
            loading="lazy"
        >
    </picture>

    <div class="flex flex-col flex-1 min-w-0">
        <p class="leading-tight truncate">{{ $user->username }}</p>

        @if ($subtitle)
            <p class="text-sm leading-tight text-secondary truncate">{{ $subtitle }}</p>
        @endif
    </div>

    <span class="shrink-0 text-secondary">
        @svg('chevron_forward', 'fill-current', ['width' => 12])
    </span>
</a>
