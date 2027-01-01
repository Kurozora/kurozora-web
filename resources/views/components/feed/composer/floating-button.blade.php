@props(['prefill' => '', 'isReply' => false])

@php
    [$icon, $title] = match (true) {
        $isReply => ['bubble_left_and_bubble_right', __('Reply')],
        $prefill !== '' => ['at', __('Mention :x', ['x' => trim($prefill)])],
        default => ['plus', __('New Post')],
    };
    $options = [
        ['icon' => 'archivebox', 'title' => __('Drafts'), 'action' => 'showDrafts($refs.floatingButton)'],
        ['icon' => 'gif', 'title' => __('GIF'), 'action' => 'startWithGif()'],
        ['icon' => 'rectangle_grid_3x2_fill', 'title' => __('Tier Lists and Grids'), 'action' => 'showBoardKinds($refs.floatingButton)'],
        ['icon' => 'tv', 'title' => __('Watch Together'), 'action' => 'showRoom($refs.floatingButton)'],
    ];
@endphp

<div data-composer-floating-button x-on:click.outside="menuOpen = false">
    <div class="fixed inset-0 z-50 bg-black/40 sm:hidden" style="display: none;" x-show="menuOpen" x-transition.opacity.duration.300ms x-on:click="menuOpen = false"></div>

    <div class="fixed right-0 mr-4 z-50" data-composer-floating-stack x-ref="floatingStack" x-bind:data-open="menuOpen">
        <div role="menu" aria-label="{{ $title }}">
            @foreach ($options as $index => $option)
                <button
                    type="button"
                    class="absolute right-0 bottom-0 flex items-center justify-center w-14 h-14 rounded-full bg-tint btn-text-tinted shadow-lg"
                    style="--composer-option-position: {{ count($options) - $index }};"
                    role="menuitem"
                    title="{{ $option['title'] }}"
                    aria-label="{{ $option['title'] }}"
                    data-composer-option
                    data-picker-trigger
                    x-bind:data-highlighted="heldOption === {{ $index }}"
                    x-on:click="menuOpen = false; {{ $option['action'] }}"
                >
                    @svg($option['icon'], 'fill-current', ['width' => '24', 'aria-hidden' => 'true'])
                </button>
            @endforeach
        </div>

        <button
            type="button"
            class="relative flex items-center justify-center w-14 h-14 rounded-full bg-tint btn-text-tinted shadow-lg transition-colors duration-300"
            title="{{ $title }}"
            aria-label="{{ $title }}"
            aria-haspopup="menu"
            data-picker-trigger
            x-ref="floatingButton"
            x-bind:class="{ 'bg-tint btn-text-tinted': !menuOpen, 'bg-secondary text-primary': menuOpen }"
            x-bind:title="menuOpen ? {{ Js::from(__('Close')) }} : {{ Js::from($title) }}"
            x-bind:aria-label="menuOpen ? {{ Js::from(__('Close')) }} : {{ Js::from($title) }}"
            x-bind:aria-expanded="menuOpen"
            x-on:pointerdown="startHolding($event)"
            x-on:pointermove="slideHolding($event)"
            x-on:pointerup="endHolding()"
            x-on:pointercancel="stopHolding()"
            x-on:contextmenu.prevent="openMenu()"
            x-on:click="onFloatingButtonClick()"
        >
            <span data-composer-floating-icon>
                @svg($icon, 'fill-current', ['width' => $isReply ? '32' : '24', 'aria-hidden' => 'true'])
            </span>

            <span class="absolute" data-composer-floating-close>
                @svg('xmark', 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
            </span>
        </button>
    </div>
</div>
