<x-base-layout>
    <x-slot:title>
        {{ __('TV Ratings') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Give many titles a TV rating at once.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('TV Ratings')" />

            <livewire:staff.bulk-tv-ratings />
        </div>
    </main>
</x-base-layout>
