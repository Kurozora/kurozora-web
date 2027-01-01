@props(['id' => null, 'maxWidth' => null, 'open' => false, 'isPopover' => false, 'isCentered' => false, 'fitsContent' => false, 'anchor' => null])

@php
    $id = $id ?? md5($attributes->wire('model'));

    $maxWidth = match ($maxWidth ?? 'md') {
        'sm' => 'sm:max-w-sm',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        default => 'sm:max-w-md'
    };
@endphp

<div
    x-data="dialogModal({
        show: @if ($attributes->get('model')) @entangle($attributes->get('model')).live @else {{ $open ? 'true' : 'false' }} @endif,
        isPopover: {{ $isPopover ? 'true' : 'false' }},
        isCentered: {{ $isCentered ? 'true' : 'false' }},
        fitsContent: {{ $fitsContent ? 'true' : 'false' }},
        findAnchor: () => {{ $anchor ?? 'null' }}
    })"
    x-on:close.stop="show = false"
    x-on:open-modal.window="if ($event.detail?.id === '{{ $id }}') show = true"
    x-on:close-modal.window="if ($event.detail?.id === '{{ $id }}') show = false"
    x-on:keydown.tab.prevent="moveFocus($event.shiftKey ? -1 : 1)"
    x-cloak
    x-show="show"
    id="{{ $id }}"
    role="dialog"
    {{ $attributes->merge(['class' => 'fixed inset-0 pointer-events-none z-1000']) }}
>
    @if ($isPopover || $isCentered)
        <div class="fixed inset-0 bg-black/40 pointer-events-auto {{ $isCentered ? '' : 'sm:hidden' }}" x-show="show" x-on:click="show = false" x-transition.opacity.duration.200ms aria-hidden="true"></div>
    @endif

    <div
        class="fixed inset-0 flex flex-col bg-primary text-left shadow-xl overflow-y-auto pointer-events-auto outline-hidden sm:w-full {{ $maxWidth }}"
        style="overscroll-behavior: contain;"
        tabindex="-1"
        data-dialog-panel
        x-ref="dialogPanel"
        x-bind:class="isSheet ? '{{ $isPopover ? 'rounded-t-xl' : '' }}' : 'border border-primary rounded-2xl'"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
    >
        <header class="sticky top-0 z-10 pt-4 pb-8">
            <x-edge-blur height="100%" plateau="calc(100% - 2rem)" />

            @unless ($isPopover)
                <div class="sm:hidden" style="height: env(safe-area-inset-top, 0px);"></div>
            @endunless

            @isset($leadingItems)
                <div class="relative flex items-center justify-between gap-2 pl-4 pr-4">
                    <div class="flex flex-1 gap-2">
                        {{ $leadingItems }}
                    </div>

                    <h2 class="text-lg font-bold">
                        {{ $title }}
                    </h2>

                    <div class="flex flex-1 gap-2 justify-end">
                        {{ $trailingItems ?? '' }}
                    </div>
                </div>
            @else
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
            @endisset

            @isset($accessory)
                <div class="relative pt-3 pl-4 pr-4">
                    {{ $accessory }}
                </div>
            @endisset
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
