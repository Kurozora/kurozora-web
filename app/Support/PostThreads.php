<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class PostThreads
{
    /**
     * The number of posts of a thread shown in a list.
     */
    public const int PREVIEW_LENGTH = 3;

    /**
     * The most posts of a thread shown below its open post.
     */
    private const int MAXIMUM_LENGTH = 100;

    /**
     * Adds the first posts of each thread to the posts that start one.
     *
     * @param Collection $posts
     * @param User|null  $viewer
     * @param bool       $forResource
     *
     * @return void
     */
    public static function attach(Collection $posts, ?User $viewer, bool $forResource = false): void
    {
        self::load($posts, $viewer, $forResource, self::PREVIEW_LENGTH);
    }

    /**
     * Adds the rest of the thread to the open post.
     *
     * @param Post      $post
     * @param User|null $viewer
     * @param bool      $forResource
     *
     * @return void
     */
    public static function attachAll(Post $post, ?User $viewer, bool $forResource = false): void
    {
        self::load(collect([$post]), $viewer, $forResource, self::MAXIMUM_LENGTH);
    }

    /**
     * Adds up to the given number of posts of each thread to the posts.
     *
     * @param Collection $posts
     * @param User|null  $viewer
     * @param bool       $forResource
     * @param int        $length
     *
     * @return void
     */
    private static function load(Collection $posts, ?User $viewer, bool $forResource, int $length): void
    {
        $threads = self::followUpIDs($posts, $length);

        if ($threads === []) {
            return;
        }

        $query = $forResource
            ? Post::forResource($viewer, 0)
            : Post::forLockup($viewer);
        $followUps = $query->notMutedBy($viewer, false)
            ->whereKey(array_merge(...array_map(fn (array $ids) => array_slice($ids, 0, $length - 1), $threads)))
            ->get()
            ->keyBy('id');

        foreach ($posts as $post) {
            $ids = $threads[$post->id] ?? [];

            // A hidden post ends the thread.
            $thread = collect($ids)
                ->takeWhile(fn (int $id) => $followUps->has($id))
                ->map(fn (int $id) => $followUps[$id]);

            if ($thread->isNotEmpty()) {
                $post->setRelation('threadPosts', $thread->values());
                $post->hasMoreThreadPosts = $thread->count() === $length - 1 && count($ids) >= $length;
            }
        }
    }

    /**
     * The ids of the posts that follow each post in its thread.
     *
     * @param Collection $posts
     * @param int        $limit
     *
     * @return array
     */
    private static function followUpIDs(Collection $posts, int $limit): array
    {
        $ids = $posts
            ->filter(fn (Post $post) => $post->replies_count > 0 && !$post->relationLoaded('threadPosts'))
            ->pluck('id')
            ->all();

        if ($ids === []) {
            return [];
        }

        $table = Post::TABLE_NAME;
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        return collect(DB::select(<<<SQL
            WITH RECURSIVE thread AS (
                SELECT id, user_id, id AS first_id, 0 AS position
                FROM $table
                WHERE id IN ($placeholders)
                UNION ALL
                SELECT follow_up.id, follow_up.user_id, thread.first_id, thread.position + 1
                FROM thread
                JOIN $table AS follow_up ON follow_up.id = (
                    SELECT MIN(reply.id)
                    FROM $table AS reply
                    WHERE reply.parent_post_id = thread.id
                        AND reply.user_id = thread.user_id
                        AND reply.is_reply = 1
                )
                WHERE thread.position < ?
            )
            SELECT id, first_id
            FROM thread
            WHERE position > 0
            ORDER BY position
            SQL, [...$ids, $limit]))
            ->groupBy('first_id')
            ->map(fn (Collection $followUps) => $followUps->map(fn (object $followUp) => (int) $followUp->id)->all())
            ->all();
    }
}
