<?php

namespace App\Traits\Model;

use App\Models\Casting;
use App\Models\Character;
use App\Models\MediaCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

trait HasMediaCasts
{
    /**
     * Bootstrap the model with Casts.
     *
     * @return void
     */
    public static function bootHasMediaCasts(): void
    {
        static::deleting(function (Model $model) {
            if (in_array(SoftDeletes::class, class_uses_recursive($model))) {
                if ($model->forceDeleting) {
                    $model->mediaCasts()->forceDelete();
                    return;
                }
            }

            $model->mediaCasts()->delete();
        });

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class))) {
            static::restoring(function (Model $model) {
                $model->mediaCasts()->restore();
            });
        }
    }

    /**
     * Get the model's cast.
     *
     * @return MorphMany
     */
    public function mediaCasts(): MorphMany
    {
        return $this->morphMany(MediaCast::class, 'model');
    }

    /**
     * Get the model's cast.
     *
     * @return MorphMany
     */
    public function cast(): MorphMany
    {
        return $this->mediaCasts();
    }

    /**
     * Get the model's characters.
     *
     * @return HasManyThrough
     */
    public function characters(): HasManyThrough
    {
        return $this->hasManyThrough(Character::class, Casting::class, MediaCast::TABLE_NAME . '.model_id', 'id', 'id', 'character_id')
            ->join(MediaCast::TABLE_NAME, MediaCast::TABLE_NAME . '.casting_id', '=', Casting::TABLE_NAME . '.id')
            ->where(MediaCast::TABLE_NAME . '.model_type', '=', $this->getMorphClass())
            ->whereNull(MediaCast::TABLE_NAME . '.deleted_at')
            ->distinct([Character::TABLE_NAME . '.id']);
    }

    /**
     * Get the model's castings.
     *
     * @return MorphToMany
     */
    public function castings(): MorphToMany
    {
        return $this->morphToMany(Casting::class, 'model', MediaCast::class)
            ->withPivot('cast_role_id')
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }
}
