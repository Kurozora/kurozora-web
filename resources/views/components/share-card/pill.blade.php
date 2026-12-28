@props(['content'])

@if ($content->credit !== null)
    <div data-card-pill>
        <x-share-card.artwork :image="$content->credit['image']" />
        <span>{{ $content->credit['text'] }}</span>
    </div>
@elseif ($content->entry !== null)
    <div data-card-pill data-card-entry="{{ $content->entry['rating'] === null ? 'status' : ($content->entry['status'] === null ? 'rating' : 'both') }}">
        @if ($content->entry['image'] !== null)
            <x-share-card.artwork :image="$content->entry['image']" />
        @endif

        @if ($content->entry['status'] !== null)
            <span data-card-status>{{ $content->entry['status'] }}</span>
        @endif

        @if ($content->entry['rating'] !== null)
            <div data-card-stars role="img" aria-label="{{ __(':x of :y', ['x' => $content->entry['rating'], 'y' => 5]) }}">
                @for ($star = 1; $star <= ceil($content->entry['rating']); $star++)
                    @svg($star <= $content->entry['rating'] ? 'star_fill' : 'star_leadinghalf_fill', 'fill-current', ['width' => 11, 'height' => 11])
                @endfor
            </div>
        @endif
    </div>
@endif
