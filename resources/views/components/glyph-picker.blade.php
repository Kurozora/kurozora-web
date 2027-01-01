@props([
    'label' => __('Stickers and emoji'),
    'options' => ['stickers' => __('Stickers'), 'emoji' => __('Emoji')],
    'onEscape' => 'closePicker()',
    'onScroll' => null,
    'gifs' => null,
    'gifSearch' => null,
])

<div
    {{ $attributes->merge(['class' => 'fixed inset-x-0 bottom-0 h-96 bg-secondary border border-primary rounded-t-xl shadow-xl overflow-hidden z-9']) }}
    data-glyph-picker
    x-bind:class="{ open: pickerOpen }"
    x-bind:style="pickerStyle"
    x-init="GlyphPicker.sync()"
    x-on:get-premium-glyphs="$dispatch('present-subscription-sheet', {{ Js::from(\App\Support\GlyphCatalog::subscriptionSheet()) }})"
    x-on:glyph-preferences-changed.window="glyphPreferences = $event.detail"
    x-on:keydown.escape.window="previewsSticker ? closeStickerPreview() : ({{ $onEscape }})"
    x-on:click.away="if (!$event.target.closest('[data-picker-trigger]')) closePicker()"
    x-on:resize.window="if (pickerOpen) positionPicker()"
