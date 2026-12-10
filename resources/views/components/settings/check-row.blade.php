@props(['checked' => false])

<button
    {{ $attributes->merge(['class' => 'flex items-center gap-3 w-full h-11 pl-4 pr-4 text-left transition duration-150 ease-in-out hover:bg-tertiary', 'type' => 'button', 'role' => 'radio', 'aria-checked' => $checked ? 'true' : 'false']) }}
>
    <span class="flex-1 min-w-0 truncate">{{ $slot }}</span>

    <span @class(['shrink-0 text-tint', 'invisible' => !$checked])>
        @svg('checkmark', 'fill-current', ['width' => 16])
    </span>
</button>
