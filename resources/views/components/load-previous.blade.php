@props(['paginator', 'island', 'action' => 'loadPrevious'])

@php
    $removesLaterControls = "\$el.parentElement.querySelectorAll('[data-load-previous]').forEach((control) => control === \$el || control.remove())";
@endphp

@if ($paginator->onFirstPage())
    <span hidden data-load-previous x-init="{{ $removesLaterControls }}"></span>
@else
    <div {{ $attributes->merge(['class' => 'flex justify-center w-full']) }} data-load-previous x-init="{{ $removesLaterControls }}">
        <x-simple-link
            class="relative justify-center pt-2 pb-2 font-semibold"
            href="{{ $paginator->previousPageUrl() }}"
            :hover-underline-enabled="false"
            wire:click.prevent="{{ $action }}"
            wire:island.prepend="{{ $island }}"
        >
            <span wire:loading.class="invisible" wire:target="{{ $action }}">{{ __('Show Previous') }}</span>

            <span class="absolute inset-0 flex justify-center items-center pointer-events-none">
                <x-spinner wire:target="{{ $action }}" />
            </span>
        </x-simple-link>
    </div>
@endif
