@props(['chain' => [], 'url' => null, 'label' => null, 'title' => null, 'keepsScroll' => false])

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
            <a
                href="{{ $url }}"
                class="text-secondary text-sm hover:underline"
                data-back-link
                @if ($keepsScroll) onclick="event.preventDefault(); historyManager.back(this.href)" @else wire:navigate @endif
            >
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
