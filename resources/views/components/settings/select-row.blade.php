@props(['title', 'value'])

<div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4">
    <span class="truncate">{{ $title }}</span>

    <span class="relative shrink-0">
        <span class="font-semibold text-tint">{{ $value }}</span>

        <select {{ $attributes->merge(['class' => 'absolute inset-0 w-full h-full opacity-0 cursor-pointer', 'aria-label' => $title]) }}>
            {{ $slot }}
        </select>
    </span>
</div>
