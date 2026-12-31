@props(['content', 'style', 'isInteractive' => false, 'isPosted' => false])

@php
    $isFullArt = $style === \App\Enums\ShareCardStyle::FullArt;
    $isFoil = $style === \App\Enums\ShareCardStyle::Foil;
    $isStill = $content->artwork['shape'] === 'still';
    $hasLines = $content->lines !== [];
    $titleCount = count($content->titleArtworks);
    $wall = $titleCount === 0 ? [] : array_map(
        fn (int $index) => $content->titleArtworks[$index % $titleCount],
        range(0, \App\Support\LibraryCard::MAXIMUM_TITLES - 1)
    );
@endphp

<article
    {{ $attributes }}
    style="{{ $content->palette->css() }} @if ($isFoil) --foil-etching: url('{{ versioned_asset('images/patterns/foil_etching.webp') }}'); --foil-glitter: url('{{ versioned_asset('images/patterns/foil_glitter.webp') }}'); @endif"
    data-share-card="{{ strtolower(\App\Enums\ShareCardStyle::getKey($style)) }}"
    @if ($isPosted) data-card-posted @endif
    @if ($isInteractive && $content->appleMusicID !== null) data-music-song data-am-id="{{ $content->appleMusicID }}" @endif
>
    <div data-card-background>
        @if ($isFoil)
            <div data-card-foil="below"><i></i><i></i></div>
        @endif
    </div>

    @if ($isFullArt && $content->isSong && !$hasLines)
        <div data-card-cover><img src="{{ $content->artwork['url'] }}" alt=""></div>
    @elseif ($isFullArt && $wall !== [])
        <div data-card-hero="wall" data-card-wall="{{ $wall[0]['shape'] }}">
            @foreach ($wall as $image)
                <x-share-card.artwork :image="$image" />
            @endforeach
        </div>
    @elseif ($isFullArt)
        <div data-card-hero="{{ $content->banner === null ? 'blurred' : 'wide' }}"><img src="{{ ($content->banner ?? $content->artwork)['url'] }}" alt=""></div>
    @endif

    @if ($hasLines)
        <div data-card-lines>
            @foreach ($content->lines as $line)
                <p>
                    {{ $line['text'] }}

                    @if ($line['pronunciation'] !== null)
                        <small>{{ $line['pronunciation'] }}</small>
                    @endif
                </p>
            @endforeach
        </div>
    @else
        <div data-card-main="{{ $isStill ? 'still' : '' }}">
            @if (!$isFullArt && $titleCount > 0)
                <div data-card-fan="{{ $content->titleArtworks[0]['shape'] }}">
                    @foreach ([1, 2, 0] as $index)
                        @isset($content->titleArtworks[$index])
                            <x-share-card.artwork :image="$content->titleArtworks[$index]" data-card-place="{{ $index + 1 }}" />
                        @endisset
                    @endforeach
                </div>
            @elseif (!$isFullArt || (!$isStill && !$content->isSong))
                <x-share-card.artwork :image="$content->artwork" />
            @endif

            <div class="max-w-full" data-card-title>
                @if ($isInteractive && !$isPosted)
                    <a class="no-external-icon" href="{{ $content->url }}" target="_blank" rel="noopener"><p data-card-name>{{ $content->name }}</p></a>
                @else
                    <p data-card-name>{{ $content->name }}</p>
                @endif

                @if ($content->detail !== null)
                    <p data-card-detail>{{ $content->detail }}</p>
                @endif
            </div>

            <div class="flex flex-col {{ $isFullArt ? 'items-start' : 'items-center' }} w-full" data-card-extras>
                @if ($isFullArt || !$isFoil)
                    @if ($isFullArt)
                        <x-share-card.pill :content="$content" />
                    @endif

                    @if ($content->relatedArtworks !== [])
                        <div data-card-strip>
                            @foreach ($content->relatedArtworks as $image)
                                <x-share-card.artwork :image="$image" />
                            @endforeach
                        </div>
                    @endif
                @endif

                @if ($content->stats !== [] && ($isFoil || $content->alwaysShowsStats))
                    <div data-card-stats>
                        @foreach ($content->stats as $stat)
                            <div>{{ $stat['value'] }}<small>{{ $stat['label'] }}</small></div>
                        @endforeach
                    </div>
                @endif

                @if (!$isFullArt && (!$isFoil || $content->credit !== null))
                    <x-share-card.pill :content="$content" />
                @endif
            </div>
        </div>

        @if ($content->appearance !== null)
            <div data-card-appearance="{{ count($content->appearance['artworks']) > 1 ? 'many' : 'one' }}">
                <div data-card-strip>
                    @foreach ($content->appearance['artworks'] as $image)
                        <x-share-card.artwork :image="$image" />
                    @endforeach
                </div>

                <div data-card-label>
                    <b>{{ $content->appearance['title'] }}</b>

                    @if ($content->appearance['detail'] !== null)
                        <span>{{ $content->appearance['detail'] }}</span>
                    @endif
                </div>
            </div>
        @endif
    @endif

    <footer data-card-footer>
        @if ($hasLines)
            <x-share-card.artwork :image="$content->artwork" />

            <div data-card-label>
                <b>{{ $content->name }}</b>
                <span>{{ $content->detail }}</span>
            </div>
        @else
            <div data-card-brand>
                <x-logo width="17" height="17" />
                {{ config('app.name') }}
            </div>
        @endif

        @if (!$isInteractive)
            <span data-card-action="{{ $content->isSong ? 'play' : 'page' }}">
                @if ($content->action['icon'] !== null)
                    @svg($content->action['icon'], 'fill-current', ['width' => $content->isSong ? 16 : 12, 'height' => $content->isSong ? 16 : 12])
                @endif

                @if (!$content->isSong)
                    {{ $content->action['title'] }}
                @endif
            </span>
        @elseif ($content->appleMusicID !== null)
            <button type="button" title="{{ $content->action['title'] }}" data-card-action="play" data-music-play>
                <span data-music-icon="play">@svg('play_fill', 'fill-current', ['width' => 16, 'height' => 16])</span>
                <span data-music-icon="pause" hidden>@svg('pause_fill', 'fill-current', ['width' => 16, 'height' => 16])</span>
            </button>
        @elseif ($isPosted && $content->libraryTitle() !== null)
            <x-library-button variant="card" :model="$content->libraryTitle()" />
        @elseif ($isPosted && $content->library !== null)
            <a href="{{ $content->url }}" data-card-action="page" wire:navigate.hover>{{ $content->action['title'] }}</a>
        @elseif (!$isPosted)
            <a class="no-external-icon" href="{{ $content->url }}" target="_blank" rel="noopener" title="{{ $content->action['title'] }}" data-card-action="{{ $content->isSong ? 'play' : 'page' }}">
                @if ($content->action['icon'] !== null)
                    @svg($content->action['icon'], 'fill-current', ['width' => $content->isSong ? 16 : 12, 'height' => $content->isSong ? 16 : 12])
                @endif

                @if (!$content->isSong)
                    {{ $content->action['title'] }}
                @endif
            </a>
        @endif
    </footer>

    @if ($isPosted)
        <a class="absolute inset-0" href="{{ $content->url }}" aria-label="{{ $content->name }}" wire:navigate.hover></a>
    @endif

    @if ($isFoil)
        <div data-card-foil="above"><i></i><i></i></div>
    @endif
</article>
