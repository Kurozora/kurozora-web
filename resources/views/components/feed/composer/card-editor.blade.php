<template x-if="card !== null">
    <div class="flex flex-wrap gap-4 max-w-prose p-3 border border-primary rounded-lg" role="group" aria-label="{{ __('Card') }}">
        <div class="relative" style="width: 300px; max-width: 100%;">
            <div
                style="min-height: 343px;"
                x-bind:data-hides-status="card.showsStatus ? null : ''"
                x-bind:data-hides-rating="card.showsRating ? null : ''"
                x-effect="showCard($el, card)"
                x-on:contextmenu.prevent
                wire:ignore
            ></div>

            <x-feed.composer.remove-button :title="__('Remove Card')" x-on:click="card = null" />
        </div>

        <div class="flex flex-col gap-4" style="flex: 1 1 224px; min-width: 0;" x-on:click="if ($event.target.dataset.segment) card.style = Number($event.target.dataset.segment)">
            <x-segmented-control
                variant="secondary"
                :label="__('Style')"
                :options="[\App\Enums\ShareCardStyle::Matte => __('Matte'), \App\Enums\ShareCardStyle::FullArt => __('Full Art')]"
                expression="card.style"
            />

            <div class="rounded-xl bg-secondary overflow-hidden" x-show="card.hasStatus || card.hasRating">
                <label class="flex items-center justify-between gap-4 pt-2 pb-2 pl-4 pr-4" x-show="card.hasStatus">
                    {{ __('Show My Status') }}
                    <input type="checkbox" role="switch" data-share-switch x-model="card.showsStatus">
                </label>

                <label class="flex items-center justify-between gap-4 pt-2 pb-2 pl-4 pr-4" x-bind:class="{ 'border-t border-primary': card.hasStatus }" x-show="card.hasRating">
                    {{ __('Show My Rating') }}
                    <input type="checkbox" role="switch" data-share-switch x-model="card.showsRating">
                </label>
            </div>
        </div>
    </div>
</template>
