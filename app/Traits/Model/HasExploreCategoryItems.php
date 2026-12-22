<?php

namespace App\Traits\Model;

use App\Models\ExploreCategoryItem;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasExploreCategoryItems
{
    /**
     * Get the model's explore category items.
     *
     * @return MorphMany
     */
    public function exploreCategoryItems(): MorphMany
    {
        return $this->morphMany(ExploreCategoryItem::class, 'model');
    }
}
