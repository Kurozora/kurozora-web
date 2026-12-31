<?php

namespace App\Traits\Model;

use App\Models\MediaPublisher;
use App\Models\Studio;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

trait HasMediaPublishers
{
    /**
     * Bootstrap the model with Publishers.
     *
     * @return void
     */
    public static function bootHasMediaPublishers(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaPublishers());
    }

    /**
     * Get the companies publishing the model and their languages.
     *
     * @return MorphMany
     */
    public function mediaPublishers(): MorphMany
    {
        return $this->morphMany(MediaPublisher::class, 'model');
    }

    /**
     * Get the publishers of the model in a language, by name.
     *
     * @param int $languageID
     *
     * @return Collection<int, Studio>
     */
    public function publishersIn(int $languageID): Collection
    {
        return $this->mediaPublishers
            ->where('language_id', '=', $languageID)
            ->pluck('studio')
            ->filter()
            ->sortBy('name', SORT_FLAG_CASE | SORT_STRING)
            ->values();
    }
}
