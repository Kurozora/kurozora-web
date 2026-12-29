<?php

namespace App\Support;

use App\Enums\MediaType;
use App\Models\Media;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Collection;

class CatalogImages
{
    // Number of search hits whose images are looked up
    const int MAX_SEARCH_HITS = 200;

    // The highest TV rating of an image
    const int MAX_TV_RATING = 4;

    /**
     * Returns the most popular or matching items of a type that have an image.
     *
     * @param MediaType $type
     * @param string    $collection
     * @param string    $query
     * @param int       $limit
     *
     * @return CursorPaginator
     */
    public static function paginate(MediaType $type, string $collection, string $query, int $limit): CursorPaginator
    {
        $query = trim($query);

        return $query === ''
            ? static::popular($type, $collection)->cursorPaginate($limit)
            : static::matching($type, $collection, $query, $limit);
    }

    /**
     * Returns the images of the given items.
     *
     * @param CursorPaginator $items
     * @param string          $collection
     *
     * @return Collection
     */
    public static function imagesOf(CursorPaginator $items, string $collection): Collection
    {
        return $items->toBase()
            ->map(fn (Model $item) => $item->getFirstMedia($collection)->setRelation('model', $item));
    }

    /**
     * Limits a query to the items whose images suit everyone.
     *
     * @param Builder   $query
     * @param MediaType $type
     *
     * @return void
     */
    public static function onlySafe(Builder $query, MediaType $type): void
    {
        if ($type->is(MediaType::Characters)) {
            return;
        }

        $query->where('tv_rating_id', '<=', self::MAX_TV_RATING)
            ->where('is_nsfw', '=', false);
    }

    /**
     * Returns the items with an image, most popular first.
     *
     * @param MediaType $type
     * @param string    $collection
     *
     * @return EloquentBuilder
     */
    private static function popular(MediaType $type, string $collection): EloquentBuilder
    {
        $modelType = $type->toModel();
        $query = $modelType::query()
            ->with(static::eagerLoads($type, $collection));

        static::onlySafe($query, $type);

        if ($type->is(MediaType::Characters)) {
            return $query->whereHas('media', fn (Builder $query) => $query->where('collection_name', '=', $collection))
                ->where('rank_total', '>', 0)
                ->orderBy('rank_total')
                ->orderBy('id');
        }

        // MySQL scans the whole table when this is a subquery.
        $itemIDs = Media::where('model_type', '=', $modelType)
            ->where('collection_name', '=', $collection)
            ->pluck('model_id');

        return $query->whereIntegerInRaw('id', $itemIDs)
            ->orderByDesc('view_count')
            ->orderByDesc('id');
    }

    /**
     * Returns the items with an image that match the query.
     *
     * @param MediaType $type
     * @param string    $collection
     * @param string    $query
     * @param int       $limit
     *
     * @return CursorPaginator
     */
    private static function matching(MediaType $type, string $collection, string $query, int $limit): CursorPaginator
    {
        $items = $type->toModel()::search($query)
            ->query(function (Builder $builder) use ($type, $collection) {
                static::onlySafe($builder, $type);

                $builder->with(static::eagerLoads($type, $collection))
                    ->whereHas('media', fn (Builder $query) => $query->where('collection_name', '=', $collection));
            })
            ->take(self::MAX_SEARCH_HITS)
            ->get()
            ->take($limit)
            ->values();

        return new CursorPaginator($items, $limit);
    }

    /**
     * Returns the relations an image needs.
     *
     * @param MediaType $type
     * @param string    $collection
     *
     * @return array
     */
    private static function eagerLoads(MediaType $type, string $collection): array
    {
        $relations = [
            'media' => fn (Builder $query) => $query->where('collection_name', '=', $collection),
        ];

        return $type->is(MediaType::Studios) ? $relations : [...$relations, 'translations'];
    }
}
