@props(['theme', 'slotName' => null, 'embed' => null, 'embedThemeId' => null])

<div class="relative grow w-[98%] sm:w-80">
    <div class="flex items-end gap-2 pt-4 pb-4">
        <div class="w-full">
            <p class="leading-tight line-clamp-2" title="{{ $theme->name }}">{{ $theme->name }}</p>
            <p class="text-xs leading-tight opacity-75 line-clamp-2" title="{{ \App\Enums\KTheme::OTHER()->descriptionValue($theme) }}">{{ \App\Enums\KTheme::OTHER()->descriptionValue($theme) }}</p>
        </div>

        <div class="flex gap-2">
            <x-theme-get-button :theme-id="$theme->id" :name="$theme->name" :slot-name="$slotName" :embed="$embed" :embed-theme-id="$embedThemeId" data-needs-connection />

            @can('administer')
                <x-circle-link href="{{ route('staff.content.edit', ['app-themes', $theme->id]) }}" rel="nofollow" title="{{ __('Edit') }}" wire:navigate>
                    @svg('pencil', 'fill-current', ['width' => '44'])
                </x-circle-link>
            @endcan
        </div>
    </div>

    <div class="flex gap-2 justify-between">
        @foreach($theme->media as $key => $media)
            <picture
                class="relative w-1/3 rounded-lg overflow-hidden"
                style="{{ $media?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                wire:key="{{ uniqid($media->id, true) }}"
            >
                <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $media->getFullUrl() }}" alt="{{ $theme->name }} Screenshot {{ $key + 1 }}" title="{{ $theme->name }} Screenshot {{ $key + 1 }}" style="{{ $media?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }} aspect-ratio: 9 / 19.5;">

                <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
            </picture>
        @endforeach
    </div>
</div>
