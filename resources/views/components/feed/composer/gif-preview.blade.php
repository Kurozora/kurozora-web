<div
    class="absolute inset-0 z-20 flex flex-col gap-2 p-4 bg-secondary focus:outline-hidden"
    role="dialog"
    aria-label="{{ __('GIF') }}"
    tabindex="-1"
    data-composer-gif-preview
    x-ref="gifPreview"
    x-bind:data-open="previewsGif"
    x-bind:inert="!previewsGif"
    x-on:pointerdown.capture="didHoldGif = false"
    x-on:click.capture="if (didHoldGif && $event.detail > 0) $event.stopPropagation()"
>
    <div class="flex justify-end shrink-0">
        <x-circle-button type="button" title="{{ __('Close') }}" aria-label="{{ __('Close') }}" x-on:click="closeGifPreview()">
            @svg('xmark', 'fill-current', ['width' => '12'])
        </x-circle-button>
    </div>

    <div class="relative flex items-center justify-center grow" style="min-height: 0;" x-on:contextmenu.prevent>
        <img class="w-full h-full object-contain pointer-events-none" alt="" draggable="false" x-bind:src="previewedGif?.url" x-bind:alt="previewedGif?.description">
        <div class="absolute inset-0"></div>
    </div>

    <x-button
        type="button"
        class="w-full h-11 shrink-0"
        x-show="previewedGif !== null && !favoritedGifUrls.includes(previewedGif.url)"
        x-on:click="toggleFavoriteGif(previewedGif)"
    >{{ __('Add to Favorites') }}</x-button>

    <x-danger-button
        type="button"
        class="w-full h-11 shrink-0"
        x-show="previewedGif !== null && favoritedGifUrls.includes(previewedGif.url)"
        x-on:click="toggleFavoriteGif(previewedGif)"
    >{{ __('Remove from Favorites') }}</x-danger-button>

    <x-button type="button" variant="secondary" class="w-full h-11 shrink-0 bg-tertiary" x-on:click="copyGifLink()">
        <span x-text="copiedGifLink ? {{ Js::from(__('Copied!')) }} : {{ Js::from(__('Copy Link')) }}">{{ __('Copy Link') }}</span>
    </x-button>
</div>
