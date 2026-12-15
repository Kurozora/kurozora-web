@props(['align' => 'right', 'width' => 'w-full'])

<input {{ $attributes->merge(['type' => 'text', 'class' => $width . ' min-w-0 p-0 bg-transparent border-0 text-primary shadow-none [appearance:textfield] focus:ring-0 focus:outline-none placeholder:text-secondary [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none ' . ($align === 'left' ? 'text-left' : 'text-right')]) }}>
