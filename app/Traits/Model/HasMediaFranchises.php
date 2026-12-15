<?php

namespace App\Traits\Model;

use App\Models\Franchise;
use App\Models\MediaFranchise;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaFranchises
{
    /**
     * Bootstrap the model with Franchises.
     *
     * @return void
     */
    public static function bootHasMediaFranchises(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaFranchises());
    }

    /**
     * Get the model's media franchises.
     *
     * @return MorphMany
     */
    public function mediaFranchises(): MorphMany
    {
        return $this->morphMany(MediaFranchise::class, 'model');
    }

    /**
     * Get the model's franchises.
     *
     * @return MorphToMany
     */
    public function franchises(): MorphToMany
    {
        return $this->morphToMany(Franchise::class, 'model', MediaFranchise::class)
            ->withTimestamps();
    }
}
