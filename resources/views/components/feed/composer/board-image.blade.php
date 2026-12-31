@props(['item', 'height', 'squareHeight' => null])

<template x-if="{{ $item }}.type === 'manga'">
    <x-book-cover class="pointer-events-none" style="width: calc({{ $height }} * 0.7); height: {{ $height }};">
        <img class="h-full w-full object-cover" x-bind:src="{{ $item }}.imageURL" alt="">
    </x-book-cover>
</template>

<template x-if="{{ $item }}.type === 'liveaction'">
    <x-film-cover class="pointer-events-none" style="width: calc({{ $height }} * 0.7); height: {{ $height }};">
        <img class="h-full w-full object-cover" x-bind:src="{{ $item }}.imageURL" alt="">
    </x-film-cover>
</template>

<template x-if="!['manga', 'liveaction'].includes({{ $item }}.type)">
    <img class="shrink-0 object-cover pointer-events-none" draggable="false" x-bind:src="{{ $item }}.imageURL" x-bind:style="boardImageStyle({{ $item }}.type, '{{ $height }}', '{{ $squareHeight ?? $height }}')" alt="">
</template>
