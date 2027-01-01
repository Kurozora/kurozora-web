@props(['model', 'kind', 'display', 'isTemplate' => false])

@php
    use App\Enums\LibraryLayout;
    use App\Enums\LibraryTitleVisibility;
    use App\Enums\MediaCollection;
    use App\Enums\UserLibraryKind;

    $layout = $display->shownLayout()->value;
    $title = $model->title;
@endphp

<div {{ $attributes->merge(['class' => 'relative min-w-0']) }} data-library-item="{{ $model->slug }}">
    @switch ($layout)
        @case (LibraryLayout::Compact)
            @php
                $showsTitle = $display->titleVisibility->showsTitle($model->getFirstMedia(MediaCollection::Poster) !== null);
            @endphp

            <div class="flex flex-col gap-2">
                <div class="relative">
                    <x-lockups.media-poster class="w-full" :model="$model" :kind="$kind" variant="library" />
                    <x-library.selection-icon style="top: 8px; right: 8px;" />
                </div>

                @if ($showsTitle || $isTemplate)
                    <p
                        class="font-semibold leading-tight text-center line-clamp-2"
                        title="{{ $title }}"
                        data-library-field="title"
                        @if ($isTemplate) data-shown-with="{{ json_encode(array_map(fn (LibraryTitleVisibility $titleVisibility) => [$titleVisibility->showsTitle(false), $titleVisibility->showsTitle(true)], array_column(LibraryTitleVisibility::getInstances(), null, 'value')), JSON_THROW_ON_ERROR) }}" @endif
                    >{{ $title }}</p>
                @endif
            </div>

            <x-catalog-link class="absolute top-0 left-0 w-full h-full" :model="$model" :title="$showsTitle ? null : $title" :aria-label="$title" />
            @break
        @case (LibraryLayout::List)
            @php
                $scheduleDate = match (true) {
                    in_array($kind, [UserLibraryKind::Anime, UserLibraryKind::LiveAction], true) => in_array($model->status?->name, ['Not Airing Yet', 'Currently Airing'], true) ? $model->broadcast_date : null,
                    in_array($model->status?->name, ['Not Published Yet', 'Currently Publishing'], true) => $model->publication_date,
                    default => null,
                };
                $subtitle = filled($model->tagline) ? $model->tagline : localized_list($model->genres->pluck('name'));
            @endphp

            <div class="flex gap-2">
                <div class="relative shrink-0" style="width: 100px;">
                    <x-lockups.media-poster class="w-full" :model="$model" :kind="$kind" variant="library" />
                    <x-library.selection-icon style="top: 8px; right: 8px;" />
                </div>

                <div class="flex flex-col min-w-0">
                    @if ($isTemplate || ($scheduleDate && $model->duration !== null))
                        <p class="text-xs leading-tight text-secondary truncate" style="margin-bottom: 2px;" data-library-countdown="{{ $scheduleDate?->timestamp }}" data-library-duration="{{ $model->duration }}">&nbsp;</p>
                    @endif

                    <p class="font-semibold leading-tight line-clamp-2" title="{{ $title }}" data-library-field="title">{{ $title }}</p>
                    <p class="text-sm leading-tight text-secondary line-clamp-2" title="{{ $subtitle }}" data-library-field="subtitle">{{ $subtitle }}</p>
                    <x-library.information class="text-secondary" :model="$model" />
                </div>
            </div>

            <x-catalog-link class="absolute top-0 left-0 w-full h-full" :model="$model" :aria-label="$title" />
            @break
        @default
            @php
                $bannerMedia = $model->getFirstMedia(MediaCollection::Banner) ?? $model->getFirstMedia(MediaCollection::Poster);
                $bannerURL = $bannerMedia?->getFullUrl() ?: asset('images/placeholders/anime_banner.webp');
                $bannerSrcset = $bannerMedia?->srcset($bannerURL);
            @endphp

            <div
                class="relative w-full aspect-video overflow-hidden"
                style="border-radius: 22px; {{ $bannerMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            >
                <img data-library-image="banner" class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $bannerURL }}" @if ($bannerSrcset) data-srcset="{{ $bannerSrcset }}" @endif alt="{{ $title }} Banner">

                <div class="absolute bottom-0 left-0 right-0" style="height: 50%; background: linear-gradient(transparent, #000000);"></div>
                <div class="absolute top-0 left-0 w-full h-full border border-solid border-black/20" style="border-radius: inherit;"></div>

                <div class="absolute bottom-0 left-0 right-0 flex items-end" style="gap: 10px; padding: 10px;">
                    <div class="shrink-0" style="width: 70px; filter: drop-shadow(0 0 4px rgba(0, 0, 0, 0.4));">
                        <x-lockups.media-poster class="w-full" style="border-radius: 12px;" :model="$model" :kind="$kind" variant="library" />
                    </div>

                    <div class="flex flex-col min-w-0" style="color: #FFFFFF;">
                        <p class="font-semibold leading-tight line-clamp-2" title="{{ $title }}" data-library-field="title">{{ $title }}</p>
                        <x-library.information style="color: rgb(170, 170, 170);" :model="$model" />
                    </div>
                </div>

                <x-library.selection-icon style="top: 8px; right: 8px;" />
            </div>

            <x-catalog-link class="absolute top-0 left-0 w-full h-full" :model="$model" :aria-label="$title" />
    @endswitch
</div>
