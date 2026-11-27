@props(['icon' => null])

<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-1 w-52 h-8 border border-transparent rounded-md bg-tint font-system font-medium text-sm btn-text-tinted transition ease-in-out duration-150 hover:bg-tint-800 active:bg-tint active:border-tint active:ring-tint disabled:bg-gray-200 disabled:border-gray-300 disabled:text-gray-400 disabled:cursor-default']) }}>
    @if ($icon)
        @svg($icon, 'fill-current', ['width' => 16])
    @endif

    {{ $slot }}
</button>
