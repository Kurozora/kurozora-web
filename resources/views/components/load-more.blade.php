@props(['paginator', 'island', 'action' => 'loadMore', 'marksEnd' => true])

@php
    $removesEarlierSentinels = "\$el.parentElement.querySelectorAll('[data-load-more]').forEach((sentinel) => sentinel === \$el || sentinel.remove())";
@endphp

@if ($paginator->hasMorePages())
    <a
        {{ $attributes->merge(['class' => 'sr-only bottom-0 left-1/2']) }}
        href="{{ $paginator->nextPageUrl() }}"
        tabindex="-1"
        aria-hidden="true"
        data-load-more
        x-init="{{ $removesEarlierSentinels }}"
        wire:intersect.once.margin.50%.0px="{{ $action }}"
        wire:island.append="{{ $island }}"
    ></a>
@elseif (!$marksEnd)
    <span hidden data-load-more x-init="{{ $removesEarlierSentinels }}"></span>
@elseif (!$paginator->onFirstPage())
    @php
        $sticker = basename(\Illuminate\Support\Arr::random(glob(public_path('stickers/whatsapp/kurochan/*.webp'))));
    @endphp

    <div class="flex flex-col items-center w-full pt-6 pb-2 text-center" style="order: 9999" data-load-more x-init="{{ $removesEarlierSentinels }}">
        <x-picture class="w-24 h-24">
            <img class="w-24 h-24" src="{{ asset('stickers/whatsapp/kurochan/' . $sticker) }}" alt="" width="96" height="96" loading="lazy" decoding="async">
        </x-picture>

        <p class="mt-2 text-sm font-semibold text-secondary">{{ __('You’ve reached the end') }}</p>
    </div>
@endif
