<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\MorphTo;

class Mention extends KModel
{
    // Table name
    const string TABLE_NAME = 'mentions';
    protected $table = self::TABLE_NAME;

    /**
     * The recipient of the mention.
     *
     * @return MorphTo
     */
    public function mentionedRecipient(): MorphTo
    {
        return $this->morphTo('recipient');
    }

    /**
     * The model that the recipient is mentioned in.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo('model');
    }
}
