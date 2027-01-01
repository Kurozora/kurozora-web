@php($user = auth()->user())

<div
    x-data="glyphInfo({
        signInUrl: @js($user === null ? route('sign-in') : null),
        hasPremium: @js((bool) ($user?->is_subscribed || $user?->is_pro)),
        premium: @js(\App\Support\GlyphCatalog::subscriptionSheet()),
        feedUrl: @js(route('feed.index')),
    })"
    x-on:glyph-info.window="present($event.detail)"
    x-on:glyph-preferences-changed.window="favorites = $event.detail.favorites"
>
    <x-dialog-modal id="glyph-info" maxWidth="sm" :is-popover="true" :fits-content="true" anchor="anchor">
        <x-slot:title>
            <span x-text="title"></span>
        </x-slot:title>

        <x-slot:leadingItems></x-slot:leadingItems>

        <x-slot:trailingItems>
            <x-circle-button type="button" title="{{ __('Close') }}" aria-label="{{ __('Close') }}" x-on:click="close()">
                @svg('xmark', 'fill-current', ['width' => '12'])
            </x-circle-button>
        </x-slot:trailingItems>

        <x-slot:content>
            <div class="flex flex-col gap-4 pr-4 pl-4" style="padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px));">
                <div class="relative flex items-center justify-center self-center" x-bind:class="glyph?.isSticker ? 'w-40 h-40' : 'w-20 h-20'" x-on:contextmenu.prevent>
                    <span style="font-size: 4rem; line-height: 1;" x-show="glyph?.character" x-text="glyph?.character"></span>

                    <template x-if="glyph?.url">
                        <img class="w-full h-full object-contain pointer-events-none" alt="" draggable="false" data-sticker-large x-bind:src="source(glyph)" x-bind:alt="glyph.alt" x-bind:data-sticker-effect="glyph.effect">
                    </template>

                    <div class="absolute inset-0"></div>
                </div>

                <p class="text-sm text-secondary text-center" x-show="glyph?.character">{{ __('A standard emoji. You can use it anywhere on :x.', ['x' => config('app.name')]) }}</p>
                <p class="text-sm text-secondary text-center" x-show="glyph?.packName && glyph.isSticker" x-text="{{ Js::from(__('From the :x stickers')) }}.replace(':x', () => glyph?.packName)"></p>
                <p class="text-sm text-secondary text-center" x-show="glyph?.packName && !glyph.isSticker" x-text="{{ Js::from(__('From the :x emoji')) }}.replace(':x', () => glyph?.packName)"></p>

                <div class="flex justify-center gap-2 h-14" x-show="glyph?.isSticker" x-on:contextmenu.prevent aria-hidden="true">
                    <template x-for="other in others" :key="other.token">
                        <img class="w-14 h-14 object-contain pointer-events-none" alt="" draggable="false" x-bind:src="source(other)">
                    </template>
                </div>

                <div class="flex flex-col gap-2">
                    <x-button type="button" class="w-full h-11" x-show="isLocked" x-on:click="getPremium()">{{ __('Get :x+', ['x' => config('app.name')]) }}</x-button>
                    <x-button type="button" class="w-full h-11" x-show="!isLocked && !isFavorite" x-on:click="toggleFavorite()">{{ __('Add to Favorites') }}</x-button>
                    <x-danger-button type="button" class="w-full h-11" x-show="!isLocked && isFavorite" x-on:click="toggleFavorite()">{{ __('Remove from Favorites') }}</x-danger-button>
                    <x-button type="button" variant="secondary" class="w-full h-11 bg-tertiary" x-show="glyph?.isSticker" x-on:click="viewAll()">{{ __('View All') }}</x-button>
                </div>
            </div>
        </x-slot:content>
    </x-dialog-modal>
</div>
