<?php

namespace App\Traits\Model;

use App\Models\SessionAttribute;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasSessionAttribute
{
    /**
     * Bootstrap the model with Session Attribute.
     *
     * @return void
     */
    public static function bootHasSessionAttribute(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->sessionAttribute());
    }

    /**
     * The session attribute of the session.
     *
     * @return MorphOne
     */
    function sessionAttribute(): MorphOne
    {
        return $this->morphOne(SessionAttribute::class, 'model');
    }
}
