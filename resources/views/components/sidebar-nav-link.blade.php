@props(['active', 'external' => false, 'disabled' => false])

@php
    $classes = ($active ?? false)
                ? 'block pl-2 pr-2 pt-2 pb-2 text-base bg-tint btn-text-tinted rounded-xl transition duration-150 ease-in-out'
                : 'block pl-2 pr-2 pt-2 pb-2 text-base text-secondary rounded-xl transition duration-150 ease-in-out hover:bg-tint-800 hover:btn-text-tinted active:bg-tint active:btn-text-tinted';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} {{ $disabled ? 'disabled' : '' }} data-navigation-link>
    <div class="flex gap-2 items-center" {{ $external ? 'target=_blank' : '' }}>
        {{ $slot }}
    </div>
</a>
