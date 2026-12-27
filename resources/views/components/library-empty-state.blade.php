@props(['kind', 'status' => '', 'isLocal' => false])

@php
    $libraryKind = \App\Enums\UserLibraryKind::fromValue((int) $kind);
@endphp

<x-empty-state
    :image="$libraryKind->emptyLibraryImage()"
    alt="Empty Library"
    :heading="$libraryKind->emptyLibraryHeading()"
    :description="$isLocal ? __('Titles you add are kept on this device. Sign in to keep your library on all your devices.') : $libraryKind->emptyLibraryDescription($status)"
    {{ $attributes }}
>
    @if ($isLocal)
        <x-link-button class="mt-4" :href="route('sign-in')" wire:navigate>
            {{ __('Sign In') }}
        </x-link-button>
    @endif
</x-empty-state>
