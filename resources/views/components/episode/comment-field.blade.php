@props(['user' => null])

@if ($user === null)
    <div class="pt-2 pr-2 pb-2 pl-2 bg-primary border-primary" data-watch-field>
        <a class="flex items-center w-full h-10 pr-4 pl-4 border border-primary rounded-2xl text-secondary" href="{{ route('sign-in') }}" wire:navigate data-watch-field-box>{{ __('Sign in to comment') }}</a>
    </div>
@else
    <form
        class="pt-2 pr-2 pb-2 pl-2 bg-primary border-primary"
        autocomplete="off"
        data-watch-field
        x-on:glyph-typed="suggestGlyphs($event.detail)"
        x-on:keydown.capture="onSuggestionKey($event)"
        x-on:focusout="suggestGlyphs(null)"
    >
        <div class="relative flex flex-col w-full min-w-0 border border-primary rounded-2xl" data-watch-field-box>
            <div
                class="absolute left-0 right-0 mb-2 bg-secondary border border-primary rounded-lg shadow-xl overflow-y-auto z-10"
                style="bottom: 100%; max-height: 13rem; display: none;"
                x-show="glyphSuggestions.length > 0"
                data-glyph-suggestions
            >
                <p class="sticky top-0 z-9 pt-2 pb-1 pl-3 pr-3 bg-secondary text-xs font-semibold text-secondary truncate" x-text="{{ Js::from(__('Emoji matching :x')) }}.replace(':x', () => `:${typedGlyph}`)"></p>

                <template x-for="(suggestion, index) in glyphSuggestions" :key="suggestion.type + '-' + suggestion.slug">
                    <button
                        type="button"
                        tabindex="-1"
                        class="flex items-center w-full pt-2 pb-2 pl-3 pr-3 text-left text-sm"
                        x-effect="if (index === activeSuggestion) $el.scrollIntoView({ block: 'nearest' })"
                        x-bind:class="{ 'bg-tertiary': index === activeSuggestion }"
                        x-on:mousedown.prevent="pickSuggestion(suggestion)"
                        x-on:mouseenter="activeSuggestion = index"
                        x-on:contextmenu.prevent
                    >
                        <x-glyph-picker.suggestion item="suggestion" />
                    </button>
                </template>
            </div>

            <p class="absolute left-0 mb-2 pt-1 pr-3 pb-1 pl-3 bg-secondary border border-primary rounded-lg shadow-lg text-sm z-10" style="bottom: 100%;" role="alert" data-watch-error hidden></p>

            <div class="flex items-center gap-1 pr-1 pl-3 border-primary text-sm" data-watch-reply hidden>
                <p class="flex-1 truncate">{!! __('Replying to <span class="text-tint">@:x</span>', ['x' => '']) !!}</p>

                <button class="flex items-center justify-center shrink-0 w-8 h-7 text-secondary" type="button" title="{{ __('Cancel') }}" aria-label="{{ __('Cancel') }}" data-watch-cancel>
                    @svg('xmark_circle_fill', 'fill-current', ['width' => 18])
                </button>
            </div>

            <div
                class="pt-2 pr-3 pl-3 overflow-y-auto"
                contenteditable="true"
                role="textbox"
                aria-label="{{ __('Add a comment') }}"
                enterkeyhint="send"
                data-limit="{{ \App\Models\Comment::MAX_CONTENT_LENGTH }}"
                data-placeholder="{{ __('Share your thoughts…') }}"
                data-placeholder-comment="{{ __('Share your thoughts…') }}"
                data-placeholder-reply="{{ __('Post your reply') }}"
                data-watch-input
            ></div>

            <div class="flex items-center gap-1 pt-1 pr-1 pb-1 pl-2" data-watch-field-tools>
                <span class="shrink-0 pt-0.5 pr-2 pb-0.5 pl-2 bg-secondary rounded-full text-xs text-tint text-center font-semibold tabular-nums" data-watch-chip hidden></span>

                <button class="flex items-center justify-center shrink-0 w-8 h-8 ml-auto text-tint" type="button" title="{{ __('Contains Spoilers') }}" aria-label="{{ __('Contains Spoilers') }}" aria-pressed="false" data-watch-spoiler>
                    @svg('eye_fill', 'fill-current', ['width' => 20, 'data-watch-icon' => 'off'])
                    @svg('eye_slash_fill', 'fill-current', ['width' => 20, 'data-watch-icon' => 'on'])
                </button>

                <button class="flex items-center justify-center shrink-0 w-8 h-8 text-tint" type="button" title="{{ __('Add sticker') }}" aria-label="{{ __('Add sticker') }}" data-picker-trigger data-watch-glyphs x-on:click="togglePicker('stickers', $event.currentTarget.closest('[data-watch-field-box]'))">
                    @svg('face_smiling_square_inverse', 'fill-current', ['width' => 20])
                </button>

                <button class="flex items-center justify-center shrink-0 w-8 h-8 text-tint" type="button" title="{{ __('Add emoji') }}" aria-label="{{ __('Add emoji') }}" data-picker-trigger data-watch-glyphs x-on:click="togglePicker('emoji', $event.currentTarget.closest('[data-watch-field-box]'))">
                    @svg('face_smiling_inverse', 'fill-current', ['width' => 20])
                </button>

                <button class="flex items-center justify-center shrink-0 w-8 h-8 text-tint disabled:opacity-50" type="submit" title="{{ __('Send') }}" aria-label="{{ __('Send') }}" data-watch-send disabled>
                    @svg('arrow_up_circle_fill', 'fill-current', ['width' => 28])
                </button>
            </div>
        </div>
    </form>
@endif
