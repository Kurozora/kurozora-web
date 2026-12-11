@props(['disabled' => false, 'variant' => 'secondary'])

@php
    $variantClasses = match ($variant) {
        'blur' => 'bg-blur',
        default => 'bg-secondary',
    };
@endphp

<input {{ $attributes->merge(['class' => 'form-input text-primary border-primary rounded-lg shadow-xs focus:border-tint focus:ring-tint ' . $variantClasses]) }} {{ $disabled ? 'disabled' : '' }}>
