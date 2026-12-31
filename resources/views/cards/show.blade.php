@php($library = $content->library)

<div
    style="display: grid; justify-items: center; align-items: start;"
    data-share-looks
    data-title="{{ $content->name }}"
    data-url="{{ $content->url }}"
    data-image="{{ ($content->titleArtworks[0] ?? $content->artwork)['url'] }}"
    data-embed-url="{{ route('embed.cards', array_filter(['item' => $item, 'lines' => implode('.', $lineKeys), 'library' => $library?->text()])) }}"
    @if ($library !== null) data-card-library="{{ $library->text() }}" @endif
    @if (($content->entry['status'] ?? null) !== null) data-status="{{ $content->entry['statusValue'] }}" @endif
    @if (($content->entry['rating'] ?? null) !== null) data-rating="{{ $content->entry['rating'] }}" @endif
>
    @foreach (\App\Enums\ShareCardStyle::getValues() as $style)
        <div style="grid-area: 1 / 1; width: 300px; max-width: 100%;" data-share-look="{{ $style }}">
            <x-share-card :content="$content" :style="$style" />
        </div>
    @endforeach
</div>

@if ($canCustomize)
    <template data-library-controls="{{ $library->choiceText() }}">
        <x-share-card.library-controls :library="$library" />
    </template>
@endif
