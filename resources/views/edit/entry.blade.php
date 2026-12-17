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

                            @if (!$entry->trashed() && app(\App\Services\CatalogRefreshService::class)->isRefreshable($entry))
                                <button type="button" class="text-tint cursor-pointer hover:underline" x-on:click="$dispatch('start-entry-refresh')">{{ __('Refresh') }}</button>
                            @endif

                            @can('administer')
                                @if (!$entry->trashed())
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
                            <x-simple-link href="{{ route('profile.contributions') }}" wire:navigate>{{ __('Your Contributions') }}</x-simple-link>
                        @endcan
                    @endif
                </div>
            </x-slot:actions>
        </x-back-link>

        @if ($entry->exists)
            @if ($entry instanceof \App\Models\Season && !$entry->trashed())
                @can('edit-catalog')
                    <livewire:season.episode-renumbering :season="$entry" />
                    <livewire:season.episode-tools :season="$entry" />
                @endcan
            @endif

            @can('edit-catalog')
                @if (!$entry->trashed() && app(\App\Services\CatalogRefreshService::class)->isRefreshable($entry))
                    <livewire:edit.entry-refresh :entry="$entry" />
                @endif
            @endcan

            @can('administer')
                <livewire:edit.entry-deletion :entry="$entry" />

                @if (!$entry->trashed())
                    <livewire:edit.entry-merging :entry="$entry" />
                @endif
            @endcan
        @endif

        @if ($entry->exists && $entry->trashed())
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
                @elseif ($entry instanceof \App\Models\Person)
                    <livewire:person.edit-form :person="$entry" />
                @elseif ($entry instanceof \App\Models\Character)
                    <livewire:character.edit-form :character="$entry" />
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
