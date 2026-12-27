@props(['prefill' => ''])

@php
    $title = $prefill === '' ? __('New Post') : __('Mention :x', ['x' => trim($prefill)]);
@endphp

<div data-composer-floating-button>
    <div
        class="fixed inset-0 bg-black"
        style="display: none; z-index: 999; background-color: rgb(0 0 0 / 0.75);"
        x-show="menuOpen"
        x-transition.opacity.duration.200ms
        x-on:click="menuOpen = false"
    ></div>

    <div class="fixed right-0 flex flex-col items-end gap-4 mr-4 z-50" data-composer-floating-stack x-bind:style="menuOpen ? { zIndex: 999 } : {}">
        <div
            class="flex flex-col items-end gap-4"
            role="menu"
            style="display: none;"
            x-show="menuOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        >
            <button type="button" class="flex items-center gap-3" role="menuitem" x-on:click="menuOpen = false; showDrafts()">
                <span class="font-semibold text-white">{{ __('Drafts') }}</span>
                <span class="flex items-center justify-center w-12 h-12 rounded-full bg-secondary text-tint shadow-lg">
                    @svg('text_page_fill', 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
                </span>
            </button>

            <button type="button" class="flex items-center gap-3" role="menuitem" data-picker-trigger x-on:click="menuOpen = false; startWithGif()">
                <span class="font-semibold text-white">{{ __('GIF') }}</span>
                <span class="flex items-center justify-center w-12 h-12 rounded-full bg-secondary text-tint shadow-lg">
                    @svg('gif', 'fill-current', ['width' => '24', 'aria-hidden' => 'true'])
                </span>
            </button>
        </div>

        <button
            type="button"
            class="relative flex items-center justify-center w-14 h-14 rounded-full bg-tint btn-text-tinted shadow-lg"
            title="{{ $title }}"
            aria-label="{{ $title }}"
            aria-haspopup="menu"
            data-picker-trigger
            x-ref="floatingButton"
            x-bind:aria-expanded="menuOpen"
            x-on:pointerdown="startHolding($event)"
            x-on:pointerup="stopHolding()"
            x-on:pointerleave="stopHolding()"
            x-on:pointercancel="stopHolding()"
            x-on:contextmenu.prevent="openMenu()"
            x-on:click="onFloatingButtonClick()"
        >
            <span class="transition duration-200" x-show="!menuOpen">
                @svg($prefill === '' ? 'plus' : 'at', 'fill-current', ['width' => '24', 'aria-hidden' => 'true'])
            </span>

            <span style="display: none;" x-show="menuOpen">
                @svg('xmark', 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
            </span>
        </button>
    </div>
</div>
