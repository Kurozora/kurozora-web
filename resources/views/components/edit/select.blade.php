@props(['value', 'isStacked' => false])

<span @class(['relative flex items-center gap-1 min-w-0 text-tint has-[:disabled]:text-secondary has-[:focus-visible]:underline', 'max-w-[60%]' => !$isStacked, 'max-w-full' => $isStacked])>
    <span @class(['min-w-0 break-words', 'text-right' => !$isStacked])>{{ $value }}</span>

    @svg('chevron_down_stroke', 'shrink-0 stroke-current', ['fill' => 'none', 'width' => 16, 'stroke-width' => 2])

    <select {{ $attributes->merge(['class' => 'absolute inset-0 w-full h-full opacity-0 cursor-pointer']) }}>
        {{ $slot }}
    </select>
</span>
