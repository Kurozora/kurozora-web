<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaCast extends KModel
{
    use HasFactory,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'media_casts';
    protected $table = self::TABLE_NAME;

    /**
     * Returns the model relationship of the media cast.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the casting relationship of the media cast.
     *
     * @return BelongsTo
     */
    public function casting(): BelongsTo
    {
        return $this->belongsTo(Casting::class);
    }

    /**
     * Returns the character relationship of the media cast.
     *
     * @return HasOneThrough
     */
    public function character(): HasOneThrough
    {
        return $this->hasOneThrough(Character::class, Casting::class, 'id', 'id', 'casting_id', 'character_id');
    }

    /**
     * Returns the person relationship of the media cast.
     *
     * @return HasOneThrough
     */
    public function person(): HasOneThrough
    {
        return $this->hasOneThrough(Person::class, Casting::class, 'id', 'id', 'casting_id', 'person_id');
    }

    /**
     * Returns the language relationship of the media cast.
     *
     * @return HasOneThrough
     */
    public function language(): HasOneThrough
    {
        return $this->hasOneThrough(Language::class, Casting::class, 'id', 'id', 'casting_id', 'language_id');
    }

    /**
     * Returns the role relationship of the media cast.
     *
     * @return BelongsTo
     */
    public function castRole(): BelongsTo
    {
        return $this->belongsTo(CastRole::class);
    }
}
