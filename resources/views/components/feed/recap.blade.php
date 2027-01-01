@props(['recap', 'title', 'summary' => null, 'cards' => null, 'cardsUrl' => null])

@php
    $attributes ??= new \Illuminate\View\ComponentAttributeBag();
    $summary ??= null;
    $cards ??= null;
    $cardsUrl ??= null;
@endphp

<div
    {{ $attributes->merge(['class' => 'flex flex-col gap-2 min-w-0']) }}
    role="group"
    aria-label="{{ $title }}"
    @if ($cards !== null) data-cards="{{ json_encode($cards) }}" @else data-cards-url="{{ $cardsUrl }}" @endif
    @if (Locale::isRightToLeft(app()->getLocale())) data-right-to-left @endif
    x-data
    x-intersect.once.margin.300px="window.showRecapPost($el)"
    x-on:contextmenu.prevent
>
    <div style="container-type: inline-size;">
        <div class="flex flex-nowrap gap-2 overflow-x-scroll no-scrollbar snap-x" data-image-row>
            @foreach ($recap->cards as $key)
                <div class="relative shrink-0 snap-start rounded-2xl bg-secondary overflow-hidden" style="height: 22rem; aspect-ratio: 9 / 16;" role="img" data-recap-post-card="{{ $key }}">
                    <span class="absolute inset-0 rounded-2xl border border-black/20"></span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col">
        <span class="font-semibold">{{ $title }}</span>
        <span class="text-sm text-secondary truncate" style="min-height: 1.25rem;" data-recap-post-summary>{{ $summary }}</span>
    </div>
</div>
