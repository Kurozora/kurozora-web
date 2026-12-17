<x-base-layout>
    <x-slot:title>
        {{ __('Purchase Reconciliation') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('How Apple’s record of purchases compares with Kurozora’s.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Purchase Reconciliation')" />

            <livewire:staff.reconciliation />
        </div>
    </main>
</x-base-layout>
