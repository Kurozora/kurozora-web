@props(['display', 'isPinned' => true])

<div class="{{ $isPinned ? 'sticky z-20 ' : '' }}flex border-b border-primary select-none" style="height: 32px;" data-library-columns @if ($isPinned) data-library-header @endif>
    @foreach ($display->orderedColumns() as $column)
        <div class="cursor-default" data-column="{{ $column->value }}" data-library-column-header title="{{ $column->label() }}">
            @if ($column->symbol())
                <span class="flex justify-center w-full text-secondary">
                    @svg($column->symbol(), 'fill-current', ['width' => 14, 'height' => 14, 'aria-label' => $column->label()])
                </span>
            @else
                <span class="w-full pl-2 pr-2 text-xs font-bold text-secondary truncate" data-library-column-label>{{ $column->label() }}</span>
            @endif

            <span
                class="absolute top-0 z-10 h-full"
                style="width: 20px; right: -10px; cursor: col-resize; touch-action: none; display: var(--library-column-{{ $column->value }}-handle);"
                data-library-resize="{{ $column->value }}"
            >
                <span class="absolute" style="width: 1px; left: 9px; top: 6px; bottom: 6px; background-color: var(--border-color);"></span>
            </span>
        </div>
    @endforeach
</div>
