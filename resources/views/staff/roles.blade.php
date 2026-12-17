<x-base-layout>
    <x-slot:title>
        {{ __('Roles') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('The roles of staff.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="__('Roles')" />

            <div class="xl:safe-area-inset">
                <livewire:staff.roles-form />
            </div>
        </div>
    </main>
</x-base-layout>
