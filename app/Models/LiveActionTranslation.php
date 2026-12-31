<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiveActionTranslation extends KModel
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'live_action_translations';
    protected $table = self::TABLE_NAME;

    /**
     * The live action the translation belongs to.
     *
     * @return BelongsTo
     */
    public function liveAction(): BelongsTo
    {
        return $this->belongsTo(LiveAction::class);
    }

    /**
     * The language the translation belongs to.
     *
     * @return Attribute
     */
    protected function language(): Attribute
    {
        return Attribute::get(fn () => Language::fromCode($this->locale));
    }
}
