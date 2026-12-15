@props(['value'])

<span class="relative flex items-center gap-1 min-w-0 max-w-[60%] has-[:focus-visible]:underline">
    <span class="truncate">{{ $value }}</span>

    @svg('chevron_down_stroke', 'shrink-0 stroke-current text-secondary', ['fill' => 'none', 'width' => 16, 'stroke-width' => 2])

    <select {{ $attributes->merge(['class' => 'absolute inset-0 w-full h-full opacity-0 cursor-pointer']) }}>
        {{ $slot }}
    </select>
</span>
