<x-base-layout>
    <x-slot:title>
        {{ __('Post activity') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Quotes and reposts of this post.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Post activity') }}" />
        <meta property="og:description" content="{{ __('Quotes and reposts of this post.') }}" />
        <meta property="og:type" content="website" />
        <meta name="robots" content="noindex" />
        <link rel="canonical" href="{{ canonical_url(route('feed.activity', $feedMessage)) }}">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    <main>
        <x-feed.message-modals />

        <div class="pb-6" data-paginated="feed-activity" data-paginated-refresh-on="feed-message-reshared">
            <form id="feed-activity-form" method="get" action="{{ route('feed.activity', $feedMessage) }}" data-search-bar class="hidden">
                <input type="hidden" name="tab" value="{{ $tab === 'quotes' ? '' : $tab }}">
                <input type="hidden" name="sort" value="{{ $sort === 'recent' ? '' : $sort }}">
            </form>

            <x-back-link :url="route('feed.details', $feedMessage)" :label="__('Post')" :title="__('Post activity')" :keeps-scroll="true">
                <x-slot:actions>
                    <x-dropdown align="right" width="48">
                        <x-slot:trigger>
                            <x-square-button title="{{ __('Sort') }}">
                                @svg('arrow_up_arrow_down_circle', 'fill-current', ['width' => '18'])
                                <p class="ml-2 mr-2">{{ $sort === 'top' ? __('Top') : __('Recent') }}</p>
                            </x-square-button>
                        </x-slot:trigger>

                        <x-slot:content>
                            <button
                                class="block w-full pl-4 pr-4 pt-2 pb-2 text-primary text-xs text-center font-semibold hover:bg-tertiary focus:bg-secondary {{ $sort === 'top' ? 'text-tint' : '' }}"
                                type="button"
                                form="feed-activity-form"
                                data-search-choice="sort"
                                value="top"
                            >
                                {{ __('Top') }}
                            </button>

                            <button
                                class="block w-full pl-4 pr-4 pt-2 pb-2 text-primary text-xs text-center font-semibold hover:bg-tertiary focus:bg-secondary {{ $sort === 'recent' ? 'text-tint' : '' }}"
                                type="button"
                                form="feed-activity-form"
                                data-search-choice="sort"
                                value=""
                            >
                                {{ __('Recent') }}
                            </button>
                        </x-slot:content>
                    </x-dropdown>
                </x-slot:actions>
            </x-back-link>

            <section class="xl:safe-area-inset">
                <div class="flex pl-4 pr-4 border-b border-primary">
                    <x-underlined-tab :selected="$tab === 'quotes'" form="feed-activity-form" data-search-choice="tab" value="">{{ __('Quotes') }}</x-underlined-tab>

                    <x-underlined-tab :selected="$tab === 'reshares'" form="feed-activity-form" data-search-choice="tab" value="reshares">{{ __('Reposts') }}</x-underlined-tab>
                </div>
            </section>

            @if ($hasActivity)
                <livewire:components.feed-activity :feed-message="$feedMessage" :tab="$tab" :sort="$sort" />
            @else
                @if ($tab === 'quotes')
                    <x-empty-state icon="bubble_left_and_bubble_right_fill" :heading="__('No Quotes')" :description="__('Add your take when sharing someone else\'s post and it\'ll show up here.')">
                        @auth
                            <x-link-button class="mt-4" :href="route('feed.details', $feedMessage)" wire:navigate.hover>
                                {{ __('Quote') }}
                            </x-link-button>
                        @endauth
                    </x-empty-state>
                @else
                    <x-empty-state icon="square_and_arrow_up_on_square_fill" :heading="__('Amplify posts you like')" :description="__('Share someone else\'s post on your timeline by reposting it. When you do, it\'ll show up here.')">
                        @auth
                            <x-button
                                type="button"
                                class="mt-4"
                                x-data="{ reshared: {{ Js::from((bool) $feedMessage->isReShared) }}, busy: false }"
                                x-on:feed-message-reshared.window="if ($event.detail.id === {{ $feedMessage->id }}) { reshared = $event.detail.reshared; busy = false }"
                                x-on:user-actions-failed.window="busy = false"
                                x-on:click="busy = true; Livewire.dispatch('feed-message-reshare', { id: {{ $feedMessage->id }} })"
                                x-bind:disabled="busy"
                                x-text="reshared ? {{ Js::from(__('Undo Repost')) }} : {{ Js::from(__('Repost')) }}"
                            >
                                {{ $feedMessage->isReShared ? __('Undo Repost') : __('Repost') }}
                            </x-button>
                        @endauth
                    </x-empty-state>
                @endif
            @endif
        </div>
    </main>
</x-base-layout>
