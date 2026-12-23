<?php

namespace App\Traits\Model;

use App\Models\Reaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Reactable
{
    /**
     * Returns every reaction made on the model.
     *
     * @return MorphMany
     */
    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    /**
     * Returns the reaction type to counter column map for the model.
     *
     * @return array
     */
    public static function reactionCountColumns(): array
    {
        return [];
    }

    /**
     * Returns the column tracking the model's combined reaction count.
     *
     * @return string|null
     */
    public static function totalReactionCountColumn(): ?string
    {
        return null;
    }

    /**
     * Returns the closure that eager-loads the given user's own reactions on the model.
     *
     * @param User|null $authUser
     *
     * @return callable|null
     */
    public static function reactionsLoader(?User $authUser): ?callable
    {
        if ($authUser === null) {
            return null;
        }

        return function (MorphMany $query) use ($authUser) {
            $query->where('user_id', '=', $authUser->id);
        };
    }
}
