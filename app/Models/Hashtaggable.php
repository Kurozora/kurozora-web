<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Hashtaggable extends KModel
{
    // Table name
    const string TABLE_NAME = 'hashtaggables';
    protected $table = self::TABLE_NAME;

    /**
     * The model whose text has the hashtag.
     *
     * @return MorphTo
     */
    public function hashtaggable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The hashtag in the text.
     *
     * @return BelongsTo
     */
    public function hashtag(): BelongsTo
    {
        return $this->belongsTo(Hashtag::class);
    }
}
