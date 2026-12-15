@props(['user'])

<a
    {{ $attributes->merge(['class' => 'flex rounded-full']) }}
    href="{{ $user ? route('profile.details', $user) : route('sign-in') }}"
    wire:navigate
>
    <x-user.avatar class="w-full" :user="$user" />
</a>
