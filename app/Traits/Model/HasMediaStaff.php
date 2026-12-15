<?php

namespace App\Traits\Model;

use App\Models\MediaStaff;
use App\Models\Person;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaStaff
{
    /**
     * Bootstrap the model with Staff.
     *
     * @return void
     */
    public static function bootHasMediaStaff(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaStaff());
    }

    /**
     * Get the model's staff.
     *
     * @return MorphMany
     */
    public function mediaStaff(): MorphMany
    {
        return $this->morphMany(MediaStaff::class, 'model');
    }

    /**
     * Get the model's people.
     *
     * @return MorphToMany
     */
    public function people(): MorphToMany
    {
        return $this->morphToMany(Person::class, 'model', MediaStaff::class)
            ->withTimestamps();
    }
}
