<?php

namespace App\Traits\Model;

use App\Models\MediaTool;
use App\Models\Tool;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaTools
{
    /**
     * Bootstrap the model with Tools.
     *
     * @return void
     */
    public static function bootHasMediaTools(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaTools());
    }

    /**
     * Get the model's media tools.
     *
     * @return MorphMany
     */
    public function mediaTools(): MorphMany
    {
        return $this->morphMany(MediaTool::class, 'model');
    }

    /**
     * Get the tools the model was made with.
     *
     * @return MorphToMany
     */
    public function tools(): MorphToMany
    {
        return $this->morphToMany(Tool::class, 'model', MediaTool::class)
            ->withTimestamps();
    }
}
