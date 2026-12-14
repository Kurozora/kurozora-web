@props(['episode', 'showsEpisodeRange' => false])

@php
    $viewingsCount = (int) ($episode->viewingsCount ?? (($episode->isWatched ?? false) ? 1 : 0));
    $showsEpisodeRange = $showsEpisodeRange && $episode->number > 1;
    $knowsWatchedRange = $showsEpisodeRange && array_key_exists('firstWatchedNumber', $episode->getAttributes());
    $watchButton = [
        'id' => $episode->id,
        'count' => $viewingsCount,
        'number' => (int) $episode->number,
        'title' => $episode->title,
        'link' => route('episodes.details', $episode),
        'shareUrl' => route('episodes.share', $episode, false),
        'season' => $showsEpisodeRange && $episode->relationLoaded('season') && $episode->season ? route('seasons.episodes', $episode->season, false) : null,
        'knowsWatchedRange' => $knowsWatchedRange,
        'firstWatchedNumber' => $knowsWatchedRange && $episode->firstWatchedNumber !== null ? (int) $episode->firstWatchedNumber : null,
        'firstUnwatchedNumber' => $knowsWatchedRange && $episode->firstUnwatchedNumber !== null ? (int) $episode->firstUnwatchedNumber : null,
        'viewingsUrl' => auth()->check() ? route('episodes.section', [$episode, 'viewings'], false) : null,
        'countTemplate' => __(':count×'),
        'showsRange' => $showsEpisodeRange,
        'rangeTemplate' => __('Episodes 1 to :number'),
        'authenticated' => auth()->check(),
        'signInUrl' => route('sign-in'),
    ];
@endphp

@once
@unless (\Livewire\Livewire::isLivewireRequest())
    <template id="episode-watch-menu">
        <div
            x-ref="panel"
            x-show="menuOpen"
            x-on:click.outside="closeMenuFromOutside()"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="transform opacity-0 scale-95"
            x-transition:enter-end="transform opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="transform opacity-100 scale-100"
            x-transition:leave-end="transform opacity-0 scale-95"
            class="absolute z-9 w-64 rounded-md shadow-lg"
            style="display: none;"
        >
            <div data-dropdown-surface role="menu" x-bind:aria-label="menuTitle" class="rounded-xl border border-primary bg-secondary p-1" x-on:keydown="navigateMenu($event)">
                @auth
                    <template x-if="!watched">
                        <div role="none">
                            <x-menu.item role="menuitem" tabindex="-1" icon="checkmark" x-on:click="menuAction('watch')">{{ __('Mark as Watched') }}</x-menu.item>
                            <x-menu.item role="menuitem" tabindex="-1" icon="calendar_badge_clock" x-on:click="menuAction('past')">{{ __('Watched Earlier…') }}</x-menu.item>
                        </div>
                    </template>

                    <template x-if="watched">
                        <div role="none">
                            <x-menu.item role="menuitem" tabindex="-1" icon="arrow_clockwise" x-on:click="menuAction('again')">{{ __('Watched Again') }}</x-menu.item>
                            <x-menu.item role="menuitem" tabindex="-1" icon="calendar_badge_clock" x-on:click="menuAction('past')">{{ __('Add Past Viewing…') }}</x-menu.item>
                            <x-menu.item role="menuitem" tabindex="-1" icon="list_bullet_rectangle" x-on:click="menuAction('history')">{{ __('Viewing History') }}</x-menu.item>
                        </div>
                    </template>

                    <template x-if="showsRange">
                        <div role="none">
                            <x-hr class="my-1" />

                            <div role="group" x-id="['episode-menu-range']" x-bind:aria-labelledby="$id('episode-menu-range')">
                                <x-menu.heading aria-hidden="true" x-bind:id="$id('episode-menu-range')" x-text="rangeLabel"></x-menu.heading>
                                <template x-if="rangeHasUnwatched">
                                    <div role="none">
                                        <x-menu.item role="menuitem" tabindex="-1" icon="checkmark_circle" x-on:click="menuAction('through-watched')">{{ __('Mark All as Watched') }}</x-menu.item>
                                    </div>
                                </template>
                                <template x-if="rangeHasWatched">
                                    <div role="none">
                                        <x-menu.item role="menuitem" tabindex="-1" icon="xmark_circle" x-on:click="menuAction('through-unwatched')">{{ __('Mark All as Unwatched') }}</x-menu.item>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="watched">
                        <div role="none">
                            <x-hr class="my-1" />

                            <x-menu.item role="menuitem" tabindex="-1" icon="xmark" class="text-red-500" x-on:click="menuAction('unwatch')">{{ __('Mark as Unwatched') }}</x-menu.item>
                        </div>
                    </template>

                    <x-hr class="my-1" />
                @endauth

                <x-menu.submenu icon="document_on_document_fill" :label="__('Copy')" :is-menu="true">
                    <x-menu.item role="menuitem" tabindex="-1" icon="document_on_document_fill" x-on:click="menuAction('copy-title')">{{ __('Copy Title') }}</x-menu.item>
                    <x-menu.item role="menuitem" tabindex="-1" icon="document_on_document_fill" x-on:click="menuAction('copy-link')">{{ __('Copy Link') }}</x-menu.item>
                </x-menu.submenu>

                <x-menu.item role="menuitem" tabindex="-1" icon="square_and_arrow_up_fill" x-on:click="menuAction('share')">{{ __('Share') }}</x-menu.item>
            </div>
        </div>
    </template>
@endunless
@endonce

<div
    class="inline-block relative"
    x-data="episodeWatchButton({{ Js::from($watchButton) }})"
    x-on:episode-watched.window="sync($event.detail)"
    x-on:user-actions-failed.window="busy = false"
    x-on:menu-opened.window="closeMenuUnless($event)"
    x-on:episode-menu-requested.window="toggleMenuFrom($event.detail.trigger)"
    x-on:keydown.escape.window="closeMenu(true)"
>
    <x-tinted-pill-button
        color="orange"
        style="-webkit-touch-callout: none; -webkit-user-select: none; user-select: none; touch-action: manipulation;"
        :title="$viewingsCount ? __('Mark as Unwatched') : __('Mark as Watched')"
        x-ref="trigger"
        x-bind:title="watched ? {{ Js::from(__('Mark as Unwatched')) }} : {{ Js::from(__('Mark as Watched')) }}"
        x-on:pointerdown="press($event)"
        x-on:pointermove="move($event)"
        x-on:pointerup="release($event)"
        x-on:pointerleave="if (!held) cancel()"
        x-on:pointercancel="abort()"
        x-on:contextmenu="context($event)"
        x-on:keydown.enter.prevent="tap()"
        x-on:keydown.space.prevent="tap()"
        x-bind:disabled="busy"
    >
        <span class="inline-flex items-center gap-1" x-show="watched" @if (!$viewingsCount) style="display: none;" @endif>
            @svg('checkmark', 'fill-current', ['width' => 12])
            {{ __('Watched') }}
            <span x-show="count > 1" x-text="countLabel" @if ($viewingsCount < 2) style="display: none;" @endif>{{ __(':count×', ['count' => $viewingsCount]) }}</span>
        </span>

        <span x-show="!watched" @if ($viewingsCount) style="display: none;" @endif>{{ __('Mark as Watched') }}</span>
    </x-tinted-pill-button>
</div>
