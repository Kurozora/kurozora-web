@props(['disabled' => false])

<x-simple-link {{ $attributes->merge(['class' => 'text-xs']) }} wire:navigate :disabled="$disabled">
    {{ $slot }}
</x-simple-link>
