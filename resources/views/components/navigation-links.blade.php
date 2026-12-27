@props(['user' => null])

<div
    class="hidden md:flex grow items-center gap-4 h-full ml-4"
>
    <x-nav-link href="{{ route('home') }}" wire:navigate :active="request()->routeIs('home')">{{ __('Explore') }}</x-nav-link>

    <x-nav-link href="{{ $user ? route('kotodama.daily') : route('kotodama.unlimited') }}" wire:navigate :active="request()->routeIs('kotodama.*')">{{ __('Kotodama') }}</x-nav-link>

    <x-nav-menu id="nav-library" :label="__('Library')" :active="$user ? request()->routeIs('profile.*.library', 'profile.*.favorites', 'profile.*.reminders') : request()->routeIs('animelist', 'mangalist', 'gamelist', 'me.favorites', 'me.reminders')">
        <x-nav-menu-item icon="tv" href="{{ $user ? route('profile.anime.library', $user) : route('animelist') }}" :active="request()->routeIs($user ? 'profile.anime.library' : 'animelist')">{{ __('Anime') }}</x-nav-menu-item>
        <x-nav-menu-item icon="book" href="{{ $user ? route('profile.manga.library', $user) : route('mangalist') }}" :active="request()->routeIs($user ? 'profile.manga.library' : 'mangalist')">{{ __('Manga') }}</x-nav-menu-item>
        <x-nav-menu-item icon="gamecontroller" href="{{ $user ? route('profile.games.library', $user) : route('gamelist') }}" :active="request()->routeIs($user ? 'profile.games.library' : 'gamelist')">{{ __('Games') }}</x-nav-menu-item>

        <x-hr class="my-1" />

        @if ($user)
            <x-menu.heading>{{ __('Favorites') }}</x-menu.heading>
            <x-nav-menu-item icon="tv" href="{{ route('profile.anime.favorites', $user) }}" :active="request()->routeIs('profile.anime.favorites')">{{ __('Anime') }}</x-nav-menu-item>
            <x-nav-menu-item icon="book" href="{{ route('profile.manga.favorites', $user) }}" :active="request()->routeIs('profile.manga.favorites')">{{ __('Manga') }}</x-nav-menu-item>
            <x-nav-menu-item icon="gamecontroller" href="{{ route('profile.games.favorites', $user) }}" :active="request()->routeIs('profile.games.favorites')">{{ __('Games') }}</x-nav-menu-item>

            <x-hr class="my-1" />
        @else
            <x-nav-menu-item icon="heart" href="{{ route('me.favorites') }}" :active="request()->routeIs('me.favorites')">{{ __('Favorites') }}</x-nav-menu-item>
        @endif

        <x-nav-menu-item icon="bell" href="{{ $user ? route('profile.anime.reminders', $user) : route('me.reminders') }}" :active="$user ? request()->routeIs('profile.anime.reminders') : request()->routeIs('me.reminders')">{{ __('Reminders') }}</x-nav-menu-item>
    </x-nav-menu>

    <x-nav-link href="{{ route('feed.index') }}" wire:navigate :active="request()->routeIs('feed.index')">{{ __('Feed') }}</x-nav-link>
</div>
