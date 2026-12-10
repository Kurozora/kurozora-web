@props(['user', 'subtitle' => null])

@php
    $profileMedia = $user->getFirstMedia(\App\Enums\MediaCollection::Profile);
@endphp

<div {{ $attributes->merge(['class' => 'mb-6 xl:safe-area-inset']) }}>
    <div class="flex flex-col items-center gap-1 pl-4 pr-4 text-center">
        <picture
            class="relative shrink-0 w-20 h-20 mb-2 border-2 border-black/5 rounded-full overflow-hidden"
            style="{{ $profileMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-tertiary-color);' }}"
        >
            <img
                class="w-full h-full object-cover"
                src="{{ $user->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/user_profile.webp') }}"
                alt=""
                width="80"
                height="80"
            >
        </picture>

        <p class="text-lg font-semibold leading-tight">{{ $user->username }}</p>

        @if ($subtitle)
            <p class="text-sm text-secondary">{{ $subtitle }}</p>
        @endif
    </div>
</div>
