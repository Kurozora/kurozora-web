@props(['id' => null, 'maxWidth' => null, 'open' => false])

@php
    $id = $id ?? md5($attributes->wire('model'));

    $maxWidth = match ($maxWidth ?? '2xl') {
        'sm' => 'sm:max-w-sm lg:max-w-2xl',
        'md' => 'sm:max-w-md lg:max-w-3xl',
        'lg' => 'sm:max-w-lg lg:max-w-4xl',
        'xl' => 'sm:max-w-xl lg:max-w-5xl',
        default => 'sm:max-w-2xl lg:max-w-6xl'
    };
@endphp

<div
    x-data="{
        show: @if ($attributes->get('model')) @entangle($attributes->get('model')).live @else {{ $open ? 'true' : 'false' }} @endif,
        focusables() {
            // All focusable element types...
            let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'

            return [...$el.querySelectorAll(selector)]
                // All non-disabled elements...
                .filter(el => ! el.hasAttribute('disabled'))
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) -1 },
    }"
    x-init="$watch('show', value => {
        if (value) {
            document.body.classList.add('overflow-y-hidden');
            {{ $attributes->has('focusable') ? 'setTimeout(() => firstFocusable().focus(), 100)' : '' }}
        } else {
            document.body.classList.remove('overflow-y-hidden');
        }
    })"
    x-on:close.stop="show = false"
    x-on:open-modal.window="if ($event.detail?.id === '{{ $id }}') show = true"
    x-on:close-modal.window="if ($event.detail?.id === '{{ $id }}') show = false"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable().focus()"
    x-on:keydown.shift.tab.prevent="prevFocusable().focus()"
    x-cloak
    x-show="show"
    id="{{ $id }}"
    {{ $attributes->merge([
        'class' => 'fixed inset-0 flex flex-col pl-4 pr-4 z-999',
        'style' => 'padding-top: calc(1.5rem + env(safe-area-inset-top, 0px)); padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 0px));',
    ]) }}
>
    <div
        class="fixed inset-0 transform transition-all"
        x-show="show"
        x-on:click="show = false"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <div class="absolute inset-0 bg-black opacity-75"></div>
    </div>

    <div
        class="fixed inset-0 flex flex-col bg-primary text-left rounded-lg overflow-hidden shadow-xl transform transition-all overflow-y-auto sm:relative sm:w-full {{ $maxWidth }} sm:mx-auto"
        x-show="show"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
    >
        <header class="sticky top-0 z-10 pt-4 pb-8">
            <x-edge-blur height="100%" plateau="calc(100% - 2rem)" />

            <div class="sm:hidden" style="height: env(safe-area-inset-top, 0px);"></div>

            <div class="relative flex flex-col gap-1 pl-4 pr-4">
                <h2 class="text-2xl font-bold">
                    {{ $title }}
                </h2>

                @isset($description)
                    <p class="text-sm text-secondary">
                        {{ $description }}
                    </p>
                @endisset
            </div>
        </header>

        <div class="grow">
            {{ $content }}
        </div>

        @isset($footer)
            <x-dialog-modal.toolbar>
                {{ $footer }}
            </x-dialog-modal.toolbar>
        @endisset
    </div>
</div>
