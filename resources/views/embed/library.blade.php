@php
    $isRow = $libraryEmbed->layout === \App\Enums\LibraryEmbedLayout::Row;
    $statusDescription = __($libraryEmbed->statusDescription());
    $themeMedia = match ($libraryEmbed->appearance) {
        \App\Enums\LibraryEmbedAppearance::Light => ['light' => 'all', 'dark' => 'not all'],
        \App\Enums\LibraryEmbedAppearance::Default, \App\Enums\LibraryEmbedAppearance::Dark => ['light' => 'not all', 'dark' => 'all'],
        default => ['light' => '(prefers-color-scheme: light)', 'dark' => '(prefers-color-scheme: dark)'],
    };
@endphp

<x-layouts.embed :uses-site-theme="false">
    <x-slot:title>
        {{ $libraryEmbed->libraryTitle() }}
    </x-slot:title>

    <x-slot:meta>
        <meta name="robots" content="noindex" />
        <link rel="canonical" href="{{ $libraryEmbed->libraryUrl() }}">
        <link rel="alternate" type="application/json+oembed" href="{{ route('oembed', ['format' => 'json', 'url' => route('embed.library', $libraryEmbed)]) }}">
        <link rel="alternate" type="text/xml+oembed" href="{{ route('oembed', ['format' => 'xml', 'url' => route('embed.library', $libraryEmbed)]) }}">
    </x-slot:meta>

    <x-slot:styles>
        @foreach ($themeMedia as $themeSlot => $media)
            <style media="{{ $media }}" data-library-embed-theme="{{ $themeSlot }}">
                :root { color-scheme: {{ $themeSlot }}; }
                {!! $libraryEmbed->theme($themeSlot)->toCSS() !!}
            </style>
        @endforeach

        @if ($libraryEmbed->has_transparent_background)
            <style>
                :root { color-scheme: normal; }
                body.app-theme { background-color: transparent; }
            </style>
        @endif
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/library-embed.js'])
    </x-slot:scripts>

    <main class="flex flex-col h-full">
        @if (in_array($libraryEmbed->kind, [\App\Enums\UserLibraryKind::Manga, \App\Enums\UserLibraryKind::Novel], true))
            <x-book-cover-definitions />
        @elseif ($libraryEmbed->kind === \App\Enums\UserLibraryKind::LiveAction)
            <x-film-cover-definitions />
        @endif

        @if ($libraryEmbed->shows_header)
            <header class="flex items-center justify-between gap-4 shrink-0 pt-4 pl-4 pr-4" data-library-embed-header>
                <a class="font-semibold truncate no-external-icon" href="{{ $libraryEmbed->libraryUrl() }}" target="_blank" rel="noopener">{{ $statusDescription }}</a>

                <a class="shrink-0 no-external-icon" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <x-logo class="block h-6 w-auto text-primary" />
                </a>
            </header>
        @endif

        <div class="flex-1 pt-4 pb-4 overflow-y-auto" style="min-height: 0;" data-library-embed-content>
            @if ($titles->isEmpty())
                <x-library-empty-state :kind="$libraryEmbed->kind" :status="strtolower($libraryEmbed->statusDescription())" />
            @elseif ($libraryEmbed->layout === \App\Enums\LibraryEmbedLayout::Vertical)
                <div class="flex flex-col gap-4 pl-4 pr-4">
                    <x-embeds.library-titles :library-embed="$libraryEmbed" :titles="$titles" :user-ratings="$userRatings" :watched-episode-counts="$watchedEpisodeCounts" />
                </div>
            @else
                <x-rows.container
                    :lockup="$libraryEmbed->cell_style === \App\Enums\LibraryCellStyle::Compact ? 'person' : 'small'"
                    :is-row="$isRow"
                    :safe-area-inset-enabled="false"
                >
                    <x-embeds.library-titles :library-embed="$libraryEmbed" :titles="$titles" :user-ratings="$userRatings" :watched-episode-counts="$watchedEpisodeCounts" />
                </x-rows.container>
            @endif
        </div>
    </main>
</x-layouts.embed>
