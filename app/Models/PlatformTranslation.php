<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformTranslation extends KModel
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'platform_translations';
    protected $table = self::TABLE_NAME;

    /**
     * The platform the translations belongs to.
     *
     * @return BelongsTo
     */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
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
