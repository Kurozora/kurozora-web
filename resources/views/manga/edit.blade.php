<x-base-layout>
    <x-slot:title>
        {{ __('Edit :x', ['x' => $manga->title]) }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Edit :x', ['x' => $manga->title]) }}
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
            :url="route('manga.details', $manga)"
            :label="$manga->title"
            :title="__('Edit')"
        >
            <x-slot:actions>
                <div class="flex gap-4 text-sm">
                    @can('edit-catalog')
                        <x-simple-link href="{{ route('manga.history', $manga) }}" wire:navigate>{{ __('History') }}</x-simple-link>
                        <x-simple-link href="{{ route('manga.locks', $manga) }}" wire:navigate>{{ __('Locks') }}</x-simple-link>

                        @if (!$manga->trashed())
                            <button type="button" class="text-tint cursor-pointer hover:underline" x-on:click="$dispatch('start-entry-refresh')">{{ __('Refresh') }}</button>
                        @endif

                        @can('administer')
                            @if (!$manga->trashed())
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
                </div>
            </x-slot:actions>
        </x-back-link>

        @can('edit-catalog')
            @if (!$manga->trashed())
                <livewire:edit.entry-refresh :entry="$manga" />
            @endif
        @endcan

        @can('administer')
            <livewire:edit.entry-deletion :entry="$manga" />

            @if (!$manga->trashed())
                <livewire:edit.entry-merging :entry="$manga" />
            @endif
        @endcan

        @if ($manga->trashed())
            @cannot('administer')
                <div class="xl:safe-area-inset">
                    <p class="mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">{{ __('This was deleted and is hidden everywhere.') }}</p>
                </div>
            @endcannot
        @else
            <div class="xl:safe-area-inset">
                <livewire:manga.edit-form :manga="$manga" />
            </div>
        @endif
    </main>
</x-base-layout>
