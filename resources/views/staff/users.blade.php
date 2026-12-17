<x-base-layout>
    <x-slot:title>
        {{ __('Accounts') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Find an account to manage.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Accounts')" />

            <livewire:staff.user-list />
        </div>
    </main>
</x-base-layout>
