@props(['type', 'image'])

<template x-if="{{ $type }} === 'Manga'">
    <x-book-cover class="w-10 h-14 pointer-events-none">
        <img class="h-full w-full object-cover" x-bind:src="{{ $image }}" alt="">
    </x-book-cover>
</template>

<template x-if="{{ $type }} === 'LiveAction'">
    <x-film-cover class="w-10 h-14 pointer-events-none">
        <img class="h-full w-full object-cover" x-bind:src="{{ $image }}" alt="">
    </x-film-cover>
</template>

<template x-if="!['Hashtag', 'Emoji', 'Sticker', 'Manga', 'LiveAction'].includes({{ $type }})">
    <img x-bind:src="{{ $image }}" x-bind:class="mentionImageClass({{ $type }})" class="shrink-0 object-cover pointer-events-none" alt="">
</template>
