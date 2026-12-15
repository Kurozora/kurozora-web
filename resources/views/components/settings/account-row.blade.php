@props(['user' => null])

<a
    {{ $attributes->merge(['class' => 'flex items-center gap-3 pl-4 pr-4 pt-3 pb-3 transition duration-150 ease-in-out hover:bg-tertiary']) }}
    href="{{ $user ? route('profile.settings.account') : route('sign-in') }}"
    @if ($user)
        data-settings-row="account"
    @endif
    wire:navigate
>
    <x-user.avatar class="w-14" :user="$user" />

    <div class="flex flex-col flex-1 min-w-0">
        <p class="text-lg font-semibold leading-tight line-clamp-2">{{ $user?->username ?? __('Sign in to your :x account', ['x' => config('app.name')]) }}</p>

        <p class="text-sm leading-tight text-secondary">
            @if ($user)
                {{ __(':x Account, Sign in with Apple & Passkeys', ['x' => config('app.name')]) }}
            @else
                {{ __('Setup :x Account and more.', ['x' => config('app.name')]) }}
            @endif
        </p>
    </div>

    <span class="shrink-0 text-secondary">
        @svg('chevron_forward', 'fill-current', ['width' => 12])
    </span>
</a>
