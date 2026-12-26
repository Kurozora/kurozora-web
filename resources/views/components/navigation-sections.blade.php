@props(['user' => null, 'hasUnreadNotifications' => false])

<div {{ $attributes }}>
    <section class="mt-4">
        <x-sidebar-nav-link href="{{ route('home') }}" wire:navigate :active="request()->routeIs('home')">
            @svg('house', 'fill-current', ['width' => '18']) {{ __('Explore') }}
        </x-sidebar-nav-link>

        <x-sidebar-nav-link href="{{ route('schedule') }}" wire:navigate :active="request()->routeIs('schedule')">
            @svg('calendar', 'fill-current', ['width' => '18']) {{ __('Schedule') }}
        </x-sidebar-nav-link>

        <x-sidebar-nav-link href="{{ route('charts.index') }}" wire:navigate :active="request()->routeIs('charts.index')">
            @svg('chart_bar', 'fill-current', ['width' => '18']) {{ __('Charts') }}
        </x-sidebar-nav-link>

        <x-sidebar-nav-link href="{{ $user ? route('kotodama.daily') : route('kotodama.unlimited') }}" wire:navigate :active="request()->routeIs('kotodama.*')">
            @svg('gamecontroller', 'fill-current', ['width' => '18']) {{ __('Kotodama') }}
        </x-sidebar-nav-link>
    </section>

    @auth
        <section class="mt-4">
            <h2 class="pt-2 pb-2 pl-2 pr-2 text-secondary text-xs font-semibold">{{ __('Library') }}</h2>

            <x-sidebar-nav-link href="{{ route('profile.anime.library', $user) }}" wire:navigate :active="request()->routeIs('profile.anime.library')">
                @svg('tv', 'fill-current', ['width' => '18']) {{ __('Anime') }}
            </x-sidebar-nav-link>

            <x-sidebar-nav-link href="{{ route('profile.manga.library', $user) }}" wire:navigate :active="request()->routeIs('profile.manga.library')">
                @svg('book', 'fill-current', ['width' => '18']) {{ __('Manga') }}
            </x-sidebar-nav-link>

            <x-sidebar-nav-link href="{{ route('profile.games.library', $user) }}" wire:navigate :active="request()->routeIs('profile.games.library')">
                @svg('gamecontroller', 'fill-current', ['width' => '18']) {{ __('Games') }}
            </x-sidebar-nav-link>

            <div
                x-data="{ isFavoritesOpen: $persist(false).as('sidebar.favorites.open') }"
                @if (request()->routeIs('profile.*.favorites')) x-init="isFavoritesOpen = true" @endif
            >
                <button
                    type="button"
                    class="flex items-center gap-2 w-full pl-2 pr-2 pt-2 pb-2 text-base text-secondary rounded-xl cursor-pointer transition duration-150 ease-in-out hover:bg-tint-800 hover:btn-text-tinted"
                    x-on:click="isFavoritesOpen = !isFavoritesOpen"
                    x-bind:aria-expanded="isFavoritesOpen"
                >
                    @svg('heart', 'fill-current', ['width' => '18']) {{ __('Favorites') }}

                    <span class="ml-auto transform transition duration-300 ease-in-out" x-bind:class="{ 'rotate-90': isFavoritesOpen }">
                        @svg('chevron_forward', 'fill-current', ['width' => 10])
                    </span>
                </button>

                <div class="pl-4" x-show="isFavoritesOpen" x-collapse x-cloak>
                    <x-sidebar-nav-link href="{{ route('profile.anime.favorites', $user) }}" wire:navigate :active="request()->routeIs('profile.anime.favorites')">
                        @svg('tv', 'fill-current', ['width' => '18']) {{ __('Anime') }}
                    </x-sidebar-nav-link>

                    <x-sidebar-nav-link href="{{ route('profile.manga.favorites', $user) }}" wire:navigate :active="request()->routeIs('profile.manga.favorites')">
                        @svg('book', 'fill-current', ['width' => '18']) {{ __('Manga') }}
                    </x-sidebar-nav-link>

                    <x-sidebar-nav-link href="{{ route('profile.games.favorites', $user) }}" wire:navigate :active="request()->routeIs('profile.games.favorites')">
                        @svg('gamecontroller', 'fill-current', ['width' => '18']) {{ __('Games') }}
                    </x-sidebar-nav-link>
                </div>
            </div>

            <x-sidebar-nav-link href="{{ route('profile.anime.reminders', $user) }}" wire:navigate :active="request()->routeIs('profile.anime.reminders')">
                @svg('bell', 'fill-current', ['width' => '18']) {{ __('Reminders') }}
            </x-sidebar-nav-link>
        </section>
    @endauth

    <section class="mt-4">
        <x-sidebar-nav-link href="{{ route('feed.index') }}" wire:navigate :active="request()->routeIs('feed.index')">
            @svg('bubble_left_and_bubble_right', 'fill-current', ['width' => '18']) {{ __('Feed') }}
        </x-sidebar-nav-link>

        @auth
            <x-sidebar-nav-link href="{{ route('notifications.index') }}" wire:navigate data-release-reminders-ask :active="request()->routeIs('notifications.index')">
                @svg('app_badge', 'fill-current', ['width' => '18']) {{ __('Notifications') }}

                <span class="ml-auto bg-tint aspect-square rounded-full" style="width: 0.40rem;" data-nav-notification-badge @if (!$hasUnreadNotifications) hidden @endif></span>
            </x-sidebar-nav-link>
        @endauth
    </section>

    <x-navigation-browse />
</div>
