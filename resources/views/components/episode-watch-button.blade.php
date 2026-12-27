@props(['episode', 'showsEpisodeRange' => false])

@php
    $menuConfiguration = $episode->menuConfiguration($showsEpisodeRange);
    $viewingsCount = $menuConfiguration['count'];
@endphp

<x-episode.menu-host class="inline-block relative" :data-episode="json_encode($menuConfiguration, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)">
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
</x-episode.menu-host>
