@props(['label'])

<div class="flex items-center h-11">
    <input
        {{ $attributes->merge(['class' => 'flex-1 min-w-0 h-full pt-0 pb-0 pl-4 pr-4 bg-transparent border-0 focus:ring-0', 'type' => 'text', 'placeholder' => $label, 'aria-label' => $label]) }}
    >
</div>
