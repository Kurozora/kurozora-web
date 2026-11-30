@props(['user' => null])

@php
    $profileMedia = $user?->getFirstMedia(\App\Enums\MediaCollection::Profile);
@endphp

<a
    {{ $attributes->merge(['class' => 'flex items-center gap-3 pl-4 pr-4 pt-3 pb-3 transition duration-150 ease-in-out hover:bg-tertiary']) }}
    href="{{ $user ? route('profile.settings.account') : route('sign-in') }}"
    @if ($user)
        data-settings-row="account"
    @endif
    wire:navigate
>
    <picture
        class="relative shrink-0 w-14 h-14 border-2 border-black/5 rounded-full overflow-hidden"
        style="{{ $profileMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-tertiary-color);' }}"
    >
        <img
            class="w-full h-full object-cover"
            src="{{ $user?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/user_profile.webp') }}"
            alt=""
            width="56"
            height="56"
            loading="lazy"
        >
    </picture>

    <div class="flex flex-col flex-1 min-w-0">
        <p class="text-lg font-semibold leading-tight line-clamp-2">{{ $user?->username ?? __('Sign in to your :x account', ['x' => config('app.name')]) }}</p>

        <p class="text-sm leading-tight text-secondary">
            @if ($user)
                {{ __(':x Account, Sign in with Apple & Library Import', ['x' => config('app.name')]) }}
            @else
                {{ __('Setup :x Account and more.', ['x' => config('app.name')]) }}
            @endif
        </p>
    </div>

    <span class="shrink-0 text-secondary">
        @svg('chevron_forward', 'fill-current', ['width' => 12])
    </span>
</a>
