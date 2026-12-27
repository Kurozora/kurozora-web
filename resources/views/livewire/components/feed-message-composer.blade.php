<div
    x-data="composer({
        charLimit: @js($charLimit),
        content: @entangle('content').defer,
        stickers: @js($this->stickers),
        emoji: @js($this->customEmoji)
    })"
    x-init="init()"
    class="relative space-y-4"
    x-on:keydown="handleShortcuts($event)"
    x-on:post-submitted.camel="clear()"
    @if ($this->isReply)
        x-on:focusout="if (!$el.contains($event.relatedTarget)) replyFocused = false"
    @endif
>
    @if ($this->isReply)
        <div>
        <div
            class="pb-0.5 text-sm text-secondary transition-opacity duration-200"
            style="padding-left: 3.5rem"
            x-bind:class="replyExpanded ? 'opacity-100' : 'opacity-0 pointer-events-none'"
        >
            {!! __('Replying to <span class="text-tint">@:x</span>', ['x' => $this->parentUsername]) !!}
        </div>

        <div class="flex gap-2 items-start">
            <x-profile-image-view class="w-12 h-12 shrink-0" :user="auth()->user()" />
    @endif

    <div class="flex-1 {{ $this->isReply ? 'space-y-1' : 'space-y-4' }}">
        <div
            id="comment-box-message-box"
            class="w-full rounded-sm whitespace-pre-wrap wrap-break-word focus:ring-0 focus:ring-offset-0 {{ $this->isReply ? 'transition-all duration-200 ease-in-out' : '' }}"
            @if ($this->isReply)
                x-bind:style="{ minHeight: replyExpanded ? '2.75rem' : '1.5rem' }"
                x-on:focus="replyFocused = true"
            @else
                style="min-height: 100px"
            @endif
            role="textbox"
            aria-multiline="true"
            aria-label="{{ $this->isReply ? __('Post your reply') : __('What’s happening?') }}"
            placeholder="{{ $this->isReply ? __('Post your reply') : __('What’s happening?') }}"
            contenteditable
            x-ref="editor"
            x-on:beforeinput="onBeforeInput($event)"
            x-on:blur="saveSelection()"
            x-on:input="onInput"
            x-on:paste.prevent="onPaste($event)"
            wire:ignore
        ></div>

        <div
            x-show="mentionDropdownOpen"
            x-cloak
            class="absolute z-9 bg-secondary border border-primary rounded-lg shadow-xl overflow-y-auto"
            x-bind:style="mentionDropdownStyle"
            x-on:click.away="closeMentionDropdown()"
            x-on:resize.window="if (mentionDropdownOpen) positionMentionDropdown()"
        >
            <template x-if="mentionCandidates.length === 0">
                <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('No matches') }}</p>
            </template>

            <template x-for="(candidate, index) in mentionCandidates" :key="candidate.type + '-' + candidate.slug">
                <button
                    type="button"
                    tabindex="-1"
                    class="flex items-center gap-2 w-full pt-2 pb-2 pl-3 pr-3 text-left text-sm hover:bg-tertiary"
                    x-bind:class="{ 'bg-tertiary': index === mentionActiveIndex }"
                    x-on:mousedown.prevent="insertMentionCandidate(candidate)"
                    x-on:mouseenter="mentionActiveIndex = index"
                    x-on:contextmenu.prevent
                >
                    <template x-if="candidate.type === 'Hashtag'">
                        <img src="/images/symbols/number.svg" class="w-4 h-4 shrink-0" alt="">
                    </template>

                    <template x-if="candidate.type === 'Manga'">
                        <svg class="relative shrink-0 w-10 h-14" viewBox="0 0 112 160">
                            <rect width="100%" height="100%" style="fill: var(--bg-secondary-color);" mask="url(#svg-mask-book-cover)" />

                            <foreignObject width="112" height="160" mask="url(#svg-mask-book-cover)">
                                <img class="h-full w-full object-cover" x-bind:src="candidate.image" alt="">
                            </foreignObject>

                            <g opacity="0.40">
                                <use fill-opacity="0.03" fill="url(#svg-pattern-book-cover-1)" fill-rule="evenodd" xlink:href="#svg-rect-book-cover" />
                                <use fill-opacity="1" fill="url(#svg-linearGradient-book-cover-1)" fill-rule="evenodd" style="mix-blend-mode: lighten;" xlink:href="#svg-rect-book-cover" />
                                <use fill-opacity="1" fill="black" filter="url(#svg-filter-book-cover-1)" xlink:href="#svg-rect-book-cover" />
                            </g>
                        </svg>
                    </template>

                    <template x-if="candidate.type !== 'Hashtag' && candidate.type !== 'Manga'">
                        <img x-bind:src="candidate.image" x-bind:class="mentionImageClass(candidate.type)" class="shrink-0 object-cover" alt="">
                    </template>

                    <span class="flex flex-col min-w-0" x-show="candidate.type === 'User'">
                        <span class="truncate font-semibold" x-text="candidate.title"></span>
                        <span class="truncate text-xs text-secondary" x-text="candidate.subtitle"></span>
                    </span>

                    <span class="truncate" x-show="candidate.type === 'Hashtag'">
                        <span x-text="candidate.title.slice(0, mentionQueryText.length)"></span><strong x-text="candidate.title.slice(mentionQueryText.length)"></strong>
                    </span>

                    <span class="truncate" x-show="candidate.type !== 'User' && candidate.type !== 'Hashtag'" x-text="candidate.title"></span>
                </button>
            </template>
        </div>

        <input type="hidden" x-model="content">

    <div
        class="relative w-full max-w-prose aspect-video rounded-2xl overflow-hidden"
        x-show="selectedGifs.length > 0"
        x-cloak
    >
        <template x-for="(gif, i) in selectedGifs" :key="i">
            <div x-bind:style="window.markdown.galleryTileStyle(i, selectedGifs.length)">
                <img :src="gif.previewUrl" class="w-full h-full object-cover pointer-events-none" alt="" draggable="false" x-on:contextmenu.prevent>

                <x-circle-button type="button" color="glass" class="absolute top-0 right-0 mt-2 mr-2" tabindex="0" title="{{ __('Remove') }}" x-on:click="removeGif(i)">
                    @svg('xmark', 'fill-current', ['width' => '20'])
                </x-circle-button>
            </div>
        </template>
    </div>

    <div
        class="flex gap-4 justify-between overflow-x-scroll no-scrollbar"
        x-bind:class="{'hidden': attachments.length === 0}"
    >
        <template x-for="(file, i) in attachments" :key="file.previewUrl">
            <div class="relative inline-block mr-2">
                <div class="rounded-lg overflow-hidden">
                    <img :src="file.previewUrl" class="object-cover max-w-2xl pointer-events-none" draggable="false" x-on:contextmenu.prevent />
                </div>

                <x-tinted-pill-button color="glass" class="absolute top-0 left-0 mt-2 ml-2" tabindex="0">
                    {{ __('Edit') }}
                </x-tinted-pill-button>

                <x-circle-button color="glass" class="absolute top-0 right-0 mt-2 mr-2" tabindex="0" x-on:click="remove($wire, i)">
                    @svg('xmark', 'fill-current', ['width' => '20'])
                </x-circle-button>

                <div class="mt-4 text-xs">
                    <div>
                        <x-checkbox x-on:change="$wire.toggleMeta(i, 'spoiler')">{{ __('Spoiler') }}</x-checkbox>

                        <x-checkbox x-on:change="$wire.toggleMeta(i, 'nsfw')">{{ __('NSFW') }}</x-checkbox>
                    </div>

                    <div class="mt-4">
                        <x-input class="w-full" x-on:input="$wire.updatedMeta(i, 'alt', $event.target.value)" placeholder="{{ __('Alt text') }}" />
                    </div>
                </div>
            </div>
        </template>
    </div>

    <div
        class="flex flex-wrap justify-between gap-x-4 gap-y-2 {{ $this->isReply ? '' : 'pt-2' }}"
        @if($this->isReply)
            x-show="replyExpanded" x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
        @else
            x-bind:class="'border-t ' + (charCount !== 0 ? 'border-primary' : 'border-transparent')"
        @endif
    >
        <div class="flex flex-wrap gap-2" role="toolbar" aria-label="{{ __('Formatting') }}">
{{--            <div>--}}
{{--                <x-circle-button tabindex="0" title="{{ __('Add media') }}" x-ref="filesButton" x-on:click="$refs.files.click()">--}}
{{--                    @svg('photo_on_rectangle_angled', 'fill-current', ['width' => '24'])--}}
{{--                </x-circle-button>--}}

