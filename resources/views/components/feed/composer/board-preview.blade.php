<template x-if="board !== null">
    <div class="flex flex-col gap-2" style="max-width: 26rem;" x-on:contextmenu.prevent>
        <div x-html="board.html"></div>

        <div class="flex gap-2">
            <x-button type="button" variant="secondary" x-on:click="showBoard($event.currentTarget)">{{ __('Edit') }}</x-button>
            <x-button type="button" variant="secondary" x-on:click="board = null">{{ __('Remove') }}</x-button>
        </div>
    </div>
</template>
