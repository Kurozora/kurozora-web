@props(['post', 'reposted'])

<x-menu.item icon="arrow_2_squarepath" x-on:click="repost()" x-bind:disabled="busy">
    <span x-text="reposted ? {{ Js::from(__('Undo Repost')) }} : {{ Js::from(__('Repost')) }}">{{ $reposted ? __('Undo Repost') : __('Repost') }}</span>
</x-menu.item>

<x-menu.item icon="quote_closing" x-on:click="openModal('quote')">{{ __('Quote') }}</x-menu.item>

<x-menu.item icon="chart_bar_fill" :href="route('feed.activity', $post)" :new-tab="false" wire:navigate.hover>{{ __('View Post Activity') }}</x-menu.item>
