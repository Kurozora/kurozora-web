<x-base-layout>
    <x-slot:title>
        {{ __('Imports') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Add titles from other sources and run the catalog imports.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Imports')" />

            <livewire:staff.catalog-imports />
        </div>
    </main>
</x-base-layout>
