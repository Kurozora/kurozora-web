<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

abstract class RankedPosts
{
    /**
     * The person the posts are ranked for.
     *
     * @var User|null $viewer
     */
    protected ?User $viewer;

    /**
     * Whether the posts are loaded for the API.
     *
     * @var bool $forResource
     */
    protected bool $forResource;

    /**
     * Create a new ranking.
     *
     * @param User|null $viewer
     * @param bool      $forResource
     */
    public function __construct(?User $viewer, bool $forResource = false)
    {
        $this->viewer = $viewer;
        $this->forResource = $forResource;
    }

    /**
     * The cache key of the ranked list.
     *
     * @return string
     */
    abstract protected function cacheKey(): string;

    /**
     * Orders the posts by the viewer's likely interest.
     *
     * @param int $rankedAt
     *
     * @return array
     */
    abstract protected function rank(int $rankedAt): array;

    /**
     * A page of ranked posts.
     *
     * @param Cursor|null $cursor
     * @param int         $perPage
     * @param string      $cursorName
     *
     * @return CursorPaginator
     */
    public function paginate(?Cursor $cursor, int $perPage, string $cursorName): CursorPaginator
    {
        $parameters = $cursor?->toArray() ?? [];
        $position = max(0, (int) ($parameters['feed_position'] ?? 0));
        $rankedAt = min(now()->timestamp, (int) ($parameters['feed_ranked_at'] ?? now()->timestamp));

        // Guests share a ranking per minute.
        if ($this->viewer === null) {
            $rankedAt -= $rankedAt % 60;
        }

        $ranking = $this->ranking($rankedAt);
        $posts = collect();

        // Fill the gaps deleted and muted posts leave.
        do {
            $ids = $this->idsAt($ranking, $position, $perPage + 1 - $posts->count());
            $positions = array_flip($ids);

            foreach ($this->load($ids)->sortBy(fn (Post $post) => $positions[$post->id]) as $post) {
                $post->setAttribute('feed_position', $position + $positions[$post->id] + 1);
                $post->setAttribute('feed_ranked_at', $rankedAt);
                $post->syncOriginal();
                $posts->push($post);
            }

            $position += count($ids);
        } while ($ids !== [] && $posts->count() <= $perPage);

        $this->attachReplies($posts, $ranking);

        return new CursorPaginator($posts, $perPage, $cursor, [
            'path' => Paginator::resolveCurrentPath(),
            'cursorName' => $cursorName,
            'parameters' => ['feed_position', 'feed_ranked_at'],
        ]);
    }

    /**
     * Adds the replies shown under the posts.
     *
     * @param Collection $posts
     * @param array      $ranking
     *
     * @return void
     */
    protected function attachReplies(Collection $posts, array $ranking): void {}

    /**
     * The viewer's ranking at the given time.
     *
     * @param int $rankedAt
     *
     * @return array
     */
    protected function ranking(int $rankedAt): array
    {
        return Cache::remember(
            implode(':', [$this->cacheKey(), $this->viewer?->id ?? 'guest', $rankedAt]),
            now()->addHour(),
            fn () => $this->rank($rankedAt)
        );
    }

    /**
     * The post ids at the given position.
     *
     * @param array $ranking
     * @param int   $position
     * @param int   $limit
     *
     * @return int[]
     */
    protected function idsAt(array $ranking, int $position, int $limit): array
    {
        return array_slice($ranking['ids'], $position, $limit);
    }

    /**
     * The posts with everything their lockup shows.
     *
     * @param int[] $ids
     *
     * @return EloquentCollection
     */
    protected function load(array $ids): EloquentCollection
    {
        if ($ids === []) {
            return new EloquentCollection();
        }

        $query = $this->forResource
            ? Post::forResource($this->viewer)
            : Post::forLockup($this->viewer);

        return $query->notMutedBy($this->viewer)
            ->whereKey($ids)
            ->get();
    }
}
