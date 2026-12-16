<?php

namespace App\Models;

use App\Enums\CastRole;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
     * The role of the media cast.
     *
     * @return Attribute
     */
    protected function castRole(): Attribute
    {
        return Attribute::get(fn () => CastRole::coerce((int) $this->cast_role_id));
    }
}
