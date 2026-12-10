@props(['title', 'value', 'image' => null, 'disabled' => false])

<div class="flex items-center justify-between gap-3 h-11 pl-4 pr-4">
    @if ($image)
        <span class="shrink-0">
            <x-settings.icon :image="$image" />
        </span>
    @endif

    <span class="flex-1 min-w-0 truncate">{{ $title }}</span>

    <span class="relative shrink-0">
        <span class="{{ $disabled ? 'text-secondary' : 'text-tint' }}">{{ $value }}</span>

        <select {{ $attributes->merge(['class' => 'absolute inset-0 w-full h-full opacity-0 ' . ($disabled ? 'cursor-default' : 'cursor-pointer'), 'aria-label' => $title]) }} @disabled($disabled)>
            {{ $slot }}
        </select>
    </span>
</div>
