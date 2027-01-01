<?php

namespace App\Support;

use App\Models\Hashtaggable;
use App\Models\Mention;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

final class RelatedPosts
{
    /**
     * The number of posts listed.
     */
    private const int LIMIT = 5;

    /**
     * The number of posts considered.
     */
    private const int CANDIDATES = 25;

    /**
     * The posts to discover after reading the given one.
     *
     * @param Post      $post
     * @param User|null $viewer
     * @param bool      $forResource
     *
     * @return EloquentCollection
     */
    public static function get(Post $post, ?User $viewer, bool $forResource = false): EloquentCollection
    {
        $positions = self::sharedTopicIDs($post)
            ->merge((new FeedRanking($viewer, true))->topIDs(self::CANDIDATES))
            ->unique()
            ->diff([$post->id, $post->parent_post_id])
            ->values()
            ->flip();

        $visibleIDs = Post::noReplies()
            ->notMutedBy($viewer)
            ->visibleTo($viewer)
            ->whereKey($positions->keys())
            ->where('content', '!=', '')
            ->where(function (Builder $query) use ($post) {
                $query->whereNull('parent_post_id')
                    ->orWhere('parent_post_id', '!=', $post->id);
            })
            ->pluck('id')
            ->sortBy(fn (int $id) => $positions[$id])
            ->take(self::LIMIT);

        $query = $forResource
            ? Post::forResource($viewer)
            : Post::forLockup($viewer);

        return $query->whereKey($visibleIDs)
            ->get()
            ->sortBy(fn (Post $related) => $positions[$related->id])
            ->values();
    }

    /**
     * The ids of the most popular posts with the same hashtags or titles.
     *
     * @param Post $post
     *
     * @return Collection
     */
    private static function sharedTopicIDs(Post $post): Collection
    {
        $hashtagIDs = $post->hashtaggables()->pluck('hashtag_id');
        $mentions = $post->mentionModels()
            ->where('recipient_type', '!=', User::class)
            ->get(['recipient_type', 'recipient_id']);

        if ($hashtagIDs->isEmpty() && $mentions->isEmpty()) {
            return collect();
        }

        return Post::noReplies()
            ->where(function (Builder $query) use ($hashtagIDs, $mentions, $post) {
                $query->whereIn('id', Hashtaggable::whereMorphedTo('hashtaggable', Post::class)
                    ->whereIn('hashtag_id', $hashtagIDs)
                    ->select('hashtaggable_id'));

                foreach ($mentions as $mention) {
                    $query->orWhereIn('id', Mention::where('model_type', '=', $post->getMorphClass())
                        ->where('recipient_type', '=', $mention->recipient_type)
                        ->where('recipient_id', '=', $mention->recipient_id)
                        ->select('model_id'));
                }
            })
            ->orderByDesc('ranking_score')
            ->orderByDesc('id')
            ->limit(self::CANDIDATES)
            ->pluck('id');
    }
}
