<x-base-layout>
    <x-slot:title>
        {{ __('Deleted Titles') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Titles waiting to be deleted and titles staff deleted.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Deleted Titles')" />

            <livewire:staff.deleted-titles />
        </div>
    </main>
</x-base-layout>
