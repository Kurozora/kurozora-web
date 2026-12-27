@props(['option', 'selected', 'summary' => null])

<button
    type="button"
    {{ $attributes->merge(['class' => 'flex items-center gap-4 w-full pt-3 pr-4 pb-3 pl-4 text-left hover:bg-tertiary']) }}
    role="radio"
    x-bind:aria-checked="{{ $selected }}"
>
    <span class="flex items-center justify-center w-10 h-10 shrink-0 rounded-full bg-tint btn-text-tinted">
        @svg($option->symbol(), 'fill-current', ['width' => '18', 'aria-hidden' => 'true'])
    </span>

    <span class="flex flex-col grow">
        <span class="font-semibold">{{ $option->title() }}</span>

        @if ($summary)
            <span class="text-sm text-secondary">{{ $summary }}</span>
        @endif
    </span>

    <span class="w-4 shrink-0 text-tint">
        <span x-bind:class="{ 'invisible': !({{ $selected }}) }">
            @svg('checkmark', 'fill-current', ['width' => '16', 'aria-hidden' => 'true'])
        </span>
    </span>
</button>
