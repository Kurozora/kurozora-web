@props(['url' => null, 'musicId' => null])

<span {{ $attributes->merge(['class' => 'relative shrink-0 overflow-hidden bg-tertiary rounded-sm']) }} @if (filled($musicId)) data-music-detail data-am-id="{{ $musicId }}" @endif>
    @if ($url !== null)
        <img class="w-full h-full object-cover" src="{{ $url }}" alt="" loading="lazy" @if (filled($musicId)) data-music-artwork @endif>
    @endif

    <span class="absolute inset-0 border border-solid border-black/20 rounded-sm"></span>
</span>
