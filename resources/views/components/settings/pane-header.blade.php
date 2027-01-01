@props(['title' => null, 'inlineTitle' => null, 'backUrl' => null, 'backLabel' => null])

@php
    $hasBackLink = $backUrl && $backLabel;
@endphp

<x-page-header {{ $attributes }} :title="$title" :inline-title="$inlineTitle">
    <x-slot:navigation>
        @if ($hasBackLink)
            <a href="{{ $backUrl }}" class="text-secondary text-sm hover:underline" wire:navigate data-settings-back>
                ← {{ $backLabel }}
            </a>
        @else
            <a href="{{ route('profile.settings') }}" class="text-secondary text-sm hover:underline xl:hidden" wire:navigate data-settings-back>
                ← {{ __('Settings') }}
            </a>
        @endif
    </x-slot:navigation>

    @isset($actions)
        <x-slot:actions>
            {{ $actions }}
        </x-slot:actions>
    @endisset

    {{ $slot }}
</x-page-header>
