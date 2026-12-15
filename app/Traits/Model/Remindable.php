<?php

namespace App\Traits\Model;

use App\Models\User;
use App\Models\UserReminder;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait Remindable
{
    /**
     * Bootstrap the model with Reminders.
     *
     * @return void
     */
    public static function bootRemindable(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->reminders());
    }

    /**
     * Get the model's reminded entries.
     *
     * @return MorphMany
     */
    function reminders(): MorphMany
    {
        return $this->morphMany(UserReminder::class, 'remindable');
    }

    /**
     * The users who reminded the model.
     *
     * @return MorphToMany
     */
    public function reminderers(): MorphToMany
    {
        return $this->morphToMany(User::class, 'remindable', UserReminder::TABLE_NAME)
            ->withTimestamps();
    }

    /**
     * Whether the model is reminded by the given user.
     *
     * @param User $user
     *
     * @return bool
     */
    public function isRemindedBy(User $user): bool
    {
        $remindersLoaded = $this->relationLoaded('reminders');

        if ($remindersLoaded) {
            return $this->reminders->contains($user);
        }

        return (
            $this->relationLoaded('reminderers')
                ? $this->reminderers
                : $this->reminderers()
        )
            ->where('user_id', '=', $user->id)
            ->exists();
    }

    /**
     * Whether the model is not reminded by the given user.
     *
     * @param User $user
     *
     * @return bool
     */
    public function isNotRemindedBy(User $user): bool
    {
        return !$this->isRemindedBy($user);
    }

    /**
     * Eloquent builder scope that limits the query to the models reminded by the user.
     *
     * @param Builder $query
     * @param Model   $user
     *
     * @return Builder
     */
    public function scopeWhereRemindedBy(Builder $query, Model $user): Builder
    {
        return $query->whereHas('reminders', function (Builder $query) use ($user): Builder {
            return $query->whereKey($user->getKey());
        });
    }

    /**
     * Eloquent builder scope that limits the query to the models not reminded by the user.
     *
     * @param Builder $query
     * @param Model   $user
     *
     * @return Builder
     */
    public function scopeWhereNotRemindedBy(Builder $query, Model $user): Builder
    {
        return $query->whereDoesntHave('reminders', function (Builder $query) use ($user): Builder {
            return $query->whereKey($user->getKey());
        });
    }
}
