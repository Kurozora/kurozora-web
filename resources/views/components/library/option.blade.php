@props(['label', 'icon' => null, 'subtitle' => null, 'isSelected' => false, 'role' => 'menuitemradio'])

<x-menu.item :role="$role" aria-checked="{{ $isSelected ? 'true' : 'false' }}" {{ $attributes }}>
    <span class="flex items-center gap-2">
        <span class="shrink-0 {{ $isSelected ? '' : 'invisible' }}" data-library-check>@svg('checkmark', 'fill-current', ['width' => 12])</span>
        <x-menu.label :icon="$icon" :subtitle="$subtitle">{{ $label }}</x-menu.label>
    </span>
</x-menu.item>
