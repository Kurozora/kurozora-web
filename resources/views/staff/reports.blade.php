<x-base-layout>
    <x-slot:title>
        {{ __('Reported Content') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('What people reported, for moderators to resolve.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Reported Content')" />

            <livewire:staff.report-queue />
        </div>
    </main>
</x-base-layout>
