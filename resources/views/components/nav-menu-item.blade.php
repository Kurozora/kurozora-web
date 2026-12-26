@props(['active' => false])

<x-menu.item :new-tab="false" wire:navigate :aria-current="$active ? 'page' : null" {{ $attributes->class(['bg-tint btn-text-tinted' => $active]) }}>
    {{ $slot }}
</x-menu.item>
