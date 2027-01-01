@props(['post'])

@php
    $sorts = [
        'recent' => __('Recent'),
        'relevant' => __('Relevant'),
        'likes' => __('Likes'),
    ];
@endphp

<div {{ $attributes->merge(['class' => 'relative flex items-center justify-between gap-4 h-10 font-semibold text-secondary']) }}>
    <div x-data="{ sort: 'relevant' }">
        <x-dropdown id="replies-sort" align="left" width="48" contentClasses="bg-secondary p-1" :auto-placement="true">
            <x-slot:trigger>
                <button type="button" class="flex items-center gap-1 hover:text-primary" title="{{ __('Sort replies') }}" aria-haspopup="menu" x-bind:aria-expanded="open">
                    @foreach ($sorts as $sort => $title)
                        <span x-show="sort === '{{ $sort }}'" @if ($sort !== 'relevant') style="display: none;" @endif>{{ $title }}</span>
                    @endforeach

                    @svg('chevron_down', 'fill-current', ['width' => '10', 'aria-hidden' => 'true'])
                </button>
            </x-slot:trigger>

            <x-slot:content>
                <div role="menu" aria-label="{{ __('Sort replies') }}">
                    <x-menu.heading>{{ __('Sort replies') }}</x-menu.heading>

                    @foreach ($sorts as $sort => $title)
                        <x-menu.choice :selected="$sort === 'relevant'" expression="sort === '{{ $sort }}'" x-on:click="open = false; sort = '{{ $sort }}'; $dispatch('sort-replies', { sort })">{{ $title }}</x-menu.choice>
                    @endforeach
                </div>
            </x-slot:content>
        </x-dropdown>
    </div>

    <a class="flex items-center gap-1 hover:text-primary" href="{{ route('feed.activity', $post) }}" wire:navigate.hover>
        {{ __('View quotes') }}
        @svg('chevron_forward', 'fill-current', ['width' => '10', 'aria-hidden' => 'true'])
    </a>
</div>
