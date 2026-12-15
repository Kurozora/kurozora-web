<?php

namespace App\Traits\Model;

use App\Models\MediaTheme;
use App\Models\Theme;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaThemes
{
    /**
     * Bootstrap the model with Themes.
     *
     * @return void
     */
    public static function bootHasMediaThemes(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaThemes());
    }

    /**
     * Get the model's themes.
     *
     * @return MorphMany
     */
    public function mediaThemes(): MorphMany
    {
        return $this->morphMany(MediaTheme::class, 'model');
    }

    /**
     * Get the model's themes.
     *
     * @return MorphToMany
     */
    public function themes(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphToMany(Theme::class, 'model', MediaTheme::class)
                ->wherePivotNull('deleted_at')
                ->withTimestamps(),
        );
    }

    /**
     * Eloquent builder scope that limits the query to the given theme.
     *
     * @param Builder $query
     * @param string|int|Theme $theme
     * @return Builder
     */
    public function scopeWhereTheme(Builder $query, string|int|Theme $theme): Builder
    {
        if (is_numeric($theme)) {
            $themeID = $theme;
        } else {
            $themeID = $theme->id;
        }

        return $query->leftJoin(MediaTheme::TABLE_NAME, MediaTheme::TABLE_NAME . '.model_id', '=', self::TABLE_NAME . '.' . $this->getKeyName())
            ->where(MediaTheme::TABLE_NAME . '.model_type', '=', $this->getMorphClass())
            ->where(MediaTheme::TABLE_NAME . '.theme_id', '=', $themeID)
            ->select(self::TABLE_NAME . '.*');
    }
}
