@props(['value', 'isStacked' => false])

<span @class(['relative flex items-center gap-1 min-w-0 has-[:focus-visible]:underline', 'max-w-[60%]' => !$isStacked, 'max-w-full' => $isStacked])>
    <span @class(['truncate' => !$isStacked, 'whitespace-nowrap' => $isStacked])>{{ $value }}</span>

    @svg('chevron_down_stroke', 'shrink-0 stroke-current text-secondary', ['fill' => 'none', 'width' => 16, 'stroke-width' => 2])

    <select {{ $attributes->merge(['class' => 'absolute inset-0 w-full h-full opacity-0 cursor-pointer']) }}>
        {{ $slot }}
    </select>
</span>
