<?php

namespace App\Models;

use Exception;
use Laravel\Scout\Searchable;

class SearchQuery extends KModel
{
    use Searchable;

    // Table name
    const string TABLE_NAME = 'search_queries';
    protected $table = self::TABLE_NAME;

    /**
     * The number of searches a phrase needs before it's suggested.
     */
    private const int MINIMUM_HITS = 5;

    /**
     * The number of search hits fetched for each phrase suggested.
     */
    const int OVERSAMPLING = 5;

    /**
     * The longest phrase recorded.
     */
    private const int MAXIMUM_LENGTH = 100;

    /**
     * The patterns of email addresses, links and phone numbers.
     */
    private const array PRIVATE_PATTERNS = [
        '/\S@\S/u',
        '/:\/\/|\bwww\.|[a-z0-9-]\.[a-z]{2,}\/|[a-z0-9-]\.(?:com|net|org|io|app|me|co)\b/u',
        '/(?:\d[\s().-]*){7,}/u',
    ];

    /**
     * Records a completed search after the response is sent.
     *
     * @param string $query
     *
     * @return void
     */
    public static function log(string $query): void
    {
        $normalized = trim(preg_replace('/\s+/', ' ', mb_strtolower($query)));
        $length = mb_strlen($normalized);

        if ($length < 2 || $length > static::MAXIMUM_LENGTH || static::looksPrivate($normalized)) {
            return;
        }

        defer(function () use ($normalized) {
            try {
                $existing = static::query()->where('query', $normalized)->first();

                if ($existing === null) {
                    static::create(['query' => $normalized]);
                    return;
                }

                $existing->increment('hits');

                // Incrementing doesn't fire the event Scout indexes on.
                if ($existing->hits % static::MINIMUM_HITS === 0) {
                    $existing->searchable();
                }
            } catch (Exception $exception) {
                logger()->channel('stderr')->warning('Failed to log search query: ' . $exception->getMessage());
            }
        });
    }

    /**
     * Whether the phrase looks like contact details or a link.
     *
     * @param string $phrase
     *
     * @return bool
     */
    private static function looksPrivate(string $phrase): bool
    {
        return array_any(static::PRIVATE_PATTERNS, fn (string $pattern) => preg_match($pattern, $phrase) === 1);
    }

    /**
     * The popular search phrases completing the given query.
     *
     * @param string $query
     * @param int    $limit
     *
     * @return array
     */
    public static function suggest(string $query, int $limit = 5): array
    {
        try {
            $hits = static::search($query)
                ->take($limit * static::OVERSAMPLING)
                ->raw()['hits'];

            return static::completions($hits, $query, $limit);
        } catch (Exception $exception) {
            logger()->channel('stderr')->warning('Failed to fetch search phrase suggestions: ' . $exception->getMessage());
            return [];
        }
    }

    /**
     * The phrases among the search hits that complete the given query.
     *
     * @param array  $hits
     * @param string $query
     * @param int    $limit
     *
     * @return array
     */
    public static function completions(array $hits, string $query, int $limit): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', mb_strtolower($query)));

        if (mb_strlen($normalized) < 2) {
            return [];
        }

        return collect($hits)
            ->where('hits', '>=', static::MINIMUM_HITS)
            ->pluck('query')
            ->filter(fn ($phrase) => $phrase !== $normalized && str_starts_with($phrase, $normalized))
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Whether the phrase belongs in the search index.
     *
     * @return bool
     */
    public function shouldBeSearchable(): bool
    {
        return $this->hits >= static::MINIMUM_HITS;
    }

    /**
     * Whether the phrase was in the search index before the update.
     *
     * @return bool
     */
    public function wasSearchableBeforeUpdate(): bool
    {
        return $this->getOriginal('hits') >= static::MINIMUM_HITS;
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'query' => $this->query,
            'hits' => $this->hits,
        ];
    }
}
