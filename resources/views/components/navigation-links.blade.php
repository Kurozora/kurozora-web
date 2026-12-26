@props(['user' => null])

<div
    class="hidden md:flex grow items-center gap-4 h-full ml-4"
    x-show="! isSearchEnabled"
    x-transition:enter="ease-out duration-150 delay-100 transform"
    x-transition:enter-start="opacity-0 scale-75"
    x-transition:enter-end="opacity-100 scale-100"
    x-transition:leave="ease-in duration-200 delay-100 transform"
    x-transition:leave-start="opacity-100 scale-100"
    x-transition:leave-end="opacity-0 scale-75"
>
    <x-nav-link href="{{ route('home') }}" wire:navigate :active="request()->routeIs('home')">{{ __('Explore') }}</x-nav-link>

    <x-nav-link href="{{ route('schedule') }}" wire:navigate :active="request()->routeIs('schedule')">{{ __('Schedule') }}</x-nav-link>

    <x-nav-link href="{{ route('charts.index') }}" wire:navigate :active="request()->routeIs('charts.index')">{{ __('Charts') }}</x-nav-link>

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

    <x-nav-menu id="nav-browse" :label="__('Browse')" :active="request()->routeIs('anime.index', 'manga.index', 'games.index', 'songs.index', 'characters.index', 'people.index', 'studios.index', 'platforms.index')">
        <x-nav-menu-item icon="tv" href="{{ route('anime.index') }}" :active="request()->routeIs('anime.index')">{{ __('Anime') }}</x-nav-menu-item>
        <x-nav-menu-item icon="book" href="{{ route('manga.index') }}" :active="request()->routeIs('manga.index')">{{ __('Manga') }}</x-nav-menu-item>
        <x-nav-menu-item icon="gamecontroller" href="{{ route('games.index') }}" :active="request()->routeIs('games.index')">{{ __('Games') }}</x-nav-menu-item>

        @if (app()->isLocal())
            <x-nav-menu-item icon="person_tv" href="#">{{ __('Live Action') }}</x-nav-menu-item>
        @endif

        <x-nav-menu-item icon="music_note" href="{{ route('songs.index') }}" :active="request()->routeIs('songs.index')">{{ __('Songs') }}</x-nav-menu-item>
        <x-nav-menu-item icon="totoro" href="{{ route('characters.index') }}" :active="request()->routeIs('characters.index')">{{ __('Characters') }}</x-nav-menu-item>
        <x-nav-menu-item icon="person" href="{{ route('people.index') }}" :active="request()->routeIs('people.index')">{{ __('People') }}</x-nav-menu-item>
        <x-nav-menu-item icon="building_2" href="{{ route('studios.index') }}" :active="request()->routeIs('studios.index')">{{ __('Studios') }}</x-nav-menu-item>

        @if (app()->isLocal())
            <x-nav-menu-item icon="tv_and_mediabox" href="{{ route('platforms.index') }}" :active="request()->routeIs('platforms.index')">{{ __('Platforms') }}</x-nav-menu-item>
        @endif
    </x-nav-menu>
</div>
