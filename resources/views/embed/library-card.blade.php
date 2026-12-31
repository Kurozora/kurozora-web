@php
    $libraryKind = \App\Enums\UserLibraryKind::fromValue($libraryEmbed->kind);
    $isGame = $libraryEmbed->kind === \App\Enums\UserLibraryKind::Game;
    $isManga = in_array($libraryEmbed->kind, [\App\Enums\UserLibraryKind::Manga, \App\Enums\UserLibraryKind::Novel], true);
    $isFilm = $libraryEmbed->kind === \App\Enums\UserLibraryKind::LiveAction;
    $cellStyle = $libraryEmbed->cell_style ?? \App\Enums\LibraryCellStyle::List;
    $titleCount = $titles->count();
    $titleMaximumLines = $libraryEmbed->shows_full_titles ? null : 2;
    $padding = 16;
    $gap = 16;
    $headerHeight = $libraryEmbed->shows_header ? 40 : 0;
    $posterWidth = 112;
    $posterHeight = $isGame ? 112 : 160;
    $posterRadius = $isGame ? 24 : ($isManga ? 4 : 8);

    $cellWidth = $cellStyle === \App\Enums\LibraryCellStyle::Compact ? 112 : 320;

    $columns = match ($libraryEmbed->layout) {
        \App\Enums\LibraryEmbedLayout::Vertical => 1,
        \App\Enums\LibraryEmbedLayout::Row => max(1, $titleCount),
        default => max(1, min($libraryEmbed->image_column_count ?: \App\Models\LibraryEmbed::automaticImageColumnCount($cellStyle), $titleCount)),
    };

    $cells = [];

    foreach ($titles->values() as $index => $trackable) {
        $information = $libraryEmbed->information($trackable, $watchedEpisodeCounts);
        $userRating = $userRatings->get($trackable->id);
        $ratingWidth = $userRating !== null ? 36 : 0;
        $hasInformation = $information !== '' || $userRating !== null;
        $subtitle = empty($trackable->tagline) ? localized_list($trackable->genres?->pluck('name')) : $trackable->tagline;

        $cell = match ($cellStyle) {
            \App\Enums\LibraryCellStyle::Compact => [
                'titleLines' => $wrap($trackable->title, $cellWidth, 14, $titleMaximumLines),
                'informationLines' => $wrap($information, $cellWidth, 12, 1),
                'subtitleLines' => [],
            ],
            \App\Enums\LibraryCellStyle::Detailed => [
                'titleLines' => $wrap($trackable->title, 214, 16, $titleMaximumLines),
                'informationLines' => $wrap($information, 214 - $ratingWidth - 4, 12, 1),
                'subtitleLines' => [],
            ],
            default => [
                'titleLines' => $wrap($trackable->title, 200, 16, $titleMaximumLines),
                'informationLines' => $wrap($information, 200 - $ratingWidth - 4, 12, 1),
                'subtitleLines' => empty($subtitle) ? [] : $wrap($subtitle, 200, 12, 2),
            ],
        };

        $titleLineHeight = $cellStyle === \App\Enums\LibraryCellStyle::Compact ? 17.5 : 20;
        $textHeight = $cellStyle === \App\Enums\LibraryCellStyle::Compact
            ? count($cell['titleLines']) * $titleLineHeight + ($information !== '' ? 4 + 15 : 0) + ($userRating !== null ? 4 + 15 : 0)
            : count($cell['titleLines']) * $titleLineHeight
                + ($hasInformation ? 4 + 15 : 0)
                + (empty($cell['subtitleLines']) ? 0 : 4 + count($cell['subtitleLines']) * 15);

        $cells[] = $cell + [
            'trackable' => $trackable,
            'information' => $information,
            'userRating' => $userRating,
            'hasInformation' => $hasInformation,
            'titleLineHeight' => $titleLineHeight,
            'height' => match ($cellStyle) {
                \App\Enums\LibraryCellStyle::Compact => $posterHeight + 4 + $textHeight,
                \App\Enums\LibraryCellStyle::Detailed => 180,
                default => max($posterHeight, $textHeight),
            },
            'column' => $index % $columns,
            'row' => intdiv($index, $columns),
        ];
    }

    $rowHeights = [];

    foreach ($cells as $cell) {
        $rowHeights[$cell['row']] = max($rowHeights[$cell['row']] ?? 0, $cell['height']);
    }

    $rowOffsets = [];
    $offset = $padding + $headerHeight;

    foreach ($rowHeights as $row => $rowHeight) {
        $rowOffsets[$row] = $offset;
        $offset += $rowHeight + $gap;
    }

    if ($titleCount === 0) {
        $width = 420;
        $height = $padding * 2 + $headerHeight + 240;
    } else {
        $width = $padding * 2 + $columns * $cellWidth + ($columns - 1) * $gap;
        $height = $offset - $gap + $padding;
    }

    $palette = fn (array $colors) => '.background{fill:' . $colors['background'] . '}'
        . '.cell{fill:' . $colors['cell'] . '}'
        . '.text{fill:' . $colors['text'] . '}'
        . '.secondary{fill:' . $colors['secondaryText'] . '}'
        . '.tint{fill:' . $colors['tint'] . '}'
        . '.logo{color:' . $colors['text'] . '}';
    $star = '5,0.5 6.4,3.6 9.8,3.9 7.2,6.1 8,9.5 5,7.7 2,9.5 2.8,6.1 0.2,3.9 3.6,3.6';
