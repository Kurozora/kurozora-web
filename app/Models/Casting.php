<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Casting extends KModel
{
    use HasFactory;

    // Table name
    const string TABLE_NAME = 'castings';
    protected $table = self::TABLE_NAME;

    /**
     * Returns the character relationship of the casting.
     *
     * @return BelongsTo
     */
    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    /**
     * Returns the person relationship of the casting.
     *
     * @return BelongsTo
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * The language the casting is voiced in.
     *
     * @return Attribute
     */
    protected function language(): Attribute
    {
        return Attribute::get(fn () => Language::coerce((int) $this->language_id));
    }

    /**
     * Returns the media cast relationship of the casting.
     *
     * @return HasMany
     */
    public function mediaCasts(): HasMany
    {
        return $this->hasMany(MediaCast::class);
    }
}
