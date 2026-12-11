@props(['message', 'type' => 'success'])

@php
    $colorClass = match ($type) {
        'error' => 'bg-red-500',
        default => 'bg-green-500',
    };
    $symbol = match ($type) {
        'error' => 'xmark_circle',
        default => 'checkmark_circle',
    };
@endphp

<div class="fixed top-0 right-0 mt-16 ml-4 mr-4 transition-opacity duration-300" style="z-index: 999;" role="status" data-flash-message>
    <div class="flex items-center gap-2 {{ $colorClass }} text-white text-sm pl-4 pr-4 pt-3 pb-3 rounded-sm shadow-md">
        @svg($symbol, 'fill-current', ['width' => 20])

        <p class="flex">{{ $message }}</p>

        <button class="flex" type="button" aria-label="{{ __('Close') }}" data-flash-message-close>
            @svg('xmark', 'fill-current', ['width' => 16])
        </button>
    </div>
</div>
