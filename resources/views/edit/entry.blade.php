@php
    $isTrashed = method_exists($entry, 'trashed') && $entry->trashed();
@endphp

<x-base-layout>
    <x-slot:title>
        {{ $pageTitle }}
    </x-slot:title>

    <x-slot:description>
        {{ $pageTitle }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:scripts>
        @vite(['resources/js/title-editor.js'])

        @can('administer')
            @include('profile.settings.partials.account-scripts')
        @endcan
    </x-slot:scripts>

    <main>
        <x-back-link
            :url="$backURL"
            :label="$backLabel"
            :title="$entry->exists ? __('Edit') : __('New')"
        >
            <x-slot:actions>
                <div class="flex gap-4 text-sm">
                    @if ($entry->exists)
                        @can('edit-catalog')
                            <x-simple-link href="{{ $historyURL }}" wire:navigate>{{ __('History') }}</x-simple-link>
                            <x-simple-link href="{{ $locksURL }}" wire:navigate>{{ __('Locks') }}</x-simple-link>

                            @if (!$isTrashed && app(\App\Services\CatalogRefreshService::class)->isRefreshable($entry))
                                <button type="button" class="text-tint cursor-pointer hover:underline" x-on:click="$dispatch('start-entry-refresh')">{{ __('Refresh') }}</button>
                            @endif

                            @can('administer')
                                @if (!$isTrashed && \App\Support\EntryPresentation::isRemovable($entry))
                                    <div
                                        class="flex gap-4"
                                        @if ($isRemovalPending) style="display: none;" @endif
                                        x-data="{ isPending: @js($isRemovalPending) }"
                                        x-show="!isPending"
                                        x-on:entry-removal-changed.window="isPending = $event.detail.isPending"
                                    >
                                        <button type="button" class="text-tint cursor-pointer hover:underline" x-on:click="$dispatch('start-entry-merge')">{{ __('Merge') }}</button>
                                        <button type="button" class="text-red-500 cursor-pointer hover:underline" x-on:click="$dispatch('start-entry-deletion')">{{ __('Delete') }}</button>
                                    </div>
                                @endif
                            @endcan
                        @else
                            <x-simple-link href="{{ route('profile.settings.contributions.yours') }}" wire:navigate>{{ __('Your Contributions') }}</x-simple-link>
                        @endcan
                    @endif
                </div>
            </x-slot:actions>
        </x-back-link>

        @if ($entry->exists)
            @if ($entry instanceof \App\Models\Season && !$isTrashed)
                @can('edit-catalog')
                    <livewire:season.episode-renumbering :season="$entry" />
                    <livewire:season.episode-tools :season="$entry" />
                @endcan
            @endif

            @can('edit-catalog')
                @if (!$isTrashed && app(\App\Services\CatalogRefreshService::class)->isRefreshable($entry))
                    <livewire:edit.entry-refresh :entry="$entry" />
                @endif
            @endcan

            @can('administer')
                @if (\App\Support\EntryPresentation::isRemovable($entry))
                    <livewire:edit.entry-deletion :entry="$entry" />

                    @if (!$isTrashed)
                        <livewire:edit.entry-merging :entry="$entry" />
                    @endif
                @endif
            @endcan
        @endif

        @if ($entry->exists && $isTrashed)
            @cannot('administer')
                <div class="xl:safe-area-inset">
                    <p class="mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">{{ __('This was deleted and is hidden everywhere.') }}</p>
                </div>
            @endcannot
        @else
            <div class="xl:safe-area-inset">
                @if ($entry instanceof \App\Models\Anime)
                    <livewire:anime.edit-form :anime="$entry" />
                @elseif ($entry instanceof \App\Models\Manga)
                    <livewire:manga.edit-form :manga="$entry" />
                @elseif ($entry instanceof \App\Models\Game)
                    <livewire:game.edit-form :game="$entry" />
                @elseif ($entry instanceof \App\Models\LiveAction)
                    <livewire:live-action.edit-form :live-action="$entry" />
                @elseif ($entry instanceof \App\Models\Person)
                    <livewire:person.edit-form :person="$entry" />
                @elseif ($entry instanceof \App\Models\Character)
                    <livewire:character.edit-form :character="$entry" />
                @elseif ($entry instanceof \App\Models\Studio)
                    <livewire:studio.edit-form :studio="$entry" />
                @elseif ($entry instanceof \App\Models\Genre)
                    <livewire:genre.edit-form :genre="$entry" />
                @elseif ($entry instanceof \App\Models\Theme)
                    <livewire:theme.edit-form :theme="$entry" />
                @elseif ($entry instanceof \App\Models\Tag)
                    <livewire:tag.edit-form :tag="$entry" />
                @elseif ($entry instanceof \App\Models\Franchise)
                    <livewire:franchise.edit-form :franchise="$entry" />
                @elseif ($entry instanceof \App\Models\Player)
                    <livewire:player.edit-form :player="$entry" />
                @elseif ($entry instanceof \App\Models\Provider)
                    <livewire:provider.edit-form :provider="$entry" />
                @elseif ($entry instanceof \App\Models\Platform)
                    <livewire:platform.edit-form :platform="$entry" />
                @elseif ($entry instanceof \App\Models\Song)
                    <livewire:song.edit-form :song="$entry" />
                @elseif ($entry instanceof \App\Models\Volume)
                    @if ($entry->exists)
                        <livewire:volume.edit-form :volume="$entry" />
                    @else
                        <livewire:volume.edit-form :manga="$parent" />
                    @endif
                @elseif ($entry instanceof \App\Models\Chapter)
                    @if ($entry->exists)
                        <livewire:chapter.edit-form :chapter="$entry" />
                    @else
                        <livewire:chapter.edit-form :manga="$parent" :volume="$parentVolume ?? null" />
                    @endif
                @elseif ($entry instanceof \App\Models\Season)
                    @if ($entry->exists)
                        <livewire:season.edit-form :season="$entry" />
                    @else
                        <livewire:season.edit-form :anime="$parent" />
                    @endif
                @else
                    @if ($entry->exists)
                        <livewire:episode.edit-form :episode="$entry" />
                    @else
                        <livewire:episode.edit-form :season="$parent" />
                    @endif
                @endif
            </div>
        @endif
    </main>
</x-base-layout>
