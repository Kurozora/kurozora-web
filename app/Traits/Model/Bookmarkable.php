<?php

namespace App\Traits\Model;

use App\Models\UserBookmark;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Bookmarkable
{
    /**
     * Bootstrap the model with bookmarks.
     *
     * @return void
     */
    public static function bootBookmarkable(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->bookmarks());
    }

    /**
     * The bookmarks of the model.
     *
     * @return MorphMany
     */
    public function bookmarks(): MorphMany
    {
        return $this->morphMany(UserBookmark::class, 'bookmarkable');
    }
}
