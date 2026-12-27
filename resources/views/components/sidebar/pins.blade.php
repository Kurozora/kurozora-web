@props(['name', 'isSection' => false])

<div {{ $attributes }} data-sidebar-pins="{{ $name }}" hidden>
    <button
        type="button"
        @class([
            'flex items-center gap-2 w-full pl-2 pr-2 pt-2 pb-2 text-secondary cursor-pointer',
            'text-xs font-semibold' => $isSection,
            'text-base rounded-xl transition duration-150 ease-in-out hover:bg-tint-800 hover:btn-text-tinted' => !$isSection,
        ])
        aria-expanded="true"
        data-sidebar-pins-toggle
    >
        @if (!$isSection)
            @svg('pin', 'fill-current shrink-0', ['width' => '18'])
        @endif

        {{ __('Pins') }}

        <span class="ml-auto transform transition duration-300 ease-in-out" data-sidebar-pins-chevron>
            @svg('chevron_forward', 'fill-current', ['width' => 10])
        </span>
    </button>

    <div @class(['pl-4' => !$isSection]) data-sidebar-pins-list></div>
</div>
