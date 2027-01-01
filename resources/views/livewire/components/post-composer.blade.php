@php($firstPlaceholder = $continuesThread ? __('Add another post') : ($this->isReply ? __('Post your reply') : __('What’s happening?')))

<div
    x-data="composer({
        charLimit: @js($charLimit),
        audience: @js($audience),
        replyPermission: @js($replyPermission),
        stickers: @js($this->stickers),
        emoji: @js($this->customEmoji),
        presentation: @js($presentation),
        prefill: @js($prefill),
        subject: @js($subject),
        continuesThread: @js($continuesThread),
        signedInAuthor: @js(auth()->user()?->slug),
        signInUrl: @js(auth()->check() ? null : route('sign-in'))
    })"
    class="relative"
    data-composer="{{ $presentation }}"
    x-bind:data-composer-sheet="usesSheet ? '' : null"
    x-bind:data-composer-open="sheetOpen ? '' : null"
    x-on:keydown="handleShortcuts($event)"
    x-on:keydown.escape.window="onEscape()"
    x-on:resize.window="updatePresentation()"
    x-on:post-submitted.camel="onPosted()"
    @if ($this->isReply)
        x-on:focusout="if (!$el.contains($event.relatedTarget)) replyFocused = false"
        x-on:compose-reply.window="openSheet()"
    @endif
