@props(['chain' => [], 'url' => null, 'label' => null, 'title' => null])

@php
    if (!$url && count($chain) >= 2) {
        $parent = $chain[count($chain) - 2];
        $url = $parent->url;
        $label = $parent->label;
    }
@endphp

@if ($url && $label)
    <x-page-header {{ $attributes }} :title="$title">
        <x-slot:navigation>
            <a href="{{ $url }}" wire:navigate class="text-secondary text-sm hover:underline" data-back-link>
                ← <span data-back-link-label>{{ $label }}</span>
            </a>
        </x-slot:navigation>

        @isset($actions)
            <x-slot:actions>
                {{ $actions }}
            </x-slot:actions>
        @endisset

        {{ $slot }}
    </x-page-header>
@endif
