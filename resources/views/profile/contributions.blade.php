<x-base-layout>
    <x-slot:title>
        {{ __('Your Contributions') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Changes you suggested to the catalog.') }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-page-header :title="__('Your Contributions')" />

            <livewire:profile.contributions-list />
        </div>
    </main>
</x-base-layout>
