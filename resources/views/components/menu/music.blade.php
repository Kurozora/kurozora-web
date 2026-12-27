<x-menu.section {{ $attributes }}>
    <x-menu.item data-music-play data-sidebar-when="playable">
        <span data-music-icon="play" class="inline-flex items-center gap-2">
            <span class="shrink-0">@svg('play_fill', 'fill-current', ['width' => 12])</span>
            {{ __('Play') }}
        </span>
        <span data-music-icon="pause" hidden class="inline-flex items-center gap-2">
            <span class="shrink-0">@svg('pause_fill', 'fill-current', ['width' => 12])</span>
            {{ __('Pause') }}
        </span>
    </x-menu.item>
</x-menu.section>

<x-menu.section {{ $attributes }}>
    <x-menu.item icon="plus" data-music-add hidden>{{ __('Add to Apple Music') }}</x-menu.item>
    <x-menu.item icon="checkmark" data-music-added hidden>{{ __('In Apple Music Library') }}</x-menu.item>
</x-menu.section>

<x-menu.section {{ $attributes }}>
    <x-menu.item icon="music_note" data-music-goto data-sidebar-when="elsewhere">{{ __('Go to Song') }}</x-menu.item>

    <x-menu.submenu icon="arrow_up_forward" :label="__('View on')" data-music-services hidden>
        <x-menu.item icon="music_smile_circle_fill" href="#" data-music-service="amazon" hidden>{{ __('View on Amazon Music') }}</x-menu.item>
        <x-menu.item icon="music_note_circle_fill" href="#" data-music-service="appleMusic" hidden>{{ __('View on Apple Music') }}</x-menu.item>
        <x-menu.item icon="music_waveform_circle_fill" href="#" data-music-service="deezer" hidden>{{ __('View on Deezer') }}</x-menu.item>
        <x-menu.item icon="wave_3_up_circle_fill" href="#" data-music-service="spotify" hidden>{{ __('View on Spotify') }}</x-menu.item>
        <x-menu.item icon="play_circle_circle_fill" href="#" data-music-service="youtube" hidden>{{ __('View on Youtube Music') }}</x-menu.item>
    </x-menu.submenu>
</x-menu.section>
