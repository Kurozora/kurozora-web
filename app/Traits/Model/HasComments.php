<?php

namespace App\Traits\Model;

use App\Models\Comment;
use App\Models\User;
use App\Services\AchievementService;
use App\Support\SoftDeleteCascade;
use DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

trait HasComments
{
    /**
     * Bootstrap the model with Comments.
     *
     * @return void
     */
    public static function bootHasComments(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->comments());
    }

    /**
     * Get the model's comments.
     *
     * @return MorphMany
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /**
     * Attach a comment to this model.
     *
     * @param string $comment
     * @return Model
     */
    public function comment(string $comment): Model
    {
        return $this->commentAsUser(auth()->user(), $comment);
    }

    /**
     * Attach a comment to the model as a specific user.
     *
     * @param User   $user
     * @param string $comment
     * @param array  $attributes
     *
     * @return Model
     */
    public function commentAsUser(User $user, string $comment, array $attributes = []): Model
    {
        $model = $this->comments()->create([
            ...$attributes,
            'user_id' => $user->id,
            'content' => $comment,
        ]);

        DB::afterCommit(fn () => app(AchievementService::class)->evaluate($user));

        return $model;
    }

    /**
     * Returns the IDs of the most liked comments.
     *
     * @return array
     */
    public function wellLikedCommentIDs(): array
    {
        return $this->comments()
            ->noReplies()
            ->where('likes_count', '>=', Comment::WELL_LIKED_COUNT)
            ->orderByDesc('likes_count')
            ->orderByDesc('id')
            ->limit(Comment::WELL_LIKED_LIMIT)
            ->pluck('id')
            ->all();
    }

    /**
     * Returns the number of comments the given user can see, in total and per moment.
     *
     * @param User|null $user
     *
     * @return array
     */
    public function commentActivity(?User $user): array
    {
        $counts = $this->comments()
            ->noReplies()
            ->visibleTo($user)
            ->toBase()
            ->selectRaw('position, COUNT(*) as count')
            ->groupBy('position')
            ->pluck('count', 'position');
        $length = max((int) $this->duration, (int) $counts->keys()->max());
        $interval = max(1, (int) ceil($length / Comment::ACTIVITY_BAR_COUNT));

        return [
            'total' => (int) $counts->sum(),
            'interval' => $interval,
            'moments' => $counts
                ->except(0)
                ->groupBy(fn (int $count, int $position) => intdiv($position, $interval) * $interval, true)
                ->sortKeys()
                ->map(fn (Collection $moment, int $position) => [
                    'position' => $position,
                    'count' => (int) $moment->sum(),
                ])
                ->values()
                ->all(),
        ];
    }
}
