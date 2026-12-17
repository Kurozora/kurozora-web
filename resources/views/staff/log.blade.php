<x-base-layout>
    <x-slot:title>
        {{ __('Staff Log') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('What staff changed, newest first.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Staff Log')" />

            <livewire:staff.staff-log />
        </div>
    </main>
</x-base-layout>
