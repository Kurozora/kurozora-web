<?php

namespace App\Support;

use App\Models\Media;
use Closure;
use Illuminate\Database\Eloquent\Model;

final class EntryPresentation
{
    /**
     * The eager loads that bring a record's images of the collection.
     *
     * @param string $collection
     *
     * @return array
     */
    public static function withImages(string $collection): array
    {
        return [
            'media' => fn ($query) => $query->where('collection_name', '=', $collection)->orderBy('order_column'),
        ];
    }

    /**
     * The address of the smallest copy of a record's first image in the collection.
     *
     * @param Model|null $model
     * @param string     $collection
     * @param string     $placeholder The name of the placeholder image used when there's none.
     *
     * @return string
     */
    public static function firstImage(?Model $model, string $collection, string $placeholder): string
    {
        $media = $model?->relationLoaded('media')
            ? $model->getRelation('media')->firstWhere('collection_name', $collection)
            : null;

        return $media instanceof Media
            ? $media->smallestCopyUrl()
            : asset('images/placeholders/' . $placeholder . '.webp');
    }

    /**
     * The kind and year of a title.
     *
     * @param Model $title
     *
     * @return string
     */
    public static function titleDetail(Model $title): string
    {
        $year = $title->getAttribute('started_at')?->year ?? $title->getAttribute('published_at')?->year;

        return $year === null
            ? __(class_basename($title))
            : __(':x · :y', ['x' => __(class_basename($title)), 'y' => $year]);
    }

    /**
     * The helpers as callables for closures that describe entries.
     *
     * @return Closure[]
     */
    public static function callables(): array
    {
        return [self::withImages(...), self::firstImage(...), self::titleDetail(...)];
    }
}
