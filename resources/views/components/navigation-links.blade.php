@props(['user' => null])

<div
    class="hidden md:flex grow items-center gap-4 h-full ml-4"
>
    <x-nav-link href="{{ route('home') }}" wire:navigate :active="request()->routeIs('home')">{{ __('Explore') }}</x-nav-link>

    <x-nav-link href="{{ $user ? route('kotodama.daily') : route('kotodama.unlimited') }}" wire:navigate :active="request()->routeIs('kotodama.*')">{{ __('Kotodama') }}</x-nav-link>

    @auth
        <x-nav-menu id="nav-library" :label="__('Library')" :active="request()->routeIs('profile.*.library', 'profile.*.favorites', 'profile.*.reminders')">
            <x-nav-menu-item icon="tv" href="{{ route('profile.anime.library', $user) }}" :active="request()->routeIs('profile.anime.library')">{{ __('Anime') }}</x-nav-menu-item>
            <x-nav-menu-item icon="book" href="{{ route('profile.manga.library', $user) }}" :active="request()->routeIs('profile.manga.library')">{{ __('Manga') }}</x-nav-menu-item>
            <x-nav-menu-item icon="gamecontroller" href="{{ route('profile.games.library', $user) }}" :active="request()->routeIs('profile.games.library')">{{ __('Games') }}</x-nav-menu-item>

            <x-hr class="my-1" />

            <x-menu.heading>{{ __('Favorites') }}</x-menu.heading>
            <x-nav-menu-item icon="tv" href="{{ route('profile.anime.favorites', $user) }}" :active="request()->routeIs('profile.anime.favorites')">{{ __('Anime') }}</x-nav-menu-item>
            <x-nav-menu-item icon="book" href="{{ route('profile.manga.favorites', $user) }}" :active="request()->routeIs('profile.manga.favorites')">{{ __('Manga') }}</x-nav-menu-item>
            <x-nav-menu-item icon="gamecontroller" href="{{ route('profile.games.favorites', $user) }}" :active="request()->routeIs('profile.games.favorites')">{{ __('Games') }}</x-nav-menu-item>

            <x-hr class="my-1" />

            <x-nav-menu-item icon="bell" href="{{ route('profile.anime.reminders', $user) }}" :active="request()->routeIs('profile.anime.reminders')">{{ __('Reminders') }}</x-nav-menu-item>
        </x-nav-menu>
    @endauth

    <x-nav-link href="{{ route('feed.index') }}" wire:navigate :active="request()->routeIs('feed.index')">{{ __('Feed') }}</x-nav-link>
</div>
