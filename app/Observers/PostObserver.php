<?php

namespace App\Observers;

use App\Models\Hashtag;
use App\Models\Post;
use App\Services\LikeNotificationService;
use App\Support\FeedRanking;

class PostObserver
{
    /**
     * Handle the Post "created" event.
     *
     * @param Post $post
     *
     * @return void
     */
    public function created(Post $post): void
    {
        FeedRanking::flush();

        $column = $this->parentCounterColumn($post);

        if ($column === null || $post->parent_post_id === null) {
            return;
        }

        Post::whereKey($post->parent_post_id)
            ->increment($column);
    }

    /**
     * Handle the Post "deleting" event.
     *
     * @param Post $post
     *
     * @return void
     */
    public function deleting(Post $post): void
    {
        // A plain repost has nothing to show without the original.
        $post->simpleReposts()
            ->lazyById()
            ->each(function (Post $repost) {
                $repost->delete();
            });

        $this->detachResponses($post);

        foreach ($post->hashtaggables()->get()->countBy('hashtag_id') as $hashtagID => $uses) {
            Hashtag::whereKey($hashtagID)
                ->where('usage_count', '>=', $uses)
                ->decrement('usage_count', $uses);
        }
    }

    /**
     * Handle the Post "deleted" event.
     *
     * @param Post $post
     *
     * @return void
     */
    public function deleted(Post $post): void
    {
        // A new post can get the id of a deleted one, and would inherit these.
        $post->hashtaggables()->delete();
        $post->reactions()->delete();
        $post->mentionModels()->delete();
        $post->views()->delete();
        app(LikeNotificationService::class)->forget($post);
        FeedRanking::flush();

        $column = $this->parentCounterColumn($post);

        if ($column === null || $post->parent_post_id === null) {
            return;
        }

        Post::whereKey($post->parent_post_id)
            ->where($column, '>', 0)
            ->decrement($column);
    }

    /**
     * Keeps the replies and quotes of a post that is being deleted.
     *
     * @param Post $post
     *
     * @return void
     */
    private function detachResponses(Post $post): void
    {
        // The start of the conversation can be deleted after the post was loaded.
        $conversationID = $post->fresh()?->conversationID() ?? $post->id;

        if ($conversationID !== $post->id) {
            $post->replies()
                ->whereNull('root_post_id')
                ->toBase()
                ->update(['root_post_id' => $conversationID]);
        }

        Post::where('root_post_id', '=', $post->id)
            ->toBase()
            ->update(['root_post_id' => null]);
        Post::where('parent_post_id', '=', $post->id)
            ->toBase()
            ->update(['parent_post_id' => null]);
    }

    /**
     * Returns the counter column on the parent post that this post contributes to.
     *
     * @param Post $post
     *
     * @return string|null
     */
    private function parentCounterColumn(Post $post): ?string
    {
        if ($post->is_reply) {
            return 'replies_count';
        }

        if ($post->is_repost) {
            return 'reposts_count';
        }

        return null;
    }
}
