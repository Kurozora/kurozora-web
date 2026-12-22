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
        @vite(['resources/js/lyrics-editor.js'])
    </x-slot:scripts>

    <main>
        <x-back-link
            :url="$backURL"
            :label="$backLabel"
            :title="__('Synced Lyrics')"
        >
            <x-slot:actions>
                <x-square-button x-data x-on:click="$dispatch('open-modal', { id: 'lyrics-editor-shortcuts' })" title="{{ __('Shortcuts') }}" aria-label="{{ __('Shortcuts') }}">
                    @svg('command', 'fill-current', ['width' => 20])
                </x-square-button>
            </x-slot:actions>
        </x-back-link>

        <div class="xl:safe-area-inset">
            <livewire:song.lyrics-edit-form :song="$song" />
        </div>
    </main>
</x-base-layout>
