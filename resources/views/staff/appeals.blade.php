<x-base-layout>
    <x-slot:title>
        {{ __('Timeout Appeals') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Appeals of timed out people, for moderators to answer.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Timeout Appeals')" />

            <livewire:staff.timeout-appeals />
        </div>
    </main>
</x-base-layout>
