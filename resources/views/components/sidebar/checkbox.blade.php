@props(['label'])

<input
    type="checkbox"
    {{ $attributes->class(['form-checkbox h-4 w-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint']) }}
    style="border-color: rgb(0 0 0 / 0.2);"
    aria-label="{{ $label }}"
    hidden
    data-sidebar-checkbox
/>
