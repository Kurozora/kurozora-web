@props(['model', 'kind', 'href', 'cellStyle', 'layout', 'information' => '', 'userRating' => null, 'fullTitle' => false])

@php
    $titleClamp = $fullTitle ? '' : 'line-clamp-2';
    $isGame = $kind === \App\Enums\UserLibraryKind::Game;
    $widthClass = match (true) {
        $layout === \App\Enums\LibraryEmbedLayout::Vertical => 'w-full',
        $layout === \App\Enums\LibraryEmbedLayout::Grid => 'w-full sm:w-80 grow',
        default => 'w-3/4 max-w-sm sm:w-80 shrink-0 snap-normal snap-start',
    };
    $subtitle = empty($model->tagline)
        ? localized_list($model->genres?->pluck('name'))
        : $model->tagline;
@endphp

@switch ($cellStyle)
    @case (\App\Enums\LibraryCellStyle::Detailed)
        @php
            $bannerMedia = $model->getFirstMedia(\App\Enums\MediaCollection::Banner) ?? $model->getFirstMedia(\App\Enums\MediaCollection::Poster);
            $bannerURL = $model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_banner.webp');
            $posterMedia = $model->getFirstMedia(\App\Enums\MediaCollection::Poster);
            $posterURL = $model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp');
        @endphp

        <a
            class="relative block {{ $widthClass }} aspect-video rounded-xl overflow-hidden no-external-icon"
            style="max-width: 400px; {{ $bannerMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            href="{{ $href }}"
            target="_blank"
            rel="noopener"
        >
            <img class="absolute top-0 left-0 w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $bannerURL }}" @if ($bannerMedia?->srcset()) data-srcset="{{ $bannerMedia->srcset() }}" @endif alt="{{ $model->title }} Banner">

            <div class="absolute top-0 left-0 w-full h-full" style="background: linear-gradient(transparent 35%, rgba(0, 0, 0, 0.85));"></div>

            <div class="absolute bottom-0 left-0 right-0 flex items-end gap-3 pt-2 pr-3 pb-3 pl-3">
                @if (in_array($kind, [\App\Enums\UserLibraryKind::Manga, \App\Enums\UserLibraryKind::Novel], true))
                    <x-book-cover style="width: 70px; height: 100px;">
                        <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $posterURL }}" @if ($posterMedia?->srcset()) data-srcset="{{ $posterMedia->srcset() }}" @endif alt="{{ $model->title }} Poster">
                    </x-book-cover>
                @elseif ($kind === \App\Enums\UserLibraryKind::LiveAction)
                    <x-film-cover style="width: 70px; height: 100px;">
                        <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $posterURL }}" @if ($posterMedia?->srcset()) data-srcset="{{ $posterMedia->srcset() }}" @endif alt="{{ $model->title }} Poster">
                    </x-film-cover>
                @else
                    <picture
                        class="relative shrink-0 overflow-hidden {{ $isGame ? 'rounded-xl' : 'rounded-lg' }}"
                        style="width: 70px; height: {{ $isGame ? 70 : 100 }}px; {{ $posterMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                    >
                        <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $posterURL }}" @if ($posterMedia?->srcset()) data-srcset="{{ $posterMedia->srcset() }}" @endif alt="{{ $model->title }} Poster">

                        <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 {{ $isGame ? 'rounded-xl' : 'rounded-lg' }}"></div>
                    </picture>
                @endif

                <div class="flex flex-col gap-1 w-full min-w-0" style="color: #FFFFFF;">
                    <p class="font-semibold leading-tight {{ $titleClamp }}" title="{{ $model->title }}">{{ $model->title }}</p>

                    <x-embeds.library-information :information="$information" :user-rating="$userRating" style="color: rgba(255, 255, 255, 0.75);" />
                </div>
            </div>
        </a>
        @break
    @case (\App\Enums\LibraryCellStyle::Compact)
        <a class="relative flex flex-col gap-1 w-28 shrink-0 snap-normal snap-start no-external-icon" href="{{ $href }}" target="_blank" rel="noopener">
            <x-lockups.media-poster :model="$model" :kind="$kind" />

            <p class="text-sm leading-tight {{ $titleClamp }}" title="{{ $model->title }}">{{ $model->title }}</p>

            <x-embeds.library-information class="text-secondary" :information="$information" :user-rating="$userRating" :stacked="true" />
        </a>
        @break
    @default
        <a class="relative flex gap-2 {{ $widthClass }} no-external-icon" href="{{ $href }}" target="_blank" rel="noopener">
            <x-lockups.media-poster :model="$model" :kind="$kind" />

            <div class="flex flex-col gap-1 w-full min-w-0">
                <p class="leading-tight {{ $titleClamp }}" title="{{ $model->title }}">{{ $model->title }}</p>

                <x-embeds.library-information class="text-secondary" :information="$information" :user-rating="$userRating" />

                @if (!empty($subtitle))
                    <p class="text-xs leading-tight text-secondary line-clamp-2" title="{{ $subtitle }}">{{ $subtitle }}</p>
                @endif
            </div>
        </a>
@endswitch
