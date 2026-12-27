<?php

namespace App\Support;

use App\Models\FeedMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

abstract class RankedFeedMessages
{
    /**
     * The person the messages are ranked for.
     *
     * @var User|null $viewer
     */
    protected ?User $viewer;

    /**
     * Whether the messages are loaded for the API.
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
     * Orders the messages by the viewer's likely interest.
     *
     * @param int $rankedAt
     *
     * @return array
     */
    abstract protected function rank(int $rankedAt): array;

    /**
     * A page of ranked messages.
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
        $feedMessages = collect();

        // Fill the gaps deleted and muted messages leave.
        do {
            $ids = $this->idsAt($ranking, $position, $perPage + 1 - $feedMessages->count());
            $positions = array_flip($ids);

            foreach ($this->load($ids)->sortBy(fn (FeedMessage $feedMessage) => $positions[$feedMessage->id]) as $feedMessage) {
                $feedMessage->setAttribute('feed_position', $position + $positions[$feedMessage->id] + 1);
                $feedMessage->setAttribute('feed_ranked_at', $rankedAt);
                $feedMessage->syncOriginal();
                $feedMessages->push($feedMessage);
            }

            $position += count($ids);
        } while ($ids !== [] && $feedMessages->count() <= $perPage);

        $this->attachReplies($feedMessages, $ranking);

        return new CursorPaginator($feedMessages, $perPage, $cursor, [
            'path' => Paginator::resolveCurrentPath(),
            'cursorName' => $cursorName,
            'parameters' => ['feed_position', 'feed_ranked_at'],
        ]);
    }

    /**
     * Adds the replies shown under the messages.
     *
     * @param Collection $feedMessages
     * @param array      $ranking
     *
     * @return void
     */
    protected function attachReplies(Collection $feedMessages, array $ranking): void {}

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
     * The message ids at the given position.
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
     * The messages with everything their lockup shows.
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
            ? FeedMessage::forResource($this->viewer)
            : FeedMessage::forLockup($this->viewer);

        return $query->notMutedBy($this->viewer)
            ->whereKey($ids)
            ->get();
    }
}
