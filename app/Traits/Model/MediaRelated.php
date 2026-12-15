<?php

namespace App\Traits\Model;

use App\Models\MediaRelation;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait MediaRelated
{
    /**
     * Bootstrap the model with MediaRelation.
     *
     * @return void
     */
    public static function bootMediaRelated(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaRelated());
    }

    /**
     * Get the model's media relation.
     *
     * @return MorphMany
     */
    public function mediaRelated(): MorphMany
    {
        return $this->morphMany(MediaRelation::class, 'related');
    }
}
