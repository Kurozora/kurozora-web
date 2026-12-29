<div
    class="relative flex"
    @if ($onProfile)
        data-section
        data-section-refresh-on="refresh-banner-image"
        data-section-url="{{ $refreshUrl }}"
    @endif
>
    @if ($bannerImage)
        <picture
            class="relative w-full overflow-hidden {{ $onProfile ? 'xl:safe-area-inset' : '' }}"
            style="{{ $bannerImage->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--tint-color);' }}"
        >
            <img
                class="inline-block w-full h-40 object-cover {{ $onProfile ? 'sm:h-80' : '' }}"
                src="{{ $bannerImage->getFullUrl() }}"
                alt="{{ $user->username }} Banner Image"
                width="{{ $bannerImage->custom_properties['width'] ?? 450 }}"
                height="{{ $bannerImage->custom_properties['height'] ?? 160 }}"
            >

            <div class="absolute top-0 left-0 h-full w-full"></div>
        </picture>

        @if ($onProfile)
            <x-background-extension :source="$bannerImage->getFullUrl()" />
        @endif
    @else
        <div class="inline-block w-full h-40 bg-tint {{ $onProfile ? 'sm:h-80' : '' }}"></div>
    @endif

    @if ($onProfile && $bannerDecoration)
        <div class="absolute inset-0 overflow-hidden pointer-events-none xl:safe-area-inset">
            <x-user.banner-decoration :decoration="$bannerDecoration" />
        </div>
    @endif
</div>
