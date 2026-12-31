@props(['title'])

<x-share-card.artwork :image="\App\Support\ShareCardContent::titleArtwork($title, true)" data-library-artwork {{ $attributes }} />
