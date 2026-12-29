@php
    $messages = ['unreadable' => __('This image can’t be opened.')];
    $bannerTypes = [
        'shows' => __('Anime'),
        'literatures' => __('Manga'),
        'games' => __('Games'),
        'studios' => __('Studios'),
    ];
@endphp

<div
    x-data="imagePicker({{ Js::from(['imagesUrl' => route('search.images', absolute: false), 'messages' => $messages]) }})"
    x-on:open-image-picker.window="open($event.detail)"
>
    <x-dialog-modal id="image-picker" maxWidth="2xl" :is-centered="true">
        <x-slot:title>
            <span x-text="isCropping ? {{ Js::from(__('Crop')) }} : {{ Js::from(__('Choose Photo')) }}">{{ __('Choose Photo') }}</span>
        </x-slot:title>

        <x-slot:leadingItems>
            <x-circle-button type="button" size="lg" title="{{ __('Cancel') }}" aria-label="{{ __('Cancel') }}" x-on:click="cancel()">
                <span x-show="!isCropping">@svg('xmark', 'fill-current', ['width' => 12])</span>
                <span x-show="isCropping">@svg('chevron_backward', 'fill-current', ['width' => 14])</span>
            </x-circle-button>
        </x-slot:leadingItems>

        <x-slot:trailingItems>
            <x-circle-button type="button" size="lg" title="{{ __('Done') }}" aria-label="{{ __('Done') }}" x-bind:disabled="!isCropping && (!hasPick || isFinishing)" x-on:click="finish()">
                @svg('checkmark', 'fill-current', ['width' => 16])
            </x-circle-button>
        </x-slot:trailingItems>

        <x-slot:content>
            <div class="flex flex-col" x-bind:style="isSheet ? 'height: calc(100dvh - 5.25rem - env(safe-area-inset-top, 0px));' : 'height: min(42rem, calc(100dvh - 7rem));'">
                <div class="flex flex-col grow" style="min-height: 0;" x-show="!isCropping">
                    <div class="flex justify-center shrink-0">
                        <div class="relative" x-bind:style="kind === 'profile' ? 'width: 125px; height: 125px;' : 'width: 250px; height: 83px;'">
                            <div class="relative flex items-center justify-center w-full h-full overflow-hidden bg-tertiary text-secondary" x-bind:class="kind === 'profile' ? 'rounded-full' : 'rounded-xl'" data-part="preview">
                                @svg('photo_on_rectangle_angled', 'fill-current', ['width' => 32, 'aria-hidden' => 'true'])

                                <template x-for="layer in layers" :key="layer.id">
                                    <img class="absolute inset-0 w-full h-full bg-tertiary object-cover" x-init="layer.isNew && revealLayer($el, layer)" x-bind:src="layer.url" alt="{{ __('Preview') }}">
                                </template>

                                <div class="absolute inset-0" data-part="previewBlur"></div>

                                <button
                                    class="absolute inset-0 w-full h-full cursor-pointer disabled:cursor-default"
                                    type="button"
                                    x-bind:aria-label="{ monogram: {{ Js::from(__('Edit Initials')) }}, emoji: {{ Js::from(__('Change Emoji')) }}, kaomoji: {{ Js::from(__('Change Kaomoji')) }} }[source] ?? {{ Js::from(__('Preview')) }}"
                                    x-bind:disabled="!isGenerated"
                                    x-on:click.stop="editText()"
                                ></button>
                            </div>

                            <button
                                class="absolute flex items-center justify-center w-6 h-6 bg-secondary border border-primary rounded-full shadow-md hover:bg-tertiary"
                                type="button"
                                title="{{ __('Remove Image') }}"
                                aria-label="{{ __('Remove Image') }}"
                                style="top: -4px; right: -4px;"
                                x-show="hasImage"
                                x-transition.scale.0.duration.250ms
                                x-on:click="remove()"
                            >
                                @svg('xmark', 'fill-current', ['width' => 8])
                            </button>
                        </div>
                    </div>

                    <p class="shrink-0 h-4 pl-4 pr-4 text-xs text-center text-red-500 truncate" role="alert" x-text="error"></p>

                    <div class="flex gap-3 justify-center shrink-0 h-11">
                        <div style="width: 4.5rem;" x-show="source === 'monogram'">
                            <x-image-picker.button label="{{ __('Edit Initials') }}" x-on:click.stop="editInitials()">
                                @svg('pencil', 'fill-current', ['width' => 18])
                            </x-image-picker.button>
                        </div>

                        <div style="width: 4.5rem;" x-show="source === 'monogram'">
                            <x-image-picker.button label="{{ __('Font and Width') }}" x-on:click.stop="togglePanel('font')">
                                <span><span class="text-xs">A</span><span class="text-lg">A</span></span>
                            </x-image-picker.button>
                        </div>

                        <div style="width: 4.5rem;" x-show="source === 'emoji'">
                            <x-image-picker.button label="{{ __('Change Emoji') }}" x-on:click.stop="togglePanel('emoji')">
                                @svg('face_smiling', 'fill-current', ['width' => 22])
                            </x-image-picker.button>
                        </div>

                        <div style="width: 4.5rem;" x-show="source === 'kaomoji'">
                            <x-image-picker.button label="{{ __('Change Kaomoji') }}" x-on:click.stop="togglePanel('kaomoji')">^_^</x-image-picker.button>
                        </div>

                        <label class="relative flex items-center justify-center h-full bg-secondary rounded-full cursor-pointer hover:bg-tertiary" style="width: 4.5rem;" title="{{ __('Color') }}" x-show="isGenerated">
                            <span class="w-6 h-6 border border-primary rounded-full" x-bind:style="isGenerated && `background-color: ${$data[source].color};`"></span>
                            <input class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" type="color" aria-label="{{ __('Color') }}" x-bind:value="isGenerated ? $data[source].color : '#ff9500'" x-on:input="draw({ color: $event.target.value }, false)">
                        </label>

                        <div style="width: 4.5rem;" x-show="!isGenerated">
                            <x-image-picker.button label="{{ __('Crop') }}" x-bind:disabled="!hasPhoto" x-on:click="startCropping()">
                                @svg('crop', 'fill-current', ['width' => 20])
                            </x-image-picker.button>
                        </div>
                    </div>

                    <div class="relative flex flex-col grow pt-4" style="min-height: 0;">
                        <div class="flex shrink-0 overflow-x-auto no-scrollbar">
                            <div class="flex gap-3 h-11 mx-auto pl-4 pr-4" role="radiogroup" aria-label="{{ __('Source') }}">
                                <div style="width: 4.5rem;">
                                    <x-image-picker.button label="{{ __('Photos') }}" source="photos">
                                        @svg('photo_on_rectangle_angled', 'fill-current', ['width' => 26])
                                    </x-image-picker.button>
                                </div>

                                <div style="width: 4.5rem;" x-show="canDraw">
                                    <x-image-picker.button label="{{ __('Emoji') }}" source="emoji">
                                        @svg('face_smiling', 'fill-current', ['width' => 24])
                                    </x-image-picker.button>
                                </div>

                                <div style="width: 4.5rem;" x-show="canDraw">
                                    <x-image-picker.button label="{{ __('Kaomoji') }}" source="kaomoji">^_^</x-image-picker.button>
                                </div>

                                <div style="width: 4.5rem;" x-show="canDraw">
                                    <x-image-picker.button label="{{ __('Monogram') }}" source="monogram">
                                        <span class="text-lg">Aa</span>
                                    </x-image-picker.button>
                                </div>

                                <div style="width: 4.5rem;" x-show="canDraw && kind === 'profile'">
                                    <x-image-picker.button label="{{ __('Characters') }}" source="characters">
                                        @svg('person_fill', 'fill-current', ['width' => 20])
                                    </x-image-picker.button>
                                </div>

                                <div style="width: 4.5rem;" x-show="canDraw && kind === 'banner'">
                                    <x-image-picker.button label="{{ __('Catalog') }}" source="catalog">
                                        @svg('film', 'fill-current', ['width' => 22])
                                    </x-image-picker.button>
                                </div>
                            </div>
                        </div>

                        <label
                            class="flex flex-col gap-2 items-center justify-center grow mt-4 mr-4 mb-4 ml-4 pl-4 pr-4 border-2 border-dashed rounded-xl text-center text-secondary cursor-pointer"
                            x-bind:class="isDropping ? 'border-tint bg-secondary' : 'border-primary'"
                            x-show="source === 'photos'"
                            x-on:dragover.prevent="isDropping = true"
                            x-on:dragleave="isDropping = false"
                            x-on:drop.prevent="isDropping = false; pickFile($event.dataTransfer.files[0])"
                        >
                            @svg('photo_on_rectangle_angled', 'fill-current', ['width' => 40, 'aria-hidden' => 'true'])
                            <span class="font-semibold text-tint">{{ __('Choose a Photo') }}</span>
                            <span class="max-w-full h-5 text-sm truncate" x-text="fileName"></span>
                            <input class="sr-only" type="file" accept="image/*" x-on:change="pickFile($event.target.files[0]); $event.target.value = ''">
                        </label>

                        <template x-if="isGenerated">
                            <div class="grow mt-4 pl-4 pr-4 pb-4 overflow-y-auto" style="min-height: 0; overscroll-behavior: contain;">
                                <div class="flex flex-wrap gap-3">
                                    <template x-for="(preset, index) in presets[source]" :key="source + index">
                                        <button
                                            class="flex items-center justify-center overflow-hidden whitespace-nowrap"
                                            type="button"
                                            x-bind:class="kind === 'profile' ? 'rounded-full' : 'rounded-xl'"
                                            x-bind:style="`${tileStyle(isSheet, kind === 'profile' ? 1 : 3)} background-color: ${preset.color}; color: ${textColor(preset.color)};`"
                                            x-bind:aria-label="preset.text ?? monogram.text"
                                            x-on:click="draw(preset)"
                                        >
                                            <span x-bind:style="tileTextStyle(preset)" x-text="preset.text ?? monogram.text"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="isCatalog && catalog">
                            <div class="flex flex-col grow" style="min-height: 0;">
                                <div class="flex flex-col gap-3 shrink-0 pt-4 pl-4 pr-4 pb-3">
                                    <div x-show="kind === 'banner'" x-on:click="catalogType = $event.target.closest('[data-segment]')?.dataset.segment ?? catalogType">
                                        <x-segmented-control :label="__('Catalog')" :options="$bannerTypes" selected="shows" expression="catalogType" variant="secondary" />
                                    </div>

                                    <x-search-field :placeholder="__('Search')" x-model="catalog.query" x-on:input.debounce.300ms="catalog.search()" />
                                </div>

                                <div class="relative grow pl-4 pr-4 pb-4 overflow-y-auto" style="min-height: 0; overscroll-behavior: contain;" x-on:scroll.passive="catalog.loadMore($el)">
                                    <div class="flex flex-wrap gap-3">
                                        <template x-for="(image, index) in catalog.images" :key="catalog.type + index">
                                            <button
                                                class="relative overflow-hidden bg-tertiary"
                                                type="button"
                                                x-bind:class="kind === 'profile' ? 'rounded-full' : 'rounded-xl'"
                                                x-bind:style="tileStyle(isSheet, kind === 'profile' ? 1 : 16 / 9)"
                                                x-bind:title="image.title"
                                                x-on:click="pickPhoto(image.url)"
                                            >
                                                <img class="w-full h-full object-cover" loading="lazy" crossorigin="anonymous" x-bind:src="image.thumbnail" x-bind:alt="image.title">
                                                <span class="absolute inset-0"></span>
                                            </button>
                                        </template>

                                        <template x-for="index in catalog.isLoading && catalog.images.length === 0 ? 12 : 0" :key="'loading' + index">
                                            <div class="bg-tertiary animate-pulse" x-bind:class="kind === 'profile' ? 'rounded-full' : 'rounded-xl'" x-bind:style="tileStyle(isSheet, kind === 'profile' ? 1 : 16 / 9)"></div>
                                        </template>
                                    </div>

                                    <p class="pt-8 text-center text-secondary" x-show="catalog.hasLoaded && !catalog.isLoading && !catalog.hasFailed && catalog.images.length === 0">{{ __('Nothing matches the search.') }}</p>

                                    <div class="flex justify-center pt-8" x-show="catalog.hasFailed">
                                        <x-button type="button" variant="secondary" x-on:click="catalog.search()">{{ __('Try Again') }}</x-button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div
                            class="absolute left-4 right-4 pt-4 pr-4 pb-4 pl-4 bg-primary border border-primary rounded-2xl shadow-xl overflow-y-auto z-10"
                            style="top: 0.5rem; max-height: calc(100% - 1rem); overscroll-behavior: contain;"
                            x-show="panel !== null"
                            x-on:click.outside="panel = null"
                        >
                            <template x-if="panel === 'initials'">
                                <x-input class="w-full text-center uppercase" type="text" maxlength="3" autocomplete="off" aria-label="{{ __('Edit Initials') }}" x-init="$el.value = monogram.text; $nextTick(() => requestAnimationFrame(() => { $el.focus(); $el.select() }))" x-on:input="setInitials($event.target.value)" x-on:keydown.enter.prevent="panel = null" />
                            </template>

                            <template x-if="panel === 'font'">
                                <div class="flex flex-col gap-4">
                                    <div class="flex flex-wrap gap-3">
                                        @foreach (['standard' => __('Standard'), 'rounded' => __('Rounded'), 'serif' => __('Serif'), 'compressed' => __('Compressed')] as $style => $title)
                                            <button
                                                class="flex items-center justify-center h-24 bg-secondary border-2 rounded-2xl overflow-hidden"
                                                style="width: calc(50% - 0.375rem);"
                                                type="button"
                                                title="{{ $title }}"
                                                aria-label="{{ $title }}"
                                                x-bind:aria-pressed="monogram.style === '{{ $style }}'"
                                                x-bind:class="monogram.style === '{{ $style }}' ? 'border-tint' : 'border-transparent'"
                                                x-on:click="draw({ style: '{{ $style }}' }, false)"
                                            >
                                                <span x-bind:style="`font-size: 3rem; line-height: 1; ${monogramStyle({ style: '{{ $style }}', weight: monogram.weight })}`" x-text="monogram.text"></span>
                                            </button>
                                        @endforeach
                                    </div>

                                    <input class="w-full" style="accent-color: var(--tint-color);" type="range" min="400" max="900" step="10" aria-label="{{ __('Weight') }}" x-bind:value="monogram.weight" x-on:input="draw({ weight: Number($event.target.value) }, false)">
                                </div>
                            </template>

                            <template x-if="panel === 'emoji'">
                                <div class="flex flex-wrap gap-1 justify-center">
                                    <template x-for="[character, name] in allEmoji.flatMap((group) => group.emoji)" :key="character">
                                        <button class="flex items-center justify-center w-10 h-10 rounded-lg text-2xl hover:bg-tertiary" type="button" x-bind:title="name" x-on:click="draw({ text: character }); panel = null" x-text="character"></button>
                                    </template>
                                </div>
                            </template>

                            <template x-if="panel === 'kaomoji'">
                                <div class="flex flex-wrap gap-2 justify-center">
                                    <template x-for="character in allKaomoji" :key="character">
                                        <button class="pt-2 pr-3 pb-2 pl-3 bg-secondary rounded-lg whitespace-nowrap hover:bg-tertiary" type="button" x-on:click="draw({ text: character }); panel = null" x-text="character"></button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="absolute inset-0" x-show="isCropping">
                    <div
                        class="absolute inset-0 bg-black overflow-hidden select-none"
                        style="touch-action: none; cursor: move;"
                        dir="ltr"
                        tabindex="0"
                        role="application"
                        aria-label="{{ __('Crop') }}"
                        data-part="stage"
                        x-on:pointerdown="onCropPress($event)"
                        x-on:pointermove="onCropDrag($event)"
                        x-on:pointerup="onCropRelease($event)"
                        x-on:pointercancel="onCropRelease($event)"
                        x-on:wheel.prevent="onCropWheel($event)"
                        x-on:dblclick="onCropDoubleClick($event)"
                        x-on:keydown="onCropKey($event)"
                    >
                        <img class="absolute top-0 left-0" style="max-width: none; transform-origin: 0 0;" alt="" draggable="false" data-part="cropImage">
                        <div class="absolute inset-0"></div>

                        <div class="absolute" x-bind:class="kind === 'profile' && 'rounded-full'" style="outline: 1px solid white; box-shadow: 0 0 0 100vmax rgb(0 0 0 / 0.5);" data-part="cropFrame">
                            <div class="absolute pointer-events-none" style="border: 1px dashed white;" x-show="kind === 'banner'" data-part="visibleGuide">
                                <span class="absolute top-0 left-0 flex justify-center w-full mt-1 text-xs text-white">
                                    <span class="pl-2 pr-2 rounded-full truncate" style="background-color: rgb(0 0 0 / 0.6);">{{ __('Always Shown') }}</span>
                                </span>

                                <img class="absolute object-cover rounded-full" style="max-width: none; border: 1px solid white;" alt="" data-part="profileGuide" x-bind:src="profileImage">
                            </div>

                            <span class="absolute top-0 left-0 flex justify-center w-full mt-1 text-xs text-white pointer-events-none" x-show="kind === 'banner'" data-part="revealedGuide">
                                <span class="pl-2 pr-2 rounded-full truncate" style="background-color: rgb(0 0 0 / 0.6);">{{ __('Shown When Pulling Down') }}</span>
                            </span>

                            @foreach (['top-left' => 'left: 0; top: 0; cursor: nwse-resize;', 'top-right' => 'left: 100%; top: 0; cursor: nesw-resize;', 'bottom-left' => 'left: 0; top: 100%; cursor: nesw-resize;', 'bottom-right' => 'left: 100%; top: 100%; cursor: nwse-resize;'] as $corner => $placement)
                                <div class="absolute flex items-center justify-center w-11 h-11" style="margin: -1.375rem 0 0 -1.375rem; {{ $placement }}" data-corner="{{ $corner }}">
                                    <span class="w-3 h-3 bg-white rounded-full"></span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="absolute bottom-0 left-0 w-full pt-8 pr-4 pb-4 pl-4" data-part="zoomBar">
                        <x-edge-blur edge="bottom" height="100%" plateau="calc(100% - 2rem)" />

                        <input class="relative w-full" style="accent-color: var(--tint-color);" type="range" min="1" max="4" step="0.01" aria-label="{{ __('Zoom') }}" x-bind:value="zoom" x-on:input="zoomCrop($event.target.value)">
                    </div>
                </div>
            </div>
        </x-slot:content>
    </x-dialog-modal>
</div>
