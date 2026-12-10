@props(['value', 'detail' => null])

<button
    {{ $attributes->merge(['class' => 'flex items-center gap-3 w-full h-11 pl-4 pr-4 text-left transition duration-150 ease-in-out hover:bg-tertiary', 'type' => 'button']) }}
    data-settings-copy="{{ $value }}"
>
    <span class="flex-1 min-w-0 truncate">{{ $slot }}</span>

    @if ($detail)
        <span class="min-w-0 truncate text-secondary">{{ $detail }}</span>
    @endif
</button>
