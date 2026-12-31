@props(['label', 'value', 'options', 'selected' => null])

<label class="relative flex items-center justify-between gap-4 h-11 pl-4 pr-4">
    <span class="truncate">{{ $label }}</span>

    <span class="flex items-center gap-1 shrink-0 text-secondary">
        {{ $value }}

        @svg('chevron_up_chevron_down', 'fill-current', ['width' => 16])
    </span>

    <select {{ $attributes->merge(['class' => 'absolute inset-0 w-full h-full opacity-0 cursor-pointer']) }} aria-label="{{ $label }}">
        {{ $slot }}

        @foreach ($options as $option => $title)
            <option value="{{ $option }}" @selected((string) $option === (string) $selected)>{{ $title }}</option>
        @endforeach
    </select>
</label>
