@props(['filter', 'sort', 'showsHighlights' => false])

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
        'highlights' => ['icon' => 'star_fill', 'title' => __('Highlights')],
        'reposts' => ['icon' => 'square_and_arrow_up_on_square_fill', 'title' => __('Reposts')],
    ];
    $tabClasses = 'flex items-center justify-center w-full h-12 text-sm font-semibold border-b-2 transition-colors duration-300';
    $selectedClasses = 'border-tint text-tint';
    $otherClasses = 'border-transparent text-secondary';
@endphp

<div {{ $attributes->merge(['class' => 'flex border-b border-primary']) }} role="group" aria-label="{{ __('Profile') }}">
    <button
        type="button"
        class="flex-1 {{ $tabClasses }} {{ $selectedClasses }}"
        style="min-width: fit-content;"
        title="{{ __('Showcase') }}"
        aria-label="{{ __('Showcase') }}"
        aria-current="true"
        x-bind:class="{ '{{ $selectedClasses }}': showsShowcase, '{{ $otherClasses }}': !showsShowcase }"
        x-bind:aria-current="showsShowcase"
        x-on:click="showsShowcase || show('showcase')"
    >
        <span class="hidden sm:flex" x-bind:class="{ 'hidden sm:flex': showsShowcase }">
            @svg('star', 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
        </span>
        <x-user.post-tab-label expression="showsShowcase" replaces-icon="true" :visible="true">{{ __('Showcase') }}</x-user.post-tab-label>
    </button>

    <div class="flex-1" style="min-width: fit-content;">
        <x-dropdown id="profile-posts-menu" align="left" width="48" contentClasses="bg-secondary p-1">
            <x-slot:trigger>
                <button
                    type="button"
                    class="{{ $tabClasses }} {{ $otherClasses }}"
                    aria-haspopup="menu"
                    x-bind:class="{ '{{ $selectedClasses }}': showsPosts, '{{ $otherClasses }}': !showsPosts }"
                    x-bind:aria-current="showsPosts"
                    x-bind:aria-expanded="open"
                    x-bind:aria-label="postsFilter === 'all' ? {{ Js::from($kinds['all']['title']) }} : {{ Js::from($kinds['posts']['title']) }}"
                    x-on:click="showsPosts || ($event.stopPropagation(), show(postsFilter))"
                >
                    <span x-bind:class="{ 'hidden sm:flex': showsHighlights && showsPosts }">
                        @foreach ($kinds as $kind => $details)
                            <span x-show="postsFilter === '{{ $kind }}'" @if ($kind !== $filter) style="display: none;" @endif>
                                @svg($details['icon'], 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
                            </span>
                        @endforeach
                    </span>

                    @foreach ($kinds as $kind => $details)
                        <x-user.post-tab-label expression="(showsPosts && postsFilter === '{{ $kind }}')">{{ $details['title'] }}</x-user.post-tab-label>
                    @endforeach

                    <x-user.post-tab-label expression="showsPosts" replaces-icon="false">
                        @svg('chevron_down_stroke', 'stroke-current', ['width' => '14', 'fill' => 'none', 'aria-hidden' => 'true'])
                    </x-user.post-tab-label>
                </button>
            </x-slot:trigger>

            <x-slot:content>
                <div role="menu">
                    @foreach ($kinds as $kind => $details)
                        <x-menu.choice :selected="$kind === $filter" expression="postsFilter === '{{ $kind }}'" x-on:click="open = false; show('{{ $kind }}')">
                            @svg($details['icon'], 'fill-current shrink-0', ['width' => '14', 'aria-hidden' => 'true'])
                            {{ $details['title'] }}
                        </x-menu.choice>
                    @endforeach

                    <x-hr class="my-1" />

                    <x-menu.heading>{{ __('Sort By') }}</x-menu.heading>

                    @foreach ($orders as $order => $details)
                        <x-menu.choice :selected="$order === $sort" expression="sort === '{{ $order }}'" x-on:click="open = false; show(postsFilter, '{{ $order }}')">
                            @svg($details['icon'], 'fill-current shrink-0', ['width' => '14', 'aria-hidden' => 'true'])
                            {{ $details['title'] }}
                        </x-menu.choice>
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
            @if ($tab === 'highlights')
                x-show="showsHighlights"
            @endif
            @style(['min-width: fit-content', 'display: none' => $tab === 'highlights' && !$showsHighlights])
        >
            <span x-bind:class="{ 'hidden sm:flex': showsHighlights && filter === '{{ $tab }}' }">
                @svg($details['icon'], 'fill-current', ['width' => '20', 'aria-hidden' => 'true'])
            </span>
            <x-user.post-tab-label expression="filter === '{{ $tab }}'">{{ $details['title'] }}</x-user.post-tab-label>
        </button>
    @endforeach
</div>
