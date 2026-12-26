<section class="mt-4">
    <h2 class="pt-2 pb-2 pl-2 pr-2 text-secondary text-xs font-semibold">{{ __('Browse') }}</h2>

    <x-sidebar-nav-link href="{{ route('anime.index') }}" wire:navigate :active="request()->routeIs('anime.index')">
        @svg('tv', 'fill-current', ['width' => '18']) {{ __('Anime') }}
    </x-sidebar-nav-link>

    <x-sidebar-nav-link href="{{ route('manga.index') }}" wire:navigate :active="request()->routeIs('manga.index')">
        @svg('book', 'fill-current', ['width' => '18']) {{ __('Manga') }}
    </x-sidebar-nav-link>

    <x-sidebar-nav-link href="{{ route('games.index') }}" wire:navigate :active="request()->routeIs('games.index')">
        @svg('gamecontroller', 'fill-current', ['width' => '18']) {{ __('Games') }}
    </x-sidebar-nav-link>

    @if (app()->isLocal())
        <x-sidebar-nav-link href="#">
            @svg('person_tv', 'fill-current', ['width' => '18']) {{ __('Live Action') }}
        </x-sidebar-nav-link>
    @endif

    <x-sidebar-nav-link href="{{ route('songs.index') }}" wire:navigate :active="request()->routeIs('songs.index')">
        @svg('music_note', 'fill-current', ['width' => '18']) {{ __('Songs') }}
    </x-sidebar-nav-link>

    <x-sidebar-nav-link href="{{ route('characters.index') }}" wire:navigate :active="request()->routeIs('characters.index')">
        @svg('totoro', 'fill-current', ['width' => '18']) {{ __('Characters') }}
    </x-sidebar-nav-link>

    <x-sidebar-nav-link href="{{ route('people.index') }}" wire:navigate :active="request()->routeIs('people.index')">
        @svg('person', 'fill-current', ['width' => '18']) {{ __('People') }}
    </x-sidebar-nav-link>

    <x-sidebar-nav-link href="{{ route('studios.index') }}" wire:navigate :active="request()->routeIs('studios.index')">
        @svg('building_2', 'fill-current', ['width' => '18']) {{ __('Studios') }}
    </x-sidebar-nav-link>

    @if (app()->isLocal())
        <x-sidebar-nav-link href="{{ route('platforms.index') }}" wire:navigate :active="request()->routeIs('platforms.index')">
            @svg('tv_and_mediabox', 'fill-current', ['width' => '18']) {{ __('Platforms') }}
        </x-sidebar-nav-link>
    @endif
</section>
