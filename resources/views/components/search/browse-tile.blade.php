@props(['href', 'image', 'title'])

<a class="relative block overflow-hidden rounded-lg" href="{{ $href }}" wire:navigate>
    <img class="aspect-video w-full object-cover" src="{{ asset('images/browse/' . $image . '.webp') }}" alt="" width="640" height="360" loading="lazy" decoding="async">

    <div class="absolute inset-0 bg-linear-to-t from-black/60 to-transparent"></div>

    <p class="absolute right-0 bottom-0 left-0 pr-3 pb-2 pl-3 text-white font-semibold line-clamp-2">{{ $title }}</p>
</a>
