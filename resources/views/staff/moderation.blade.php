<x-base-layout>
    <x-slot:title>
        {{ $title }}
    </x-slot:title>

    <x-slot:description>
        {{ $title }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link :url="route('staff.index')" :label="__('Staff')" :title="$title" />

            <livewire:staff.moderation-list :kind="$kind" />
        </div>
    </main>
</x-base-layout>