{{--                <x-input-file class="hidden" x-ref="files" multiple accept="image/*,video/gif" x-on:change="Array.from($event.target.files).forEach(file => addAttachment($wire, file))" />--}}
{{--            </div>--}}

            <x-circle-button type="button" tabindex="0" title="{{ __('Make text bold') }}" aria-label="{{ __('Make text bold') }}" aria-keyshortcuts="Meta+B Control+B" x-on:mousedown.prevent x-on:click="insertWrappedText('**')">
                @svg('bold', 'fill-current shrink-0', ['width' => '14'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Make text italic') }}" aria-label="{{ __('Make text italic') }}" aria-keyshortcuts="Meta+I Control+I" x-on:mousedown.prevent x-on:click="insertWrappedText('_')">
                @svg('italic', 'fill-current shrink-0', ['width' => '14'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Underline text') }}" aria-label="{{ __('Underline text') }}" aria-keyshortcuts="Meta+U Control+U" x-on:mousedown.prevent x-on:click="insertWrappedText('__')">
                @svg('underline', 'fill-current shrink-0', ['width' => '14'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Strike through text') }}" aria-label="{{ __('Strike through text') }}" aria-keyshortcuts="Meta+S Control+S" x-on:mousedown.prevent x-on:click="insertWrappedText('~~')">
                @svg('strikethrough', 'fill-current shrink-0', ['width' => '16'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Format text as code') }}" aria-label="{{ __('Format text as code') }}" x-on:mousedown.prevent x-on:click="insertWrappedText('`')">
                @svg('code', 'fill-current shrink-0', ['width' => '16'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Add list') }}" aria-label="{{ __('Add list') }}" x-on:mousedown.prevent x-on:click="toggleList('- ')">
                @svg('list_bullet', 'fill-current shrink-0', ['width' => '16'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Add checklist') }}" aria-label="{{ __('Add checklist') }}" x-on:mousedown.prevent x-on:click="toggleList('- [ ] ')">
                @svg('checklist', 'fill-current shrink-0', ['width' => '16'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Add table') }}" aria-label="{{ __('Add table') }}" x-on:mousedown.prevent x-on:click="insertTable({{ Js::from(__('Column 1')) }}, {{ Js::from(__('Column 2')) }})">
                @svg('tablecells', 'fill-current shrink-0', ['width' => '16'])
            </x-circle-button>

            <x-dropdown id="composer-link" align="left" width="48" :auto-placement="true">
                <x-slot:trigger>
                    <x-circle-button type="button" tabindex="0" title="{{ __('Add link') }}" aria-label="{{ __('Add link') }}" x-on:mousedown.prevent="saveSelection()">
                        @svg('link', 'fill-current shrink-0', ['width' => '14'])
                    </x-circle-button>
                </x-slot:trigger>

                <x-slot:content>
                    <div class="p-3 space-y-2" x-data="{ linkUrl: '' }">
                        <x-input
                            type="url"
                            class="w-full text-sm"
                            placeholder="{{ __('Paste a link') }}"
                            x-model="linkUrl"
                            x-on:keydown.enter.prevent="insertLink(linkUrl); linkUrl = ''; $dispatch('close')"
                        />

                        <x-button
                            type="button"
                            class="w-full"
                            x-on:click="insertLink(linkUrl); linkUrl = ''; $dispatch('close')"
                        >{{ __('Add link') }}</x-button>
                    </div>
                </x-slot:content>
            </x-dropdown>

            <x-circle-button type="button" tabindex="0" title="{{ __('Add GIF') }}" aria-label="{{ __('Add GIF') }}" data-picker-trigger x-bind:disabled="selectedGifs.length >= 4" x-on:click="activeTab === 'gifs' && pickerOpen ? closePicker() : openPicker('gifs', $event.currentTarget)">
                @svg('gif', 'fill-current shrink-0', ['width' => '20'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Add sticker') }}" aria-label="{{ __('Add sticker') }}" data-picker-trigger x-on:click="activeTab === 'stickers' && pickerOpen ? closePicker() : openPicker('stickers', $event.currentTarget)">
                @svg('face_smiling_square_inverse', 'fill-current shrink-0', ['width' => '16'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Add emoji') }}" aria-label="{{ __('Add emoji') }}" data-picker-trigger x-on:click="activeTab === 'emoji' && pickerOpen ? closePicker() : openPicker('emoji', $event.currentTarget)">
                @svg('face_smiling_inverse', 'fill-current shrink-0', ['width' => '16'])
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Add poll') }}" aria-label="{{ __('Add poll') }}" x-bind:aria-expanded="poll !== null" x-on:click="togglePoll()">
                @svg('chart_bar', 'fill-current shrink-0', ['width' => '16'])
            </x-circle-button>
        </div>

        <div class="flex gap-4 items-center ml-auto">
            <div class="text-sm" :class="charCount > charLimit ? 'text-red-600' : 'text-secondary'" x-text="`${charLimit - charCount}`">
                {{ $charLimit }}</div>

            <div class="h-full border-e border-primary"></div>

            <x-button
                x-on:click="submit()"
                x-bind:disabled="(charCount == 0 && selectedGifs.length == 0) || charCount > charLimit || !pollIsValid"
            >{{ $this->isReply ? __('Reply') : __('Post') }}</x-button>
        </div>
    </div>

    <template x-if="poll !== null">
        <div class="flex flex-col gap-2 max-w-prose p-3 border border-primary rounded-lg" role="group" aria-label="{{ __('Poll') }}">
            @for ($index = 0; $index < \App\Models\FeedPoll::MAX_OPTIONS; $index++)
                @php($optionLabel = $index < \App\Models\FeedPoll::MIN_OPTIONS ? __('Option :x', ['x' => $index + 1]) : __('Option :x (optional)', ['x' => $index + 1]))

                <x-input
                    class="w-full"
                    type="text"
                    maxlength="{{ \App\Models\FeedPollOption::MAX_LENGTH }}"
                    placeholder="{{ $optionLabel }}"
                    aria-label="{{ $optionLabel }}"
                    x-model="poll.options[{{ $index }}]"
                />
            @endfor

            <div class="flex items-center justify-between gap-2">
                <x-select width="w-auto" aria-label="{{ __('Poll length') }}" x-model.number="poll.duration">
                    @foreach (\App\Models\FeedPoll::DURATIONS as $minutes)
                        <option value="{{ $minutes }}">{{ \Carbon\CarbonInterval::minutes($minutes)->cascade()->forHumans(['skip' => 'week']) }}</option>
                    @endforeach
                </x-select>

                <x-outlined-button x-on:click="togglePoll()">{{ __('Remove Poll') }}</x-outlined-button>
            </div>

            <p class="h-4 text-xs text-red-500" role="alert" x-text="pollHasDuplicates ? {{ Js::from(__('Each option needs to be different.')) }} : ''"></p>
        </div>
    </template>
    @if ($this->isReply)
        </div>

            <x-button
                x-show="!replyExpanded"
                :disabled="true"
            >{{ __('Reply') }}</x-button>
        </div>
        </div>
    @endif

    <div
        id="picker-panel"
        class="fixed inset-x-0 bottom-0 h-96 bg-secondary border border-primary rounded-t-xl shadow-xl overflow-hidden z-9"
        x-bind:class="{ open: pickerOpen }"
        x-bind:style="pickerStyle"
        x-on:keydown.escape.window="closePicker()"
        x-on:click.away="if (!$event.target.closest('[data-picker-trigger]')) closePicker()"
        x-on:resize.window="if (pickerOpen) positionPicker()"
    >
        <div class="absolute inset-0 overflow-y-auto" style="padding-top: 7.5rem" x-on:scroll="onPickerScroll($event)">
            <div class="pl-4 pr-4 pb-4" x-show="activeTab === 'gifs'">
                <div class="flex justify-center pt-8" x-show="gifSearching">
                    <x-spinner :width="32" />
                </div>

                <div class="flex flex-col gap-2" x-show="!gifSearching && gifView === 'categories'">
                    <template x-for="(row, rowIndex) in gifTileRows" :key="rowIndex">
                        <div class="flex gap-2 h-20 shrink-0">
                            <template x-for="tile in row" :key="tile.label">
                                <button
                                    type="button"
                                    class="relative w-1/2 h-full rounded-lg overflow-hidden bg-tertiary hover:opacity-90 transition"
                                    x-on:click="selectGifTile(tile)"
                                    x-on:contextmenu.prevent
                                >
                                    <img x-show="tile.thumbnail" :src="tile.thumbnail" class="absolute inset-0 w-full h-full object-cover pointer-events-none" alt="" draggable="false">
                                    <div class="absolute inset-0 bg-black/40"></div>
                                    <span class="relative text-sm font-bold text-primary" x-text="tile.label"></span>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap gap-2" x-show="!gifSearching && gifView !== 'categories'">
                    <template x-for="gif in gifResults" :key="gif.id">
                        <div class="relative grow w-28 aspect-square rounded-lg overflow-hidden group">
                            <button type="button" class="block w-full h-full hover:opacity-90 transition" x-on:click="addGif(gif); closePicker()" x-on:contextmenu.prevent>
                                <img :src="gif.previewUrl" :alt="gif.description" class="w-full h-full object-cover pointer-events-none" draggable="false" x-on:error="$event.target.style.display = 'none'">
                            </button>

                            <x-circle-button color="glass" class="absolute top-0 right-0 mt-2 mr-2 opacity-0 group-hover:opacity-100 focus-visible:opacity-100 transition-opacity" tabindex="0" x-on:click="toggleFavoriteGif(gif)">
                                @svg('star_fill', 'fill-current', ['width' => 16, 'x-show' => 'favoritedGifUrls.includes(gif.url)'])
                                @svg('star', 'fill-current', ['width' => 16, 'x-show' => '!favoritedGifUrls.includes(gif.url)'])
                            </x-circle-button>
                        </div>
                    </template>
                    <div class="w-28 grow"></div>
                    <div class="w-28 grow"></div>
                    <div class="w-28 grow"></div>
                </div>

                <div class="flex justify-center pt-4" x-show="gifLoadingMore">
                    <x-spinner :width="24" />
                </div>

                <div class="text-sm text-secondary text-center pt-8" x-show="!gifSearching && gifView !== 'categories' && gifResults.length === 0">
                    <span x-show="gifView === 'favorites'">{{ __('No favorite GIFs yet') }}</span>
                    <span x-show="gifView === 'trending'">{{ __('No trending GIFs right now') }}</span>
                    <span x-show="gifView === 'search'">{{ __('No GIFs found') }}</span>
                </div>
            </div>

            <div class="pl-4 pr-4 pb-20" x-show="activeTab === 'stickers'">
                <div class="flex flex-col gap-2">
                    <template x-for="(row, rowIndex) in stickerRows" :key="rowIndex">
                        <div class="flex">
                            <template x-for="sticker in row" :key="sticker.token">
                                <button
                                    type="button"
                                    class="relative w-1/3 aspect-square rounded-lg p-1 transition"
                                    x-bind:class="{ 'bg-tertiary': hoveredSticker === sticker }"
                                    x-on:click="insertGlyph(sticker)"
                                    x-on:contextmenu.prevent
                                    x-on:mouseenter="hoveredSticker = sticker"
                                    x-on:focus="hoveredSticker = sticker"
                                >
                                    <img :src="displayUrl(sticker)" :alt="sticker.alt" class="w-full h-full object-cover rounded-md pointer-events-none" draggable="false">
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="text-sm text-secondary text-center pt-8" x-show="filteredStickers.length === 0">
                    {{ __('No stickers found') }}
                </div>
            </div>

            <div class="pl-4 pr-4 pb-20" x-show="activeTab === 'emoji'">
                <div class="mb-3" x-show="filteredCustomEmoji.length > 0">
                    <div class="text-xs font-semibold text-secondary uppercase tracking-wide mb-1">{{ __('Custom') }}</div>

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

                <template x-for="group in filteredEmojiGroups" :key="group.category">
                    <div class="mb-3">
                        <div class="text-xs font-semibold text-secondary uppercase tracking-wide mb-1" x-text="group.category"></div>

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

                <div class="text-sm text-secondary text-center pt-8" x-show="filteredCustomEmoji.length === 0 && filteredEmojiGroups.length === 0">
                    {{ __('No emoji found') }}
                </div>
            </div>
        </div>

        <div class="absolute top-0 left-0 right-0 z-20">
            <x-edge-blur class="rounded-t-xl" :tint="false" height="120px" plateau="90px" />

            <div class="relative flex flex-col gap-2 pt-2">
                <div id="picker-handle" class="flex justify-center">
                    <div class="w-9 h-1 rounded-full bg-tertiary"></div>
                </div>

                <x-segmented-control
                    class="mt-1 ml-4 mr-4 shrink-0"
                    :label="__('GIFs, stickers and emoji')"
                    :options="['gifs' => __('GIFs'), 'stickers' => __('Stickers'), 'emoji' => __('Emoji')]"
                    expression="activeTab"
                    x-on:click="$event.target.dataset.segment && switchTab($event.target.dataset.segment)"
                />

                <div class="flex items-center gap-2 pl-4 pr-4 pb-3">
                    <x-circle-button type="button" x-show="activeTab === 'gifs' && gifView !== 'categories'" x-on:click="backToGifCategories()">
                        @svg('chevron_backward', 'fill-current', ['width' => 16])
                    </x-circle-button>

                    <div class="grow" x-show="activeTab === 'gifs'">
                        <x-search-field :placeholder="__('Search GIFs')" x-model="gifQuery" />
                    </div>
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
    </div>

    <script>
        function composer({ charLimit, content, stickers, emoji }) {
            return {
                content: content || '',
                displayContent: '',
                charLimit: charLimit,
                attachments: [],
                lastSelection: null,
                history: [],
                historyIndex: -1,
                isComposing: false,
                lastInputTime: 0,
                charCount: 0,
                selectedGifs: [],
                pickerOpen: false,
                pickerStyle: {},
                pickerButtonEl: null,
                activeTab: 'gifs',
                gifQuery: '',
                gifResults: [],
                gifSearching: false,
                gifSearchTimeout: null,
                gifView: 'categories',
                gifCategories: ['wave', 'hug', 'pat', 'kiss', 'dance', 'cry', 'blush', 'laugh'],
                gifPage: 1,
                gifLoadingMore: false,
                gifTileThumbnails: {},
                favoriteGifs: [],
                stickerQuery: '',
                stickers: stickers || [],
                emojiQuery: '',
                customEmoji: emoji || [],
                hoveredSticker: null,
                hoveredEmoji: null,
                replyFocused: false,
                mentions: [],
                mentionDropdownOpen: false,
                mentionDropdownStyle: {},
                mentionCandidates: [],
                mentionActiveIndex: 0,
                mentionTrigger: null,
                mentionOpener: null,
                mentionCloser: null,
                mentionQueryStart: null,
                mentionQueryText: '',
                mentionSearchTimeout: null,
                mentionSearchToken: 0,
                poll: null,

                get replyExpanded() {
                    return this.replyFocused || this.charCount > 0 || this.selectedGifs.length > 0 || this.attachments.length > 0 || this.poll !== null
                },

                get pollOptions() {
                    return this.poll === null ? [] : this.poll.options.map(option => option.replace(/[<>]/g, '').trim()).filter(Boolean)
                },

                get pollHasDuplicates() {
                    return new Set(this.pollOptions.map(option => option.toLowerCase())).size !== this.pollOptions.length
                },

                get pollIsValid() {
                    return this.poll === null || (this.pollOptions.length >= {{ \App\Models\FeedPoll::MIN_OPTIONS }} && !this.pollHasDuplicates)
                },

                togglePoll() {
                    this.poll = this.poll === null
                        ? { options: Array({{ \App\Models\FeedPoll::MAX_OPTIONS }}).fill(''), duration: {{ \App\Models\FeedPoll::DEFAULT_DURATION }} }
                        : null
                },

                get draftKey() {
                    const parentID = this.$wire.parentID

                    return parentID ? `_x_feed_message_composer_draft_${parentID}` : '_x_feed_message_composer_draft'
                },

                get favoritedGifUrls() {
                    return this.favoriteGifs.map(gif => gif.url)
                },

                get glyphMap() {
                    const map = {}
                    this.stickers.forEach(sticker => { map[sticker.token] = { url: sticker.url, alt: sticker.alt, staticUrl: sticker.staticUrl } })
                    this.customEmoji.forEach(emoji => { map[emoji.token] = { url: emoji.url, alt: emoji.alt, staticUrl: emoji.staticUrl } })
                    return map
                },

                get prefersReducedMotion() {
                    return window.matchMedia('(prefers-reduced-motion: reduce)').matches
                },

                displayUrl(item) {
                    return this.prefersReducedMotion && item.staticUrl ? item.staticUrl : item.url
                },

                get filteredStickers() {
                    const query = this.stickerQuery.trim().toLowerCase()

                    if (query === '') {
                        return this.stickers
                    }

                    return this.stickers.filter(sticker =>
                        sticker.alt.toLowerCase().includes(query)
                        || sticker.token.toLowerCase().includes(query)
                        || sticker.tags.some(tag => tag.toLowerCase().includes(query))
                    )
                },

                get filteredCustomEmoji() {
                    const query = this.emojiQuery.trim().toLowerCase()

                    if (query === '') {
                        return this.customEmoji
                    }

                    return this.customEmoji.filter(emoji =>
                        emoji.alt.toLowerCase().includes(query)
                        || emoji.token.toLowerCase().includes(query)
                        || emoji.tags.some(tag => tag.toLowerCase().includes(query))
                    )
                },

                get gifTileRows() {
                    const tiles = [
                        { kind: 'favorites', label: 'Favorites', thumbnail: this.favoriteGifs[0]?.previewUrl },
                        { kind: 'trending', label: 'Trending GIFs', thumbnail: this.gifTileThumbnails.trending?.previewUrl },
                        ...this.gifCategories.map(category => ({
                            kind: 'category',
                            label: category,
                            value: category,
                            thumbnail: this.gifTileThumbnails[category]?.previewUrl,
                        })),
                    ]

                    const rows = []
                    for (let i = 0; i < tiles.length; i += 2) {
                        rows.push(tiles.slice(i, i + 2))
                    }
                    return rows
                },

                get stickerRows() {
                    const rows = []
                    for (let i = 0; i < this.filteredStickers.length; i += 3) {
                        rows.push(this.filteredStickers.slice(i, i + 3))
                    }
                    return rows
                },

                get filteredEmojiGroups() {
                    const query = this.emojiQuery.trim().toLowerCase()

                    if (query === '') {
                        return window.emojiCategories
                    }

                    return window.emojiCategories
                        .map(group => ({
                            category: group.category,
                            emoji: group.emoji.filter(item => item[1].toLowerCase().includes(query)),
                        }))
                        .filter(group => group.emoji.length > 0)
                },

                get glyphPreview() {
                    if (this.activeTab === 'stickers') {
                        const sticker = this.hoveredSticker ?? this.filteredStickers[0]
                        return sticker ? { image: this.displayUrl(sticker), text: `:${sticker.token}:` } : null
                    }

                    if (this.activeTab === 'emoji') {
                        const emoji = this.hoveredEmoji ?? this.filteredCustomEmoji[0] ?? this.filteredEmojiGroups[0]?.emoji[0]

                        if (!emoji) {
                            return null
                        }

                        return Array.isArray(emoji)
                            ? { char: emoji[0], text: `:${emoji[1].replace(/ /g, '_')}:` }
                            : { image: this.displayUrl(emoji), text: `:${emoji.token}:` }
                    }

                    return null
                },

                init() {
                    const saved = localStorage.getItem(this.draftKey)
                    if (saved && !this.content) {
                        this.content = saved;
                    }

                    if (this.content) {
                        this.renderEditMode()
                    }
                    this.pushHistory(this.content)

                    this.$watch('gifQuery', value => this.searchGifsDebounced(value))

                    this.favoriteGifs = this.loadLocalFavoriteGifs()
                    this.syncFavoriteGifs()
                    this.loadGifTileThumbnails()
                    this.cacheGlyphs()

                    this.selectionListener = () => this.syncGlyphSelection()
                    document.addEventListener('selectionchange', this.selectionListener)
                },
                destroy() {
                    document.removeEventListener('selectionchange', this.selectionListener)
                },
                onInput() {
                    this.saveSelection()
                    this.content = this.extractTextFromEditor()
                    this.commitContent()
                },
                commitContent() {
                    this.detectMentionTrigger()

                    // Save draft to localStorage
                    if (this.content) {
                        localStorage.setItem(this.draftKey, this.content)
                    } else {
                        localStorage.removeItem(this.draftKey)
                    }

                    // Only push to history if not undo/redo
                    if (!this.isComposing) {
                        this.pushHistory(this.content)
                    }

                    const formatted = markdown.parse(this.content, this.charLimit, this.charCountCallback.bind(this), false, {}, this.glyphMap)
                    this.renderToEditor(formatted)
                    this.restoreSelection()
                },
                renderToEditor(html) {
                    // Browsers only show a trailing empty line when a second break follows it.
                    if (this.content?.endsWith('\n')) {
                        html += '<br data-trailing-break>'
                    }

                    if (this.displayContent === html) return

                    this.displayContent = html

                    const editor = this.$refs.editor
                    const attributes = Array.from(editor.attributes)
                        .map(attribute => `${attribute.name}="${attribute.value.replace(/"/g, '&quot;')}"`)
                        .join(' ')

                    Alpine.morph(editor, `<div ${attributes}>${html}</div>`)
                },
                charCountCallback(newCount) {
                    this.charCount = newCount
                },
                clear() {
                    this.content = ''
                    this.renderToEditor('')
                    this.charCount = 0
                    this.lastSelection = null
                    this.history = ['']
                    this.historyIndex = 0
                    this.selectedGifs = []
                    this.mentions = []
                    this.poll = null
                    this.closeMentionDropdown()
                    localStorage.removeItem(this.draftKey)
                },
                submit() {
                    const gifLines = this.selectedGifs.map(gif => gif.url).join('\n')
                    const fullContent = gifLines === '' ? this.content : [this.content, gifLines].filter(Boolean).join('\n')

                    this.$wire.set('content', fullContent)
                    this.$wire.set('mentions', this.mentions)
                    this.$wire.set('poll', this.poll === null ? null : { options: this.pollOptions, duration: this.poll.duration })
                    this.$wire.submit()
                },
                onPaste(e) {
                    const text = (e.clipboardData || window.clipboardData).getData('text')

                    if (text === this.content) {
                        return
                    }

                    this.replaceSelection(text.replace(/\r\n?/g, '\n'))
                },
                onBeforeInput(e) {
                    if (e.isComposing) return

                    if (e.inputType === 'insertParagraph' || e.inputType === 'insertLineBreak') {
                        e.preventDefault()
                        this.insertLineBreak()
                        return
                    }

                    if (/^delete(Content|Word|SoftLine|HardLine)/.test(e.inputType)) {
                        const { start, end } = this.deletedRange(e)

                        if (start !== end) {
                            e.preventDefault()
                            this.replaceRange(start, end, '')
                        }
                    }
                },
                deletedRange(e) {
                    // Returns the part of the message a delete is about to remove
                    const selected = this.selectedRange()
                    const target = e.getTargetRanges()[0]

                    if (selected.start !== selected.end || !target) {
                        return selected
                    }

                    if (e.inputType === 'deleteContentBackward' && this.content?.[selected.start - 1] === '\n') {
                        return { start: selected.start - 1, end: selected.start }
                    }

                    return {
                        start: this.getTextOffset(target.startContainer, target.startOffset),
                        end: this.getTextOffset(target.endContainer, target.endOffset)
                    }
                },
                textOf(node) {
                    // Returns the message text a piece of the editor's markup stands for
                    if (node.nodeType === Node.TEXT_NODE) {
                        return node.textContent.replace(/\u200B/g, '')
                    }

                    if (node.nodeName === 'BR') {
                        return 'trailingBreak' in node.dataset ? '' : '\n'
                    }

                    if (this.isGlyph(node)) {
                        return `:${node.dataset.emojiToken}:`
                    }

                    return Array.from(node.childNodes).map(child => this.textOf(child)).join('')
                },
                extractTextFromEditor() {
                    const text = this.textOf(this.$refs.editor)

                    return text.trim() === '' ? '' : text
                },
                selectedRange() {
                    // Returns the selected part of the message
                    const sel = window.getSelection()

                    if (sel.rangeCount && this.$refs.editor.contains(sel.anchorNode)) {
                        this.saveSelection()
                    }

                    const length = this.content?.length ?? 0

                    return {
                        start: Math.min(this.lastSelection?.start ?? length, length),
                        end: Math.min(this.lastSelection?.end ?? length, length)
                    }
                },
                replaceSelection(text) {
                    const { start, end } = this.selectedRange()
                    this.replaceRange(start, end, text)
                },
                replaceRange(start, end, text, selectionStart = start + text.length, selectionEnd = selectionStart) {
                    const content = this.content ?? ''

                    this.content = content.slice(0, start) + text + content.slice(end)
                    this.lastSelection = { start: selectionStart, end: selectionEnd }
                    this.$refs.editor.focus()
                    this.commitContent()
                },
                insertLineBreak() {
                    const { start, end } = this.selectedRange()
                    const lineStart = this.lineStartBefore(start)
                    const line = this.content?.slice(lineStart, start) ?? ''
                    const marker = line.match(/^(?:([-*] )(\[[ xX]\] )?|(\d{1,9})\. )/)

                    if (!marker || start !== end) {
                        this.replaceRange(start, end, '\n')
                        return
                    }

                    if (line === marker[0]) {
                        this.replaceRange(lineStart, start, '')
                        return
                    }

                    const nextMarker = marker[3] ? `${Number(marker[3]) + 1}. ` : marker[1] + (marker[2] ? '[ ] ' : '')
                    this.replaceRange(start, end, `\n${nextMarker}`)
                },
                lineStartBefore(offset) {
                    return offset === 0 ? 0 : (this.content ?? '').lastIndexOf('\n', offset - 1) + 1
                },
                saveSelection() {
                    const sel = window.getSelection()
                    if (!sel.rangeCount) return;
                    const range = sel.getRangeAt(0)
                    // Only save if selection is inside the editor
                    if (this.$refs.editor.contains(range.startContainer)) {
                        this.lastSelection = {
                            start: this.getTextOffset(range.startContainer, range.startOffset),
                            end: this.getTextOffset(range.endContainer, range.endOffset)
                        };
                    }
                },
                restoreSelection() {
                    if (!this.lastSelection) return;
                    // Only restore if editor is focused
                    if (document.activeElement !== this.$refs.editor) return;

                    const start = this.getPositionFromOffset(this.lastSelection.start)
                    const end = this.getPositionFromOffset(this.lastSelection.end)

                    const range = document.createRange()
                    range.setStart(start.node, start.offset)
                    range.setEnd(end.node, end.offset)

                    const sel = window.getSelection()
                    sel.removeAllRanges()
                    sel.addRange(range)
                },
                getTextOffset(node, nodeOffset) {
                    // Returns the position in the message text that a point in the editor stands for
                    const preRange = document.createRange()
                    preRange.selectNodeContents(this.$refs.editor)
                    preRange.setEnd(node, nodeOffset)
                    return this.textOf(preRange.cloneContents()).length
                },
                getPositionFromOffset(offset) {
                    // Returns the point in the editor that stands for a position in the message text
                    const walker = document.createTreeWalker(this.$refs.editor, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT)
                    let node, charCount = 0

                    while ((node = walker.nextNode())) {
                        const isAtomic = node.nodeName === 'BR' || this.isGlyph(node)

                        if (node.nodeType === Node.ELEMENT_NODE && !isAtomic) {
                            continue
                        }

                        if (isAtomic && offset <= charCount) {
                            return { node: node.parentNode, offset: Array.from(node.parentNode.childNodes).indexOf(node) }
                        }

                        const length = this.textOf(node).length

                        if (!isAtomic && offset <= charCount + length) {
                            const text = node.textContent
                            let remaining = offset - charCount
                            let position = 0

                            while (position < text.length && (remaining > 0 || text[position] === '\u200B')) {
                                remaining -= text[position++] === '\u200B' ? 0 : 1
                            }

                            return { node, offset: position }
                        }

                        charCount += length
                    }

                    return { node: this.$refs.editor, offset: this.$refs.editor.childNodes.length }
                },
                renderEditMode() {
                    this.renderToEditor(markdown.parse(this.content, this.charLimit, this.charCountCallback.bind(this), false, {}, this.glyphMap))
                },
                handleShortcuts(e) {
                    if (e.key === 'Backspace' && this.deleteGlyphBeforeCaret()) {
                        e.preventDefault()
                        return
                    }

                    const isPlainArrow = !e.shiftKey && !e.metaKey && !e.ctrlKey && !e.altKey

                    if (e.key === 'ArrowLeft' && isPlainArrow) {
                        const glyph = this.glyphBeforeCaret()
                        if (glyph) {
                            this.placeCaretBeforeGlyph(glyph)
                            e.preventDefault()
                            return
                        }
                    }

                    if (e.key === 'ArrowRight' && isPlainArrow) {
                        const glyph = this.glyphAfterCaret()
                        if (glyph) {
                            this.placeCaretAfterGlyph(glyph)
                            e.preventDefault()
                            return
                        }
                    }

                    if (this.mentionDropdownOpen) {
                        if (e.key === 'ArrowDown' && this.mentionCandidates.length > 0) {
                            e.preventDefault()
                            this.mentionActiveIndex = (this.mentionActiveIndex + 1) % this.mentionCandidates.length
                            return
                        }

                        if (e.key === 'ArrowUp' && this.mentionCandidates.length > 0) {
                            e.preventDefault()
                            this.mentionActiveIndex = (this.mentionActiveIndex - 1 + this.mentionCandidates.length) % this.mentionCandidates.length
                            return
                        }

                        if ((e.key === 'Enter' || e.key === 'Tab') && this.mentionCandidates.length > 0) {
                            e.preventDefault()
                            this.insertMentionCandidate(this.mentionCandidates[this.mentionActiveIndex])
                            return
                        }

                        if (e.key === 'Escape') {
                            e.preventDefault()
                            this.closeMentionDropdown()
                            return
                        }
                    }

                    const isMac = /Mac|iPhone|iPad/.test(navigator.platform)

                    if (!(isMac ? e.metaKey : e.ctrlKey) || !this.$refs.editor.contains(e.target)) {
                        return
                    }

                    // Undo/Redo support
                    if (e.key.toLowerCase() === 'z') {
                        if (e.shiftKey) {
                            // Redo (Cmd/Ctrl+Shift+Z)
                            e.preventDefault()
                            this.redo()
                        } else {
                            // Undo (Cmd/Ctrl+Z)
                            e.preventDefault()
                            this.undo()
                        }
                        return;
                    }

                    const shortcuts = {
                        'b': '**', // bold
                        'i': '_',  // italic
                        'u': '__', // underline
                        '`': '`',  // code
                        's': '~~', // strikethrough
                        '=': '==', // highlight
                        '~': '~',  // subscript
                        '^': '^',  // superscript
                    };

                    const key = e.key.toLowerCase()
                    if (!(key in shortcuts)) {
                        return
                    }

                    e.preventDefault()
                    const marker = shortcuts[key]
                    this.insertWrappedText(marker)
                },
                insertWrappedText(marker) {
                    const { start, end } = this.selectedRange()
                    const selectedText = this.content?.slice(start, end) ?? ''

                    if (selectedText === '') {
                        this.replaceRange(start, end, marker + marker, start + marker.length)
                    } else if (marker === '`' && selectedText.includes('\n')) {
                        this.insertBlock(`\`\`\`\n${selectedText}\n\`\`\``)
                    } else {
                        // Inline formatting can't span lines
                        this.replaceRange(start, end, selectedText.replace(/[^\n]+/g, line => marker + line + marker))
                    }
                },
                insertBlock(text, selectionOffset = text.length, selectionLength = 0) {
                    const { start, end } = this.selectedRange()
                    const before = start === this.lineStartBefore(start) ? '' : '\n'
                    const after = (this.content ?? '')[end] === '\n' ? '' : '\n'
                    const selectionStart = start + before.length + selectionOffset

                    this.replaceRange(start, end, before + text + after, selectionStart, selectionStart + selectionLength)
                },
                toggleList(marker) {
                    const { start, end } = this.selectedRange()
                    const content = this.content ?? ''
                    const lineStart = this.lineStartBefore(start)
                    const nextBreak = content.indexOf('\n', end)
                    const lineEnd = nextBreak === -1 ? content.length : nextBreak
                    const lines = content.slice(lineStart, lineEnd).split('\n')
                    const markerOf = (line) => line.match(/^(?:[-*] (?:\[[ xX]\] )?|\d{1,9}\. )/)?.[0] ?? ''
                    const isApplied = lines.every(line => markerOf(line).replace(/[xX]/, ' ') === marker)

                    this.replaceRange(lineStart, lineEnd, lines
                        .map(line => (isApplied ? '' : marker) + line.slice(markerOf(line).length))
                        .join('\n'))
                },
                insertTable(firstHeading, secondHeading) {
                    this.insertBlock(`| ${firstHeading} | ${secondHeading} |\n| --- | --- |\n|  |  |`, 2, firstHeading.length)
                },
                isGlyph(node) {
                    return node instanceof HTMLImageElement && !!node.dataset.emojiToken
                },
                glyphBeforeCaret() {
                    const sel = window.getSelection()
                    if (!sel.rangeCount || !sel.isCollapsed) return null

                    const range = sel.getRangeAt(0)
                    const node = range.startContainer
                    let offset = range.startOffset

                    if (node.nodeType === Node.TEXT_NODE && offset > 0 && node.textContent[offset - 1] === '\u200B') {
                        offset -= 1
                    }

                    let candidate = null
                    if (node.nodeType === Node.TEXT_NODE && offset === 0) {
                        candidate = node.previousSibling
                    } else if (node.nodeType === Node.ELEMENT_NODE) {
                        candidate = node.childNodes[offset - 1] ?? null

                        if (candidate && candidate.nodeType === Node.TEXT_NODE && candidate.textContent.startsWith('\u200B')) {
                            candidate = node.childNodes[offset - 2] ?? null
                        }
                    }

                    return this.isGlyph(candidate) ? candidate : null
                },
                glyphAfterCaret() {
                    const sel = window.getSelection()
                    if (!sel.rangeCount || !sel.isCollapsed) return null

                    const range = sel.getRangeAt(0)
                    const node = range.startContainer
                    const offset = range.startOffset

                    let candidate = null
                    if (node.nodeType === Node.TEXT_NODE && offset === node.textContent.length) {
                        candidate = node.nextSibling
                    } else if (node.nodeType === Node.ELEMENT_NODE) {
                        candidate = node.childNodes[offset] ?? null
                    }

                    return this.isGlyph(candidate) ? candidate : null
                },
                placeCaretBeforeGlyph(glyph) {
                    const parent = glyph.parentNode
                    const index = Array.from(parent.childNodes).indexOf(glyph)
                    const range = document.createRange()
                    range.setStart(parent, index)
                    range.setEnd(parent, index)
                    const sel = window.getSelection()
                    sel.removeAllRanges()
                    sel.addRange(range)
                },
                placeCaretAfterGlyph(glyph) {
                    const zws = glyph.nextSibling
                    const range = document.createRange()

                    if (zws && zws.nodeType === Node.TEXT_NODE && zws.textContent.startsWith('\u200B')) {
                        range.setStart(zws, 1)
                        range.setEnd(zws, 1)
                    } else {
                        const parent = glyph.parentNode
                        const index = Array.from(parent.childNodes).indexOf(glyph) + 1
                        range.setStart(parent, index)
                        range.setEnd(parent, index)
                    }

                    const sel = window.getSelection()
                    sel.removeAllRanges()
                    sel.addRange(range)
                },
                deleteGlyphBeforeCaret() {
                    const glyph = this.glyphBeforeCaret()
                    if (!glyph) return false

                    const sel = window.getSelection()
                    const zws = glyph.nextSibling
                    if (zws && zws.nodeType === Node.TEXT_NODE && zws.textContent.startsWith('\u200B')) {
                        zws.textContent = zws.textContent.slice(1)
                    }

                    const parent = glyph.parentNode
                    const index = Array.from(parent.childNodes).indexOf(glyph)
                    glyph.remove()

                    const newRange = document.createRange()
                    newRange.setStart(parent, index)
                    newRange.setEnd(parent, index)
                    sel.removeAllRanges()
                    sel.addRange(newRange)

                    this.onInput()
                    return true
                },
                insertLink(url) {
                    if (!url) return

                    const { start, end } = this.selectedRange()
                    const selectedText = this.content?.slice(start, end) || url

                    this.replaceRange(start, end, `[${selectedText}](${url})`)
                },
                searchGifsDebounced(query) {
                    clearTimeout(this.gifSearchTimeout)

                    if (query.trim() === '') {
                        this.gifView = 'categories'
                        this.gifResults = []
                        this.gifSearching = false
                        return
                    }

                    this.gifView = 'search'
                    this.gifSearching = true
                    this.gifPage = 1
                    this.gifSearchTimeout = setTimeout(() => {
                        this.$wire.searchGifs(query, this.gifPage).then(results => {
                            this.gifResults = results
                            this.gifSearching = false
                        })
                    }, 400)
                },
                selectGifTile(tile) {
                    this.gifPage = 1

                    if (tile.kind === 'favorites') {
                        this.gifView = 'favorites'
                        this.gifResults = this.favoriteGifs
                    } else if (tile.kind === 'trending') {
                        this.gifView = 'trending'
                        this.gifSearching = true
                        this.$wire.trendingGifs(this.gifPage).then(results => {
                            this.gifResults = results
                            this.gifSearching = false
                        })
                    } else {
                        this.gifQuery = tile.value
                    }
                },
                backToGifCategories() {
                    this.gifQuery = ''
                    this.gifView = 'categories'
                    this.gifResults = []
                },
                onPickerScroll(event) {
                    if (this.activeTab !== 'gifs' || this.gifView === 'categories' || this.gifSearching || this.gifLoadingMore) {
                        return
                    }

                    const el = event.target
                    if (el.scrollTop + el.clientHeight < el.scrollHeight - 200) {
                        return
                    }

                    this.loadMoreGifs()
                },
                loadMoreGifs() {
                    this.gifLoadingMore = true
                    this.gifPage++

                    const knownUrls = new Set(this.gifResults.map(gif => gif.url))
                    const appendUnique = (results) => {
                        this.gifResults = this.gifResults.concat(results.filter(gif => !knownUrls.has(gif.url)))
                        this.gifLoadingMore = false
                    }

                    if (this.gifView === 'trending') {
                        this.$wire.trendingGifs(this.gifPage).then(appendUnique)
                    } else if (this.gifView === 'search') {
                        this.$wire.searchGifs(this.gifQuery, this.gifPage).then(appendUnique)
                    } else {
                        this.gifLoadingMore = false
                    }
                },
                loadGifTileThumbnails() {
                    this.$wire.gifTileThumbnails(this.gifCategories).then(thumbnails => {
                        this.gifTileThumbnails = thumbnails
                    })
                },
                syncGlyphSelection() {
                    // The selection still changes while the page is being swapped out.
                    if (!this.$refs.editor) return

                    const images = this.$refs.editor.querySelectorAll('img[data-emoji-token]')
                    const sel = window.getSelection()
                    const outline = `2px solid var(--tint-color)`

                    if (!sel.rangeCount || !this.$refs.editor.contains(sel.anchorNode)) {
                        images.forEach(img => { img.style.outline = '' })
                        return
                    }

                    const range = sel.getRangeAt(0)
                    images.forEach(img => {
                        img.style.outline = range.intersectsNode(img) ? outline : ''
                    })
                },
                toggleFavoriteGif(gif) {
                    const index = this.favoriteGifs.findIndex(favorite => favorite.url === gif.url)

                    if (index === -1) {
                        this.favoriteGifs.unshift(gif)
                    } else {
                        this.favoriteGifs.splice(index, 1)
                    }

                    this.saveLocalFavoriteGifs()
                    this.$wire.toggleFavoriteGif(gif)

                    if (this.gifView === 'favorites') {
                        this.gifResults = this.favoriteGifs
                    }
                },
                loadLocalFavoriteGifs() {
                    try {
                        return JSON.parse(localStorage.getItem('_x_gif_favorites')) || []
                    } catch {
                        return []
                    }
                },
                saveLocalFavoriteGifs() {
                    localStorage.setItem('_x_gif_favorites', JSON.stringify(this.favoriteGifs))
                },
                syncFavoriteGifs() {
                    this.$wire.favoriteGifs().then(serverFavorites => {
                        const knownUrls = new Set(this.favoriteGifs.map(gif => gif.url))

                        serverFavorites.forEach(gif => {
                            if (!knownUrls.has(gif.url)) {
                                this.favoriteGifs.push(gif)
                            }
                        })

                        this.saveLocalFavoriteGifs()
                    })
                },
                glyphsStore(mode, callback) {
                    if (!window.glyphsDB) {
                        window.addEventListener('glyphsdbloaded', () => this.glyphsStore(mode, callback), { once: true })
                        return
                    }

                    callback(window.glyphsDB.transaction(['glyphData'], mode).objectStore('glyphData'))
                },
                cacheGlyphs() {
                    const entries = JSON.parse(JSON.stringify([...this.stickers, ...this.customEmoji]))

                    this.glyphsStore('readwrite', (store) => {
                        entries.forEach(entry => store.put({ ...entry, cachedAt: Date.now() }))
                    })
                },
                addGif(gif) {
                    if (this.selectedGifs.length >= 4) return

                    this.selectedGifs.push(gif)
                },
                removeGif(index) {
                    this.selectedGifs.splice(index, 1)
                },
                insertGlyph(glyph) {
                    this.replaceSelection(`:${glyph.token}:`)
                },
                insertEmoji(character) {
                    this.replaceSelection(character)
                },
                detectMentionTrigger() {
                    const offset = this.lastSelection?.start ?? this.content.length
                    const textBeforeCaret = this.content.slice(0, offset)
                    const bracketMatch = textBeforeCaret.match(/(\[\[|『|《)([A-Za-z0-9\-_ ]{1,100})$/)
                    const userMatch = !bracketMatch && textBeforeCaret.match(/(@)([A-Za-z0-9\-_]{1,30})$/)
                    const hashtagMatch = !bracketMatch && !userMatch && textBeforeCaret.match(/(#)([\p{L}\p{N}_]{1,100})$/u)
                    const match = bracketMatch || userMatch || hashtagMatch

                    if (!match) {
                        this.closeMentionDropdown()
                        return
                    }

                    const closers = { '[[': ']]', '『': '』', '《': '》' }
                    const wasOpen = this.mentionDropdownOpen

                    this.mentionTrigger = bracketMatch ? 'bracket' : userMatch ? '@' : '#'
                    this.mentionOpener = match[1]
                    this.mentionCloser = bracketMatch ? closers[match[1]] : ''
                    this.mentionQueryStart = offset - match[0].length
                    this.mentionDropdownOpen = true
                    this.mentionActiveIndex = 0

                    if (!wasOpen) {
                        this.$nextTick(() => this.positionMentionDropdown())
                    }

                    this.searchMentionCandidatesDebounced(match[2])
                },
                searchMentionCandidatesDebounced(query) {
                    clearTimeout(this.mentionSearchTimeout)
                    this.mentionQueryText = query

                    this.mentionSearchTimeout = setTimeout(() => {
                        const trigger = this.mentionTrigger
                        const requestToken = ++this.mentionSearchToken

                        fetch(`/feed/mentions/search?trigger=${encodeURIComponent(trigger)}&query=${encodeURIComponent(query)}`)
                            .then(response => response.json())
                            .then(results => {
                                if (this.mentionDropdownOpen && requestToken === this.mentionSearchToken) {
                                    this.mentionCandidates = results
                                    this.mentionActiveIndex = 0
                                }
                            })
                    }, 100)
                },
                positionMentionDropdown() {
                    const anchor = this.getPositionFromOffset(this.mentionQueryStart)
                    const range = document.createRange()
                    range.setStart(anchor.node, anchor.offset)
                    range.setEnd(anchor.node, anchor.offset)
                    let rect = range.getBoundingClientRect()

                    if (rect.width === 0 && rect.height === 0) {
                        rect = this.$refs.editor.getBoundingClientRect()
                    }

                    const margin = 8
                    const panelWidth = 280
                    const panelHeight = 280
                    const rootRect = this.$root.getBoundingClientRect()
                    const headerBottom = document.querySelector('[data-page-header]')?.getBoundingClientRect().bottom ?? 0

                    let top = rect.bottom + margin
                    if (top + panelHeight > window.innerHeight - margin) {
                        top = rect.top - panelHeight - margin
                    }
                    top = Math.max(headerBottom + margin, top)

                    let left = rect.left
                    if (left + panelWidth > window.innerWidth - margin) {
                        left = window.innerWidth - panelWidth - margin
                    }
                    if (left < margin) {
                        left = margin
                    }

                    this.mentionDropdownStyle = {
                        top: `${top - rootRect.top}px`,
                        left: `${left - rootRect.left}px`,
                        width: `${panelWidth}px`,
                        maxHeight: `${panelHeight}px`,
                    }
                },
                insertMentionCandidate(candidate) {
                    const caretOffset = this.lastSelection?.start ?? this.content.length
                    const opener = this.mentionOpener
                    const closer = this.mentionTrigger === 'bracket' ? this.mentionCloser : ''
                    const token = `${opener}${candidate.slug}${closer} `

                    this.content = this.content.slice(0, this.mentionQueryStart) + token + this.content.slice(caretOffset)

                    if (this.mentionTrigger === 'bracket' && !this.mentions.some(mention => mention.type === candidate.type && mention.id === candidate.id)) {
                        this.mentions.push({ type: candidate.type, id: candidate.id })
                    }

                    if (this.content) {
                        localStorage.setItem(this.draftKey, this.content)
                    }
                    this.pushHistory(this.content)

                    const newOffset = this.mentionQueryStart + token.length
                    this.lastSelection = { start: newOffset, end: newOffset }
                    this.closeMentionDropdown()

                    const formatted = markdown.parse(this.content, this.charLimit, this.charCountCallback.bind(this), false, {}, this.glyphMap)
                    this.renderToEditor(formatted)
                    this.$refs.editor.focus()
                    this.restoreSelection()
                },
                closeMentionDropdown() {
                    this.mentionDropdownOpen = false
                    this.mentionCandidates = []
                    clearTimeout(this.mentionSearchTimeout)
                },
                mentionImageClass(type) {
                    return {
                        User: 'w-10 h-10 rounded-full',
                        Anime: 'w-10 h-14 rounded-xs',
                        Game: 'w-10 h-10 rounded-lg',
                        Character: 'w-10 h-10 rounded-full',
                        Person: 'w-10 h-10 rounded-full',
                        Studio: 'w-10 h-10 rounded-full',
                        Song: 'w-10 h-10 rounded-lg',
                    }[type] ?? 'w-10 h-10 rounded-lg'
                },
                openPicker(tab, buttonEl) {
                    this.activeTab = tab
                    this.pickerOpen = true
                    this.pickerButtonEl = buttonEl
                    this.$nextTick(() => this.positionPicker())
                },
                closePicker() {
                    this.pickerOpen = false
                },
                switchTab(tab) {
                    this.activeTab = tab
                },
                positionPicker() {
                    if (!this.pickerButtonEl) return

                    this.pickerStyle = this.computePickerPosition(this.pickerButtonEl)
                },
                computePickerPosition(buttonEl) {
                    const margin = 8
                    const pageHeader = document.querySelector('[data-page-header]')
                    const minTop = (pageHeader ? pageHeader.getBoundingClientRect().bottom : 0) + margin

                    if (window.innerWidth < 640) {
                        const probe = document.createElement('div')
                        probe.style.cssText = 'position:fixed;bottom:0;left:0;height:0;width:0;pointer-events:none;'
                        document.body.appendChild(probe)
                        const viewportBottom = probe.getBoundingClientRect().bottom
                        probe.remove()

                        return { height: `${Math.min(384, viewportBottom - minTop)}px` }
                    }

                    const panelWidth = 384
                    const panelHeight = 384
                    const buttonRect = buttonEl.getBoundingClientRect()
                    const rootRect = this.$root.getBoundingClientRect()

                    let top = buttonRect.top - panelHeight - margin
                    if (top < minTop) {
                        top = buttonRect.bottom + margin
                    }
                    top = Math.max(minTop, top)

                    let left = buttonRect.left
                    if (left + panelWidth > window.innerWidth - margin) {
                        left = window.innerWidth - panelWidth - margin
                    }
                    if (left < margin) {
                        left = margin
                    }

                    return { top: `${top - rootRect.top}px`, left: `${left - rootRect.left}px` }
                },
                pushHistory(value) {
                    // Prevent duplicate consecutive entries
                    if (this.history.length && this.history[this.historyIndex] === value) return;
                    // Remove redo stack if new input after undo
                    if (this.historyIndex < this.history.length - 1) {
                        this.history = this.history.slice(0, this.historyIndex + 1)
                    }
                    this.history.push(value)
                    this.historyIndex = this.history.length - 1;
                },
                undo() {
                    if (this.historyIndex > 0) {
                        this.isComposing = true;
                        this.historyIndex--;
                        this.content = this.history[this.historyIndex]
                        this.renderEditMode()
                        this.placeCaretAtEnd()
                        this.isComposing = false;
                    }
                },
                redo() {
                    if (this.historyIndex < this.history.length - 1) {
                        this.isComposing = true;
                        this.historyIndex++;
                        this.content = this.history[this.historyIndex]
                        this.renderEditMode()
                        this.placeCaretAtEnd()
                        this.isComposing = false;
                    }
                },
                placeCaretAtEnd() {
                    const length = this.content?.length ?? 0

                    this.lastSelection = { start: length, end: length }
                    this.$refs.editor.focus()
                    this.restoreSelection()
                },
                addAttachment($wire, file) {
                    const reader = new FileReader()
                    reader.onload = e => {
                        this.attachments.push({ file, previewUrl: e.target.result })
                        $wire.call('addAttachment', file)
                    };
                    reader.readAsDataURL(file)
                },
                remove($wire, index) {
                    this.attachments.splice(index, 1)
                    $wire.call('removeAttachment', index)
                    if (this.attachments.length < 4) {
                        $wire.$refs.filesButton.removeClass
                    }
                    // // Unselect files from the file input
                    // const fileInputs = this.$refs.files
                    // console.log(fileInputs)
                    // fileInputs.forEach(input => { input.value = ''; })
                }
            }
        }
    </script>

    <style>
        [contenteditable]:empty:before {
            content: attr(placeholder);
            color: var(--bg-tertiary-color);
        }
        .spoiler {
            background-color: var(--bg-tertiary-color);
            color: transparent;
            cursor: pointer;
            transition: color 0.2s ease;
        }
        .spoiled {
            color: var(--primary-text-color);
            background: var(--bg-secondary-color);
            transition: color 0.2s ease;
        }
        #picker-panel {
            margin: 0;
            pointer-events: none;
            transform: translateY(100%);
            transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1);
        }
        #picker-panel.open {
            pointer-events: auto;
            transform: translateY(0);
        }
        @media (min-width: 640px) {
            #picker-panel {
                position: absolute;
                inset: auto;
                bottom: auto;
                width: 24rem;
                height: 24rem;
                border-radius: 0.375rem;
                transform: scale(0.95);
                opacity: 0;
                transition: transform 0.15s ease-out, opacity 0.15s ease-out;
            }
            #picker-panel.open {
                transform: scale(1);
                opacity: 1;
            }
            #picker-handle {
                display: none;
            }
        }
    </style>
</div>
