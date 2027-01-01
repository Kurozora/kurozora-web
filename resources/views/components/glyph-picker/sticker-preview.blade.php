<div
    class="absolute inset-0 z-20 flex flex-col gap-2 p-4 bg-secondary focus:outline-hidden"
    role="dialog"
    aria-label="{{ __('Sticker') }}"
    tabindex="-1"
    data-sticker-preview
    x-ref="stickerPreview"
    x-bind:data-open="previewsSticker"
    x-bind:inert="!previewsSticker"
    x-on:pointerdown.capture="didHoldSticker = false"
    x-on:click.capture="if (didHoldSticker && $event.detail > 0) $event.stopPropagation()"
>
    <div class="flex justify-end shrink-0">
        <x-circle-button type="button" title="{{ __('Close') }}" aria-label="{{ __('Close') }}" x-on:click="closeStickerPreview()">
            @svg('xmark', 'fill-current', ['width' => '12'])
        </x-circle-button>
    </div>

    <div class="relative flex items-center justify-center grow" style="min-height: 0;" x-on:contextmenu.prevent>
        <img
            class="h-full object-contain pointer-events-none"
            alt=""
            draggable="false"
            data-sticker-large
            x-bind:src="previewedSticker === null ? null : displayUrl(previewedSticker)"
            x-bind:alt="previewedSticker?.alt"
            x-bind:data-sticker-effect="effectOf(previewedSticker)"
        >
        <div class="absolute inset-0"></div>
    </div>

    <div class="flex gap-1 shrink-0" role="radiogroup" aria-label="{{ __('Effect') }}">
        @foreach (\App\Enums\StickerEffect::getInstances() as $effect)
            <button
                type="button"
                class="flex flex-col items-center flex-1 gap-1 min-w-0 pt-1 pb-1 rounded-lg text-xs"
                role="radio"
                x-show="stickerEffects.includes('{{ $effect->name() }}')"
                x-bind:aria-checked="effectOf(previewedSticker) === '{{ $effect->name() }}'"
                x-bind:class="effectOf(previewedSticker) === '{{ $effect->name() }}' ? 'bg-tertiary text-tint' : 'text-secondary'"
                x-on:click="setStickerEffect('{{ $effect->name() }}')"
                x-on:contextmenu.prevent
            >
                <img
                    class="w-10 h-10 object-contain pointer-events-none"
                    alt=""
                    draggable="false"
                    data-sticker-large
                    data-sticker-effect="{{ $effect->name() }}"
                    x-bind:src="previewedSticker === null ? null : displayUrl(previewedSticker)"
                >
                <span class="w-full text-center break-words">{{ $effect->title() }}</span>
            </button>
        @endforeach
    </div>

    <x-button type="button" class="w-full h-11 shrink-0" x-show="previewedSticker?.isLocked" x-on:click="$dispatch('get-premium-glyphs')">
        <span class="flex items-center gap-2">
            @svg('lock_fill', 'fill-current', ['width' => 14, 'aria-hidden' => 'true'])
            {{ __('Get :x+', ['x' => config('app.name')]) }}
        </span>
    </x-button>

    <x-button type="button" class="w-full h-11 shrink-0" x-show="!previewedSticker?.isLocked" x-on:click="addSticker(previewedSticker); closePicker()">{{ __('Add Sticker') }}</x-button>

    <x-button
        type="button"
        variant="secondary"
        class="w-full h-11 shrink-0 bg-tertiary"
        x-show="!previewedSticker?.isLocked && !isFavoriteGlyph(previewedSticker?.token)"
        x-on:click="toggleFavoriteGlyph(previewedSticker.token)"
    >{{ __('Add to Favorites') }}</x-button>

    <x-danger-button
        type="button"
        class="w-full h-11 shrink-0"
        x-show="!previewedSticker?.isLocked && isFavoriteGlyph(previewedSticker?.token)"
        x-on:click="toggleFavoriteGlyph(previewedSticker.token)"
    >{{ __('Remove from Favorites') }}</x-danger-button>
</div>
