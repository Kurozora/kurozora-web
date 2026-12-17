<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GameTranslation extends KModel
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'game_translations';
    protected $table = self::TABLE_NAME;

    /**
     * The game the translations belongs to.
     *
     * @return BelongsTo
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * The language the translations belongs to.
     *
     * @return Attribute
     */
    protected function language(): Attribute
    {
        return Attribute::get(fn () => Language::fromCode($this->locale));
    }
}
