@props(['image' => null, 'brand' => null, 'imageUrl' => null, 'title', 'description' => null, 'linkUrl' => null])

<div {{ $attributes->merge(['class' => 'mb-6 xl:safe-area-inset']) }}>
    <div class="pl-4 pr-4">
        <div class="flex flex-col items-start gap-2 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
            <x-settings.icon size="64px" :image="$image" :brand="$brand" :image-url="$imageUrl" />

            <h1 class="font-semibold" data-page-header-title>{{ $title }}</h1>

            @if ($description)
                <p class="text-sm text-secondary">{{ $description }}</p>
            @endif

            @if ($linkUrl)
                <div class="flex flex-col w-full gap-3 pt-1">
                    <x-hr />

                    <a class="text-center text-tint hover:underline" href="{{ $linkUrl }}" target="_blank" rel="noopener">{{ __('Learn More') }}</a>
                </div>
            @endif
        </div>
    </div>
</div>
