<template x-if="recap !== null">
    <div class="flex flex-col gap-2 min-w-0">
        <div class="min-w-0" x-html="recap.html"></div>

        <div class="flex gap-2">
            <x-button type="button" variant="secondary" x-on:click="recap = null">{{ __('Remove') }}</x-button>
        </div>
    </div>
</template>
