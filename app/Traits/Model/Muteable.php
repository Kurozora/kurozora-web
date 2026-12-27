<?php

namespace App\Traits\Model;

use App\Models\UserMute;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Muteable
{
    /**
     * Bootstrap the model with mutes.
     *
     * @return void
     */
    public static function bootMuteable(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mutes());
    }

    /**
     * The mutes of the model by users.
     *
     * @return MorphMany
     */
    public function mutes(): MorphMany
    {
        return $this->morphMany(UserMute::class, 'muteable');
    }
}
