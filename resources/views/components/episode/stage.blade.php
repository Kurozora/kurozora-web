@props(['episode', 'videos', 'fallbackVideo' => null, 'activity', 'timestamp' => 0])

@php
    $user = auth()->user();
    $settings = $user?->settings()->first() ?? new \App\Models\UserSetting();
    $anime = $episode->anime;
    $bannerMedia = $episode->getFirstMedia(\App\Enums\MediaCollection::Banner);
    $bannerUrl = $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $anime->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/placeholders/anime_banner.webp');
    $bannerSrcset = $bannerMedia?->srcset();
    $isTimed = $videos->first()?->source->is(\App\Enums\VideoSource::YouTube) ?? false;
    $total = $activity['total'];
@endphp

<x-background-extension :source="$bannerUrl" :srcset="$bannerSrcset" data-watch-extension />

<div class="xl:safe-area-inset" data-watch-inset>
    <section
        class="bg-primary"
        aria-label="{{ __('Comments') }}"
        data-watch-stage
        data-comments-url="{{ route('episodes.comments', $episode, false) }}"
        data-comment-count="{{ $total }}"
        data-activity="{{ json_encode($activity, JSON_THROW_ON_ERROR) }}"
        data-danmaku-look="{{ json_encode($settings->danmakuLook()) }}"
        data-duration="{{ (int) $episode->duration }}"
        data-user-slug="{{ $user?->slug }}"
        data-sign-in-url="{{ route('sign-in') }}"
        data-error-message="{{ __('Whoops! Something went wrong.') }}"
        @if ($videos->isNotEmpty()) data-plays-episode @endif
        @if ($isTimed) data-timed @endif
        @can('moderate') data-moderates @endcan
        @if ($user)
            data-sees-danmaku="{{ $settings->danmaku_enabled ?? true ? 'true' : 'false' }}"
            x-data="GlyphPicker.extend({
                get pickerHeader() {
                    return this.$root.hasAttribute('data-fullscreen') ? null : document.querySelector('[data-page-header]')
                },
                insertGlyph(glyph) {
                    this.$root.dispatchEvent(new CustomEvent('glyph-picked', { detail: glyph }))
                },
                insertEmoji(character) {
                    this.$root.dispatchEvent(new CustomEvent('glyph-picked', { detail: character }))
                },
                completeGlyph(glyph) {
                    this.$root.dispatchEvent(new CustomEvent('glyph-completed', { detail: glyph }))
                },
            }, {
                stickers: {{ Js::from(\App\Support\GlyphCatalog::stickersFor($user)) }},
                emoji: {{ Js::from(\App\Support\GlyphCatalog::emojiFor($user)) }},
            })"
        @endif
    >
        <div class="z-0" style="{{ $bannerMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}" data-watch-player>
            @if ($videos->isNotEmpty())
                @foreach ($videos as $sourceKey => $video)
                    <template x-if="preferredVideoSource === {{ Js::from($sourceKey) }}">
                        <div class="w-full h-full">
                            {!! $video->getEmbed(['currentTime' => $timestamp]) !!}
                        </div>
                    </template>
                @endforeach
            @elseif ($fallbackVideo !== null)
                <template x-if="true">
                    <div class="w-full h-full">
                        {!! $fallbackVideo->getEmbed(['currentTime' => $timestamp]) !!}
                    </div>
                </template>

                <p class="absolute top-0 left-0 mt-3 ml-3 pt-1 pr-3 pb-1 pl-3 bg-black/60 text-white text-sm font-semibold rounded-full pointer-events-none z-10">{{ __('Trailer') }}</p>
            @else
                <x-picture class="h-full">
                    <img class="w-full h-full aspect-video object-cover lazyload" data-sizes="auto" data-src="{{ $bannerUrl }}" @if ($bannerSrcset) data-srcset="{{ $bannerSrcset }}" @endif alt="{{ $episode->title }} Banner" title="{{ $episode->title }}">
                </x-picture>
            @endif
        </div>

        <x-episode.comment-field :user="$user" />

        <div class="flex items-center justify-between gap-2 pr-4 pl-4 h-12 border-primary" data-watch-head>
            <p class="font-bold" data-watch-heading="comments">
                {{ __('Comments') }}
                <span class="text-secondary font-semibold" data-watch-count>{{ number_format($total) }}</span>
            </p>

            <button class="flex items-center gap-2 font-bold" type="button" data-watch-heading="thread" data-watch-back>
                @svg('chevron_backward', 'fill-current', ['width' => 14])
                {{ __('Replies') }}
            </button>

            <div class="flex items-center gap-1">
                <div class="flex gap-1 pt-0.5 pr-0.5 pb-0.5 pl-0.5 rounded-full bg-secondary" role="radiogroup" aria-label="{{ __('Sort') }}" data-watch-heading="comments">
                    @foreach (['live', 'top'] as $tab)
                        <button
                            class="pt-1 pr-3 pb-1 pl-3 rounded-full text-sm font-semibold text-secondary"
                            type="button"
                            role="radio"
                            aria-checked="{{ $tab === 'live' ? 'true' : 'false' }}"
                            data-segment="{{ $tab }}"
                        >
                            @if ($tab === 'live')
                                <span data-watch-label="timed">{{ __('Live') }}</span>
                                <span data-watch-label="untimed">{{ __('Recent') }}</span>
                            @else
                                {{ __('Top') }}
                            @endif
                        </button>
                    @endforeach
                </div>

                <x-dropdown id="commentOptions" contentClasses="bg-secondary p-1">
                    <x-slot:trigger>
                        <button class="flex items-center justify-center w-8 h-8" type="button" title="{{ __('Options') }}" aria-label="{{ __('Options') }}" aria-haspopup="menu" x-bind:aria-expanded="open">
                            @svg('ellipsis', 'fill-current', ['width' => 18])
                        </button>
                    </x-slot:trigger>

                    <x-slot:content>
                        <div role="menu" aria-label="{{ __('Options') }}">
                            <x-menu.heading>{{ __('Display') }}</x-menu.heading>
                            <x-menu.choice :selected="true" expression="!isCompact" x-on:click="isCompact = false">{{ __('Cozy') }}</x-menu.choice>
                            <x-menu.choice expression="isCompact" x-on:click="isCompact = true">{{ __('Compact') }}</x-menu.choice>

                            <x-hr class="my-1" />

                            <x-menu.heading>{{ __('Time') }}</x-menu.heading>
                            <x-menu.choice :selected="true" expression="showsTime" x-on:click="showsTime = true">{{ __('Show') }}</x-menu.choice>
                            <x-menu.choice expression="!showsTime" x-on:click="showsTime = false">{{ __('Hide') }}</x-menu.choice>
                        </div>
                    </x-slot:content>
                </x-dropdown>
            </div>
        </div>

        <div class="border-primary" data-watch-body>
            <div data-watch-list></div>

            <div class="flex flex-col items-center justify-center gap-2 pr-4 pl-4 text-center text-secondary pointer-events-none" data-watch-empty="none" @if ($total > 0) hidden @endif>
                @svg('bubble_left_and_bubble_right_fill', 'fill-current', ['width' => 44])
                <p>{{ __('Be the first to comment!') }}</p>
            </div>

            <div class="flex flex-col items-center justify-center gap-2 pr-4 pl-4 text-center text-secondary pointer-events-none" data-watch-empty="waiting" hidden>
                @svg('bubble_left_and_bubble_right_fill', 'fill-current', ['width' => 44])
                <p>{{ __('Comments show up at the moment they were written.') }}</p>
            </div>
        </div>

        <template data-comment-template>
            <x-episode.comment />
        </template>

        <x-menu.panel :label="__('More')" data-comment-menu>
            <x-menu.item role="menuitem" icon="bubble_left_and_bubble_right_fill" data-comment-action="reply">{{ __('Reply') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="exclamationmark_circle" data-comment-action="report">{{ __('Report') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="trash" data-comment-action="delete">{{ __('Delete') }}</x-menu.item>
        </x-menu.panel>

        @if ($user)
            <x-glyph-picker />
        @endif

        <template data-watch-controls>
            <button class="plyr__controls__item plyr__control" type="button" aria-pressed="false" data-watch-toggle="danmaku">
                @svg('character_bubble_fill', 'fill-current', ['width' => 20])
                <span class="plyr__tooltip">{{ __('Danmaku') }}</span>
            </button>

            <button class="plyr__controls__item plyr__control" type="button" aria-pressed="false" data-watch-toggle="chat">
                @svg('bubble_left_and_bubble_right_fill', 'fill-current', ['width' => 20])
                <span class="plyr__tooltip">{{ __('Comments') }}</span>
            </button>

            <button class="plyr__controls__item plyr__control" type="button" aria-pressed="false" data-watch-toggle="theater">
                @svg('rectangle_fill', 'fill-current', ['width' => 20, 'data-watch-icon' => 'off'])
                @svg('rectangle_inset_topleft_filled', 'fill-current', ['width' => 20, 'data-watch-icon' => 'on'])
                <span class="plyr__tooltip">{{ __('Theater Mode') }}</span>
            </button>
        </template>
    </section>
</div>
