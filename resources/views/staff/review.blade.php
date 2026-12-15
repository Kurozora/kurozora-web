<x-base-layout>
    <x-slot:title>
        {{ __('Review') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Changes people suggested to the catalog.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-page-header :title="__('Review')" />

            <livewire:staff.review-queue />
        </div>
    </main>
</x-base-layout>
