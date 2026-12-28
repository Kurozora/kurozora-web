@props(['filter', 'sort'])

@php
    $kinds = [
        'all' => ['icon' => 'rectangle_stack', 'title' => __('All')],
        'posts' => ['icon' => 'list_bullet_rectangle', 'title' => __('Posts')],
    ];
    $orders = [
        'recent' => ['icon' => 'clock', 'title' => __('Most Recent')],
        'popular' => ['icon' => 'heart', 'title' => __('Popular')],
    ];
    $otherTabs = [
        'replies' => ['icon' => 'bubble_left_and_bubble_right', 'title' => __('Replies')],
        'reposts' => ['icon' => 'square_and_arrow_up_on_square_fill', 'title' => __('Reposts')],
    ];
    $tabClasses = 'flex items-center justify-center gap-2 w-full h-12 text-sm font-semibold border-b-2';
    $selectedClasses = 'border-tint text-tint';
    $otherClasses = 'border-transparent text-secondary';
    $itemClasses = 'flex items-center gap-2 w-full pl-2 pr-2 pt-2 pb-2 text-sm text-primary rounded-lg hover:bg-tertiary focus:outline-hidden focus:bg-tertiary';
@endphp

<div {{ $attributes->merge(['class' => 'flex border-b border-primary']) }} role="group" aria-label="{{ __('Posts') }}">
    <div class="flex-1">
        <x-dropdown id="profile-posts-menu" align="left" width="48" contentClasses="bg-secondary p-1">
            <x-slot:trigger>
                <button
                    type="button"
                    class="{{ $tabClasses }} {{ $selectedClasses }}"
                    aria-haspopup="menu"
                    aria-current="true"
                    x-bind:class="{ '{{ $selectedClasses }}': showsPosts, '{{ $otherClasses }}': !showsPosts }"
                    x-bind:aria-current="showsPosts"
                    x-bind:aria-expanded="open"
                    x-bind:aria-label="postsFilter === 'all' ? {{ Js::from($kinds['all']['title']) }} : {{ Js::from($kinds['posts']['title']) }}"
                    x-on:click="showsPosts || ($event.stopPropagation(), show(postsFilter))"
                >
                    @foreach ($kinds as $kind => $details)
                        <span
                            class="flex items-center gap-2"
                            x-show="postsFilter === '{{ $kind }}'"
                            @if ($kind !== $filter) style="display: none;" @endif
                        >
                            @svg($details['icon'], 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
                            <span x-show="showsPosts">{{ $details['title'] }}</span>
                        </span>
                    @endforeach

                    <span class="flex" x-show="showsPosts">
                        @svg('chevron_down_stroke', 'stroke-current', ['width' => '14', 'fill' => 'none', 'aria-hidden' => 'true'])
                    </span>
                </button>
            </x-slot:trigger>

            <x-slot:content>
                <div role="menu">
                    @foreach ($kinds as $kind => $details)
                        <button
                            type="button"
                            class="{{ $itemClasses }}"
                            role="menuitemradio"
                            x-bind:aria-checked="postsFilter === '{{ $kind }}'"
                            x-on:click="open = false; show('{{ $kind }}')"
                        >
                            <span class="flex justify-center w-4 shrink-0">
                                <span x-show="postsFilter === '{{ $kind }}'" @if ($kind !== $filter) style="display: none;" @endif>
                                    @svg('checkmark', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                                </span>
                            </span>
                            @svg($details['icon'], 'fill-current shrink-0', ['width' => '18', 'aria-hidden' => 'true'])
                            <span>{{ $details['title'] }}</span>
                        </button>
                    @endforeach

                    <p class="mt-1 pl-2 pr-2 pt-2 pb-1 text-xs text-secondary font-semibold border-t border-primary">{{ __('Sort By') }}</p>

                    @foreach ($orders as $order => $details)
                        <button
                            type="button"
                            class="{{ $itemClasses }}"
                            role="menuitemradio"
                            x-bind:aria-checked="sort === '{{ $order }}'"
                            x-on:click="open = false; show(postsFilter, '{{ $order }}')"
                        >
                            <span class="flex justify-center w-4 shrink-0">
                                <span x-show="sort === '{{ $order }}'" @if ($order !== $sort) style="display: none;" @endif>
                                    @svg('checkmark', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                                </span>
                            </span>
                            @svg($details['icon'], 'fill-current shrink-0', ['width' => '18', 'aria-hidden' => 'true'])
                            <span>{{ $details['title'] }}</span>
                        </button>
                    @endforeach
                </div>
            </x-slot:content>
        </x-dropdown>
    </div>

    @foreach ($otherTabs as $tab => $details)
        <button
            type="button"
            class="flex-1 {{ $tabClasses }} {{ $otherClasses }}"
            title="{{ $details['title'] }}"
            aria-label="{{ $details['title'] }}"
            x-bind:class="{ '{{ $selectedClasses }}': filter === '{{ $tab }}', '{{ $otherClasses }}': filter !== '{{ $tab }}' }"
            x-bind:aria-current="filter === '{{ $tab }}'"
            x-on:click="filter === '{{ $tab }}' || show('{{ $tab }}')"
        >
            @svg($details['icon'], 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
            <span style="display: none;" x-show="filter === '{{ $tab }}'">{{ $details['title'] }}</span>
        </button>
    @endforeach
</div>
