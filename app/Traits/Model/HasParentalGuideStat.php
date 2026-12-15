<?php

namespace App\Traits\Model;

use App\Models\ParentalGuideEntry;
use App\Models\ParentalGuideStat;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasParentalGuideStat
{
    /**
     * Bootstrap the model with Stat.
     *
     * @return void
     */
    public static function bootHasParentalGuideStat(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->parentalGuideStat());

        static::created(function (Model $model) {
            $model->parentalGuideStat()->create();
        });
    }

    /**
     * Get the model's parental guide stats.
     *
     * @return MorphOne
     */
    public function parentalGuideStat(): MorphOne
    {
        return $this->morphOne(ParentalGuideStat::class, 'model');
    }

    /**
     * Get the model's parental guide entries.
     *
     * @return MorphMany
     */
    public function parentalGuideEntries(): MorphMany
    {
        return $this->morphMany(ParentalGuideEntry::class, 'model');
    }
}
