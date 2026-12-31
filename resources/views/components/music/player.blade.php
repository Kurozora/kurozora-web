<div
    data-music-player
    data-music-song
    data-share-kind="{{ \App\Enums\ShareCardKind::Song }}"
    class="fixed inset-x-0 bottom-0 z-40 pb-4 pointer-events-none translate-y-full opacity-0 transition-[transform,opacity] duration-300 ease-out xl:safe-area-inset"
>
    <div class="pointer-events-auto mx-auto flex max-w-md items-center gap-3 pt-2 pr-2 pb-2 pl-2 rounded-3xl border border-primary bg-blur backdrop-blur-sm shadow-lg" style="width: calc(100% - 2rem);">
        <button type="button" data-music-player-lyrics class="flex min-w-0 flex-1 items-center gap-3 text-left">
            <span class="relative block h-11 w-11 shrink-0 overflow-hidden rounded-lg">
                <img
                    data-music-player-artwork
                    class="h-full w-full object-cover bg-secondary"
                    width="96" height="96" alt=""
                    src="{{ asset('images/placeholders/music_album.webp') }}"
                >

                <span class="absolute inset-0 rounded-lg border border-solid border-black/20"></span>
            </span>

            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                <span data-music-player-title class="text-xs font-bold leading-tight"></span>
                <span data-music-player-artist class="text-[11px] leading-tight text-secondary"></span>
            </span>
        </button>

        <button
            type="button"
            data-music-play
            class="flex h-11 w-11 shrink-0 items-center justify-center"
            title="{{ __('Play') }}"
        >
            <span data-music-icon="play" class="inline-flex">@svg('play_fill', 'fill-current', ['width' => 20])</span>
            <span data-music-icon="pause" hidden class="inline-flex">@svg('pause_fill', 'fill-current', ['width' => 20])</span>
        </button>

        <x-dropdown id="music-player-menu" align="top" width="64" :overflow="false" contentClasses="bg-secondary p-1" :auto-placement="true">
            <x-slot:trigger>
                <button
                    type="button"
                    class="flex h-11 w-11 shrink-0 items-center justify-center"
                    title="{{ __('More Settings') }}"
                >
                    @svg('ellipsis', 'fill-current', ['width' => 20])
                </button>
            </x-slot:trigger>

            <x-slot:content>
                <x-menu.music />

                <x-menu.section>
                    <x-menu.submenu icon="document_on_document_fill" :label="__('Copy')">
                        <x-menu.item icon="document_on_document_fill" data-music-copy data-music-copy-title>{{ __('Copy Title') }}</x-menu.item>
                        <x-menu.item icon="document_on_document_fill" data-music-copy data-music-copy-link>{{ __('Copy Link') }}</x-menu.item>
                    </x-menu.submenu>

                    <x-menu.item icon="square_and_arrow_up_fill" data-music-share>{{ __('Share') }}</x-menu.item>
                </x-menu.section>
            </x-slot:content>
        </x-dropdown>
    </div>
</div>
