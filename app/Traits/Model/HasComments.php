<?php

namespace App\Traits\Model;

use App\Models\Comment;
use App\Models\User;
use App\Services\AchievementService;
use App\Support\SoftDeleteCascade;
use DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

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
     * @param User $user
     * @param string $comment
     * @return Model
     */
    public function commentAsUser(User $user, string $comment): Model
    {
        $model = $this->comments()->create([
            'user_id' => $user->id,
            'content' => $comment,
        ]);

        DB::afterCommit(fn () => app(AchievementService::class)->evaluate($user));

        return $model;
    }
}
