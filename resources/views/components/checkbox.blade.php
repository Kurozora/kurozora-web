@props(['disabled' => false, 'trailing' => false])

@if ($trailing)
    <label class="flex items-center justify-between gap-3 w-full cursor-pointer">
        <span>{{ $slot ?? '' }}</span>
        <input type="checkbox" {{ $attributes->merge(['class' => 'form-checkbox h-4 w-4 text-tint rounded-sm shadow-xs focus:border-tint focus:ring-tint']) }} {{ $disabled ? 'disabled' : '' }} />
    </label>
@else
    <label class="inline-flex items-center">
        <input type="checkbox" {{ $attributes->merge(['class' => 'form-checkbox h-4 w-4 text-tint rounded-sm shadow-xs focus:border-tint focus:ring-tint']) }} {{ $disabled ? 'disabled' : '' }} />
        <span class="ml-2 whitespace-nowrap">{{ $slot ?? '' }}</span>
    </label>
@endif
