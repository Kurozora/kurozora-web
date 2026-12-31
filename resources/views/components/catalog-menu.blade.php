@php
    use App\Enums\SidebarPinKind;
    use App\Enums\UserLibraryStatus;

    $statuses = [
        SidebarPinKind::Anime => UserLibraryStatus::asAnimeSelectArray(),
        SidebarPinKind::Manga => UserLibraryStatus::asMangaSelectArray(),
        SidebarPinKind::Game => UserLibraryStatus::asGameSelectArray(),
        SidebarPinKind::LiveAction => UserLibraryStatus::asAnimeSelectArray(),
    ];
    $editUrls = [
        SidebarPinKind::Anime => route('anime.edit', '__key__', false),
        SidebarPinKind::Manga => route('manga.edit', '__key__', false),
        SidebarPinKind::Game => route('games.edit', '__key__', false),
        SidebarPinKind::LiveAction => route('live-action.edit', '__key__', false),
        SidebarPinKind::Character => route('characters.edit', '__key__', false),
        SidebarPinKind::Person => route('people.edit', '__key__', false),
        SidebarPinKind::Studio => route('studios.edit', '__key__', false),
        SidebarPinKind::Song => route('songs.edit', '__key__', false),
    ];

    if (auth()->user()?->can('edit-catalog')) {
        $editUrls[SidebarPinKind::Genre] = route('genres.edit', '__key__', false);
        $editUrls[SidebarPinKind::Theme] = route('themes.edit', '__key__', false);
    }

    [$titlePinKinds, $pagePinKinds] = collect(SidebarPinKind::getInstances())
        ->reject(fn (SidebarPinKind $pinKind) => $pinKind->is(SidebarPinKind::Episode))
        ->partition(fn (SidebarPinKind $pinKind) => $pinKind->libraryKind() !== null);
@endphp

<x-menu.panel :label="__('More')" data-sidebar-menu="item" data-music-song>
    <x-menu.music :data-sidebar-kind="SidebarPinKind::Song" />

    <x-menu.section>
        @foreach ($statuses as $kind => $kindStatuses)
            <x-menu.submenu
                :label="__('Library')"
                :states="[
                    ['when' => 'untracked', 'icon' => 'plus', 'label' => __('Add to Library')],
                    ['when' => 'tracked', 'icon' => 'arrow_left_arrow_right', 'label' => __('Update Library Status')],
                ]"
                is-menu
                data-sidebar-kind="{{ $kind }}"
            >
                @foreach ($kindStatuses as $status => $title)
                    <x-menu.item role="menuitemradio" data-sidebar-action="update-status" data-sidebar-status="{{ $status }}">
                        <span class="flex items-center justify-between gap-2">
                            {{ __($title) }}
                            <span class="invisible" data-sidebar-check>@svg('checkmark', 'fill-current', ['width' => 10])</span>
                        </span>
                    </x-menu.item>
                @endforeach
            </x-menu.submenu>
        @endforeach

        @auth
            <x-menu.item role="menuitem" icon="eye_fill" data-sidebar-action="hide" data-sidebar-when="visible">{{ __('Hide from Public') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="eye_slash_fill" data-sidebar-action="show" data-sidebar-when="concealed">{{ __('Show to Public') }}</x-menu.item>
        @endauth

        <x-menu.pins :kinds="$titlePinKinds" />
    </x-menu.section>

    <x-menu.section>
        <x-menu.item role="menuitem" icon="rectangle_stack" data-sidebar-kind="{{ SidebarPinKind::User }}" data-sidebar-action="open" data-catalog-destination="{{ route('profile.anime.library', '__key__', false) }}">{{ __('Library') }}</x-menu.item>
        <x-menu.item role="menuitem" icon="heart_circle" data-sidebar-kind="{{ SidebarPinKind::User }}" data-sidebar-action="open" data-catalog-destination="{{ route('profile.anime.favorites', '__key__', false) }}">{{ __('Favorites') }}</x-menu.item>

        @auth
            <x-menu.item role="menuitem" icon="bell_circle" data-sidebar-when="own" data-sidebar-action="open" data-catalog-destination="{{ route('profile.anime.reminders', '__key__', false) }}">{{ __('Reminders') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="gear" data-sidebar-when="own" href="{{ route('profile.settings') }}" :new-tab="false" wire:navigate data-settings-open>{{ __('Settings') }}</x-menu.item>

            <x-menu.item role="menuitem" icon="speaker_slash" data-sidebar-action="mute" data-sidebar-when="audible">{{ __('Mute') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="speaker_wave_2" data-sidebar-action="mute" data-sidebar-when="muted">{{ __('Unmute') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="xmark_shield" data-sidebar-action="block" data-sidebar-when="unblocked">{{ __('Block') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="checkmark_shield" data-sidebar-action="block" data-sidebar-when="blocked">{{ __('Unblock') }}</x-menu.item>
        @endauth

        <x-menu.pins :kinds="$pagePinKinds" />

        <x-menu.submenu icon="document_on_document_fill" :label="__('Copy')" is-menu data-sidebar-when="copyable">
            <x-menu.item role="menuitem" icon="document_on_document_fill" data-sidebar-action="copy-title" data-sidebar-when="titled">{{ __('Copy Title') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="document_on_document_fill" data-sidebar-action="copy-title" data-sidebar-when="named">{{ __('Name') }}</x-menu.item>
            <x-menu.item role="menuitem" icon="document_on_document_fill" data-sidebar-action="copy-link">{{ __('Copy Link') }}</x-menu.item>
        </x-menu.submenu>

        <x-menu.item role="menuitem" icon="square_and_arrow_up_fill" data-sidebar-action="share" data-sidebar-when="shareable">{{ __('Share') }}</x-menu.item>
    </x-menu.section>

    @can('contribute')
        <x-menu.section>
            @foreach ($editUrls as $kind => $editUrl)
                <x-menu.item role="menuitem" icon="person_and_pencil_and_ruler_fill" data-sidebar-kind="{{ $kind }}" data-sidebar-action="open" data-catalog-destination="{{ $editUrl }}">{{ __('Suggest an Edit') }}</x-menu.item>
            @endforeach
        </x-menu.section>
    @endcan

    <x-menu.section>
        <x-menu.item class="text-red-500" role="menuitem" icon="minus_circle" data-sidebar-action="update-status" data-sidebar-status="-1" data-sidebar-when="tracked">{{ __('Remove from Library') }}</x-menu.item>
    </x-menu.section>
</x-menu.panel>
