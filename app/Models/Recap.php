<?php

namespace App\Models;

use Carbon\Month;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recap extends KModel
{
    // Table name
    const string TABLE_NAME = 'recaps';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'year' => 'int',
            'month' => 'int',
        ];
    }

    /**
     * The first background color of the recap.
     *
     * @return string
     */
    public function getBackgroundColor1Attribute(): string
    {
        return generate_spectrum_color($this->year);
    }

    /**
     * The second background color of the recap.
     *
     * Recaps are listed newest first, so the second color is the year that follows
     * this one in the list, letting neighbouring recaps meet on a shared color.
     *
     * @return string
     */
    public function getBackgroundColor2Attribute(): string
    {
        return generate_spectrum_color($this->year - 1);
    }

    /**
     * The tint of the fringe drawn above the core of the recap’s crescent.
     *
     * @return string
     */
    public function getCoolFringeColorAttribute(): string
    {
        return lit_variant_color($this->background_color1, -21.6);
    }

    /**
     * The tint of the fringe drawn below the core of the recap’s crescent.
     *
     * @return string
     */
    public function getWarmFringeColorAttribute(): string
    {
        return lit_variant_color($this->background_color2, 21.6);
    }

    /**
     * Whether the recap’s colors are bright enough to need dark content on top of them.
     *
     * @return bool
     */
    public function getIsLightAttribute(): bool
    {
        return color_is_light($this->background_color1) && color_is_light($this->background_color2);
    }

    /**
     * The CSS declarations of the colors the recap’s artwork is drawn with.
     *
     * @return string
     */
    public function artworkStyle(): string
    {
        return implode(' ', [
            '--recap-color-1: ' . $this->background_color1 . ';',
            '--recap-color-2: ' . $this->background_color2 . ';',
            '--recap-cool-fringe: ' . $this->cool_fringe_color . ';',
            '--recap-warm-fringe: ' . $this->warm_fringe_color . ';',
            '--recap-foreground: ' . ($this->is_light ? 'rgb(0 0 0 / 55%)' : 'rgb(255 255 255 / 94%)') . ';',
            '--recap-bloom: ' . ($this->is_light ? '0 0 0' : '255 255 255') . ';',
        ]);
    }

    /**
     * The last two digits of the recap’s year.
     *
     * @return string
     */
    public function shortYear(): string
    {
        return __('’:x', ['x' => substr((string) $this->year, -2)]);
    }

    /**
     * The recap’s month’s name.
     *
     * @return string
     */
    public function getMonthNameAttribute(): string
    {
        return Month::from($this->month)->name;
    }

    /**
     * The short title of the recap’s period.
     *
     * @return string
     */
    public function getPeriodTitleAttribute(): string
    {
        if ($this->month === 0) {
            return (string) $this->year;
        }

        return substr($this->month_name, 0, 3);
    }

    /**
     * Eloquent builder scope that limits the query to the recap types clients display.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeWhereDisplayableType(Builder $query): Builder
    {
        return $query->whereIn('type', [Anime::class, Manga::class, Game::class, Genre::class, Theme::class]);
    }

    /**
     * Returns the model related to the media rating.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The items of the recap.
     *
     * @return HasMany
     */
    function recapItems(): HasMany
    {
        return $this->hasMany(RecapItem::class)
            ->orderBy('position');
    }
}
