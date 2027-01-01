@props(['user' => null])

<div class="hidden md:flex grow min-w-0 items-center gap-4 h-full ml-4" data-sidebar-sections>
    <x-sidebar.explore :user="$user" row="sidebar.bar-link" />

    <x-nav-menu
        id="nav-library"
        :label="__('Library')"
        :active="request()->routeIs('up-next.*') || ($user ? request()->routeIs('profile.*.library', 'profile.*.favorites', 'profile.*.reminders') : request()->routeIs('animelist', 'mangalist', 'novellist', 'gamelist', 'liveactionlist', 'me.favorites', 'me.reminders'))"
    >
        <x-sidebar.library :user="$user" />

        <x-sidebar.pins class="mt-4" name="pages" is-section />
    </x-nav-menu>

    <x-sidebar.bar-link :title="__('Feed')" :href="route('feed.index')" :active="request()->routeIs('feed.index')" />

    <button type="button" class="invisible pt-1 text-xs font-semibold text-primary cursor-pointer" data-sidebar-done>{{ __('Done') }}</button>
</div>
