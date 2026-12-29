<?php

namespace App\Models;

use App\Enums\Language;
use App\Support\SharedTranslations;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ThemeTranslation extends KModel
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'theme_translations';
    protected $table = self::TABLE_NAME;

    /**
     * Perform any actions required after the model boots.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::saved(fn () => app(SharedTranslations::class)->forget(self::class));
        static::deleted(fn () => app(SharedTranslations::class)->forget(self::class));
    }

    /**
     * The theme the translation belongs to.
     *
     * @return BelongsTo
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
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
