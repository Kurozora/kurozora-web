@props(['model'])

@php
    $rating = $model->relationLoaded('mediaRatings') ? $model->mediaRatings->first()?->rating : null;
    $information = array_filter([
        $model->mediaType?->name,
        $rating > 0 ? '☆ ' . number_format($rating, 1) : null,
    ]);
@endphp

<p {{ $attributes->merge(['class' => 'text-sm leading-tight truncate']) }} data-library-field="information">{{ implode(' · ', $information) }}</p>
