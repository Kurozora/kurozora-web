<?php

namespace App\Models;

use App\Enums\MediaRelationType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaRelation extends KModel
{
    use HasFactory,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'media_relations';
    protected $table = self::TABLE_NAME;

    /**
     * Returns the parent anime in the relationship.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the anime related to the parent anime.
     *
     * @return MorphTo
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The relation between the media.
     *
     * @return Attribute
     */
    protected function relation(): Attribute
    {
        return Attribute::get(fn () => MediaRelationType::coerce((int) $this->relation_id));
    }
}
