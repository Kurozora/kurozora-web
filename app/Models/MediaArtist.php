<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaArtist extends KModel
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'media_artists';
    protected $table = self::TABLE_NAME;

    /**
     * Returns the model relationship of the media artist.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the casting relationship of the media artist.
     *
     * @return BelongsTo
     */
    public function casting(): BelongsTo
    {
        return $this->belongsTo(Casting::class);
    }

    /**
     * Returns the character relationship of the media artist.
     *
     * @return HasOneThrough
     */
    public function character(): HasOneThrough
    {
        return $this->hasOneThrough(Character::class, Casting::class, 'id', 'id', 'casting_id', 'character_id');
    }

    /**
     * Returns the person relationship of the media artist.
     *
     * @return HasOneThrough
     */
    public function person(): HasOneThrough
    {
        return $this->hasOneThrough(Person::class, Casting::class, 'id', 'id', 'casting_id', 'person_id');
    }

    /**
     * The language the media artist sings in.
     *
     * @return Attribute
     */
    protected function language(): Attribute
    {
        return Attribute::get(fn () => $this->casting?->language_id === null ? null : Language::coerce((int) $this->casting->language_id));
    }
}
