<template x-if="recap !== null">
    <div class="relative min-w-0">
        <div class="min-w-0" x-html="recap.html"></div>

        <x-feed.composer.remove-button x-on:click="recap = null" />
    </div>
</template>
