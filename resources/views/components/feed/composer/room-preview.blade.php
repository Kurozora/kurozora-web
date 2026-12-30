<template x-if="room !== null">
    <div class="relative" style="max-width: 26rem;" role="group" x-bind:aria-label="room.name" x-on:contextmenu.prevent>
        <div x-html="room.html"></div>

        <x-circle-button type="button" color="glass" class="absolute top-0 right-0 mt-2 mr-2" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}" x-on:click="showRoomCard(null)">
            @svg('xmark', 'fill-current', ['width' => '20'])
        </x-circle-button>
    </div>
</template>
