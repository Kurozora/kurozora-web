@props(['titles'])

<div {{ $attributes->merge(['class' => 'flex gap-3 items-end pl-4 pr-4 overflow-x-scroll no-scrollbar safe-area-inset-bleed']) }}>
    @foreach ($titles as $title)
        <div class="relative flex shrink-0">
            <x-lockups.media-poster :model="$title" :kind="\App\Services\ProfileShowcaseService::kind($title)" />

            <x-catalog-link class="absolute top-0 left-0 w-full h-full" :model="$title" aria-label="{{ $title->title }}" />
        </div>
    @endforeach
</div>
