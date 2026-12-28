@props(['expression', 'visible' => false])

<span
    {{ $attributes->merge(['class' => 'grid transition-all duration-300 ease-in-out']) }}
    style="grid-template-columns: {{ $visible ? '1fr' : '0fr' }}; opacity: {{ $visible ? 1 : 0 }};"
    x-bind:style="{ gridTemplateColumns: {{ $expression }} ? '1fr' : '0fr', opacity: {{ $expression }} ? 1 : 0 }"
>
    <span class="min-w-0 overflow-hidden whitespace-nowrap">
        <span class="inline-flex items-center pl-2">{{ $slot }}</span>
    </span>
</span>
