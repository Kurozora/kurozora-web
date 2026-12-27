<x-base-layout>
    <x-slot:title>
        {{ __('Feed') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discuss anime, manga, games and more. Check out the forums on :x, the world’s most active online anime and manga community.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Feed') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discuss anime, manga, games and more. Check out the forums on :x, the world’s most active online anime and manga community.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ route('feed.index') }}">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/emoji.js', 'resources/js/watch.js', 'resources/js/feed.js'])
    </x-slot:scripts>

    <x-slot:appArgument>
        feed
    </x-slot:appArgument>

    <main>
        <h1 class="sr-only">{{ __('Feed') }}</h1>

        <section class="sticky top-0 z-10 xl:safe-area-inset" data-page-header>
            <x-edge-blur height="100%" plateau="100%" solid-height="100%" />

            <nav class="relative flex pl-4 pr-4 border-b border-primary" aria-label="{{ __('Feed') }}">
                <x-underlined-tab :href="route('feed.index')" :selected="!$following" data-feed-tab="for-you">{{ __('For you') }}</x-underlined-tab>

                <x-underlined-tab :href="route('feed.index', ['tab' => 'following'])" :selected="$following" data-feed-tab="following">{{ __('Following') }}</x-underlined-tab>

                @auth
                    <a
                        class="flex items-center pl-4 pr-2 text-secondary hover:text-primary"
                        href="{{ route('feed.bookmarks') }}"
                        title="{{ __('Bookmarks') }}"
                        wire:navigate
                    >
                        @svg('bookmark', 'fill-current', ['width' => '18', 'aria-hidden' => 'true'])
                        <span class="sr-only">{{ __('Bookmarks') }}</span>
                    </a>
                @endauth
            </nav>
        </section>

        <div class="pb-6 xl:safe-area-inset">
            <section class="pt-4 pl-4 pr-4" data-composer-section>
                <div class="flex flex-col gap-2 w-full">
                    <livewire:components.post-composer />

{{--                    <x-textarea wire:model.live.debounce.500ms="message" :autoresize="true" />--}}

{{--                    @if ($linkPreview)--}}
{{--                        <div class="mt-4 border rounded-sm p-3">--}}
{{--                            @if ($linkPreview->embed_html)--}}
{{--                                {!! $linkPreview->embed_html !!}--}}
{{--                            @else--}}
{{--                                <div>--}}
{{--                                    <p class="text-sm text-secondary">{{ $linkPreview->provider }}</p><br>--}}
{{--                                    <p class="text-primary">{{ $linkPreview->title }}</p><br>--}}
{{--                                    <p class="text-sm text-secondary line-clamp-2">{!! nl2br(e($linkPreview->description)) !!}</p><br>--}}
{{--                                    @if ($linkPreview->media_url)--}}
{{--                                        <img src="{{ $linkPreview->media_url }}" class="mt-2 rounded-sm max-w-2xl" />--}}
{{--                                    @endif--}}
{{--                                </div>--}}
{{--                            @endif--}}
{{--                        </div>--}}
{{--                    @endif--}}

{{--                    <div class="flex justify-end">--}}
{{--                        <x-tinted-pill-button--}}
{{--                            :color="'orange'"--}}
{{--                            title="{{ __('Post') }}"--}}
{{--                            wire:loading.attr="disabled"--}}
{{--                        >--}}
{{--                            {{ __('Post') }}--}}
{{--                        </x-tinted-pill-button>--}}
{{--                    </div>--}}
                </div>
            </section>

            <x-feed.trending-hashtags :hashtags="$trendingHashtags" />

            <section class="border-t border-primary {{ $trendingHashtags === [] ? 'mt-4' : '' }}">
                <x-feed.post-list :deferred="$following" />

                @auth
                    <x-feed.post-list :following="true" :deferred="!$following" />
                @else
                    <div data-feed-list="following" @if (!$following) hidden @endif>
                        <x-empty-state class="pl-4 pr-4" :heading="__('Following')" :description="__('Sign in to see posts from the people you follow.')" :inset="false">
                            <x-link-button class="mt-4" :href="route('sign-in')" wire:navigate>
                                {{ __('Sign In') }}
                            </x-link-button>
                        </x-empty-state>
                    </div>
                @endauth
            </section>
        </div>

        <x-feed.post-modals />
    </main>
</x-base-layout>
