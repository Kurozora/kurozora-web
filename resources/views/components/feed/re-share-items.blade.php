@props(['feedMessage', 'reShared'])

<x-menu.item icon="square_and_arrow_up_on_square_fill" x-on:click="reshare()" x-bind:disabled="busy">
    <span x-text="reshared ? {{ Js::from(__('Undo Re-share')) }} : {{ Js::from(__('Re-share')) }}">{{ $reShared ? __('Undo Re-share') : __('Re-share') }}</span>
</x-menu.item>

<x-menu.item icon="character_bubble_fill" x-on:click="openModal('quote')">{{ __('Quote') }}</x-menu.item>

<x-menu.item icon="chart_bar_fill" :href="route('feed.activity', $feedMessage)" :new-tab="false" wire:navigate.hover>{{ __('View Post Activity') }}</x-menu.item>
