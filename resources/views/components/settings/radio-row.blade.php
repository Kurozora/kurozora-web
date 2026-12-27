@props(['title', 'checked' => false, 'separated' => false])

@if ($separated)
    <x-settings.separator />
@endif

<button
    {{ $attributes->merge(['class' => 'flex items-center gap-3 w-full h-11 pl-4 pr-4 text-left transition duration-150 ease-in-out hover:bg-tertiary']) }}
    type="button"
    role="radio"
    aria-checked="{{ $checked ? 'true' : 'false' }}"
>
    <span class="flex-1">{{ $title }}</span>

    <span @class(['shrink-0 text-tint', 'invisible' => !$checked]) data-radio-check>
        @svg('checkmark', 'fill-current', ['width' => 16])
    </span>
</button>
