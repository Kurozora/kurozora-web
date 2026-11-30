@props(['colors' => []])

<div
    {{ $attributes->merge(['class' => 'relative shrink-0 overflow-hidden']) }}
    style="width: 62px; height: 120px; border-radius: 11px; --preview-background: {{ $colors['background'] ?? '#FFFFFF' }}; --preview-cell: {{ $colors['cell'] ?? '#E5E5EA' }}; --preview-tint: {{ $colors['tint'] ?? '#FF9300' }}; background-color: var(--preview-background); box-shadow: inset 0 0 0 1.5px var(--primary-separator-color);"
    data-theme-preview
    aria-hidden="true"
>
    <div class="absolute flex flex-col" style="top: 9px; right: 7px; bottom: 9px; left: 7px; gap: 5px;">
        <span style="width: 70%; height: 5px; border-radius: 2px; background-color: var(--preview-cell);"></span>
        <span class="w-full" style="height: 24px; border-radius: 2px; background-color: var(--preview-cell);"></span>
        <span style="width: 45%; height: 5px; border-radius: 2px; background-color: var(--preview-cell);"></span>

        <span class="flex justify-between">
            @foreach (['tint', 'cell', 'cell', 'cell'] as $fill)
                <span style="width: 8px; height: 8px; border-radius: 2px; background-color: var(--preview-{{ $fill }});"></span>
            @endforeach
        </span>

        <span class="w-full h-4" style="border-radius: 3px; background-color: var(--preview-cell);"></span>

        <span class="absolute bottom-0 left-0 right-0 flex justify-between" style="padding-left: 1px; padding-right: 3px;">
            @foreach (['tint', 'cell', 'cell', 'cell'] as $fill)
                <span class="rounded-full" style="width: 6px; height: 6px; background-color: var(--preview-{{ $fill }});"></span>
            @endforeach
        </span>
    </div>
</div>
