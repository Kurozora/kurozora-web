<?php

namespace App\Traits\Model;

use App\Enums\ReactionType;
use App\Models\Reaction;
use App\Services\AchievementService;
use DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait Reacts
{
    /**
     * Returns every reaction the user has made.
     *
     * @return HasMany
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    /**
     * Returns whether the user has reacted to the given reactable with the given type.
     *
     * @param Model        $reactable
     * @param ReactionType $type
     *
     * @return bool
     */
    public function hasReactedTo(Model $reactable, ReactionType $type): bool
    {
        if ($reactable->relationLoaded('reactions')) {
            return $reactable->reactions->contains(
                fn (Reaction $reaction) => $reaction->reaction_type->is($type)
            );
        }

        return Reaction::query()
            ->where('user_id', '=', $this->id)
            ->where('reactable_type', '=', $reactable->getMorphClass())
            ->where('reactable_id', '=', $reactable->getKey())
            ->where('reaction_type', '=', $type->value)
            ->exists();
    }

    /**
     * Records the user's reaction of the given type on the reactable.
     *
     * @param Model        $reactable
     * @param ReactionType $type
     * @param float        $rate
     *
     * @return Reaction
     */
    public function reactTo(Model $reactable, ReactionType $type, float $rate = 1.00): Reaction
    {
        $reaction = Reaction::query()->updateOrCreate([
            'user_id' => $this->id,
            'reactable_type' => $reactable->getMorphClass(),
            'reactable_id' => $reactable->getKey(),
            'reaction_type' => $type->value,
        ], [
            'rate' => $rate,
        ]);

        DB::afterCommit(fn () => app(AchievementService::class)->evaluate($this));

        return $reaction;
    }

    /**
     * Removes the user's reaction of the given type on the reactable, if any.
     *
     * @param Model        $reactable
     * @param ReactionType $type
     *
     * @return void
     */
    public function unreactTo(Model $reactable, ReactionType $type): void
    {
        Reaction::query()
            ->where('user_id', '=', $this->id)
            ->where('reactable_type', '=', $reactable->getMorphClass())
            ->where('reactable_id', '=', $reactable->getKey())
            ->where('reaction_type', '=', $type->value)
            ->first()
            ?->delete();
    }
}
