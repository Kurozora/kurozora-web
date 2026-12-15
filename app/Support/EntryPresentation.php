<?php

namespace App\Support;

use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Media;
use App\Models\Season;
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
     * The anime whose title contains the search.
     *
     * @param string $search
     * @param array  $excludedIDs
     * @param int    $limit
     *
     * @return array Each anime's title, detail line and poster by ID.
     */
    public static function animeMatches(string $search, array $excludedIDs, int $limit): array
    {
        $search = trim($search);

        if (mb_strlen($search) < 2) {
            return [];
        }

        $like = '%' . addcslashes($search, '%_\\') . '%';

        return Anime::query()
            ->with(['translation', ...self::withImages(MediaCollection::Poster)])
            ->where(fn ($query) => $query->whereTranslationLike('title', $like)->orWhere('original_title', 'like', $like))
            ->whereKeyNot($excludedIDs)
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Anime $anime) => [$anime->id => [
                'label' => $anime->title,
                'detail' => self::titleDetail($anime),
                'image' => self::firstImage($anime, MediaCollection::Poster, 'anime_poster'),
            ]])
            ->all();
    }

    /**
     * An anime, season or episode as a row in a list of picks.
     *
     * @param Model $entry
     *
     * @return array The entry's name, detail line and picture.
     */
    public static function pickerRow(Model $entry): array
    {
        return match (true) {
            $entry instanceof Season => [
                'label' => (string) $entry->title,
                'detail' => __('Season :x', ['x' => $entry->number]),
                'image' => self::firstImage($entry, MediaCollection::Poster, 'anime_poster'),
            ],
            $entry instanceof Episode => [
                'label' => (string) $entry->title,
                'detail' => __('Episode :x · :y', ['x' => $entry->number_total, 'y' => $entry->started_at?->inUserTimezone()->isoFormat('ll') ?? __('Not aired yet')]),
                'image' => self::firstImage($entry, MediaCollection::Banner, 'episode_banner'),
            ],
            default => [
                'label' => (string) $entry->getAttribute('title'),
                'detail' => self::titleDetail($entry),
                'image' => self::firstImage($entry, MediaCollection::Poster, 'anime_poster'),
            ],
        };
    }

    /**
     * The seasons or episodes of the entry's anime whose title or number matches the search.
     *
     * @param Model  $entry
     * @param string $search
     * @param int    $limit
     *
     * @return array Each sibling's name, detail line and picture by ID.
     */
    public static function siblingMatches(Model $entry, string $search, int $limit): array
    {
        $search = trim($search);
        $animeID = $entry instanceof Season ? $entry->anime_id : $entry->season()->withoutGlobalScopes()->value('anime_id');
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $query = $entry instanceof Season
            ? Season::withoutGlobalScopes()->where('anime_id', '=', $animeID)->orderBy('number')
            : Episode::withoutGlobalScopes()->whereIn('season_id', Season::withoutGlobalScopes()->where('anime_id', '=', $animeID)->select('id'))->orderBy('number_total');

        if ($search === '' && $entry instanceof Episode) {
            return [];
        }

        return $query->with(['translation', ...self::withImages($entry instanceof Season ? MediaCollection::Poster : MediaCollection::Banner)])
            ->whereNull('deleted_at')
            ->whereKeyNot($entry->getKey())
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereTranslationLike('title', $like)
                ->when(ctype_digit($search), fn ($query) => $query->orWhere($entry instanceof Season ? 'number' : 'number_total', '=', (int) $search))))
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Model $sibling) => [$sibling->getKey() => self::pickerRow($sibling)])
            ->all();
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
