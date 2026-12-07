@props(['image' => null, 'imageUrl' => null, 'title', 'description' => null])

<div {{ $attributes->merge(['class' => 'mb-6 xl:safe-area-inset']) }}>
    <div class="pl-4 pr-4">
        <div class="flex flex-col items-start gap-2 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
            <x-app-icon size="64px" :image-url="$imageUrl ?? asset('images/static/settings/' . $image . '.webp')" />

            <h1 class="font-semibold" data-page-header-title>{{ $title }}</h1>

            @if ($description)
                <p class="text-sm text-secondary">{{ $description }}</p>
            @endif
        </div>
    </div>
</div>
