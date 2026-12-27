@props(['recap', 'isRow' => true])

@php
    $class = $isRow ? 'max-w-sm sm:w-80 shrink-0' : 'grow';
@endphp

<div wire:key="{{ uniqid(more_entropy: true) }}" class="relative pb-2 w-[98%] snap-normal snap-start {{ $class }}">
    <div class="relative flex flex-col">
        <x-picture class="aspect-square rounded-lg shadow-md overflow-hidden">
            <x-recap-artwork :recap="$recap">
                <div
                    class="absolute top-0 left-0 flex flex-row items-center justify-between pt-1 pr-2 pb-2 pl-2 w-full"
                    style="color: var(--recap-foreground);"
                >
                    <p class="text-2xl font-bold">{{ __('Re:CAP') }}</p>

                    <x-logo class="h-6 w-auto" />
                </div>
            </x-recap-artwork>

            <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
        </x-picture>

        <x-catalog-link class="absolute h-full w-full" :model="$recap"></x-catalog-link>
    </div>
</div>
