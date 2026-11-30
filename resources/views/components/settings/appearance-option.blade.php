@props(['slotName', 'title', 'defaultTheme', 'selectable' => true, 'checked' => false])

<div class="flex flex-col items-center" style="width: 100px" data-appearance-option="{{ $slotName }}">
    <x-settings.theme-preview :colors="$defaultTheme->previewColors()" />

    <a
        class="max-w-full mt-1.5 text-sm font-semibold leading-5 text-tint truncate hover:underline"
        href="{{ route('profile.settings.theme', ['slot' => $slotName]) }}"
        data-appearance-theme-name
    >{{ $defaultTheme->stringValue() }}</a>

    <p class="w-full h-8 text-xs leading-tight text-center text-secondary">
        <span class="block truncate">{{ $title }}</span>
        <span class="block truncate" data-appearance-stage-start></span>
    </p>

    <button
        class="inline-flex items-center justify-center mt-2 rounded-full transition-colors duration-150 {{ $checked ? 'bg-tint border-transparent btn-text-tinted' : 'border-primary text-transparent' }} {{ $selectable ? '' : 'cursor-default' }}"
        style="width: 30px; height: 30px; border-width: 1.5px"
        type="button"
        role="radio"
        aria-checked="{{ $checked ? 'true' : 'false' }}"
        aria-label="{{ $title }}"
        data-appearance-check
        @if ($selectable)
            data-appearance-select="{{ $slotName }}"
        @else
            aria-disabled="true"
            tabindex="-1"
            data-appearance-stage="{{ $slotName }}"
        @endif
    >
        @svg('checkmark', 'fill-current', ['width' => 14])
    </button>
</div>
