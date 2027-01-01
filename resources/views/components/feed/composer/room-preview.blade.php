<template x-if="room !== null">
    <div class="relative" style="max-width: 26rem;" role="group" x-bind:aria-label="room.name" x-on:contextmenu.prevent>
        <div x-html="room.html"></div>

        <x-feed.composer.remove-button x-on:click="showRoomCard(null)" />
    </div>
</template>
