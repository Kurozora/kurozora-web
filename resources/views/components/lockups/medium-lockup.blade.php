@props(['genre' => null, 'theme' => null, 'href' => '', 'title' => '', 'backgroundColor' => 'transparent', 'backgroundImage' => ''])

@php
    $category = $genre ?? $theme;
@endphp

@if ($category)
    <x-catalog-link class="relative pb-2 w-[98%] max-w-[16rem] shrink-0 snap-normal snap-start rounded-lg" :model="$category">
        <div
            class="relative flex justify-center w-full h-40 rounded-lg overflow-hidden"
            style="background: linear-gradient(-180deg, {{ $category->background_color_1 }} 32%, {{ $category->background_color_2 }} 98%);"
        >
            <div
                class="absolute top-0 left-0 h-full w-full"
                style="background: url({{ asset('images/patterns/genre_pattern.svg') }}) no-repeat center; background-size: cover;"
            ></div>

            <picture class="relative">
                <img class="h-full m-auto lazyload" data-sizes="auto" data-src="{{ $category->getFirstMediaFullUrl(\App\Enums\MediaCollection::Symbol()) ?? asset('images/logos/logo.webp') }}" alt="{{ $category->name }} Symbol" title="{{ $category->name }}">

                <div
                    class="absolute w-full h-full top-0 left-0"
                    style="background: url({{ asset('images/patterns/grain.svg') }})"
                ></div>
            </picture>
        </div>

        @if (!empty($category->name))
            <p class="pt-3">{{ $category->name }}</p>
        @endif
    </x-catalog-link>
@else
    <a href="{{ $href }}" wire:navigate class="relative pb-2 w-[98%] max-w-[16rem] shrink-0 snap-normal snap-start rounded-lg">
        <div class="flex justify-center w-full h-40 rounded-lg border-2 border-solid border-black/5 overflow-hidden" style="background-color: {{ $backgroundColor }};">
            <picture class="relative">
                <img class="h-full m-auto lazyload" data-sizes="auto" data-src="{{ $backgroundImage }}" alt="{{ $title }} Symbol" title="{{ $title }}">

                <div class="absolute top-0 left-0 h-full w-full"></div>
            </picture>
        </div>

        @if (!empty($title))
            <p class="pt-3">{{ $title }}</p>
        @endif
    </a>
@endif
