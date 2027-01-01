@props(['user', 'kind', 'display', 'viewMode', 'statuses', 'shareUrl'])

@php
    use App\Enums\LibraryLayout;
    use App\Enums\LibraryTitleVisibility;
    use App\Enums\LibraryViewMode;
    use App\Enums\UserLibraryKind;
    use App\Enums\UserLibraryStatus;
    use App\Services\SidebarPinService;

    $isOwner = $display->isOwner;
    $favoritesURL = match ($kind) {
        UserLibraryKind::Manga => route('profile.manga.favorites', $user),
        UserLibraryKind::Novel => route('profile.novels.favorites', $user),
        UserLibraryKind::Game => route('profile.games.favorites', $user),
        UserLibraryKind::LiveAction => route('profile.live-action.favorites', $user),
        default => route('profile.anime.favorites', $user),
    };
    $remindersURL = match ($kind) {
        UserLibraryKind::LiveAction => route('profile.live-action.reminders', $user),
        default => route('profile.anime.reminders', $user),
    };
@endphp

<x-dropdown id="library-menu" width="64" :overflow="false" :auto-placement="true">
    <x-slot:trigger>
        <x-square-button title="{{ __('More') }}" aria-label="{{ __('More') }}" aria-haspopup="menu">
            @svg('ellipsis_circle', 'fill-current', ['width' => '28'])
        </x-square-button>
    </x-slot:trigger>

    <x-slot:content>
        <div class="p-1" role="menu" aria-label="{{ __('More') }}" data-library-menu>
            @if ($isOwner)
                <div role="none" data-library-edit>
                    <x-menu.item role="menuitem" icon="checkmark_circle" data-library-select>{{ __('Edit') }}</x-menu.item>
                    <x-hr class="my-1" />
                </div>
            @endif

            <p class="pl-2 pr-2 pt-1.5 pb-1 text-xs text-secondary">{{ __('View As') }}</p>

            @foreach (LibraryViewMode::getInstances() as $mode)
                <x-library.option :icon="$mode->symbol()" :label="$mode->label()" :is-selected="$viewMode->is($mode)" data-library-view-mode="{{ $mode->value }}" />
            @endforeach

            <x-hr class="my-1" />

            @foreach (LibraryLayout::menuOrder() as $layout)
                <x-library.option :icon="$layout->symbol()" :label="$layout->label()" :is-selected="$display->layout->is($layout)" data-library-layout="{{ $layout->value }}" />
            @endforeach

            <x-hr class="my-1" />

            @if ($isOwner)
                <x-menu.submenu icon="pin" :label="__('Pin Library')" is-menu>
                    @foreach ($statuses as $status => $title)
                        <x-menu.item
                            role="menuitemcheckbox"
                            data-sidebar-pin-button="{{ json_encode(app(SidebarPinService::class)->libraryPin($user, $kind . '.' . $status), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"
                            data-sidebar-pin-label="{{ __($title) }}"
                            data-sidebar-unpin-label="{{ __($title) }}"
                        >
                            <span class="flex items-center gap-2">
                                <span class="shrink-0" style="width: 12px; height: 12px;">
                                    <span data-sidebar-pinned-icon hidden>@svg('checkmark', 'fill-current', ['width' => 12])</span>
                                    <span data-sidebar-unpinned-icon></span>
                                </span>
                                <span class="shrink-0">@svg(UserLibraryStatus::symbol($kind, $status), 'fill-current', ['width' => 12])</span>
                                {{ __($title) }}
                            </span>
                        </x-menu.item>
                    @endforeach
                </x-menu.submenu>
            @endif

            <div role="none" data-library-options="{{ LibraryLayout::Table }}" @if ($display->layout->isNot(LibraryLayout::Table)) hidden @endif>
                <x-menu.submenu icon="slider_horizontal_3" :label="__('View Options')" is-menu>
                    <div data-keeps-menu-open>
                        <x-library.option role="menuitemcheckbox" icon="photo" :label="__('Show Poster')" :is-selected="$display->showsPoster" data-library-poster />
                        <x-hr class="my-1" />

                        @foreach ($display->columnRules() as $rule)
                            @continue($rule['id'] === \App\Enums\LibraryColumn::Title)

                            <x-library.option
                                role="menuitemcheckbox"
                                :label="\App\Enums\LibraryColumn::fromValue($rule['id'])->label()"
                                :is-selected="!$display->columns[$rule['id']]['isHidden']"
                                data-library-column-toggle="{{ $rule['id'] }}"
                                :hidden="$display->showsPoster && $rule['isBesidePoster']"
                            />
                        @endforeach
                    </div>

                    <x-hr class="my-1" />
                    <x-menu.item class="text-red-500" role="menuitem" icon="arrow_uturn_backward" data-library-reset>{{ __('Reset to Default') }}</x-menu.item>
                </x-menu.submenu>
            </div>

            <div role="none" data-library-options="{{ LibraryLayout::Compact }}" @if ($display->layout->isNot(LibraryLayout::Compact)) hidden @endif>
                <x-menu.submenu icon="slider_horizontal_3" :label="__('View Options')" is-menu>
                    @foreach (LibraryTitleVisibility::getInstances() as $titleVisibility)
                        <x-library.option
                            :icon="$titleVisibility->symbol()"
                            :label="$titleVisibility->label()"
                            :subtitle="$titleVisibility->subtitle()"
                            :is-selected="$display->titleVisibility->is($titleVisibility)"
                            data-library-titles="{{ $titleVisibility->value }}"
                        />
                    @endforeach
                </x-menu.submenu>
            </div>

            <div role="none" @unless ($isOwner) data-library-options="{{ LibraryLayout::Table }} {{ LibraryLayout::Compact }}" @if ($display->layout->in([LibraryLayout::Detailed, LibraryLayout::List])) hidden @endif @endunless>
                <x-hr class="my-1" />
            </div>

            <x-menu.item role="menuitem" icon="heart_circle" :href="$favoritesURL" :new-tab="false" wire:navigate data-navigation-link>{{ __('Favorites') }}</x-menu.item>

            @if ($isOwner)
                <x-menu.item role="menuitem" icon="bell_circle" :href="$remindersURL" :new-tab="false" wire:navigate data-navigation-link>{{ __('Reminders') }}</x-menu.item>
                <x-menu.item role="menuitem" icon="book_closed_circle" :href="route('journal.index')" :new-tab="false" wire:navigate data-navigation-link>{{ __('Journal') }}</x-menu.item>
            @endif

            <x-menu.item
                role="menuitem"
                icon="square_and_arrow_up_fill"
                data-needs-connection
                data-library-share="{{ $shareUrl }}"
                data-library-share-item="{{ \App\Enums\ShareCardKind::Library . '.' . $user->slug }}"
                data-library-share-kind="{{ $kind instanceof \App\Enums\UserLibraryKind ? $kind->value : $kind }}"
                data-library-share-title="{{ __('Check out :x’s library via @KurozoraApp', ['x' => $user->username]) }}"
            >{{ __('Share') }}</x-menu.item>
        </div>
    </x-slot:content>
</x-dropdown>
