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
        <div>
            <x-back-link :url="route('staff.content.index', $kind)" :label="\App\Livewire\Staff\ContentList::titleOf($kind)" :title="$title" />

            @livewire($formComponent, $formParameters)
        </div>
    </main>
</x-base-layout>
