<x-base-layout>
    <x-slot:title>
        {{ $user->username }}
    </x-slot:title>

    <x-slot:description>
        {{ $user->biography }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __(':x on :y', ['x' => $user->username, 'y' => config('app.name')]) }}" />
        <meta property="og:description" content="{{ $user->biography ?? __('A community for anime fans with an extensive library of anime, manga, music, games, movies, specials, OVA, and ONA. Only on :x, the largest, free online anime, manga, game & music database in the world. Track, share and discover anime with friends.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $user->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $user->username }}" />
        <link rel="canonical" href="{{ route('profile.details', $user) }}">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])

        @if ($isOwner)
            @vite(['resources/js/image-picker.js'])
        @endif
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/emoji.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    <x-slot:appArgument>
        users/{{ $user->id }}
    </x-slot:appArgument>

    <main
        id="profile"
        @class(['min-h-screen bg-primary text-primary' => $profileTheme !== null])
        x-data="profileActions({{ Js::from(['id' => $user->id, 'blocked' => $isBlocked, 'muted' => $isMuted, 'followersCount' => $user->followers_count]) }})"
        x-on:user-blocked.window="syncBlock($event.detail)"
        x-on:user-muted.window="syncMute($event.detail)"
        x-on:followers-badge-refresh.window="syncFollowers($event.detail)"
        x-on:user-actions-failed.window="busy = false"
        x-on:catalog-mute.window="busy || toggleMute()"
    >
        @if ($profileTheme !== null)
            <style x-on:profile-theme-removed.window="$el.remove()">{!! str_replace([':root', '.app-theme'], '#profile', $profileTheme->toCSS()) !!}</style>
        @endif

        <div>
            <section class="relative">
                <x-user.banner-image :user="$user" :on-profile="true" />

                @if (auth()->check() && !$isOwner)
                    <x-catalog-more-button
                        :model="$user"
                        x-bind:data-catalog-muted="String(muted)"
                        x-bind:data-catalog-blocked="String(blocked)"
                    />
                @else
                    <x-catalog-more-button :model="$user" />
                @endif
            </section>

            <section class="relative z-10 xl:safe-area-inset">
                <div class="flex flex-col pb-4 pl-4 pr-4">
                    <div class="self-start" style="margin-top: -3rem;">
                        <x-user.profile-image :user="$user" :on-profile="true" />
                    </div>

                    <div class="flex gap-4 items-start justify-between mt-2">
                        <div class="flex flex-wrap items-center min-w-0">
                            <h1 class="max-w-full text-xl font-bold break-words">{{ $user->username }}</h1>

                            <x-user.badge-shelf :user="$user" />
                        </div>

                        <div class="flex shrink-0 gap-2">
                            @if ($isOwner)
                                <x-button x-on:click="$dispatch('open-modal', { id: 'edit-profile' })">{{ __('Edit') }}</x-button>
                            @else
                                <x-button
                                    class="bg-red-500! hover:bg-red-600!"
                                    x-on:click="$dispatch('open-modal', { id: 'block-user' })"
                                    x-bind:disabled="busy"
                                    x-show="blocked"
                                    :style="$isBlocked ? null : 'display: none;'"
                                >
                                    {{ __('Blocked') }}
                                </x-button>

                                @if (!$isBlockedBy)
                                    <div x-show="!blocked" @if ($isBlocked) style="display: none;" @endif>
                                        <x-follow-button :user="$user" :is-followed="$isFollowed" />
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>

                    <p class="text-sm text-secondary">{{ '@' . $user->slug }}</p>

                    @if (!empty($user->biography_html))
                        <div class="max-w-2xl mt-3">{!! $user->biography_html !!}</div>
                    @endif

                    <div class="flex flex-wrap gap-x-4 gap-y-1 mt-3">
                        <x-profile-information-badge href="{{ route('leaderboards.reputation') }}" wire:navigate>
                            <x-slot:title>{{ __('Reputation') }}</x-slot:title>
                            <x-slot:description>{{ number_shorten($user->reputation_count, 0, true) }}</x-slot:description>
                        </x-profile-information-badge>

                        <x-profile-information-badge href="{{ route('profile.achievements', $user) }}" wire:navigate>
                            <x-slot:title>{{ __('Achievements') }}</x-slot:title>
                            <x-slot:description>{{ number_shorten($user->achievements_count, 0, true) }}</x-slot:description>
                        </x-profile-information-badge>

                        <x-profile-information-badge href="{{ route('profile.following', $user) }}" wire:navigate>
                            <x-slot:title>{{ __('Following') }}</x-slot:title>
                            <x-slot:description>{{ number_shorten($user->following_count, 0, true) }}</x-slot:description>
                        </x-profile-information-badge>

                        <x-profile-information-badge href="{{ route('profile.followers', $user) }}" wire:navigate>
                            <x-slot:title>{{ __('Followers') }}</x-slot:title>
                            <x-slot:description><span x-text="followersLabel">{{ number_shorten($user->followers_count, 0, true) }}</span></x-slot:description>
                        </x-profile-information-badge>

                        <x-profile-information-badge href="{{ route('profile.ratings', $user) }}" wire:navigate>
                            <x-slot:title>{{ __('Reviews') }}</x-slot:title>
                            <x-slot:description>{{ number_shorten($user->media_ratings_count, 0, true) }}</x-slot:description>
                        </x-profile-information-badge>
                    </div>
                </div>
            </section>

            <section
                class="pb-6 pl-4 pr-4 mb-8 xl:safe-area-inset-scroll"
                x-show="blocked && !showBlockedPosts"
                @if (!$isBlocked) style="display: none;" @endif
            >
                <div class="max-w-2xl mx-auto">
                    <h2 class="text-2xl font-bold">{{ __('@:x is blocked', ['x' => $user->username]) }}</h2>

                    <p class="mt-2 text-sm text-secondary">{{ __('Are you sure you want to view these posts? Viewing posts won’t unblock @:x.', ['x' => $user->username]) }}</p>

                    <x-button class="mt-4" x-on:click="showBlockedPosts = true">{{ __('View posts') }}</x-button>
                </div>
            </section>

            <div
                x-show="!blocked || showBlockedPosts"
                @if ($isBlocked) style="display: none;" @endif
            >
                @if ($isBlockedBy)
                    <section class="pb-6 pl-4 pr-4 mb-8 xl:safe-area-inset-scroll">
                        <div class="max-w-2xl mx-auto">
                            <h2 class="text-2xl font-bold">{{ __('@:x has blocked you', ['x' => $user->username]) }}</h2>

                            <p class="mt-2 text-sm text-secondary">{{ __('You can view public posts from @:x, but you are blocked from engaging with them. You also cannot follow or message @:x.', ['x' => $user->username]) }}</p>
                        </div>
                    </section>
                @endif

                <section class="relative pb-6 mb-8 z-10">
                    <livewire:components.posts :user="$user" />
                </section>
            </div>
        </div>

        @auth
            @if (!$isBlockedBy)
                <div x-show="!blocked" @if ($isBlocked) style="display: none;" @endif>
                    <livewire:components.post-composer presentation="sheet" :prefill="$isOwner ? '' : '@' . $user->slug . ' '" />
                </div>
            @endif
        @endauth

        <x-feed.post-modals />

        @if ($isOwner)
            <x-dialog-modal id="edit-profile" maxWidth="lg" :is-popover="true">
                <x-slot:title>
                    {{ __('Edit Profile') }}
                </x-slot:title>

                <x-slot:description>
                    {{ __('Update your account’s profile information, such as nickname and profile image.') }}
                </x-slot:description>

                <x-slot:content>
                    <livewire:profile.update-profile-information-form />
                </x-slot:content>
            </x-dialog-modal>

            <x-image-picker.dialog />
        @endif

        @auth
            @if (!$isOwner)
                <x-dialog-modal id="block-user">
                    <x-slot:title>
                        <span x-text="blocked ? {{ Js::from(__('Unblock :x', ['x' => $user->username])) }} : {{ Js::from(__('Block :x', ['x' => $user->username])) }}">{{ $isBlocked ? __('Unblock :x', ['x' => $user->username]) : __('Block :x', ['x' => $user->username]) }}</span>
                    </x-slot:title>

                    <x-slot:content>
                        <div class="pt-4 pb-4 pl-4 pr-4">
                            <p x-text="blocked ? {{ Js::from(__('They will be able to follow you and view your posts.')) }} : {{ Js::from(__('They will be able to see your public posts, but will no longer be able to engage with them. They will also not be able to follow or message you, and you will not see notifications from them.')) }}">{{ $isBlocked ? __('They will be able to follow you and view your posts.') : __('They will be able to see your public posts, but will no longer be able to engage with them. They will also not be able to follow or message you, and you will not see notifications from them.') }}</p>
                        </div>
                    </x-slot:content>

                    <x-slot:footer>
                        <x-outlined-button x-on:click="$dispatch('close')" x-bind:disabled="busy">
                            {{ __('Cancel') }}
                        </x-outlined-button>

                        <x-button class="ml-2" x-on:click="toggleBlock()" x-bind:disabled="busy">
                            <span x-text="blocked ? {{ Js::from(__('Unblock')) }} : {{ Js::from(__('Block')) }}">{{ $isBlocked ? __('Unblock') : __('Block') }}</span>
                        </x-button>
                    </x-slot:footer>
                </x-dialog-modal>
            @endif
        @endauth
    </main>
</x-base-layout>
