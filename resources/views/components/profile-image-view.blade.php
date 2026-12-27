@props(['user'])

@if ($user)
    <x-catalog-link {{ $attributes->merge(['class' => 'flex rounded-full']) }} :model="$user">
        <x-user.avatar class="w-full" :user="$user" />
    </x-catalog-link>
@else
    <a {{ $attributes->merge(['class' => 'flex rounded-full']) }} href="{{ route('sign-in') }}" wire:navigate>
        <x-user.avatar class="w-full" />
    </a>
@endif
