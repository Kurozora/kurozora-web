<?php

namespace App\Support;

use App\Models\FeedMessage;
use App\Models\FeedMessageHashtag;
use App\Models\Hashtag;
use Illuminate\Support\Facades\Cache;

final class TrendingHashtags
{
    /**
     * The number of hashtags listed.
     */
    private const int LIMIT = 5;

    /**
     * The days in which a hashtag trends.
     */
    private const int RECENT_DAYS = 7;

    /**
     * The weeks that show a hashtag's usual activity.
     */
    private const int BASELINE_WEEKS = 4;

    /**
     * The fewest people a trending hashtag needs.
     */
    private const int MINIMUM_PEOPLE = 2;

    /**
     * The people expected to use a hashtag without a history.
     */
    private const float MINIMUM_EXPECTED_PEOPLE = 0.5;

    /**
     * The seconds the hashtags stay fresh and can be shown for.
     */
    private const array CACHE_SECONDS = [300, 900];

    /**
     * The hashtags used by more people than usual.
     *
     * @return array
     */
    public static function get(): array
    {
        return Cache::flexible('feed:trending-hashtags', self::CACHE_SECONDS, fn () => self::load());
    }

    /**
     * Ranks the hashtags by how far they are above their usual activity.
     *
     * @return array
     */
    private static function load(): array
    {
        $recentSince = now()->subDays(self::RECENT_DAYS);
        $baselineSince = $recentSince->copy()->subWeeks(self::BASELINE_WEEKS);
        $hashtags = Hashtag::TABLE_NAME;
        $feedMessages = FeedMessage::TABLE_NAME;
        $feedMessageHashtags = FeedMessageHashtag::TABLE_NAME;

        return FeedMessageHashtag::query()
            ->join($hashtags, $hashtags . '.id', '=', $feedMessageHashtags . '.hashtag_id')
            ->join($feedMessages, $feedMessages . '.id', '=', $feedMessageHashtags . '.feed_message_id')
            ->whereNull([$hashtags . '.deleted_at', $feedMessageHashtags . '.deleted_at', $feedMessages . '.audience_user_id'])
            ->where($feedMessages . '.is_nsfw', '=', false)
            ->where($feedMessages . '.created_at', '>=', $baselineSince)
            ->groupBy($hashtags . '.id', $hashtags . '.name')
            ->toBase()
            ->select($hashtags . '.name')
            ->selectRaw("COUNT(DISTINCT CASE WHEN $feedMessages.created_at >= ? THEN $feedMessages.user_id END) as recent_people", [$recentSince])
            ->selectRaw("COUNT(DISTINCT CASE WHEN $feedMessages.created_at < ? THEN $feedMessages.user_id END) as baseline_people", [$recentSince])
            ->selectRaw("COUNT(DISTINCT CASE WHEN $feedMessages.created_at >= ? THEN $feedMessages.id END) as recent_messages", [$recentSince])
            ->having('recent_people', '>=', self::MINIMUM_PEOPLE)
            ->get()
            ->map(function (object $hashtag) {
                $expected = max($hashtag->baseline_people / self::BASELINE_WEEKS, self::MINIMUM_EXPECTED_PEOPLE);
                $growth = max(0, $hashtag->recent_people - $expected);

                return [
                    'name' => $hashtag->name,
                    'count' => (int) $hashtag->recent_messages,
                    'score' => $growth ** 2 / $expected,
                ];
            })
            ->filter(fn (array $hashtag) => $hashtag['score'] > 0)
            ->sortBy([['score', 'desc'], ['count', 'desc'], ['name', 'asc']])
            ->take(self::LIMIT)
            ->values()
            ->all();
    }
}
