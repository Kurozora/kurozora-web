@props(['id', 'label', 'active' => false])

<x-dropdown :id="$id" align="left" width="64" max-height="calc(100vh - 5rem)" content-classes="p-1 bg-secondary">
    <x-slot:trigger>
        <button
            type="button"
            class="inline-flex items-center gap-1 h-12 pl-1 pr-1 pt-1 border-b text-sm font-medium whitespace-nowrap leading-5 cursor-pointer transition duration-150 ease-in-out focus:outline-hidden {{ $active ? 'border-tint text-primary' : 'border-transparent text-secondary hover:text-primary hover:border-primary focus:text-primary focus:border-primary' }}"
            aria-haspopup="true"
            x-bind:aria-expanded="open"
            x-on:keydown.escape="open = false"
        >
            {{ $label }}

            <span class="rotate-90">
                @svg('chevron_forward', 'fill-current', ['width' => 8])
            </span>
        </button>
    </x-slot:trigger>

    <x-slot:content>
        {{ $slot }}
    </x-slot:content>
</x-dropdown>
