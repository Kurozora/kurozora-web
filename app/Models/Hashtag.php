<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hashtag extends KModel
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'hashtags';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * Get the route key for the model.
     *
     * @return string
     */
    public function getRouteKeyName(): string
    {
        return 'name';
    }

    /**
     * Get the feed message hashtags associated with the hashtag.
     *
     * @return HasMany
     */
    public function feedMessageHashtags(): HasMany
    {
        return $this->hasMany(FeedMessageHashtag::class, 'hashtag_id');
    }

    /**
     * Get the feed messages associated with the hashtag.
     *
     * @return BelongsToMany
     */
    public function feedMessages(): BelongsToMany
    {
        return $this->belongsToMany(FeedMessage::class, FeedMessageHashtag::TABLE_NAME)
            ->withTimestamps()
            ->select(FeedMessage::TABLE_NAME . '.*')
            ->distinct();
    }
}
