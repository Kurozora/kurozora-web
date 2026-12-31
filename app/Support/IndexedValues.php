<?php

namespace App\Support;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Platform;
use Meilisearch\Client as MeilisearchClient;
use Meilisearch\Contracts\SearchQuery;
use Meilisearch\Exceptions\ExceptionInterface;

final class IndexedValues
{
    /**
     * The attributes whose filters offer the values found in the search index.
     *
     * @var string[][]
     */
    const array ATTRIBUTES = [
        Anime::class => ['audio_languages', 'subtitle_languages', 'country_id'],
        Manga::class => ['text_languages', 'country_id'],
        Game::class => ['audio_languages', 'subtitle_languages', 'interface_languages', 'country_id'],
        LiveAction::class => ['audio_languages', 'subtitle_languages', 'country_id'],
        Platform::class => ['generation'],
    ];

    /**
     * The values each attribute of the given models has in the search index.
     *
     * @param string[] $modelClasses
     *
     * @return array[]
     * @throws ExceptionInterface
     */
    public static function of(array $modelClasses): array
    {
        $queries = array_map(
            fn (string $modelClass) => (new SearchQuery())
                ->setIndexUid((new $modelClass)->searchableAs())
                ->setQuery('')
                ->setFacets(self::ATTRIBUTES[$modelClass])
                ->setLimit(0),
            $modelClasses
        );
        $results = app(MeilisearchClient::class)->multiSearch($queries)['results'];
        $values = [];

        foreach ($modelClasses as $position => $modelClass) {
            foreach (self::ATTRIBUTES[$modelClass] as $attribute) {
                $counts = $results[$position]['facetDistribution'][$attribute] ?? [];

                // An unknown generation is indexed as 0.
                $values[$modelClass][$attribute] = array_values(array_filter(array_keys($counts)));
            }
        }

        return $values;
    }

    /**
     * The values each attribute of the given model offers as a filter.
     *
     * @param string $modelClass
     *
     * @return array[]
     */
    public static function offeredBy(string $modelClass): array
    {
        $none = array_fill_keys(self::ATTRIBUTES[$modelClass], []);

        if (config('scout.driver') !== 'meilisearch') {
            return $none;
        }

        try {
            return self::of([$modelClass])[$modelClass];
        } catch (ExceptionInterface $exception) {
            report($exception);

            return $none;
        }
    }
}
