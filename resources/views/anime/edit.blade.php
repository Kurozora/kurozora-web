<x-base-layout>
    <x-slot:title>
        {{ __('Edit :x', ['x' => $anime->title]) }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Edit :x', ['x' => $anime->title]) }}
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
            :url="route('anime.details', $anime)"
            :label="$anime->title"
            :title="__('Edit')"
        >
            <x-slot:actions>
                <div class="flex gap-4 text-sm">
                    @can('edit-catalog')
                        <x-simple-link href="{{ route('anime.history', $anime) }}" wire:navigate>{{ __('History') }}</x-simple-link>
                        <x-simple-link href="{{ route('anime.locks', $anime) }}" wire:navigate>{{ __('Locks') }}</x-simple-link>
                        <button type="button" class="text-tint cursor-pointer hover:underline" x-on:click="$dispatch('start-entry-refresh')">{{ __('Refresh') }}</button>

                        @can('administer')
                            <div
                                class="flex gap-4"
                                @if ($isRemovalPending) style="display: none;" @endif
                                x-data="{ isPending: @js($isRemovalPending) }"
                                x-show="!isPending"
                                x-on:title-removal-changed.window="isPending = $event.detail.isPending"
                            >
                                <button type="button" class="text-tint cursor-pointer hover:underline" x-on:click="$dispatch('start-title-merge')">{{ __('Merge') }}</button>
                                <button type="button" class="text-red-500 cursor-pointer hover:underline" x-on:click="$dispatch('start-title-deletion')">{{ __('Delete') }}</button>
                            </div>
                        @endcan
                    @else
                        <x-simple-link href="{{ route('profile.settings.contributions.yours') }}" wire:navigate>{{ __('Your Contributions') }}</x-simple-link>
                    @endcan
                </div>
            </x-slot:actions>
        </x-back-link>

        @can('edit-catalog')
            <livewire:edit.entry-refresh :entry="$anime" />
        @endcan

        @can('administer')
            <livewire:anime.title-deletion :anime="$anime" />
            <livewire:anime.title-merging :anime="$anime" />
        @endcan

        <div class="xl:safe-area-inset">
            <livewire:anime.edit-form :anime="$anime" />
        </div>
    </main>
</x-base-layout>