>
    <div
        class="{{ $this->isReply ? 'gap-1' : 'space-y-4' }}"
        data-composer-surface
        x-ref="surface"
        x-bind:role="usesSheet ? 'dialog' : null"
        x-bind:aria-modal="usesSheet && isPhone ? 'true' : null"
        aria-label="{{ $this->isReply ? __('Reply') : __('New Post') }}"
    >
    <header class="flex items-center gap-4 shrink-0 h-14 pr-4 pl-4" data-composer-header>
        <x-circle-button type="button" title="{{ __('Close') }}" aria-label="{{ __('Close') }}" data-composer-close x-on:click="requestClose()">
            @svg('xmark', 'fill-current', ['width' => '14'])
        </x-circle-button>

        <button type="button" class="ml-auto font-semibold text-tint" aria-haspopup="dialog" x-on:click="showDrafts($event.currentTarget)">{{ __('Drafts') }}</button>

        <x-feed.composer.submit-button :title="$this->isReply && !$continuesThread ? __('Reply') : __('Post')" />
    </header>

    <div data-composer-body>
    @if ($this->isReply)
        <div class="mb-4 p-3 border border-primary rounded-lg" style="display: none;" x-show="draftParent !== null">
            <p class="text-sm text-tint" x-text="draftParent?.label"></p>
            <p class="text-sm text-secondary line-clamp-2" x-text="draftParent?.excerpt"></p>
        </div>
    @endif

    @if ($this->isReply && !$continuesThread)
        <div
            class="pb-0.5 text-sm text-secondary transition-opacity duration-200"
            style="padding-left: 3.5rem"
            x-show="draftID === null"
            x-bind:class="replyExpanded ? 'opacity-100' : 'opacity-0 pointer-events-none'"
        >
            {!! __('Replying to <span class="text-tint">@:x</span>', ['x' => $this->parentUsername]) !!}
        </div>
    @endif

    <x-feed.composer.parked-posts list="before" :authors="$authors" :is-reply="$this->isReply" />

    <div class="flex gap-2">
        <div class="flex flex-col items-center w-12 shrink-0">
            @if ($authors->count() > 1)
                <button
                    type="button"
                    class="relative flex rounded-full"
                    title="{{ __('Post As') }}"
                    aria-label="{{ __('Post As') }}"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    x-on:click="showMenu('author', $event.currentTarget)"
                    x-on:contextmenu.prevent
                >
                    <x-feed.composer.author-avatar :authors="$authors" />
                </button>
            @else
                <x-profile-image-view class="w-12 h-12" :user="auth()->user()" />
            @endif
            <div class="hidden grow border-l border-primary" x-bind:class="{ 'hidden': after.length === 0 }"></div>
        </div>

    <div class="flex flex-col flex-1 min-w-0 {{ $this->isReply ? 'gap-1' : 'gap-4 pb-4' }}" @if ($this->isReply) x-bind:class="{ 'pb-4': postCount > 1 }" @endif>
        @unless ($this->isReply)
            <x-feed.composer.audience-row x-bind:class="{ 'hidden': before.length > 0 }" />
        @endunless

        <div class="relative isolate">
        <button
            type="button"
            class="absolute top-0 flex items-center justify-center w-8 h-6 text-secondary hover:text-primary z-9"
            style="display: none; right: -1.375rem;"
            title="{{ __('Remove post') }}"
            aria-label="{{ __('Remove post') }}"
            aria-haspopup="menu"
            aria-expanded="false"
            x-show="postCount > 1"
            x-on:mousedown.prevent
            x-on:click="requestRemovePost($event.currentTarget)"
        >
            @svg('xmark', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
        </button>

        <div
            id="comment-box-message-box"
            class="w-full whitespace-pre-wrap wrap-break-word focus:ring-0 focus:ring-offset-0"
            x-bind:style="{ minHeight: editorHeight(before.length === 0) }"
            @if ($this->isReply)
                x-on:focus="replyFocused = true"
                style="box-shadow: none; transition: min-height 0.2s ease-in-out"
            @else
                style="min-height: 100px; box-shadow: none"
            @endif
            role="textbox"
            aria-multiline="true"
            aria-label="{{ $firstPlaceholder }}"
            placeholder="{{ $firstPlaceholder }}"
            x-bind:aria-label="placeholder(before.length === 0, poll)"
            x-bind:placeholder="placeholder(before.length === 0, poll)"
            contenteditable
            x-ref="editor"
            x-on:beforeinput="onBeforeInput($event)"
            x-on:blur="saveSelection()"
            x-on:input="onInput"
            x-on:paste.prevent="onPaste($event)"
            wire:ignore
        ></div>
        </div>

        <div
            x-show="mentionDropdownOpen"
            x-cloak
            class="absolute z-9 bg-secondary border border-primary rounded-lg shadow-xl overflow-y-auto"
            data-composer-mentions
            x-bind:style="mentionDropdownStyle"
            x-on:click.away="closeMentionDropdown()"
            x-on:resize.window="if (mentionDropdownOpen) positionMentionDropdown()"
        >
            <template x-if="mentionCandidates.length === 0">
                <div class="flex items-center gap-3 pt-3 pb-3 pl-3 pr-3" data-composer-mention-prompt>
                    <span class="flex items-center justify-center shrink-0 w-10 h-10 bg-tertiary rounded-full">
                        @svg('magnifyingglass', 'fill-current', ['width' => '16'])
                    </span>

                    <span class="flex flex-col min-w-0" x-show="!mentionHasSearched && mentionTrigger === '@'">
                        <span class="text-sm font-semibold">{{ __('Find who you’re looking for') }}</span>
                        <span class="text-xs text-secondary">{{ __('Search for the person you want to mention') }}</span>
                    </span>

                    <span class="flex flex-col min-w-0" x-show="!mentionHasSearched && mentionTrigger === 'bracket'">
                        <span class="text-sm font-semibold">{{ __('Find what you’re looking for') }}</span>
                        <span class="text-xs text-secondary">{{ __('Search for the title, character or song you want to link') }}</span>
                    </span>

                    <span class="text-sm text-secondary" x-show="mentionHasSearched || mentionTrigger === '#'">{{ __('No matches') }}</span>
                </div>
            </template>

            <p class="sticky top-0 z-9 pt-2 pb-1 pl-3 pr-3 bg-secondary text-xs font-semibold text-secondary truncate" x-show="mentionTrigger === ':'" x-text="{{ Js::from(__('Emoji matching :x')) }}.replace(':x', () => `:${mentionQueryText}`)"></p>

            <template x-for="(candidate, index) in mentionCandidates" :key="candidate.type + '-' + candidate.slug">
                <button
                    type="button"
                    tabindex="-1"
                    x-effect="if (index === mentionActiveIndex) $el.scrollIntoView({ block: 'nearest' })"
                    class="flex items-center gap-2 w-full pt-2 pb-2 pl-3 pr-3 text-left text-sm hover:bg-tertiary"
                    x-bind:class="{ 'bg-tertiary': index === mentionActiveIndex }"
                    x-on:mousedown.prevent="insertMentionCandidate(candidate)"
                    x-on:mouseenter="mentionActiveIndex = index"
                    x-on:contextmenu.prevent
                >
                    <template x-if="candidate.type === 'Hashtag'">
                        <img src="/images/symbols/number.svg" class="w-4 h-4 shrink-0" alt="">
                    </template>

                    <template x-if="mentionTrigger === ':' && (candidate.glyph || candidate.character)">
                        <x-glyph-picker.suggestion item="candidate" />
                    </template>

                    <x-feed.composer.title-image type="candidate.type" image="candidate.image" />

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

    <x-feed.composer.sticker sticker="sticker">
        <x-feed.composer.remove-button :title="__('Remove sticker')" x-on:click="sticker = null; keepUnsentText()" />
    </x-feed.composer.sticker>

    <template x-if="selectedGifs.length > 0">
        <x-feed.composer.gif-strip gifs="selectedGifs" x-ref="gifStrip">
            <x-feed.composer.remove-button :title="__('Remove GIF')" x-on:click="removeGif(gifIndex)" />
        </x-feed.composer.gif-strip>
    </template>

    <x-feed.composer.room-preview />
    <x-feed.composer.board-preview />
    <x-feed.composer.recap-preview />

    @unless ($this->isReply)
        <x-feed.composer.quote-preview x-show="quote !== null && before.length === 0" />
    @endunless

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

                <x-feed.composer.remove-button x-on:click="remove($wire, i)" />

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

{{--            <div>--}}
{{--                <x-circle-button tabindex="0" title="{{ __('Add media') }}" x-ref="filesButton" x-on:click="$refs.files.click()">--}}
{{--                    @svg('photo_on_rectangle_angled', 'fill-current', ['width' => '24'])--}}
{{--                </x-circle-button>--}}

{{--                <x-input-file class="hidden" x-ref="files" multiple accept="image/*,video/gif" x-on:change="Array.from($event.target.files).forEach(file => addAttachment($wire, file))" />--}}
{{--            </div>--}}

        <p class="hidden text-sm text-secondary truncate" x-bind:class="{ 'hidden': poll === null || postCount === 1 }" x-text="pollSummary(poll)"></p>
        </div>

        @if ($this->isReply)
            <x-button
                class="self-start"
                x-show="!replyExpanded"
                :disabled="true"
            >{{ $continuesThread ? __('Post') : __('Reply') }}</x-button>
        @endif
        </div>

        <x-feed.composer.parked-posts list="after" :authors="$authors" :is-reply="$this->isReply" />

        </div>

            <div
                class="flex flex-col bg-primary"
                data-composer-footer
                @if ($this->isReply)
                    x-show="replyExpanded"
                    x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                @endif
            >
                <x-feed.composer.limit-card />

                <div class="flex items-center justify-between gap-2 pb-2 border-b border-primary {{ $this->isReply ? 'sm:hidden' : '' }}">
                    @unless ($this->isReply)
                        <button type="button" class="flex items-center gap-1 min-w-0 text-sm font-semibold text-tint" aria-haspopup="menu" aria-expanded="false" x-on:click="showMenu('replies', $event.currentTarget)">
                            @foreach (\App\Enums\PostReplyPermission::getInstances() as $option)
                                <span class="flex items-center gap-1 min-w-0" x-show="replyPermission === {{ $option->value }}" @if ($option->value !== $replyPermission) style="display: none;" @endif>
                                    @svg($option->symbol(), 'fill-current shrink-0', ['width' => '14', 'aria-hidden' => 'true'])
                                    <span class="truncate">{{ $option->summary() }}</span>
                                </span>
                            @endforeach
                        </button>
                    @endunless

                    <div class="flex gap-2 shrink-0 ml-auto">
                        <x-circle-button type="button" title="{{ __('Undo') }}" aria-label="{{ __('Undo') }}" x-bind:disabled="historyIndex <= 0" x-on:mousedown.prevent x-on:click="undo()">
                            @svg('arrow_uturn_backward', 'fill-current shrink-0', ['width' => '14'])
                        </x-circle-button>

                        <x-circle-button type="button" title="{{ __('Redo') }}" aria-label="{{ __('Redo') }}" x-bind:disabled="historyIndex >= history.length - 1" x-on:mousedown.prevent x-on:click="redo()">
                            @svg('arrow_uturn_forward', 'fill-current shrink-0', ['width' => '14'])
                        </x-circle-button>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-4 pt-2">
                    <x-feed.composer.toolbar :is-reply="$this->isReply" />

                    <div class="flex items-center gap-4 shrink-0">
                        <x-feed.composer.thread-buttons />

                        <x-feed.composer.submit-button :title="$this->isReply && !$continuesThread ? __('Reply') : __('Post')" data-composer-inline-only />
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-4" data-composer-extras>
                <x-feed.composer.poll-editor />
                <x-feed.composer.card-editor />

                <div class="flex items-center gap-3 max-w-prose p-3 border border-primary rounded-lg" style="display: none;" x-show="scheduledAt !== null && isPhone">
                    <span class="shrink-0 text-tint">
                        @svg('calendar_badge_clock', 'fill-current', ['width' => '24', 'aria-hidden' => 'true'])
                    </span>

                    <div class="flex flex-col grow min-w-0">
                        <span class="font-semibold">{{ __('Scheduled') }}</span>
                        <span class="text-sm text-secondary" x-text="scheduledAt === null ? '' : formatDate(scheduledAt)"></span>
                    </div>

                    <button type="button" class="font-semibold text-tint" x-on:click="showSchedule($event.currentTarget)">{{ __('Edit') }}</button>

                    <x-circle-button type="button" title="{{ __('Remove Schedule') }}" aria-label="{{ __('Remove Schedule') }}" x-on:click="scheduledAt = null">
                        @svg('xmark', 'fill-current', ['width' => '12'])
                    </x-circle-button>
                </div>
            </div>
    </div>

    <x-glyph-picker
        :label="__('GIFs, stickers and emoji')"
        :options="['gifs' => __('GIFs'), 'stickers' => __('Stickers'), 'emoji' => __('Emoji')]"
        on-escape="previewsGif ? closeGifPreview() : closePicker()"
        on-scroll="loadMoreGifsNearEnd()"
    >
        <x-slot:gifs>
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

                <div class="flex items-start gap-2" x-show="!gifSearching && gifView !== 'categories'">
                    <template x-for="(column, columnIndex) in gifColumns" :key="columnIndex">
                        <div class="flex flex-col flex-1 gap-2 min-w-0">
                            <template x-for="gif in column" :key="gif.url">
                                <div class="relative w-full shrink-0 rounded-lg overflow-hidden bg-tertiary" x-bind:style="{ aspectRatio: `${gif.width} / ${gif.height}` }">
                                    <button
                                        type="button"
                                        class="block w-full h-full hover:opacity-90 transition"
                                        data-composer-gif
                                        x-on:pointerdown="startHoldingGif(gif, $event)"
                                        x-on:pointerup="stopHoldingGif()"
                                        x-on:pointerleave="stopHoldingGif()"
                                        x-on:pointercancel="stopHoldingGif()"
                                        x-on:contextmenu.prevent="previewGif(gif)"
                                        x-on:click="onGifClick(gif)"
                                    >
                                        <img :src="gif.previewUrl" :alt="gif.description" class="w-full h-full object-cover pointer-events-none" draggable="false" x-on:error="$event.target.style.display = 'none'">
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="flex justify-center pt-4" x-show="gifLoadingMore">
                    <x-spinner :width="24" />
                </div>

                <div wire:ignore x-show="!gifSearching && gifView !== 'categories' && gifResults.length > 0 && !gifHasMorePages">
                    <x-end-of-list />
                </div>

                <div class="text-sm text-secondary text-center pt-8" x-show="!gifSearching && gifView !== 'categories' && gifResults.length === 0">
                    <span x-show="gifView === 'favorites'">{{ __('No favorite GIFs yet') }}</span>
                    <span x-show="gifView === 'trending'">{{ __('No trending GIFs right now') }}</span>
                    <span x-show="gifView === 'search'">{{ __('No GIFs found') }}</span>
                </div>
            </div>
        </x-slot:gifs>

        <x-slot:gif-search>
            <x-circle-button type="button" x-show="activeTab === 'gifs' && gifView !== 'categories'" x-on:click="backToGifCategories()">
                @svg('chevron_backward', 'fill-current', ['width' => 16])
            </x-circle-button>

            <div class="grow" x-show="activeTab === 'gifs'">
                <x-search-field :placeholder="__('Search GIFs')" x-model="gifQuery" />
            </div>
        </x-slot:gif-search>

        <x-feed.composer.gif-preview />
    </x-glyph-picker>

    <x-feed.composer.link-menu />
    <x-feed.composer.list-menu />
    <x-feed.composer.board-menu />
    <x-feed.composer.confirmation-menus />
    <x-feed.composer.spoiler-dialog />
    <x-feed.composer.card-dialog />
    <x-feed.composer.board-dialog />
    <x-feed.composer.poll-dialogs />

    @if ($authors->count() > 1)
        <x-feed.composer.author-menu :authors="$authors" />
    @endif

    <x-feed.composer.drafts-dialog />
    <x-feed.composer.schedule-dialog />
    <x-feed.composer.room-dialog />
    <x-feed.composer.floating-button :prefill="$prefill" :is-reply="$this->isReply" />

    @unless ($this->isReply)
        <x-feed.composer.access-menus />
        <x-feed.composer.quote-dialog />
    @endunless

    <script>
        function composer({ charLimit, audience, replyPermission, stickers, emoji, presentation, prefill, subject, continuesThread, signedInAuthor, signInUrl }) {
            return GlyphPicker.extend({
                root: null,
                before: [],
                after: [],
                activeKey: 0,
                nextKey: 1,
                presentation: presentation,
                prefill: prefill,
                signInUrl: signInUrl,
                author: signedInAuthor,
                isPhone: window.matchMedia('(max-width: 639px)').matches,
                sheetOpen: false,
                dialog: null,
                menuOpen: false,
                holdTimer: null,
                didHold: false,
                heldOption: null,
                gifHoldTimer: null,
                didHoldGif: false,
                previewedGif: null,
                previewsGif: false,
                gifPreviewSource: null,
                copiedGifLink: false,
                picksGifFirst: false,
                audience: audience,
                replyPermission: replyPermission,
                scheduledAt: null,
                wasScheduled: false,
                linkURL: '',
                isSpoiler: subject !== null,
                spoiler: subject,
                spoilerQuery: '',
                spoilerAnime: null,
                spoilerSubjects: null,
                spoilerRequest: 0,
                roomQuery: '',
                roomAnime: null,
                roomEpisode: null,
                roomEpisodes: null,
                roomRequest: 0,
                roomAccess: {{ \App\Enums\RoomAccess::Link }},
                roomRemote: {{ \App\Enums\RoomRemote::OnePerson }},
                isStartingRoom: false,
                room: null,
                roomsURL: {{ Js::from(route('rooms.index') . '/') }},
                checkedRoomLink: null,
                dialogAnchor: null,
                draftID: null,
                draftParent: null,
                drafts: null,
                draftsRequest: 0,
                showsScheduled: false,
                isSaving: false,
                content: '',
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
                sticker: null,
                attachesStickers: true,
                activeTab: 'gifs',
                gifQuery: '',
                gifResults: [],
                gifSearching: false,
                gifSearchTimeout: null,
                gifView: 'categories',
                gifCategories: {{ Js::from(\App\Services\GifSearchService::CATEGORIES) }},
                gifPage: 1,
                gifHasMorePages: false,
                gifLoadingMore: false,
                gifListToken: null,
                gifTileThumbnails: {},
                favoriteGifs: [],
                replyFocused: false,
                mentions: [],
                mentionDropdownOpen: false,
                mentionDropdownStyle: {},
                mentionCandidates: [],
                mentionHasSearched: false,
                mentionActiveIndex: 0,
                mentionTrigger: null,
                mentionOpener: null,
                mentionCloser: null,
                mentionQueryStart: null,
                mentionQueryText: '',
                mentionSearchTimeout: null,
                mentionSearchToken: 0,
                poll: null,
                pollQuery: '',
                pollSubjects: null,
                pollReleases: null,
                pollOptionIndex: 0,
                pollRequest: 0,
                card: null,
                cardQuery: '',
                cardSubjects: null,
                cardRequest: 0,
                isLoadingCard: false,
                board: null,
                recap: null,
                quote: null,
                quotes: {},
                quoteList: 'bookmarks',
                isLoadingQuotes: false,
                listStyles: [],
                listHoldTimer: null,
                didHoldList: false,
                boardKind: null,
                boardTitle: '',
                boardItems: [],
                boardSlot: 0,
                boardPrompts: [],
                boardTray: 'anime',
                boardLibrary: {},
                boardSource: null,
                boardQuery: '',
                boardResults: [],
                boardRequest: 0,
                boardVersion: 0,
                isEditingBoard: false,
                isFinishingBoard: false,
                boardKinds: {{ Js::from(collect(\App\Enums\PostBoardKind::getInstances())->mapWithKeys(fn ($kind) => [$kind->value => ['title' => $kind->defaultTitle(), 'minimum' => $kind->minimumItems(), 'maximum' => $kind->maximumItems()]])) }},
                defaultBoardPrompts: {{ Js::from(\App\Enums\PostBoardKind::defaultPrompts()) }},
                cardKinds: {{ Js::from(\App\Support\PostCard::searchedKinds()) }},
                cardKindTitles: {{ Js::from(\App\Support\PostCard::searchedKindTitles()) }},

                get repliesFromAnotherAccount() {
                    return continuesThread && this.author !== signedInAuthor && this.draftID === null
                },

                get replyExpanded() {
                    return this.usesSheet || this.replyFocused || this.postCount > 1 || this.charCount > 0 || this.sticker !== null || this.selectedGifs.length > 0 || this.attachments.length > 0 || this.poll !== null || this.card !== null || this.board !== null || this.recap !== null || this.room !== null
                },

                get attachmentKind() {
                    if (this.selectedGifs.length > 0) {
                        return 'gif'
                    }

                    return ['poll', 'card', 'board', 'recap', 'room'].find(kind => this[kind] !== null) ?? null
                },

                get hasRoom() {
                    return this.posts.some(post => post.room !== null)
                },

                canAttach(kind) {
                    if (kind === 'room' && this.scheduledAt !== null) {
                        return false
                    }

                    if (kind !== 'gif' && this.quote !== null && this.before.length === 0) {
                        return false
                    }

                    return this.attachmentKind === null || (kind === 'gif' && this.attachmentKind === 'gif' && this.selectedGifs.length < {{ \App\Models\Post::MAX_IMAGE_COUNT }})
                },

                get canQuote() {
                    return this.before.length === 0 && [null, 'gif'].includes(this.attachmentKind)
                },

                openQuotes(anchor) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog('quote', anchor)

                    if (this.dialog === 'quote') {
                        this.quotes = {}
                        this.showQuotes(this.quoteList)
                    }
                },

                showQuotes(list) {
                    this.quoteList = list
                    this.scrollDialogToTop()

                    if (!(list in this.quotes)) {
                        this.loadQuotes(list)
                    }
                },

                async loadQuotes(list, cursor = null) {
                    const quotes = this.quotes

                    this.isLoadingQuotes = true

                    const page = await this.$wire.quotablePosts(list, cursor).catch(() => ({ posts: [], cursor: null }))

                    quotes[list] = { posts: [...(quotes[list]?.posts ?? []), ...page.posts], cursor: page.cursor }
                    this.isLoadingQuotes = false
                },

                loadMoreQuotesNearEnd() {
                    const { scrollTop, clientHeight, scrollHeight } = this.dialogPanel
                    const cursor = this.quotes[this.quoteList]?.cursor ?? null

                    if (cursor !== null && !this.isLoadingQuotes && scrollTop + clientHeight > scrollHeight - 200) {
                        this.loadQuotes(this.quoteList, cursor)
                    }
                },

                setQuote(post) {
                    this.quote = post
                    this.placeCaretAtEnd()
                },

                startPostFor(kind) {
                    // Continues in the next post of the thread when this one already has something else
                    if (!this.canAttach(kind)) {
                        this.addPost()
                    }
                },

                pollOptions(poll) {
                    return poll === null ? [] : poll.options.map(option => this.pollOption(option)).filter(Boolean)
                },

                pollOption(text) {
                    return (text ?? '').replace(/[<>]/g, '').trim()
                },

                hasDuplicates(poll) {
                    const options = this.pollOptions(poll)

                    return new Set(options.map(option => option.toLowerCase())).size !== options.length
                },

                pollIsValid(poll) {
                    return poll === null || (this.pollOptions(poll).length >= {{ \App\Models\PostPoll::MIN_OPTIONS }} && !this.hasDuplicates(poll))
                },

                pollSummary(poll) {
                    return [{{ Js::from(__('Poll')) }}, this.pollOptions(poll).join(', ')].filter(Boolean).join(': ')
                },

                cardSummary(card) {
                    return [{{ Js::from(__('Card')) }}, card?.name].filter(Boolean).join(': ')
                },

                cardForServer(card) {
                    return card === null ? null : {
                        item: card.item,
                        style: card.style,
                        showsStatus: card.showsStatus,
                        showsRating: card.showsRating,
                        lines: card.lines,
                        library: card.library ?? null,
                    }
                },

                boardForServer(board) {
                    return board === null ? null : {
                        kind: board.kind,
                        title: board.title,
                        items: board.items.map(({ type, id, tier, prompt }) => ({ type, id, tier, prompt })),
                    }
                },

                showBoardKinds(anchor) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.showMenu('board', anchor)
                },

                startBoard(kind) {
                    this.openDialog('board', this.dialogAnchor)
                    this.boardSource = null
                    this.boardLibrary = {}
                    this.isEditingBoard = false
                    this.pickBoardKind(kind)
                },

                showBoard(anchor, source = null, isFilled = source === null) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog('board', anchor)
                    this.boardSource = !isFilled && source.kind === {{ \App\Enums\PostBoardKind::TierList }} ? source : null
                    this.boardLibrary = {}
                    this.isEditingBoard = source === null

                    const board = source ?? this.board

                    this.pickBoardKind(board.kind)
                    this.boardTitle = board.title

                    if (this.boardHasPrompts) {
                        this.boardPrompts = board.items.map(item => item.prompt)
                    }

                    if (isFilled) {
                        this.boardItems = board.items.map((item, index) => ({ ...item, tier: this.boardHasPrompts ? index : item.tier }))
                    }
                },

                pickBoardKind(kind) {
                    this.boardKind = kind
                    this.boardTitle = this.boardKinds[kind].title
                    this.boardItems = []
                    this.boardSlot = 0
                    this.boardPrompts = [...this.defaultBoardPrompts]
                    this.boardQuery = ''
                    this.boardResults = []
                    this.showBoardTray(this.boardSource === null ? 'anime' : 'post')
                },

                async showBoardTray(tray) {
                    this.boardTray = tray
                    this.$refs.boardTray?.scrollTo(0, 0)

                    if (!['anime', 'manga', 'game', 'liveaction'].includes(tray) || tray in this.boardLibrary) return

                    const library = this.boardLibrary

                    library[tray] = null

                    const items = await this.$wire.boardTitles(tray).catch(() => [])

                    library[tray] = items
                },

                async searchBoardItems() {
                    const request = ++this.boardRequest
                    const query = this.boardQuery.trim()

                    this.boardResults = query === '' ? [] : null

                    if (query === '') return

                    const subjects = await fetch(`/feed/mentions/search?trigger=/&query=${encodeURIComponent(query)}`)
                        .then(response => response.ok ? response.json() : [])
                        .catch(() => [])

                    if (request === this.boardRequest) {
                        this.boardResults = subjects.map(({ type, id, title, image }) => ({ type: type.toLowerCase(), id: String(id), name: title, imageURL: image }))
                        this.$refs.boardTray?.scrollTo(0, 0)
                    }
                },

                get boardTrayItems() {
                    return {
                        post: this.boardSource?.items ?? [],
                        search: this.boardResults,
                    }[this.boardTray] ?? (this.boardTray === 'search' ? null : this.boardLibrary[this.boardTray] ?? null)
                },

                get ratedBoardItems() {
                    return ['anime', 'manga', 'game', 'liveaction'].includes(this.boardTray) && this.boardItems.length < this.boardLimits.maximum
                        ? (this.boardLibrary[this.boardTray] ?? []).filter(item => item.tier !== null && !this.isOnBoard(item))
                        : []
                },

                get boardLimits() {
                    return this.boardKinds[this.boardKind] ?? { minimum: 0, maximum: 0 }
                },

                get boardCount() {
                    return {{ Js::from(__(':x of :total')) }}.replace(':x', this.boardItems.length).replace(':total', this.boardLimits.maximum)
                },

                get canFinishBoard() {
                    return this.boardItems.length >= this.boardLimits.minimum && this.boardItems.length <= this.boardLimits.maximum
                },

                get boardHasTiers() {
                    return this.boardKind === {{ \App\Enums\PostBoardKind::TierList }}
                },

                get boardHasPrompts() {
                    return this.boardKind === {{ \App\Enums\PostBoardKind::Challenge }}
                },

                boardItemKey({ type, id }) {
                    return `${type}-${id}`
                },

                boardItemsIn(tier) {
                    return this.boardHasTiers ? this.boardItems.filter(item => item.tier === tier) : []
                },

                isOnBoard(item) {
                    return this.boardItems.some(other => this.boardItemKey(other) === this.boardItemKey(item))
                },

                toggleBoardItem(item) {
                    if (this.isOnBoard(item)) {
                        this.boardItems = this.boardItems.filter(other => this.boardItemKey(other) !== this.boardItemKey(item))
                    } else if (this.boardHasPrompts) {
                        this.fillBoardSlot(item)
                    } else {
                        this.addBoardItems([{ ...item, tier: this.boardSlot }])
                    }
                },

                addBoardItems(items) {
                    this.boardItems = [...this.boardItems, ...items.map(item => ({ ...item, tier: this.boardHasTiers ? item.tier : null }))]
                        .slice(0, this.boardLimits.maximum)
                },

                fillBoardSlot(item) {
                    this.boardItems = [...this.boardItems.filter(other => other.tier !== this.boardSlot), { ...item, tier: this.boardSlot }]

                    const emptySlot = this.boardPrompts.findIndex((_, slot) => !this.boardItems.some(other => other.tier === slot))

                    if (emptySlot !== -1) {
                        this.boardSlot = emptySlot
                    }
                },

                pressBoardSlot(slot) {
                    this.boardSlot = slot
                    this.boardItems = this.boardItems.filter(item => item.tier !== slot)
                },

                finishedBoardItems() {
                    if (!this.boardHasPrompts) return this.boardItems

                    return this.boardItems
                        .toSorted((item, other) => item.tier - other.tier)
                        .map(item => ({ ...item, prompt: this.boardPrompts[item.tier].trim() || this.defaultBoardPrompts[item.tier] }))
                },

                addRatedBoardItems() {
                    // The tiers take turns until the board is full
                    const items = this.ratedBoardItems
                    const turns = {}
                    const picked = items
                        .map((item, index) => ({ index, turn: this.boardHasTiers ? turns[item.tier] = (turns[item.tier] ?? -1) + 1 : 0 }))
                        .toSorted((item, other) => item.turn - other.turn)
                        .slice(0, this.boardLimits.maximum - this.boardItems.length)
                        .map(({ index }) => index)

                    this.addBoardItems(items.filter((_, index) => picked.includes(index)))
                },

                dropBoardItem(key, position, tier) {
                    // Puts a dragged item before the one that was at its new position
                    const item = this.boardItems.find(other => this.boardItemKey(other) === key)
                    const others = this.boardItems.filter(other => other !== item)
                    const next = others.filter(other => other.tier === tier)[position]

                    others.splice(next === undefined ? others.length : others.indexOf(next), 0, { ...item, tier })
                    this.boardItems = others
                    this.boardVersion++
                },

                boardImageStyle(type, height, squareHeight) {
                    return {
                        anime: `width: calc(${height} * 0.7); height: ${height}; border-radius: 7.1429% / 5%;`,
                        game: `width: ${squareHeight}; height: ${squareHeight}; border-radius: 21.4286%;`,
                        song: `width: ${squareHeight}; height: ${squareHeight}; border-radius: 6%;`,
                    }[type] ?? `width: ${squareHeight}; height: ${squareHeight}; border-radius: 9999px; object-position: top;`
                },

                finishBoard() {
                    this.isFinishingBoard = true

                    return this.$wire.previewBoard(this.boardForServer({ kind: this.boardKind, title: this.boardTitle, items: this.finishedBoardItems() }))
                        .then(board => {
                            if (board) {
                                this.closeDialog()
                                this.openSheet()

                                if (!this.isEditingBoard) {
                                    this.startPostFor('board')
                                }

                                this.board = board
                            }
                        })
                        .finally(() => {
                            this.isFinishingBoard = false
                        })
                },

                takeSharedBoard() {
                    // Continues with the board of the post whose reader wants their own
                    if (this.presentation !== 'inline' || subject !== null) return false

                    const sharedBoard = sessionStorage.getItem('shared-board')
                    sessionStorage.removeItem('shared-board')

                    if (sharedBoard === null) return false

                    const { isFilled, ...board } = JSON.parse(sharedBoard)

                    this.openSheet()
                    this.$nextTick(() => this.showBoard(this.root.querySelector('[data-composer-board-trigger]'), board, isFilled === true))

                    return true
                },

                recapForServer(recap) {
                    return recap === null ? null : { year: recap.year, month: recap.month, cards: recap.cards }
                },

                takeSharedRecap() {
                    // Attaches the cards picked on the Re:CAP page
                    if (this.presentation !== 'inline' || subject !== null) return false

                    const sharedRecap = sessionStorage.getItem('shared-recap')
                    sessionStorage.removeItem('shared-recap')

                    if (sharedRecap === null) return false

                    this.openSheet()
                    this.$wire.previewRecap(JSON.parse(sharedRecap)).then(recap => {
                        if (recap) {
                            this.startPostFor('recap')
                            this.recap = recap
                        }
                    })

                    return true
                },

                showCards(anchor) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog('card', anchor)

                    if (this.dialog === 'card') {
                        this.cardQuery = ''
                        this.cardSubjects = null
                        this.loadCardSubjects()
                    }
                },

                async loadCardSubjects() {
                    const request = ++this.cardRequest
                    const query = this.cardQuery.trim()
                    const subjects = query === ''
                        ? await this.$wire.cardSubjects()
                        : await fetch(`/feed/mentions/search?trigger=/&query=${encodeURIComponent(query)}`).then(response => response.ok ? response.json() : [])

                    if (request === this.cardRequest) {
                        this.cardSubjects = subjects
                        this.scrollDialogToTop()
                    }
                },

                pickCard(subject) {
                    const key = subject.type === 'Song' ? subject.id : subject.slug

                    this.attachCard({ item: `${this.cardKinds[subject.type]}.${key}` }).then(isAttached => {
                        if (isAttached) {
                            this.closeDialog()
                        }
                    })
                },

                async attachCard({ item, lines = [], library = null, style = null, showsStatus = true, showsRating = true }) {
                    const styles = {{ Js::from(\App\Support\PostCard::STYLES) }}

                    this.isLoadingCard = true

                    try {
                        const card = await this.withPreview({ item, lines, library, style: styles.includes(style) ? style : styles[0], showsStatus, showsRating })

                        if (card !== null) {
                            this.startPostFor('card')
                            this.card = card
                        }

                        return card !== null
                    } finally {
                        this.isLoadingCard = false
                    }
                },

                async withPreview(card) {
                    // Returns the card with the markup of its looks
                    const query = new URLSearchParams({ item: card.item })

                    if (card.lines.length > 0) {
                        query.set('lines', card.lines.join('.'))
                    }

                    if (card.library) {
                        query.set('library', card.library)
                    }

                    const response = await fetch(`{{ route('cards', absolute: false) }}?${query}`, { headers: { Accept: 'text/html' } })
                    const page = response.ok ? new DOMParser().parseFromString(await response.text(), 'text/html') : null
                    const looks = page?.querySelector('[data-share-looks]')

                    if (!looks) {
                        return null
                    }

                    looks.querySelector('[data-share-look="{{ \App\Enums\ShareCardStyle::Foil }}"]')?.remove()

                    // The library state belongs to the signed-in account.
                    const showsEntry = this.author === signedInAuthor

                    if (!showsEntry) {
                        looks.querySelectorAll('[data-card-entry]').forEach(entry => entry.remove())
                    }

                    return {
                        ...card,
                        name: looks.dataset.title,
                        html: looks.outerHTML,
                        hasStatus: showsEntry && 'status' in looks.dataset,
                        hasRating: showsEntry && 'rating' in looks.dataset,
                    }
                },

                showCard(element, card) {
                    if (card === null) return

                    if (card.html === undefined) {
                        this.withPreview(card).then(preview => {
                            if (this.card === card) {
                                this.card = preview
                            }
                        })
                        return
                    }

                    if (element.cardMarkup !== card.html) {
                        element.cardMarkup = card.html
                        element.innerHTML = card.html
                    }

                    for (const look of element.querySelectorAll('[data-share-look]')) {
                        look.classList.toggle('invisible', Number(look.dataset.shareLook) !== card.style)
                    }
                },

                takeSharedCard() {
                    // Continues with the card picked in the share dialog
                    if (this.presentation !== 'inline' || subject !== null) return false

                    const sharedCard = sessionStorage.getItem('shared-card')
                    sessionStorage.removeItem('shared-card')

                    if (sharedCard === null) return false

                    this.attachCard(JSON.parse(sharedCard)).then(isAttached => {
                        if (isAttached) {
                            this.openSheet()
                        }
                    })

                    return true
                },

                get postCount() {
                    return this.before.length + 1 + this.after.length
                },

                get posts() {
                    return [...this.before, this.activePost(), ...this.after]
                },

                get isOverLimit() {
                    return this.posts.some(post => post.charCount > this.charLimit)
                },

                get canAddPost() {
                    return this.postCount < {{ \App\Models\Post::MAX_THREAD_LENGTH }} && !this.isBlank(this.activePost())
                },

                isBlank(post) {
                    return post.content.trim() === '' && post.sticker === null && post.gifs.length === 0 && post.poll === null && post.card === null && post.board === null && post.recap === null && post.room === null
                },

                isPostable(post) {
                    return (post.charCount > 0 || post.sticker !== null || post.gifs.length > 0 || post.room !== null) && post.charCount <= this.charLimit && this.pollIsValid(post.poll)
                },

                placeholder(isFirst, poll = null) {
                    if (poll !== null) {
                        return {{ Js::from(__('Ask a question…')) }}
                    }

                    if (isFirst && this.repliesFromAnotherAccount) {
                        return {{ Js::from(__('Post your reply')) }}
                    }

                    return isFirst ? {{ Js::from($firstPlaceholder) }} : {{ Js::from(__('Add another post')) }}
                },

                editorHeight(isFirst) {
                    if (!isFirst) {
                        return '3rem'
                    }

                    if (this.presentation !== 'reply' || this.usesSheet) {
                        return '100px'
                    }

                    return this.replyExpanded ? '2.75rem' : '1.5rem'
                },

                activePost() {
                    return {
                        key: this.activeKey,
                        content: this.content ?? '',
                        html: this.displayContent,
                        charCount: this.charCount,
                        sticker: this.sticker,
                        gifs: this.selectedGifs,
                        mentions: this.mentions,
                        poll: this.poll,
                        card: this.card,
                        board: this.board,
                        recap: this.recap,
                        room: this.room,
                        history: this.history,
                        historyIndex: this.historyIndex,
                    }
                },

                makePost({ content: text = '', gifs = [], mentions = [], poll = null, card = null, board = null, recap = null, room = null } = {}) {
                    let charCount = 0
                    const { content, sticker } = this.splitSticker(text)
                    const html = content === '' ? '' : this.withTrailingBreak(content, markdown.parse(content, this.charLimit, count => { charCount = count }, false, {}, this.glyphMap))

                    return {
                        key: this.nextKey++,
                        content,
                        html,
                        charCount,
                        sticker,
                        gifs,
                        mentions,
                        poll: poll === null ? null : this.makePoll(poll),
                        card,
                        board,
                        recap,
                        room,
                        history: [content],
                        historyIndex: 0,
                    }
                },

                splitSticker(text) {
                    const attached = text.match(Glyphs.attachedPattern)
                    const [token, ...endings] = attached?.[1].split('+') ?? []
                    const sticker = this.stickers.find(sticker => sticker.token === token)

                    return sticker === undefined
                        ? { content: text, sticker: null }
                        : { content: text.replace(attached[0], ''), sticker: { ...sticker, effect: Glyphs.effects.includes(endings[0]) ? endings[0] : 'original' } }
                },

                stickerLine(sticker) {
                    return sticker === null ? null : `:${Glyphs.tokenWith(sticker.token, sticker.effect, true)}:`
                },

                attachSticker(sticker) {
                    this.sticker = sticker
                    this.keepUnsentText()
                    this.closePicker()
                },

                showPost(post, posts) {
                    // Puts one post of the thread in the editor
                    const index = posts.indexOf(post)

                    this.closeMentionDropdown()
                    this.before = posts.slice(0, index)
                    this.after = posts.slice(index + 1)
                    this.activeKey = post.key
                    this.content = post.content
                    this.sticker = post.sticker
                    this.selectedGifs = post.gifs
                    this.mentions = post.mentions
                    this.poll = post.poll
                    this.card = post.card
                    this.board = post.board
                    this.recap = post.recap
                    this.room = post.room
                    this.history = post.history
                    this.historyIndex = post.historyIndex
                    this.charCount = post.charCount
                    this.lastSelection = null
                    this.renderToEditor(post.html)
                },

                activate(key) {
                    const posts = this.posts

                    this.showPost(posts.find(post => post.key === key), posts)
                    this.placeCaretAtEnd()
                },

                addPost() {
                    const post = this.makePost()

                    this.showPost(post, [...this.before, this.activePost(), post, ...this.after])
                    this.placeCaretAtEnd()
                    this.$nextTick(() => this.keepCaretVisible())
                    this.keepUnsentText()
                },

                requestRemovePost(anchor) {
                    const losesQuote = this.quote !== null && this.before.length === 0

                    if (this.isBlank(this.activePost()) && !losesQuote) {
                        this.removePost()
                    } else {
                        this.showMenu('remove-post', anchor)
                    }
                },

                removePost() {
                    if (this.postCount === 1) return

                    const posts = [...this.before, ...this.after]

                    if (this.before.length === 0) {
                        this.quote = null
                    }

                    this.showPost(posts[Math.max(0, this.before.length - 1)], posts)
                    this.placeCaretAtEnd()
                    this.keepUnsentText()
                },

                payload(post) {
                    return JSON.parse(JSON.stringify({
                        content: [post.content, this.stickerLine(post.sticker), ...post.gifs.map(gif => window.markdown.sizedImageUrl(gif)), post.room?.url].filter(Boolean).join('\n'),
                        mentions: post.mentions,
                        poll: this.pollForServer(post.poll),
                        card: this.cardForServer(post.card),
                        board: this.boardForServer(post.board),
                        recap: this.recapForServer(post.recap),
                        is_spoiler: this.isSpoiler,
                    }))
                },

                togglePoll() {
                    this.poll = this.poll === null ? this.makePoll() : null
                },

                makePoll({ options = [], subjects = [], duration = {{ \App\Models\PostPoll::DEFAULT_DURATION }}, closesWith = null } = {}) {
                    const positions = Array.from({ length: {{ \App\Models\PostPoll::MAX_OPTIONS }} }, (_, index) => index)

                    return {
                        options: positions.map(index => options[index] ?? ''),
                        subjects: positions.map(index => subjects?.[index] ?? null),
                        duration,
                        closesWith,
                        shown: Math.max({{ \App\Models\PostPoll::MIN_OPTIONS }}, options.length),
                    }
                },

                pollForServer(poll) {
                    if (poll === null) return null

                    const filled = poll.options
                        .map((option, index) => ({ option: this.pollOption(option), subject: poll.subjects[index] }))
                        .filter(({ option }) => option !== '')

                    return {
                        options: filled.map(({ option }) => option),
                        subjects: filled.map(({ subject }) => subject === null ? null : { type: subject.type.toLowerCase(), id: subject.id }),
                        duration: poll.duration,
                        closes_with: poll.closesWith === null ? null : { type: poll.closesWith.type, id: poll.closesWith.id },
                    }
                },

                pollImageStyle(type) {
                    return {
                        Anime: 'width: 1.75rem; height: 2.5rem; border-radius: 0.125rem;',
                        Game: 'width: 2.25rem; height: 2.25rem; border-radius: 0.5rem;',
                        Song: 'width: 2.25rem; height: 2.25rem; border-radius: 0.125rem;',
                    }[type] ?? 'width: 2.25rem; height: 2.25rem; border-radius: 9999px;'
                },

                pressPollImage(index, anchor) {
                    if (this.poll.subjects[index] === null) {
                        this.showPollSubjects(index, anchor)
                        return
                    }

                    this.pollOptionIndex = index
                    this.showMenu('poll-image', anchor)
                },

                showPollSubjects(index, anchor) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog('poll-subject', anchor)

                    if (this.dialog === 'poll-subject') {
                        this.pollOptionIndex = index
                        this.pollQuery = this.poll.subjects[index] === null ? this.pollOption(this.poll.options[index]) : ''
                        this.loadPollSubjects()
                    }
                },

                async loadPollSubjects() {
                    const request = ++this.pollRequest
                    const query = this.pollQuery.trim()

                    if (query === '') {
                        this.pollSubjects = []
                        return
                    }

                    this.pollSubjects = null

                    const subjects = await fetch(`/feed/mentions/search?trigger=/&query=${encodeURIComponent(query)}`)
                        .then(response => response.ok ? response.json() : [])
                        .catch(() => [])

                    if (request === this.pollRequest) {
                        this.pollSubjects = subjects
                        this.scrollDialogToTop()
                    }
                },

                pickPollSubject(index, subject) {
                    this.poll.subjects[index] = subject === null
                        ? null
                        : { type: subject.type, id: subject.id, title: subject.title, image: subject.image }
                    this.poll.options[index] = subject === null ? '' : this.shortOption(subject.title, index)
                },

                shortOption(title, index) {
                    // Long names can start with the same characters
                    const limit = {{ \App\Models\PostPollOption::MAX_LENGTH }}
                    const name = this.pollOption(title)
                    const others = this.poll.options.filter((_, position) => position !== index).map(option => this.pollOption(option).toLowerCase())
                    const short = Array.from(name).slice(0, limit).join('').trim()

                    return name === short || !others.includes(short.toLowerCase())
                        ? short
                        : `${Array.from(name).slice(0, limit - 2).join('').trim()} ${index + 1}`
                },

                pollLengthPart(unit) {
                    const duration = this.poll?.duration ?? 0
                    const larger = { 60: 1440, 1: 60 }[unit]

                    return Math.floor((larger ? duration % larger : duration) / unit)
                },

                setPollLengthPart(unit, amount) {
                    const duration = this.poll.duration + (amount - this.pollLengthPart(unit)) * unit

                    this.poll.duration = Math.min(Math.max(duration, {{ \App\Models\PostPoll::MIN_DURATION }}), {{ \App\Models\PostPoll::MAX_DURATION }})
                },

                showPollReleases(anchor) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog('poll-release', anchor)

                    if (this.dialog === 'poll-release') {
                        this.pollQuery = ''
                        this.loadPollReleases()
                    }
                },

                loadPollReleases() {
                    const request = ++this.pollRequest

                    this.pollReleases = null

                    return this.$wire.pollReleases(this.pollQuery).then(releases => {
                        if (request === this.pollRequest) {
                            this.pollReleases = releases
                            this.scrollDialogToTop()
                        }
                    })
                },

                pickPollRelease(release) {
                    this.poll.closesWith = { type: release.type, id: release.id, closing: release.closing }
                    this.closeDialog()
                },

                get draftKey() {
                    const suffix = this.$wire.parentID ?? (subject === null ? this.prefill.trim() : `${subject.type}_${subject.id}`)

                    return suffix ? `_x_feed_message_composer_draft_${suffix}` : '_x_feed_message_composer_draft'
                },

                get usesSheet() {
                    return this.presentation === 'sheet' || this.isPhone
                },

                get isEmpty() {
                    return this.quote === null && this.posts.every((post, index) => this.isBlank(index === 0 && post.content.trim() === this.prefill.trim() ? { ...post, content: '' } : post))
                },

                get canSubmit() {
                    return !this.isSaving && this.posts.every(post => this.isPostable(post))
                },

                updatePresentation() {
                    const isPhone = window.matchMedia('(max-width: 639px)').matches

                    if (isPhone !== this.isPhone && ['schedule', 'schedule-popover'].includes(this.dialog)) {
                        this.closeDialog()
                    }

                    this.isPhone = isPhone

                    if (this.sheetOpen && !this.usesSheet) {
                        this.hideSheet()
                    } else if (this.sheetOpen) {
                        document.body.classList.toggle('overflow-y-hidden', isPhone)
                    }
                },

                fitSheet() {
                    const viewport = window.visualViewport

                    if (viewport && this.root) {
                        this.root.style.setProperty('--composer-top', `${viewport.offsetTop}px`)
                        this.root.style.setProperty('--composer-height', `${viewport.height}px`)
                    }
                },

                openSheet() {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    if (!this.content && this.prefill !== '') {
                        this.setContent(this.prefill)
                    }

                    if (this.usesSheet) {
                        this.fitSheet()
                        this.sheetOpen = true
                        this.root.dataset.composerOpen = ''
                        document.body.classList.toggle('overflow-y-hidden', this.isPhone)
                    }

                    this.placeCaretAtEnd()
                },

                hideSheet() {
                    this.closeDialog()
                    this.closeMenus()
                    this.sheetOpen = false
                    this.closePicker()
                    this.closeMentionDropdown()
                    this.$refs.editor.blur()
                    document.body.classList.remove('overflow-y-hidden')
                },

                requestClose() {
                    if (this.isEmpty) {
                        this.discard()
                    } else {
                        this.showMenu('close', this.root.querySelector('[data-composer-close]'))
                    }
                },

                discard() {
                    this.clear()
                    this.finish()
                },

                finish() {
                    this.hideSheet()

                    if (this.author !== signedInAuthor || this.$wire.draftID !== null) {
                        this.useAuthor(signedInAuthor, { charLimit, stickers: stickers || [], emoji: emoji || [] })
                        this.$wire.startOver()
                    }
                },

                async switchAuthor(slug) {
                    if (slug === this.author) return

                    const previousAuthor = this.author

                    this.author = slug
                    this.isSaving = true

                    const features = await this.$wire.switchAuthor(slug).catch(() => null).finally(() => {
                        this.isSaving = false
                    })

                    if (features === null) {
                        this.author = previousAuthor
                    } else {
                        this.draftID = null
                        this.draftParent = null
                        this.wasScheduled = false
                        this.useAuthor(slug, features)
                    }
                },

                useAuthor(slug, { charLimit, stickers, emoji }) {
                    this.author = slug
                    this.charLimit = charLimit
                    this.useGlyphs({ stickers, emoji })
                    this.renderEditMode()
                },

                onEscape() {
                    if (this.openedMenu) {
                        this.closeMenus()
                    } else if (this.menuOpen) {
                        this.menuOpen = false
                    } else if (this.sheetOpen && !this.pickerOpen && !this.mentionDropdownOpen) {
                        this.requestClose()
                    }
                },

                onPosted() {
                    this.clear()
                    this.finish()

                    if (this.$wire.parentID || subject !== null) {
                        // Shows the new post in the list below
                        window.Livewire.navigate(window.location.href, { preserveScroll: true })
                    } else {
                        this.$dispatch('present-notice', { kind: 'posted' })
                    }
                },

                closeDialog() {
                    this.dialog = null
                },

                openDialog(name, anchor) {
                    this.closePicker()
                    this.dialogAnchor = anchor
                    this.dialog = name

                    if (!this.isPhone) {
                        setTimeout(() => this.dialogPanel?.querySelector('header input[type="search"]')?.focus({ preventScroll: true }), 50)
                    }
                },

                onDialogClosed(name) {
                    if (this.dialog === name) {
                        this.dialog = null
                    }

                    // The page keeps still behind the open sheet.
                    document.body.classList.toggle('overflow-y-hidden', this.sheetOpen && this.isPhone)
                },

                get dialogPanel() {
                    return this.root.querySelector(`[data-composer-dialog="${this.dialog}"] [data-dialog-panel]`)
                },

                scrollDialogToTop() {
                    this.dialogPanel?.scrollTo(0, 0)
                },

                get openedMenu() {
                    return Array.from(this.root.querySelectorAll('[data-composer-menu]')).find(menu => window.Alpine.$data(menu).open) ?? null
                },

                showMenu(name, anchor) {
                    const menu = window.Alpine.$data(this.root.querySelector(`[data-composer-menu="${name}"]`))

                    if (menu.open && menu.anchor === anchor) {
                        menu.open = false
                        return
                    }

                    this.closePicker()
                    this.dialogAnchor = anchor

                    // The press that opens the menu would close it again.
                    this.$nextTick(() => menu.openAt(anchor))
                },

                closeMenus() {
                    window.dispatchEvent(new CustomEvent('menu-opened'))
                },

                get scheduleLabel() {
                    if (this.scheduledAt === null) {
                        return ''
                    }

                    const locale = document.documentElement.lang || undefined
                    const date = new Date(this.scheduledAt * 1000)

                    return {{ Js::from(__('Will send on :date at :time')) }}
                        .replace(':date', () => date.toLocaleDateString(locale, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }))
                        .replace(':time', () => date.toLocaleTimeString(locale, { timeStyle: 'short' }))
                },

                showSchedule(anchor) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog(this.isPhone ? 'schedule' : 'schedule-popover', anchor)
                },

                get spoilerLabel() {
                    const label = this.spoiler?.label ?? {{ Js::from(__('Spoiler')) }}
                    const separator = this.spoiler?.type === 'episode' ? label.lastIndexOf(' · ') : -1

                    return separator === -1 ? [label, ''] : [label.slice(0, separator), label.slice(separator + 1)]
                },

                get spoilerForServer() {
                    return this.spoiler === null ? null : { type: this.spoiler.type, id: this.spoiler.id }
                },

                showSpoiler(anchor) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog('spoiler', anchor)

                    if (this.dialog === 'spoiler') {
                        this.leaveSpoilerAnime()
                    }
                },

                loadSpoilerSubjects() {
                    const request = ++this.spoilerRequest

                    return this.$wire.spoilerSubjects(this.spoilerQuery, this.spoilerAnime === null ? null : Number(this.spoilerAnime.id)).then(subjects => {
                        if (request === this.spoilerRequest) {
                            this.spoilerSubjects = subjects
                            this.scrollDialogToTop()
                        }
                    })
                },

                leaveSpoilerAnime() {
                    this.spoilerAnime = null
                    this.spoilerQuery = ''
                    this.spoilerSubjects = null
                    this.loadSpoilerSubjects()
                },

                opensEpisodes(subject) {
                    return subject.type === 'anime'
                },

                onSpoilerSubjectClick(subject) {
                    if (!this.opensEpisodes(subject)) {
                        this.pickSpoiler(subject)
                        return
                    }

                    this.spoilerAnime = subject
                    this.spoilerQuery = ''
                    this.spoilerSubjects = null
                    this.loadSpoilerSubjects()
                },

                isPickedSpoiler(subject) {
                    return this.spoiler !== null && this.spoiler.type === subject.type && this.spoiler.id === subject.id
                },

                pickSpoiler(subject) {
                    this.isSpoiler = true
                    this.spoiler = { type: subject.type, id: subject.id, label: subject.label }
                    this.closeDialog()
                },

                toggleUnnamedSpoiler() {
                    this.isSpoiler = !this.isSpoiler
                    this.spoiler = null
                    this.closeDialog()
                },

                showRoom(anchor) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog('room', anchor)

                    if (this.dialog === 'room') {
                        this.showRoomEpisodes(null)
                    }
                },

                showRoomEpisodes(anime) {
                    this.roomAnime = anime
                    this.roomEpisode = null
                    this.roomQuery = ''
                    this.roomEpisodes = null
                    this.loadRoomEpisodes()
                },

                loadRoomEpisodes() {
                    const request = ++this.roomRequest

                    return this.$wire.roomEpisodes(this.roomQuery, this.roomAnime === null ? null : Number(this.roomAnime.id)).then(subjects => {
                        if (request === this.roomRequest) {
                            this.roomEpisodes = subjects
                            this.scrollDialogToTop()
                        }
                    })
                },

                leaveRoomStep() {
                    if (this.roomEpisode !== null) {
                        this.roomEpisode = null
                    } else {
                        this.showRoomEpisodes(null)
                    }
                },

                pickRoomSubject(subject) {
                    if (this.opensEpisodes(subject)) {
                        this.showRoomEpisodes(subject)
                    } else {
                        this.roomEpisode = subject
                    }
                },

                startRoom() {
                    this.isStartingRoom = true

                    return this.$wire.startRoom(this.roomEpisode.id, this.roomAccess, this.roomRemote)
                        .then(room => {
                            if (room) {
                                this.closeDialog()
                                this.openSheet()
                                this.startPostFor('room')
                                this.showRoomCard(room)
                            }
                        })
                        .finally(() => {
                            this.isStartingRoom = false
                        })
                },

                showRoomCard(room) {
                    this.room = room
                    this.keepUnsentText()
                },

                roomLinkIn(text) {
                    // Returns the first room link of a text
                    const start = text.indexOf(this.roomsURL)
                    const id = start === -1 ? null : text.slice(start + this.roomsURL.length).match(/^[\w-]{16}(?![\w-])/)?.[0]

                    return id ? this.roomsURL + id : null
                },

                async takeRoomLink() {
                    // Turns a room link in the text into the room's card
                    const link = this.canAttach('room') ? this.roomLinkIn(this.content ?? '') : null

                    if (link === null || link === this.checkedRoomLink) return

                    const key = this.activeKey

                    this.checkedRoomLink = link

                    const room = await this.$wire.room(link.slice(this.roomsURL.length)).catch(() => null)

                    if (room === null) return

                    this.checkedRoomLink = null

                    if (!this.canAttach('room') || this.activeKey !== key || !this.content.includes(link)) return

                    const start = this.content.indexOf(link)
                    const before = this.content.slice(0, start).replace(/\n+$/, '')
                    const after = this.content.slice(start + link.length)

                    this.content = before + (before === '' || before.endsWith(' ') ? after.trimStart() : after)
                    this.lastSelection = { start: before.length, end: before.length }
                    this.history[this.historyIndex] = this.content
                    this.renderEditMode()
                    this.restoreSelection()
                    this.showRoomCard(room)
                },

                showDrafts(anchor, isScheduled = false) {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.openDialog('drafts', anchor)

                    if (this.dialog === 'drafts') {
                        this.loadDrafts(isScheduled)
                    }
                },

                loadDrafts(isScheduled) {
                    const request = ++this.draftsRequest

                    this.showsScheduled = isScheduled
                    this.drafts = null

                    return this.$wire.drafts(isScheduled).then(drafts => {
                        if (request === this.draftsRequest) {
                            this.drafts = drafts
                        }
                    })
                },

                saveDraft(scheduledAt = null) {
                    const [first, ...followUps] = this.posts.map(post => this.payload(post))

                    this.isSaving = true

                    return this.$wire.saveDraft({
                        ...first,
                        thread: followUps,
                        quoted_post_id: this.quote?.id ?? null,
                        spoiler: this.spoilerForServer,
                        audience: this.audience,
                        reply_permission: this.replyPermission,
                        ...(scheduledAt === null ? {} : { scheduled_at: scheduledAt }),
                    }).then(isSaved => {
                        if (isSaved) {
                            this.clear()
                        }

                        if (isSaved && this.dialog === 'drafts') {
                            this.loadDrafts(false)
                        }

                        return isSaved
                    }).finally(() => {
                        this.isSaving = false
                    })
                },

                async openDraft(id) {
                    if (this.draftID === id) {
                        this.closeDialog()
                        this.openSheet()
                        return
                    }

                    if (!this.isEmpty && !await this.saveDraft(this.scheduledAt)) {
                        return
                    }

                    const draft = await this.$wire.openDraft(id)

                    if (draft === null) {
                        this.loadDrafts(this.showsScheduled)
                        return
                    }

                    this.clear()
                    this.draftID = draft.id
                    this.quote = draft.quote
                    this.draftParent = draft.quote === null ? draft.parent : null
                    this.isSpoiler = draft.isSpoiler
                    this.spoiler = draft.spoiler
                    this.audience = draft.audience
                    this.replyPermission = draft.replyPermission
                    this.scheduledAt = draft.scheduledAt
                    this.wasScheduled = draft.scheduledAt !== null

                    const posts = [draft, ...draft.thread].map(post => this.makePost(post))

                    this.showPost(posts[0], posts)
                    this.closeDialog()
                    this.openSheet()
                },

                deleteDraft(id) {
                    this.drafts = this.drafts.filter(draft => draft.id !== id)
                    this.$wire.deleteDraft(id)

                    if (this.draftID === id) {
                        this.draftID = null
                    }
                },

                draftSummary(draft) {
                    const { content, sticker } = this.splitSticker(draft.content)

                    if (content.trim() !== '') {
                        return content
                    }

                    if (sticker !== null) {
                        return {{ Js::from(__('Sticker')) }}
                    }

                    if (draft.gifs.length > 0) {
                        return {{ Js::from(__('GIF')) }}
                    }

                    if (draft.card !== null) {
                        return {{ Js::from(__('Card')) }}
                    }

                    if (draft.board !== null) {
                        return draft.board.title
                    }

                    if (draft.recap !== null) {
                        return draft.recap.title
                    }

                    if (draft.room !== null) {
                        return draft.room.name
                    }

                    return draft.poll === null ? '' : {{ Js::from(__('Poll')) }}
                },

                formatDate(timestamp) {
                    const locale = document.documentElement.lang || undefined
                    const date = new Date(timestamp * 1000)
                    const startOfDay = value => new Date(value.getFullYear(), value.getMonth(), value.getDate())
                    const dayDifference = Math.round((startOfDay(date) - startOfDay(new Date())) / 86400000)
                    const day = Math.abs(dayDifference) <= 1
                        ? new Intl.RelativeTimeFormat(locale, { numeric: 'auto' }).format(dayDifference, 'day')
                        : date.toLocaleDateString(locale, { dateStyle: 'medium' })

                    return {{ Js::from(__(':date at :time')) }}
                        .replace(':date', () => day.charAt(0).toLocaleUpperCase(locale) + day.slice(1))
                        .replace(':time', () => date.toLocaleTimeString(locale, { timeStyle: 'short' }))
                },

                startHolding(event) {
                    this.stopHolding()
                    this.didHold = false

                    if (event.button !== 0 || this.menuOpen) return

                    // The button keeps getting the moves of the finger after it slides off.
                    event.currentTarget.setPointerCapture(event.pointerId)
                    this.holdTimer = setTimeout(() => {
                        this.didHold = true
                        this.openMenu()
                    }, 300)
                },

                slideHolding(event) {
                    if (!this.didHold || !this.menuOpen) return

                    this.heldOption = this.optionAt(event.clientX, event.clientY)
                },

                endHolding() {
                    const option = this.heldOption
                    this.stopHolding()

                    if (option !== null) {
                        // Waits for the click that ends the hold.
                        setTimeout(() => this.floatingOptions()[option].click())
                    }
                },

                stopHolding() {
                    clearTimeout(this.holdTimer)
                    this.heldOption = null
                },

                floatingOptions() {
                    return Array.from(this.$refs.floatingStack.querySelectorAll('[data-composer-option]'))
                },

                optionAt(left, top) {
                    const margin = 12
                    const index = this.floatingOptions().findIndex(option => {
                        const rect = option.getBoundingClientRect()
                        return Math.hypot(rect.left + rect.width / 2 - left, rect.top + rect.height / 2 - top) <= option.offsetWidth / 2 + margin
                    })

                    return index === -1 ? null : index
                },

                openMenu() {
                    this.menuOpen = true
                },

                onFloatingButtonClick() {
                    if (this.didHold) {
                        this.didHold = false
                    } else if (this.menuOpen) {
                        this.menuOpen = false
                    } else if (this.sheetOpen) {
                        this.requestClose()
                    } else {
                        this.openSheet()
                    }
                },

                startWithGif() {
                    if (this.signInUrl !== null) {
                        window.Livewire.navigate(this.signInUrl)
                        return
                    }

                    this.picksGifFirst = true
                    this.openPicker('gifs', this.$refs.floatingButton)
                },

                setContent(text) {
                    this.content = text
                    this.lastSelection = null
                    this.renderEditMode()
                    this.history = [text]
                    this.historyIndex = 0
                },

                get gifColumns() {
                    const columns = [[], []]
                    const heights = [0, 0]

                    this.gifResults.forEach(gif => {
                        const shortest = heights[1] < heights[0] ? 1 : 0

                        columns[shortest].push(gif)
                        heights[shortest] += gif.height / gif.width
                    })

                    return columns
                },

                get favoritedGifUrls() {
                    return this.favoriteGifs.map(gif => gif.url)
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

                init() {
                    this.root = this.$root

                    const posts = this.unsentTexts().map(content => this.makePost({ content }))
                    this.showPost(posts.at(-1), posts)

                    this.$watch('gifQuery', value => this.searchGifsDebounced(value))
                    this.$watch('content', () => this.takeRoomLink())
                    this.takeRoomLink()

                    this.favoriteGifs = this.loadLocalFavoriteGifs()
                    this.syncFavoriteGifs()
                    this.loadGifTileThumbnails()
                    this.cacheGlyphs()

                    this.selectionListener = () => this.syncGlyphSelection()
                    document.addEventListener('selectionchange', this.selectionListener)

                    this.viewportListener = () => {
                        if (this.sheetOpen) {
                            this.fitSheet()
                        }
                    }
                    window.visualViewport?.addEventListener('resize', this.viewportListener)
                    window.visualViewport?.addEventListener('scroll', this.viewportListener)

                    this.sharedCardListener = event => {
                        if (this.takeSharedCard()) {
                            event.preventDefault()
                        }
                    }
                    window.addEventListener('card-shared', this.sharedCardListener)
                    this.takeSharedCard()

                    this.sharedBoardListener = event => {
                        if (this.takeSharedBoard()) {
                            event.preventDefault()
                        }
                    }
                    window.addEventListener('board-shared', this.sharedBoardListener)

                    this.stickersListener = event => {
                        if (!event.defaultPrevented) {
                            event.preventDefault()
                            this.showStickers()
                        }
                    }
                    window.addEventListener('show-stickers', this.stickersListener)

                    if (this.presentation === 'inline' && sessionStorage.getItem('shows-stickers') !== null) {
                        sessionStorage.removeItem('shows-stickers')
                        this.$nextTick(() => this.showStickers())
                    }

                    this.takeSharedBoard()
                    this.takeSharedRecap()
                },
                destroy() {
                    document.removeEventListener('selectionchange', this.selectionListener)
                    window.removeEventListener('card-shared', this.sharedCardListener)
                    window.removeEventListener('board-shared', this.sharedBoardListener)
                    window.removeEventListener('show-stickers', this.stickersListener)
                    window.visualViewport?.removeEventListener('resize', this.viewportListener)
                    window.visualViewport?.removeEventListener('scroll', this.viewportListener)

                    if (this.sheetOpen) {
                        document.body.classList.remove('overflow-y-hidden')
                    }
                },
                get threadKey() {
                    return `${this.draftKey}_thread`
                },
                unsentTexts() {
                    try {
                        const texts = JSON.parse(localStorage.getItem(this.threadKey))

                        if (Array.isArray(texts) && texts.length > 0) {
                            return texts.slice(0, {{ \App\Models\Post::MAX_THREAD_LENGTH }}).map(String)
                        }
                    } catch {
                        localStorage.removeItem(this.threadKey)
                    }

                    return [localStorage.getItem(this.draftKey) ?? '']
                },
                forgetUnsentText() {
                    localStorage.removeItem(this.draftKey)
                    localStorage.removeItem(this.threadKey)
                },
                keepUnsentText() {
                    if (this.draftID !== null) return

                    this.forgetUnsentText()

                    if (this.postCount > 1) {
                        localStorage.setItem(this.threadKey, JSON.stringify(this.posts.map(post => this.unsentText(post))))
                    } else if (this.content || this.sticker !== null || this.room !== null) {
                        localStorage.setItem(this.draftKey, this.unsentText(this.activePost()))
                    }
                },
                unsentText({ content, sticker, room }) {
                    return [content, this.stickerLine(sticker), room?.url].filter(Boolean).join('\n')
                },
                onInput() {
                    this.saveSelection()
                    this.content = this.extractTextFromEditor()
                    this.commitContent()
                },
                commitContent() {
                    this.detectMentionTrigger()

                    this.keepUnsentText()

                    // Only push to history if not undo/redo
                    if (!this.isComposing) {
                        this.pushHistory(this.content)
                    }

                    this.renderEditMode()
                    this.restoreSelection()
                },
                withTrailingBreak(content, html) {
                    // Browsers only show a trailing empty line when a second break follows it.
                    return content?.endsWith('\n') ? `${html}<br data-trailing-break>` : html
                },
                renderToEditor(html) {
                    if (this.displayContent === html) return

                    this.displayContent = html

                    const editor = this.$refs.editor
                    const attributes = Array.from(editor.attributes)
                        .map(attribute => `${attribute.name}="${attribute.value.replace(/"/g, '&quot;')}"`)
                        .join(' ')

                    Alpine.morph(editor, `<div ${attributes}>${html}</div>`)
                },
                pulseCharCount() {
                    navigator.vibrate?.(20)

                    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        this.$refs.charCount.animate({ transform: ['scale(1)', 'scale(1.35)', 'scale(0.92)', 'scale(1)'], offset: [0, 0.35, 0.75, 1] }, { duration: 450, easing: 'ease-in-out' })
                    }
                },
                pageToolbar(toolbar) {
                    // Swipes stop at whole pages with a part of the next button in view
                    const layOut = () => {
                        const buttons = Array.from(toolbar.children).filter((button) => button.offsetWidth > 0)

                        if (buttons.length === 0) return

                        const size = buttons[0].offsetWidth
                        const width = toolbar.clientWidth
                        const peek = size * 0.6
                        const overflows = width < buttons.length * (size + 8) - 8
                        const perPage = Math.max(1, Math.floor((width - peek) / (size + 8)))

                        if (width === 0) return

                        toolbar.style.columnGap = overflows ? `${(width - peek) / perPage - size}px` : ''
                        toolbar.style.scrollSnapType = overflows ? 'x mandatory' : ''
                        buttons.forEach((button, index) => {
                            button.style.scrollSnapAlign = overflows && index % perPage === 0 ? 'start' : ''
                            button.style.scrollSnapStop = 'always'
                        })
                        this.fadeToolbar(toolbar)
                    }

                    new ResizeObserver(layOut).observe(toolbar)
                },
                fadeToolbar(toolbar) {
                    const hasMore = toolbar.scrollLeft + toolbar.clientWidth < toolbar.scrollWidth - 1

                    toolbar.style.maskImage = hasMore ? 'linear-gradient(to right, black calc(100% - 4rem), transparent)' : ''
                },
                clear() {
                    const post = this.makePost()

                    this.showPost(post, [post])
                    this.isSpoiler = subject !== null
                    this.spoiler = subject
                    this.audience = 0
                    this.replyPermission = 0
                    this.scheduledAt = null
                    this.wasScheduled = false
                    this.draftID = null
                    this.draftParent = null
                    this.quote = null
                    this.forgetUnsentText()
                },
                submit() {
                    if (this.scheduledAt !== null) {
                        this.saveDraft(this.scheduledAt).then(isSaved => {
                            if (isSaved) {
                                this.finish()
                                this.$dispatch('present-notice', { kind: 'scheduled' })
                            }
                        })
                        return
                    }

                    const [first, ...followUps] = this.posts.map(post => this.payload(post))

                    this.isSaving = true
                    this.$wire.set('content', first.content, false)
                    this.$wire.set('mentions', first.mentions, false)
                    this.$wire.set('poll', first.poll, false)
                    this.$wire.set('card', first.card, false)
                    this.$wire.set('board', first.board, false)
                    this.$wire.set('recap', first.recap, false)
                    this.$wire.set('isSpoiler', this.isSpoiler, false)
                    this.$wire.set('spoiler', this.spoilerForServer, false)
                    this.$wire.set('thread', followUps, false)
                    this.$wire.set('quotedPostID', this.quote?.id ?? null, false)
                    this.$wire.set('audience', this.audience, false)
                    this.$wire.set('replyPermission', this.replyPermission, false)
                    this.$wire.submit().finally(() => {
                        this.isSaving = false
                    })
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
                    // Returns the part of the post a delete is about to remove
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
                    // Returns the post text a piece of the editor's markup stands for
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
                    // Returns the selected part of the post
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
                    const marker = line.match(/^(?:([-*•] )(\[[ xX]\] )?|(\d{1,9})\. )/)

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
                    // Returns the position in the post text that a point in the editor stands for
                    const preRange = document.createRange()
                    preRange.selectNodeContents(this.$refs.editor)
                    preRange.setEnd(node, nodeOffset)
                    return this.textOf(preRange.cloneContents()).length
                },
                getPositionFromOffset(offset) {
                    // Returns the point in the editor that stands for a position in the post text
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
                    let charCount = 0
                    const html = markdown.parse(this.content, this.charLimit, count => { charCount = count }, false, {}, this.glyphMap)

                    if (this.charCount < this.charLimit && charCount >= this.charLimit) {
                        this.pulseCharCount()
                    }

                    this.charCount = charCount
                    this.renderToEditor(this.withTrailingBreak(this.content, html))
                    this.$nextTick(() => this.keepCaretVisible())
                },
                /**
                 * Scrolls the sheet until its footer no longer covers the caret.
                 */
                keepCaretVisible() {
                    const selection = window.getSelection()
                    const footer = this.$refs.surface.querySelector('[data-composer-footer]')

                    if (!this.usesSheet || footer === null || selection.rangeCount === 0 || !this.$refs.editor.contains(selection.anchorNode)) return

                    const caret = selection.getRangeAt(0).getBoundingClientRect()
                    const bottom = caret.height > 0 ? caret.bottom : this.$refs.editor.getBoundingClientRect().top + 24
                    const covered = bottom + 16 - footer.getBoundingClientRect().top

                    if (covered > 0) {
                        this.$refs.surface.scrollTop += covered
                    }
                },
                handleShortcuts(e) {
                    if (e.key === 'Backspace' && this.postCount > 1 && e.target === this.$refs.editor && this.content === '' && this.isBlank(this.activePost())) {
                        e.preventDefault()
                        this.removePost()
                        return
                    }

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
                get listStyle() {
                    return this.listStyles.every(style => style === this.listStyles[0]) ? this.listStyles[0] ?? null : null
                },
                get shownListStyle() {
                    return this.listStyles.find(style => style !== null) ?? null
                },
                selectedLines() {
                    // Returns the whole lines the selection touches
                    const { start, end } = this.selectedRange()
                    const content = this.content ?? ''
                    const lineStart = this.lineStartBefore(start)
                    const nextBreak = content.indexOf('\n', end)
                    const lineEnd = nextBreak === -1 ? content.length : nextBreak

                    return { start, end, lineStart, lineEnd, lines: content.slice(lineStart, lineEnd).split('\n') }
                },
                listMarkerOf(line) {
                    return line.match(/^(?:[-*•] (?:\[[ xX]\] )?|\d{1,9}\. )/)?.[0] ?? ''
                },
                listStyleOf(line) {
                    const marker = this.listMarkerOf(line)

                    if (marker === '' || marker.includes('[')) {
                        return null
                    }

                    return { '-': 'dashed', '*': 'bulleted', '•': 'bulleted' }[marker[0]] ?? 'numbered'
                },
                syncListStyles() {
                    this.listStyles = this.selectedLines().lines.map(line => this.listStyleOf(line))
                },
                replaceListMarkers(markerAt) {
                    const { start, end, lineStart, lineEnd, lines } = this.selectedLines()
                    const text = lines
                        .map((line, index) => markerAt(index) + line.slice(this.listMarkerOf(line).length))
                        .join('\n')
                    const caret = Math.max(lineStart, end + text.length - (lineEnd - lineStart))

                    this.replaceRange(lineStart, lineEnd, text, start === end ? caret : lineStart, start === end ? caret : lineStart + text.length)
                    this.syncListStyles()
                },
                applyList(style) {
                    this.replaceListMarkers(index => ({ bulleted: '• ', dashed: '- ', numbered: `${index + 1}. ` }[style] ?? ''))
                },
                toggleChecklist() {
                    const isApplied = this.selectedLines().lines.every(line => this.listMarkerOf(line).includes('['))

                    this.replaceListMarkers(() => isApplied ? '' : '- [ ] ')
                },
                showLists(anchor) {
                    this.syncListStyles()
                    this.showMenu('list', anchor)
                },
                holdListButton(anchor) {
                    this.releaseListButton()
                    this.didHoldList = false
                    this.listHoldTimer = setTimeout(() => {
                        this.didHoldList = true
                        this.showLists(anchor)
                    }, 400)
                },
                releaseListButton() {
                    clearTimeout(this.listHoldTimer)
                },
                onListButtonClick(anchor) {
                    if (this.didHoldList) {
                        this.didHoldList = false
                    } else if (this.shownListStyle !== null || this.openedMenu) {
                        this.showLists(anchor)
                    } else {
                        this.applyList('bulleted')
                    }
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
                showLinkMenu(anchor) {
                    this.showMenu('link', anchor)
                    this.$nextTick(() => setTimeout(() => this.root.querySelector('[data-composer-menu="link"] input').focus({ preventScroll: true }), 50))
                },
                submitLink() {
                    const url = this.linkURL

                    if (url === '') return

                    this.linkURL = ''
                    this.closeMenus()
                    this.insertLink(url)
                },
                insertLink(url) {
                    const { start, end } = this.selectedRange()
                    const selectedText = this.content?.slice(start, end) || url

                    this.replaceRange(start, end, `[${selectedText}](${url})`)
                },
                searchGifsDebounced(query) {
                    clearTimeout(this.gifSearchTimeout)

                    if (query.trim() === '') {
                        this.showGifList('categories')
                        return
                    }

                    this.showGifList('search')
                    this.gifSearching = true
                    this.gifSearchTimeout = setTimeout(() => this.loadGifPage(), 400)
                },
                selectGifTile(tile) {
                    if (tile.kind === 'favorites') {
                        this.showGifList('favorites')
                        this.loadGifPage()
                    } else if (tile.kind === 'trending') {
                        this.showGifList('trending')
                        this.loadGifPage()
                    } else {
                        this.gifQuery = tile.value
                    }
                },
                backToGifCategories() {
                    this.gifQuery = ''
                    this.showGifList('categories')
                },
                showGifList(view) {
                    this.gifView = view
                    this.gifResults = []
                    this.gifPage = 1
                    this.gifHasMorePages = false
                    this.gifLoadingMore = false
                    this.gifSearching = false
                    this.gifListToken = Symbol(view)
                    this.$refs.pickerContent.scrollTop = 0
                },
                async loadGifPage() {
                    const token = this.gifListToken
                    this.gifSearching = this.gifPage === 1
                    this.gifLoadingMore = this.gifPage > 1

                    let gifs = []

                    try {
                        gifs = await this.measuredGifs(await {
                            favorites: () => this.favoriteGifs,
                            trending: () => this.$wire.trendingGifs(this.gifPage),
                            search: () => this.$wire.searchGifs(this.gifQuery, this.gifPage),
                        }[this.gifView]())
                    } finally {
                        if (token === this.gifListToken) {
                            const knownUrls = new Set(this.gifResults.map(gif => gif.url))
                            const newGifs = gifs.filter(gif => !knownUrls.has(gif.url) && knownUrls.add(gif.url))

                            this.gifResults = this.gifResults.concat(newGifs)
                            this.gifHasMorePages = this.gifView !== 'favorites' && newGifs.length > 0
                            this.gifSearching = false
                            this.gifLoadingMore = false
                            this.$nextTick(() => this.loadMoreGifsNearEnd())
                        }
                    }
                },
                loadMoreGifsNearEnd() {
                    const content = this.$refs.pickerContent

                    if (!this.pickerOpen || this.activeTab !== 'gifs' || !this.gifHasMorePages || this.gifSearching || this.gifLoadingMore) {
                        return
                    }

                    if (content.scrollTop + content.clientHeight < content.scrollHeight - 200) {
                        return
                    }

                    this.gifPage++
                    this.loadGifPage()
                },
                measuredGifs(gifs) {
                    return Promise.all(gifs.map(gif => gif.width && gif.height ? gif : new Promise(resolve => {
                        const image = new Image()
                        image.onload = () => resolve({ ...gif, width: image.naturalWidth, height: image.naturalHeight })
                        image.onerror = () => resolve({ ...gif, width: 1, height: 1 })
                        image.src = gif.previewUrl
                    })))
                },
                loadGifTileThumbnails() {
                    this.$wire.gifThumbnails().then(thumbnails => {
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

                    this.syncListStyles()

                    const range = sel.getRangeAt(0)
                    images.forEach(img => {
                        img.style.outline = range.intersectsNode(img) ? outline : ''
                    })
                },
                startHoldingGif(gif, event) {
                    this.stopHoldingGif()
                    this.didHoldGif = false

                    if (event.button !== 0) return

                    this.gifHoldTimer = setTimeout(() => {
                        this.didHoldGif = true
                        this.previewGif(gif)
                    }, 400)
                },
                stopHoldingGif() {
                    clearTimeout(this.gifHoldTimer)
                },
                onGifClick(gif) {
                    if (this.didHoldGif) {
                        this.didHoldGif = false
                        return
                    }

                    this.addGif(gif)
                    this.closePicker()
                },
                previewGif(gif) {
                    this.stopHoldingGif()
                    this.gifPreviewSource = document.activeElement
                    this.previewedGif = gif
                    this.copiedGifLink = false
                    this.previewsGif = true
                    this.$nextTick(() => this.$refs.gifPreview.focus({ preventScroll: true }))
                },
                closeGifPreview() {
                    this.previewsGif = false
                    this.gifPreviewSource?.focus({ preventScroll: true })
                },
                copyGifLink() {
                    navigator.clipboard?.writeText(this.previewedGif.url)
                    this.copiedGifLink = true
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
                        this.gifResults = index === -1 ? [gif, ...this.gifResults] : this.gifResults.filter(favorite => favorite.url !== gif.url)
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
                        serverFavorites.forEach(gif => {
                            const favorite = this.favoriteGifs.find(favorite => favorite.url === gif.url)

                            if (favorite === undefined) {
                                this.favoriteGifs.push(gif)
                            } else {
                                favorite.width ??= gif.width
                                favorite.height ??= gif.height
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
                    if (this.picksGifFirst) {
                        this.startPostFor('gif')
                    }

                    if (!this.canAttach('gif')) return

                    this.selectedGifs.push(gif)
                    this.$nextTick(() => this.$refs.gifStrip?.firstElementChild.scrollTo({ left: this.$refs.gifStrip.scrollWidth * this.selectedGifs.length, behavior: 'smooth' }))

                    if (this.picksGifFirst) {
                        this.openSheet()
                    }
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
                    const typed = Glyphs.typedIn(this.withoutGlyphs(textBeforeCaret))

                    if (typed !== null) {
                        this.suggestTypedGlyph(typed, offset)
                        return
                    }

                    const bracketMatch = textBeforeCaret.match(/(\[\[|『|《)((?!\s)[^\[\]『』《》\n]{0,100})$/)
                    const userMatch = !bracketMatch && textBeforeCaret.match(/(?:^|[^\w@])(@)([A-Za-z0-9\-_]{0,30})$/)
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
                    this.mentionQueryStart = offset - match[1].length - match[2].length
                    this.mentionDropdownOpen = true
                    this.mentionActiveIndex = 0

                    if (!wasOpen) {
                        this.$nextTick(() => this.positionMentionDropdown())
                    }

                    this.searchMentionCandidatesDebounced(match[2])
                },
                withoutGlyphs(text) {
                    // Keeps the positions of the other characters
                    return text.replace(/:([\w+-]+):/g, (token, name) => Glyphs.find(name, this.glyphMap) === null ? token : ' '.repeat(token.length))
                },
                async suggestTypedGlyph({ name, isFinished }, offset) {
                    const content = this.content

                    await this.loadEmojiNames()

                    if (content !== this.content || offset !== (this.lastSelection?.start ?? content.length)) return

                    const start = offset - name.length - (isFinished ? 2 : 1)

                    if (isFinished) {
                        const character = Glyphs.characterFor(name)

                        this.closeMentionDropdown()

                        if (character !== null) {
                            this.replaceRange(start, offset, character)
                        }

                        return
                    }

                    const candidates = Glyphs.suggestions(name, { stickers: this.stickers, emoji: this.customEmoji })

                    if (candidates.length === 0) {
                        this.closeMentionDropdown()
                        return
                    }

                    clearTimeout(this.mentionSearchTimeout)
                    this.mentionSearchToken++
                    this.mentionTrigger = ':'
                    this.mentionQueryStart = start
                    this.mentionQueryText = name
                    this.mentionCandidates = candidates
                    this.mentionHasSearched = true
                    this.mentionActiveIndex = 0
                    this.mentionDropdownOpen = true
                    this.$nextTick(() => this.positionMentionDropdown())
                },
                insertSuggestedGlyph({ character, glyph }) {
                    const start = this.mentionQueryStart
                    const end = this.lastSelection?.start ?? this.content.length
                    const effect = glyph?.isSticker ? this.effectOf(glyph) : 'original'

                    this.closeMentionDropdown()

                    if (glyph?.isSticker && !this.fitsInText(glyph)) {
                        this.replaceRange(start, end, '')
                        this.attachSticker({ ...glyph, effect })
                        return
                    }

                    this.replaceRange(start, end, `${character ?? `:${Glyphs.tokenWith(glyph.token, effect)}:`} `)
                },
                showStickers() {
                    this.openSheet()

                    // Waits for the press that led here to end
                    setTimeout(() => {
                        const button = this.root.querySelector('[data-composer-stickers]')

                        button.scrollIntoView({ block: 'nearest', inline: 'nearest' })
                        this.openPicker('stickers', button)
                    }, 50)
                },
                searchMentionCandidatesDebounced(query) {
                    clearTimeout(this.mentionSearchTimeout)
                    this.mentionQueryText = query

                    if (query.trim() === '') {
                        this.mentionSearchToken++
                        this.mentionCandidates = []
                        this.mentionHasSearched = false
                        return
                    }

                    this.mentionSearchTimeout = setTimeout(() => {
                        const trigger = this.mentionTrigger
                        const requestToken = ++this.mentionSearchToken

                        fetch(`/feed/mentions/search?trigger=${encodeURIComponent(trigger)}&query=${encodeURIComponent(query)}`)
                            .then(response => response.json())
                            .then(results => {
                                if (this.mentionDropdownOpen && requestToken === this.mentionSearchToken) {
                                    this.mentionCandidates = results
                                    this.mentionHasSearched = true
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
                    const rootRect = this.usesSheet ? { top: 0, left: 0 } : this.root.getBoundingClientRect()
                    const headerBottom = this.usesSheet ? 0 : document.querySelector('[data-page-header]')?.getBoundingClientRect().bottom ?? 0
                    const viewportHeight = window.visualViewport?.height ?? window.innerHeight

                    const opensAbove = rect.bottom + margin + panelHeight > viewportHeight - margin && !this.isPhone
                    const top = opensAbove ? rect.top - margin : Math.max(headerBottom, rect.bottom) + margin
                    const availableHeight = opensAbove ? top - headerBottom - margin : viewportHeight - top - margin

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
                        maxHeight: `${Math.max(120, Math.min(panelHeight, availableHeight))}px`,
                        transform: opensAbove ? 'translateY(-100%)' : 'none',
                    }
                },
                insertMentionCandidate(candidate) {
                    if (this.mentionTrigger === ':') {
                        this.insertSuggestedGlyph(candidate)
                        return
                    }

                    const caretOffset = this.lastSelection?.start ?? this.content.length
                    const opener = this.mentionOpener
                    const closer = this.mentionTrigger === 'bracket' ? this.mentionCloser : ''
                    const token = `${opener}${candidate.slug}${closer} `

                    this.content = this.content.slice(0, this.mentionQueryStart) + token + this.content.slice(caretOffset)

                    if (this.mentionTrigger === 'bracket' && !this.mentions.some(mention => mention.type === candidate.type && mention.id === candidate.id)) {
                        this.mentions.push({ type: candidate.type, id: candidate.id })
                    }

                    this.keepUnsentText()
                    this.pushHistory(this.content)

                    const newOffset = this.mentionQueryStart + token.length
                    this.lastSelection = { start: newOffset, end: newOffset }
                    this.closeMentionDropdown()

                    this.renderEditMode()
                    this.$refs.editor.focus()
                    this.restoreSelection()
                },
                closeMentionDropdown() {
                    this.mentionDropdownOpen = false
                    this.mentionCandidates = []
                    this.mentionHasSearched = false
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
                closePicker() {
                    this.pickerOpen = false
                    this.picksGifFirst = false
                    this.previewsGif = false
                },
                get pickerHeader() {
                    return this.sheetOpen ? this.root.querySelector('[data-composer-header]') : document.querySelector('[data-page-header]')
                },
                get pickerOrigin() {
                    return this.usesSheet ? { top: 0, left: 0 } : this.root.getBoundingClientRect()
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
            }, { stickers, emoji })
        }
    </script>

    <style>
        [contenteditable]:empty:before {
            content: attr(placeholder);
            color: var(--bg-tertiary-color);
        }
        [data-composer-surface] {
            display: flex;
            flex-direction: column;
        }
        [data-composer-header] {
            display: none;
        }
        [data-composer-footer] {
            order: 1;
        }
        [data-composer-labels] {
            display: inline-grid;
        }
        [data-composer-labels] > span {
            grid-area: 1 / 1;
        }
        [data-composer-calendar] {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            justify-items: center;
        }
        [data-composer-schedule] {
            height: 19.5rem;
        }
        [data-composer-years] {
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
        }
        [data-composer-schedule-columns] {
            height: 20rem;
        }
        [data-composer-schedule-columns] input::-webkit-calendar-picker-indicator {
            display: none;
        }
        [data-composer-schedule-columns], [data-composer-times] {
            min-height: 0;
        }
        [data-composer-times] {
            mask-image: linear-gradient(transparent, black 2.5rem, black calc(100% - 2.5rem), transparent);
        }
        [data-composer-wheels] {
            margin: auto 0;
        }
        [data-composer-wheel-marker] {
            top: 5rem;
        }
        [data-composer-wheel] {
            height: 12.5rem;
            scroll-snap-type: y mandatory;
        }
        [data-composer-wheel]::before, [data-composer-wheel]::after {
            content: '';
            display: block;
            height: 5rem;
        }
        [data-composer-wheel] > div {
            scroll-snap-align: center;
        }
        [data-composer-floating-stack] {
            bottom: calc(1rem + env(safe-area-inset-bottom));
            user-select: none;
            -webkit-user-select: none;
            -webkit-touch-callout: none;
            touch-action: none;
        }
        [data-composer-option], [data-composer-option] svg, [data-composer-floating-icon], [data-composer-floating-close] {
            transition: transform 0.4s cubic-bezier(0.34, 1.4, 0.64, 1), opacity 0.2s ease-out, visibility 0s 0.4s;
        }
        [data-composer-option] {
            visibility: hidden;
        }
        [data-composer-option] svg {
            opacity: 0;
            transform: scale(0.4);
        }
        [data-composer-floating-close] {
            opacity: 0;
            transform: rotate(-90deg);
        }
        [data-composer-floating-stack][data-open="true"] [data-composer-option] {
            visibility: visible;
            transform: translateY(calc(var(--composer-option-position) * -4.5rem));
            transition: transform 0.4s cubic-bezier(0.34, 1.4, 0.64, 1), visibility 0s;
        }
        [data-composer-floating-stack][data-open="true"] [data-composer-option][data-highlighted="true"] {
            transform: translateY(calc(var(--composer-option-position) * -4.5rem)) scale(1.25);
        }
        [data-composer-floating-stack][data-open="true"] [data-composer-option] svg, [data-composer-floating-stack][data-open="true"] [data-composer-floating-close] {
            opacity: 1;
            transform: none;
        }
        [data-composer-floating-stack][data-open="true"] [data-composer-floating-icon] {
            opacity: 0;
            transform: rotate(90deg);
        }
        [data-composer-gif] {
            user-select: none;
            -webkit-user-select: none;
            -webkit-touch-callout: none;
        }
        [data-composer-gif-preview] {
            visibility: hidden;
            transform: translateY(100%);
            transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1), visibility 0s 0.3s;
        }
        [data-composer-gif-preview][data-open="true"] {
            visibility: visible;
            transform: none;
            transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1);
        }
        @media (prefers-reduced-motion: reduce) {
            [data-composer-option], [data-composer-option] svg, [data-composer-floating-icon], [data-composer-floating-close], [data-composer-gif-preview] {
                transition-duration: 0s;
                transition-delay: 0s;
            }
        }
        body:has([data-music-player]:not(.translate-y-full)) [data-composer-floating-stack] {
            bottom: calc(6rem + env(safe-area-inset-bottom));
        }
        [data-composer="sheet"] [data-composer-inline-only] {
            display: none;
        }
        [data-composer="sheet"] [data-composer-header] {
            display: flex;
            position: sticky;
            top: 0;
            z-index: 1;
            background-color: var(--bg-primary-color);
        }
        [data-composer="sheet"] [data-composer-surface] {
            --row-sidebar: 0rem;
            --row-outset: 1rem;
            position: fixed;
            z-index: 999;
            overflow-y: auto;
            background-color: var(--bg-primary-color);
            visibility: hidden;
        }
        [data-composer="sheet"][data-composer-open] [data-composer-surface] {
            visibility: visible;
        }
        [data-composer="sheet"] [data-composer-body], [data-composer="sheet"] [data-composer-extras] {
            padding: 0 1rem;
        }
        [data-composer="sheet"] [data-composer-footer] {
            position: sticky;
            bottom: 0;
            z-index: 1;
            margin-top: auto;
            padding: 0.5rem 1rem;
        }
        [data-composer="sheet"] [data-composer-mentions] {
            position: fixed;
            z-index: 999;
        }
        [data-composer="sheet"] [data-glyph-picker] {
            position: fixed;
            z-index: 999;
        }
        @media (max-width: 639px) {
            [data-composer-section] {
                margin-bottom: calc(-1rem - 1px);
                padding-top: 0;
            }
            [data-composer-reply-section] {
                padding: 0;
                border: 0;
            }
            [data-composer] [data-composer-inline-only] {
                display: none;
            }
            [data-composer] [data-composer-header] {
                display: flex;
                position: sticky;
                top: 0;
                z-index: 1;
                background-color: var(--bg-primary-color);
            }
            [data-composer] [data-composer-surface] {
                position: fixed;
                top: var(--composer-top, 0);
                left: 0;
                right: 0;
                z-index: 999;
                height: var(--composer-height, 100dvh);
                padding-top: env(safe-area-inset-top);
                overflow-y: auto;
                background-color: var(--bg-primary-color);
                visibility: hidden;
                transform: translateY(100%);
                transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1), visibility 0s 0.3s;
            }
            [data-composer][data-composer-open] [data-composer-surface] {
                visibility: visible;
                transform: none;
                transition: transform 0.3s cubic-bezier(0.32, 0.72, 0, 1);
            }
            [data-composer] [data-composer-body], [data-composer] [data-composer-extras] {
                padding: 0 1rem;
            }
            [data-composer] [data-composer-footer] {
                position: sticky;
                bottom: 0;
                z-index: 1;
                margin-top: auto;
                padding: 0.5rem 1rem;
            }
            [data-composer] [data-composer-mentions], [data-composer] [data-glyph-picker] {
                position: fixed;
                z-index: 999;
            }
        }
        @media (min-width: 640px) {
            [data-composer="inline"] [data-composer-floating-button], [data-composer="reply"] [data-composer-floating-button] {
                display: none;
            }
            [data-composer="inline"] [data-composer-footer], [data-composer="inline"] [data-composer-extras], [data-composer="reply"] [data-composer-footer], [data-composer="reply"] [data-composer-extras] {
                margin-left: 3.5rem;
            }
            [data-composer="reply"] [data-composer-footer] {
                order: 0;
            }
            [data-composer="sheet"] [data-composer-surface] {
                right: 1rem;
                bottom: 5.5rem;
                width: min(36rem, calc(100vw - 2rem));
                height: min(32rem, calc(100vh - 7rem));
                border: 1px solid var(--border-color);
                border-radius: 1rem;
                box-shadow: 0 1.25rem 2rem rgb(0 0 0 / 0.25);
            }
            body:has([data-music-player]:not(.translate-y-full)) [data-composer="sheet"] [data-composer-surface] {
                bottom: 10.5rem;
                height: min(32rem, calc(100vh - 12rem));
            }
        }
    </style>
</div>
