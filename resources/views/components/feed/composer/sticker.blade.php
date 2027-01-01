@props(['sticker'])

<template x-if="{{ $sticker }} !== null">
    <div {{ $attributes->merge(['class' => 'relative self-start w-40 h-40']) }} role="group" x-bind:aria-label="{{ $sticker }}.alt" x-on:contextmenu.prevent>
        <img class="w-full h-full object-contain pointer-events-none" alt="" draggable="false" data-sticker-large x-bind:src="displayUrl({{ $sticker }})" x-bind:data-sticker-effect="{{ $sticker }}.effect">
        <div class="absolute inset-0"></div>

        {{ $slot }}
    </div>
</template>
