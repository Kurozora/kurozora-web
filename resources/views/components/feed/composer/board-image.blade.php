@props(['item', 'height', 'squareHeight' => null])

<template x-if="{{ $item }}.type === 'manga'">
    <x-book-cover class="pointer-events-none" style="width: calc({{ $height }} * 0.7); height: {{ $height }};">
        <img class="h-full w-full object-cover" x-bind:src="{{ $item }}.imageURL" alt="">
    </x-book-cover>
</template>

<template x-if="{{ $item }}.type !== 'manga'">
    <img class="shrink-0 object-cover pointer-events-none" draggable="false" x-bind:src="{{ $item }}.imageURL" x-bind:style="boardImageStyle({{ $item }}.type, '{{ $height }}', '{{ $squareHeight ?? $height }}')" alt="">
</template>
