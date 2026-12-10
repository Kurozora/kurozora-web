@props(['href' => null])

@if ($href)
    <a
        {{ $attributes->merge(['class' => 'flex items-center w-full h-11 pl-4 pr-4 font-semibold text-tint transition duration-150 ease-in-out hover:bg-tertiary']) }}
        href="{{ $href }}"
        wire:navigate
    >{{ $slot }}</a>
@else
    <button
        {{ $attributes->merge(['class' => 'flex items-center w-full h-11 pl-4 pr-4 font-semibold text-tint transition duration-150 ease-in-out hover:bg-tertiary', 'type' => 'button']) }}
    >{{ $slot }}</button>
@endif
