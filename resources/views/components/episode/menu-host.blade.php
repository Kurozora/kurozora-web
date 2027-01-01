<div
    x-data="episodeWatchButton(JSON.parse($el.dataset.episode))"
    x-on:episode-watched.window="sync($event.detail)"
    x-on:episode-unwatch-confirm.window="confirmUnwatch($event.detail)"
    x-on:user-actions-failed.window="busy = false"
    x-on:menu-opened.window="closeMenuUnless($event)"
    x-on:episode-menu-requested.window="toggleMenuFrom($event.detail)"
    x-on:keydown.escape.window="closeMenu(true)"
    {{ $attributes }}
>
    {{ $slot }}
</div>
