@props(['id', 'align' => 'right', 'width' => '48', 'maxHeight' => null, 'contentClasses' => 'bg-secondary', 'overflow' => true, 'autoPlacement' => false])

@php
    $id = $id ?? md5($attributes->wire('model'));
    $alignmentClasses = match ($align) {
        'left' => 'origin-top-left left-0',
        'top' => 'origin-top',
        default => 'origin-top-right right-0'
    };
    $width = match ($width) {
        '48'=>'w-48',
        '64'=>'w-64'
    };
    $style = match ($align) {
        'top' => 'bottom: 100%;',
        default => ''
    };
@endphp

<div
    id="{{ $id }}"
    class="relative"
    x-data="dropdown({{ $autoPlacement ? 'true' : 'false' }})"
    @click.away="closeFromOutside($event)"
    @close.stop="open = false"
    x-on:menu-opened.window="closeUnless($event)"
    x-on:settings-opened.window="open = false"
    wire:key="dropdown-{{ $id }}"
>
    <div @click="toggle()" x-ref="trigger">
        {{ $trigger }}
    </div>

    <x-dropdown.panel :attributes="$attributes->merge(['class' => ($autoPlacement ? 'fixed' : 'absolute') . ' z-50 mt-2 ' . $width . ' rounded-md shadow-lg ' . $alignmentClasses, 'style' => $style])">
        <div
            data-dropdown-surface
            class="rounded-xl border border-primary {{ $overflow ? 'overflow-x-hidden' : '' }} {{ $maxHeight ? 'overflow-y-auto' : null }} {{ $contentClasses }}"
            style="{{ $maxHeight ? 'max-height:' . $maxHeight : null }}"
        >
            {{ $content }}
        </div>
    </x-dropdown.panel>
</div>
