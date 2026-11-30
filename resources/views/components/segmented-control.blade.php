@props(['label', 'options', 'selected' => null])

<div {{ $attributes->merge(['class' => 'flex gap-1 pt-0.5 pb-0.5 pl-0.5 pr-0.5 bg-primary rounded-full']) }} role="radiogroup" aria-label="{{ $label }}">
    @foreach ($options as $value => $title)
        <button
            class="flex-1 min-w-0 pt-1.5 pb-1.5 pl-2 pr-2 rounded-full text-sm font-medium truncate transition-colors duration-150 aria-checked:bg-tertiary aria-checked:shadow"
            type="button"
            role="radio"
            aria-checked="{{ (string) $value === (string) $selected ? 'true' : 'false' }}"
            data-segment="{{ $value }}"
        >{{ $title }}</button>
    @endforeach
</div>