>
    <div class="absolute inset-0 overflow-y-auto" style="padding-top: 7.5rem" x-ref="pickerContent" @if ($onScroll) x-on:scroll="{{ $onScroll }}" @endif>
        {{ $gifs }}

        <div class="pl-4 pr-4 pb-20" x-show="activeTab === 'stickers'">
            <div class="flex flex-col gap-2">
                <template x-for="(row, rowIndex) in stickerRows" :key="rowIndex">
                    <div class="flex">
                        {{-- A loop variable named like the composer's sticker would receive the picked one. --}}
                        <template x-for="item in row" :key="item.token">
                            <button
                                type="button"
                                class="relative w-1/3 aspect-square rounded-lg p-1 transition"
                                x-bind:class="{ 'bg-tertiary': hoveredSticker === item }"
                                x-on:pointerdown="startHoldingSticker(item, $event)"
                                x-on:pointerup="stopHoldingSticker()"
                                x-on:pointerleave="stopHoldingSticker()"
                                x-on:pointercancel="stopHoldingSticker()"
                                x-on:contextmenu.prevent="previewSticker(item)"
                                x-on:click="onStickerClick(item)"
                                x-on:mouseenter="hoveredSticker = item"
                                x-on:focus="hoveredSticker = item"
                            >
                                <img :src="displayUrl(item)" :alt="item.alt" x-bind:data-sticker-effect="effectOf(item)" class="w-full h-full object-cover rounded-md pointer-events-none" draggable="false" data-sticker-large>
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <div x-show="filteredLockedStickers.length > 0" data-locked-glyphs>
                <x-glyph-picker.premium-heading class="pt-4 pb-2" />

                <div class="flex flex-wrap">
                    <template x-for="item in filteredLockedStickers" :key="item.token">
                        <button
                            type="button"
                            class="relative w-1/3 aspect-square rounded-lg p-1 transition"
                            x-bind:class="{ 'bg-tertiary': hoveredSticker === item }"
                            x-on:contextmenu.prevent="previewSticker(item)"
                            x-on:click="previewSticker(item)"
                            x-on:mouseenter="hoveredSticker = item"
                            x-on:focus="hoveredSticker = item"
                        >
                            <img :src="displayUrl(item)" :alt="item.alt" class="w-full h-full object-cover rounded-md pointer-events-none" draggable="false">
                        </button>
                    </template>
                </div>
            </div>

            <div class="text-sm text-secondary text-center pt-8" x-show="filteredStickers.length === 0 && filteredLockedStickers.length === 0">
                {{ __('No stickers found') }}
            </div>
        </div>

        <div class="pl-4 pr-4 pb-20" x-show="activeTab === 'emoji'">
            <div class="mb-3" x-show="favoriteEmoji.length > 0">
                <div class="text-xs font-semibold text-secondary mb-1">{{ __('Favorites') }}</div>

                <div class="flex flex-wrap gap-1">
                    <template x-for="item in favoriteEmoji" :key="item.token ?? item[0]">
                        <button
                            type="button"
                            class="relative w-9 h-9 flex items-center justify-center text-xl rounded-md p-1"
                            x-bind:class="{ 'bg-tertiary': hoveredEmoji === item }"
                            x-bind:title="item.alt ?? item[1]"
                            x-on:click="item.token ? insertGlyph(item) : insertEmoji(item[0])"
                            x-on:contextmenu.prevent
                            x-on:mouseenter="hoveredEmoji = item"
                            x-on:focus="hoveredEmoji = item"
                        >
                            <span x-text="item.token ? '' : item[0]"></span>
                            <img x-show="item.token" :src="item.token ? displayUrl(item) : null" alt="" class="absolute inset-0 w-full h-full object-contain p-1 pointer-events-none" draggable="false">
                        </button>
                    </template>
                </div>
            </div>

            <div class="mb-3" x-show="filteredCustomEmoji.length > 0">
                <div class="text-xs font-semibold text-secondary mb-1">{{ __('Custom') }}</div>

                <div class="flex flex-wrap gap-1">
                    <template x-for="item in filteredCustomEmoji" :key="item.token">
                        <button
                            type="button"
                            class="w-9 h-9 rounded-md p-1"
                            x-bind:class="{ 'bg-tertiary': hoveredEmoji === item }"
                            x-bind:title="item.alt"
                            x-on:click="insertGlyph(item)"
                            x-on:contextmenu.prevent
                            x-on:mouseenter="hoveredEmoji = item"
                            x-on:focus="hoveredEmoji = item"
                        >
                            <img :src="displayUrl(item)" :alt="item.alt" class="w-full h-full object-cover rounded-sm pointer-events-none" draggable="false">
                        </button>
                    </template>
                </div>
            </div>

            <div class="mb-3" x-show="filteredLockedEmoji.length > 0" data-locked-glyphs>
                <x-glyph-picker.premium-heading class="mb-1" />

                <div class="flex flex-wrap gap-1">
                    <template x-for="item in filteredLockedEmoji" :key="item.token">
                        <button
                            type="button"
                            class="w-9 h-9 rounded-md p-1"
                            x-bind:class="{ 'bg-tertiary': hoveredEmoji === item }"
                            x-bind:title="item.alt"
                            x-on:click="$dispatch('get-premium-glyphs')"
                            x-on:contextmenu.prevent
                            x-on:mouseenter="hoveredEmoji = item"
                            x-on:focus="hoveredEmoji = item"
                        >
                            <img :src="displayUrl(item)" :alt="item.alt" class="w-full h-full object-cover rounded-sm pointer-events-none" draggable="false">
                        </button>
                    </template>
                </div>
            </div>

            <template x-for="group in filteredEmojiGroups" :key="group.category">
                <div class="mb-3">
                    <div class="text-xs font-semibold text-secondary mb-1" x-text="group.category"></div>

                    <div class="flex flex-wrap gap-1">
                        <template x-for="item in group.emoji" :key="item[0]">
                            <button
                                type="button"
                                class="w-9 h-9 flex items-center justify-center text-xl rounded-md"
                                x-bind:class="{ 'bg-tertiary': hoveredEmoji === item }"
                                x-text="item[0]"
                                x-bind:title="item[1]"
                                x-on:click="insertEmoji(item[0])"
                                x-on:mouseenter="hoveredEmoji = item"
                                x-on:focus="hoveredEmoji = item"
                            ></button>
                        </template>
                    </div>
                </div>
            </template>

            <div class="text-sm text-secondary text-center pt-8" x-show="filteredCustomEmoji.length === 0 && filteredLockedEmoji.length === 0 && filteredEmojiGroups.length === 0">
                {{ __('No emoji found') }}
            </div>
        </div>
    </div>

    <div class="absolute top-0 left-0 right-0 z-20">
        <x-edge-blur class="rounded-t-xl" :tint="false" height="120px" plateau="90px" solid-height="112px" surface="sheet" />

        <div class="relative flex flex-col gap-2 pt-2">
            <div class="flex justify-center" data-glyph-picker-handle>
                <div class="w-9 h-1 rounded-full bg-tertiary"></div>
            </div>

            <x-segmented-control
                class="mt-1 ml-4 mr-4 shrink-0"
                :label="$label"
                :options="$options"
                expression="activeTab"
                x-on:click="$event.target.dataset.segment && switchTab($event.target.dataset.segment)"
            />

            <div class="flex items-center gap-2 pl-4 pr-4 pb-3">
                {{ $gifSearch }}

                <div class="grow" x-show="activeTab === 'stickers'">
                    <x-search-field :placeholder="__('Search stickers')" x-model="stickerQuery" />
                </div>
                <div class="grow" x-show="activeTab === 'emoji'">
                    <x-search-field :placeholder="__('Search emoji')" x-model="emojiQuery" />
                </div>
            </div>
        </div>
    </div>

    <div
        class="absolute bottom-0 left-0 right-0 z-20 flex items-center gap-2 pt-2 pr-4 pb-2 pl-4 bg-secondary border-t border-primary pointer-events-none"
        x-show="activeTab === 'stickers' || activeTab === 'emoji'"
    >
        <img x-show="glyphPreview?.image" :src="glyphPreview?.image" class="w-8 h-8 rounded-md object-cover pointer-events-none" alt="" draggable="false">
        <span x-show="glyphPreview?.char" x-text="glyphPreview?.char" class="w-8 h-8 flex items-center justify-center text-2xl"></span>
        <span class="font-semibold" x-text="glyphPreview?.text"></span>
    </div>

    {{ $slot }}

    <x-glyph-picker.sticker-preview />

    <style>
        [data-sticker-preview] {
            visibility: hidden;
            transform: translateY(100%);
            transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1), visibility 0s 0.3s;
        }
        [data-sticker-preview][data-open="true"] {
            visibility: visible;
            transform: none;
            transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1);
        }
        @media (prefers-reduced-motion: reduce) {
            [data-sticker-preview] {
                transition-duration: 0s;
                transition-delay: 0s;
            }
        }
        [data-glyph-picker] {
            margin: 0;
            pointer-events: none;
            visibility: hidden;
            transform: translateY(100%);
            transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1), visibility 0s 0.3s;
        }
        [data-glyph-picker].open {
            pointer-events: auto;
            visibility: visible;
            transform: translateY(0);
            transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1);
        }
        @media (min-width: 640px) {
            [data-glyph-picker] {
                position: absolute;
                inset: auto;
                bottom: auto;
                width: 24rem;
                height: 24rem;
                border-radius: 0.375rem;
                transform: scale(0.95);
                opacity: 0;
                transition: transform 0.15s ease-out, opacity 0.15s ease-out, visibility 0s 0.15s;
            }
            [data-glyph-picker].open {
                transform: scale(1);
                opacity: 1;
                transition: transform 0.15s ease-out, opacity 0.15s ease-out;
            }
            [data-glyph-picker-handle] {
                display: none;
            }
        }
    </style>
</div>
