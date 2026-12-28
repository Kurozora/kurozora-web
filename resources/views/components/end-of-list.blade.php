@php
    $sticker = basename(\Illuminate\Support\Arr::random(glob(public_path('stickers/whatsapp/kurochan/*.webp'))));
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center w-full pt-6 pb-2 text-center']) }}>
    <x-picture class="w-24 h-24">
        <img class="w-24 h-24" src="{{ asset('stickers/whatsapp/kurochan/' . $sticker) }}" alt="" width="96" height="96" loading="lazy" decoding="async">
    </x-picture>

    <p class="mt-2 text-sm font-semibold text-secondary">{{ __('You’ve reached the end') }}</p>
</div>