@endphp
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $libraryEmbed->libraryTitle() }}">
    <title>{{ $libraryEmbed->libraryTitle() }}</title>

    <style>
        text { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Helvetica, Arial, sans-serif; }
        @switch ($libraryEmbed->appearance)
            @case (\App\Enums\LibraryEmbedAppearance::Light)
                {!! $palette($lightColors) !!}
                @break
            @case (\App\Enums\LibraryEmbedAppearance::Default)
            @case (\App\Enums\LibraryEmbedAppearance::Dark)
                {!! $palette($darkColors) !!}
                @break
            @default
                {!! $palette($lightColors) !!}
                @media (prefers-color-scheme: dark) { {!! $palette($darkColors) !!} }
        @endswitch
    </style>

    <defs>
        <linearGradient id="banner-shade" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0.35" stop-color="#000000" stop-opacity="0" />
            <stop offset="1" stop-color="#000000" stop-opacity="0.85" />
        </linearGradient>
    </defs>

    @if ($isManga)
        <x-book-cover-definitions />
    @elseif ($isFilm)
        <x-film-cover-definitions />
    @endif

    @unless ($libraryEmbed->has_transparent_background)
        <rect class="background" width="{{ $width }}" height="{{ $height }}" rx="12" />
    @endunless

    @if ($libraryEmbed->shows_header)
        <text class="text" x="{{ $padding }}" y="{{ $padding + 18 }}" font-size="16" font-weight="600">{{ __($libraryEmbed->statusDescription()) }}</text>

        <x-logo class="logo" x="{{ $width - $padding - 24 }}" y="{{ $padding }}" width="24" height="24" />
    @endif

    @forelse ($cells as $index => $cell)
        @php
            $trackable = $cell['trackable'];
            $cellX = $padding + $cell['column'] * ($cellWidth + $gap);
            $cellY = $rowOffsets[$cell['row']];
        @endphp

        @switch ($cellStyle)
            @case (\App\Enums\LibraryCellStyle::Detailed)
                @php
                    $detailPosterHeight = $isGame ? 70 : 100;
                    $detailPosterRadius = $isGame ? 15 : ($isManga ? 2.5 : 5);
                    $textX = $cellX + 94;
                    $informationBaseline = $cellY + 180 - 15;
                    $titleBottom = $cell['hasInformation'] ? $informationBaseline - 16 : $cellY + 180 - 12;
                    $titleTop = $titleBottom - count($cell['titleLines']) * $cell['titleLineHeight'];
                @endphp

                <clipPath id="cell-{{ $index }}">
                    <rect x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $cellWidth }}" height="180" rx="12" />
                </clipPath>

                <clipPath id="poster-{{ $index }}">
                    <rect x="{{ $cellX + 12 }}" y="{{ $cellY + 180 - 12 - $detailPosterHeight }}" width="70" height="{{ $detailPosterHeight }}" rx="{{ $detailPosterRadius }}" />
                </clipPath>

                <g clip-path="url(#cell-{{ $index }})">
                    <rect class="cell" x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $cellWidth }}" height="180" />
                    <image href="{{ $banners[$trackable->id] }}" x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $cellWidth }}" height="180" preserveAspectRatio="xMidYMid slice" />
                    <rect x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $cellWidth }}" height="180" fill="url(#banner-shade)" />

                    @if ($isFilm)
                        <x-embeds.film-poster :href="$posters[$trackable->id]" :x="$cellX + 12" :y="$cellY + 180 - 12 - $detailPosterHeight" width="70" :height="$detailPosterHeight" />
                    @else
                        <rect class="cell" x="{{ $cellX + 12 }}" y="{{ $cellY + 180 - 12 - $detailPosterHeight }}" width="70" height="{{ $detailPosterHeight }}" rx="{{ $detailPosterRadius }}" />
                        <image href="{{ $posters[$trackable->id] }}" x="{{ $cellX + 12 }}" y="{{ $cellY + 180 - 12 - $detailPosterHeight }}" width="70" height="{{ $detailPosterHeight }}" preserveAspectRatio="xMidYMid slice" clip-path="url(#poster-{{ $index }})" />
                    @endif

                    @if ($isManga)
                        <svg x="{{ $cellX + 12 }}" y="{{ $cellY + 180 - 12 - $detailPosterHeight }}" width="70" height="{{ $detailPosterHeight }}" viewBox="0 0 112 160"><x-book-cover-sheen /></svg>
                    @endif

                    @foreach ($cell['titleLines'] as $lineIndex => $line)
                        <text x="{{ $textX }}" y="{{ $titleTop + $lineIndex * $cell['titleLineHeight'] + 16 }}" font-size="16" font-weight="600" fill="#FFFFFF">{{ $line }}</text>
                    @endforeach

                    @if ($cell['hasInformation'])
                        @foreach ($cell['informationLines'] as $line)
                            <text x="{{ $textX }}" y="{{ $informationBaseline }}" font-size="12" fill="#FFFFFF" fill-opacity="0.75">{{ $line }}</text>
                        @endforeach

                        @if ($cell['userRating'] !== null)
                            <text class="tint" x="{{ $cellX + $cellWidth - 12 }}" y="{{ $informationBaseline }}" font-size="12" font-weight="700" text-anchor="end">{{ number_format((float) $cell['userRating'], 1) }}</text>
                            <polygon class="tint" transform="translate({{ $cellX + $cellWidth - 12 - 34 }}, {{ $informationBaseline - 9 }})" points="{{ $star }}" />
                        @endif
                    @endif
                </g>
                @break
            @case (\App\Enums\LibraryCellStyle::Compact)
                @php
                    $textTop = $cellY + $posterHeight + 4;
                    $informationBaseline = $textTop + count($cell['titleLines']) * $cell['titleLineHeight'] + 4 + 12;
                    $ratingBaseline = $cell['information'] !== '' ? $informationBaseline + 4 + 15 : $informationBaseline;
                @endphp

                <clipPath id="poster-{{ $index }}">
                    <rect x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $posterWidth }}" height="{{ $posterHeight }}" rx="{{ $posterRadius }}" />
                </clipPath>

                @if ($isFilm)
                    <x-embeds.film-poster :href="$posters[$trackable->id]" :x="$cellX" :y="$cellY" :width="$posterWidth" :height="$posterHeight" />
                @else
                    <rect class="cell" x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $posterWidth }}" height="{{ $posterHeight }}" rx="{{ $posterRadius }}" />
                    <image href="{{ $posters[$trackable->id] }}" x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $posterWidth }}" height="{{ $posterHeight }}" preserveAspectRatio="xMidYMid slice" clip-path="url(#poster-{{ $index }})" />
                @endif

                @if ($isManga)
                    <svg x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $posterWidth }}" height="{{ $posterHeight }}" viewBox="0 0 112 160"><x-book-cover-sheen /></svg>
                @endif

                @foreach ($cell['titleLines'] as $lineIndex => $line)
                    <text class="text" x="{{ $cellX }}" y="{{ $textTop + $lineIndex * $cell['titleLineHeight'] + 14 }}" font-size="14">{{ $line }}</text>
                @endforeach

                @foreach ($cell['informationLines'] as $line)
                    <text class="secondary" x="{{ $cellX }}" y="{{ $informationBaseline }}" font-size="12">{{ $line }}</text>
                @endforeach

                @if ($cell['userRating'] !== null)
                    <polygon class="tint" transform="translate({{ $cellX }}, {{ $ratingBaseline - 9 }})" points="{{ $star }}" />
                    <text class="tint" x="{{ $cellX + 12 }}" y="{{ $ratingBaseline }}" font-size="12" font-weight="700">{{ number_format((float) $cell['userRating'], 1) }}</text>
                @endif
                @break
            @default
                @php
                    $textX = $cellX + $posterWidth + 8;
                    $informationBaseline = $cellY + count($cell['titleLines']) * $cell['titleLineHeight'] + 4 + 12;
                    $subtitleTop = $informationBaseline + ($cell['hasInformation'] ? 7 : -15);
                @endphp

                <clipPath id="poster-{{ $index }}">
                    <rect x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $posterWidth }}" height="{{ $posterHeight }}" rx="{{ $posterRadius }}" />
                </clipPath>

                @if ($isFilm)
                    <x-embeds.film-poster :href="$posters[$trackable->id]" :x="$cellX" :y="$cellY" :width="$posterWidth" :height="$posterHeight" />
                @else
                    <rect class="cell" x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $posterWidth }}" height="{{ $posterHeight }}" rx="{{ $posterRadius }}" />
                    <image href="{{ $posters[$trackable->id] }}" x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $posterWidth }}" height="{{ $posterHeight }}" preserveAspectRatio="xMidYMid slice" clip-path="url(#poster-{{ $index }})" />
                @endif

                @if ($isManga)
                    <svg x="{{ $cellX }}" y="{{ $cellY }}" width="{{ $posterWidth }}" height="{{ $posterHeight }}" viewBox="0 0 112 160"><x-book-cover-sheen /></svg>
                @endif

                @foreach ($cell['titleLines'] as $lineIndex => $line)
                    <text class="text" x="{{ $textX }}" y="{{ $cellY + $lineIndex * $cell['titleLineHeight'] + 16 }}" font-size="16">{{ $line }}</text>
                @endforeach

                @if ($cell['hasInformation'])
                    @foreach ($cell['informationLines'] as $line)
                        <text class="secondary" x="{{ $textX }}" y="{{ $informationBaseline }}" font-size="12">{{ $line }}</text>
                    @endforeach

                    @if ($cell['userRating'] !== null)
                        <text class="tint" x="{{ $cellX + $cellWidth }}" y="{{ $informationBaseline }}" font-size="12" font-weight="700" text-anchor="end">{{ number_format((float) $cell['userRating'], 1) }}</text>
                        <polygon class="tint" transform="translate({{ $cellX + $cellWidth - 34 }}, {{ $informationBaseline - 9 }})" points="{{ $star }}" />
                    @endif
                @endif

                @foreach ($cell['subtitleLines'] as $lineIndex => $line)
                    <text class="secondary" x="{{ $textX }}" y="{{ $subtitleTop + $lineIndex * 15 + 12 }}" font-size="12">{{ $line }}</text>
                @endforeach
        @endswitch
    @empty
        <image href="{{ $emptyImage }}" x="{{ $width / 2 - 80 }}" y="{{ $padding + $headerHeight }}" width="160" height="160" preserveAspectRatio="xMidYMid meet" />

        <text class="text" x="{{ $width / 2 }}" y="{{ $padding + $headerHeight + 190 }}" font-size="14" font-weight="700" text-anchor="middle">{{ $libraryKind->emptyLibraryHeading() }}</text>
        <text class="secondary" x="{{ $width / 2 }}" y="{{ $padding + $headerHeight + 212 }}" font-size="12" text-anchor="middle">{{ $libraryKind->emptyLibraryDescription(strtolower($libraryEmbed->statusDescription())) }}</text>
    @endforelse
</svg>
