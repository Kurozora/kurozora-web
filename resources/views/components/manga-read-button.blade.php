@props(['event', 'id', 'isRead' => false])

@php
    $payload = $event === 'manga-chapter-read'
        ? ['id' => $id, 'read' => !$isRead]
        : ['id' => $id];
    $onClick = 'busy = true; window.Livewire.dispatch(' . Js::from($event) . ', ' . Js::from($payload) . ')';
@endphp

<x-tinted-pill-button
    {{ $attributes }}
    :color="$isRead ? 'orange' : null"
    :title="$isRead ? __('Mark as Unread') : __('Mark as Read')"
    x-data="{ busy: false }"
    x-on:manga-reading-updated.window="busy = false"
    x-on:user-actions-failed.window="busy = false"
    wire:key="{{ $event }}-{{ $id }}-{{ $isRead ? 'read' : 'unread' }}"
    x-on:click.prevent="{{ $onClick }}"
    x-bind:disabled="busy"
>
    @if ($isRead)
        @svg('checkmark', 'fill-current', ['width' => 12])
        {{ __('Read') }}
    @else
        {{ __('Mark as Read') }}
    @endif
</x-tinted-pill-button>
