@props(['user' => null])

<section {{ $attributes }}>
    <div
        class="flex items-center justify-between pt-2 pb-2 pl-2 pr-2 text-xs font-semibold select-none"
        style="-webkit-touch-callout: none;"
        tabindex="0"
        aria-haspopup="menu"
        data-sidebar-heading
    >
        <h2 class="text-secondary">{{ __('Library') }}</h2>

        <button type="button" class="invisible text-primary cursor-pointer" data-sidebar-done>{{ __('Done') }}</button>
    </div>

    <x-sidebar.pins name="library" />

    <x-sidebar.row name="up-next" :title="__('Up Next')" icon="play_circle" :href="route('up-next.episodes')" :active="request()->routeIs('up-next.*')" />

    <x-sidebar.row :title="__('Anime')" icon="tv" :href="$user ? route('profile.anime.library', $user) : route('animelist')" :active="request()->routeIs($user ? 'profile.anime.library' : 'animelist')" :count-key="\App\Enums\UserLibraryKind::Anime" />

    <x-sidebar.row :title="__('Manga')" icon="book" :href="$user ? route('profile.manga.library', $user) : route('mangalist')" :active="request()->routeIs($user ? 'profile.manga.library' : 'mangalist')" :count-key="\App\Enums\UserLibraryKind::Manga" />

    <x-sidebar.row :title="__('Novels')" icon="book_closed" :href="$user ? route('profile.novels.library', $user) : route('novellist')" :active="request()->routeIs($user ? 'profile.novels.library' : 'novellist')" :count-key="\App\Enums\UserLibraryKind::Novel" />

    <x-sidebar.row :title="__('Games')" icon="gamecontroller" :href="$user ? route('profile.games.library', $user) : route('gamelist')" :active="request()->routeIs($user ? 'profile.games.library' : 'gamelist')" :count-key="\App\Enums\UserLibraryKind::Game" />

    <x-sidebar.row name="live-action" :title="__('Live Action')" icon="film" :href="$user ? route('profile.live-action.library', $user) : route('liveactionlist')" :active="request()->routeIs($user ? 'profile.live-action.library' : 'liveactionlist')" :count-key="\App\Enums\UserLibraryKind::LiveAction" />

    <x-sidebar.row name="favorites" :title="__('Favorites')" icon="heart" :href="$user ? route('profile.anime.favorites', $user) : route('me.favorites')" :active="$user ? request()->routeIs('profile.*.favorites') : request()->routeIs('me.favorites')" />

    <x-sidebar.row name="reminders" :title="__('Reminders')" icon="bell" :href="$user ? route('profile.anime.reminders', $user) : route('me.reminders')" :active="$user ? request()->routeIs('profile.*.reminders') : request()->routeIs('me.reminders')" />
</section>
