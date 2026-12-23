<?php

namespace App\Models;

use App\Enums\ParentalGuideCategory;
use App\Enums\ParentalGuideDepiction;
use App\Enums\ParentalGuideFrequency;
use App\Enums\ParentalGuideRating;
use App\Enums\ReactionType;
use App\Traits\Model\Reactable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ParentalGuideEntry extends KModel
{
    use Reactable;

    // Table name
    const string TABLE_NAME = 'parental_guide_entries';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'category' => ParentalGuideCategory::class,
            'rating' => ParentalGuideRating::class,
            'frequency' => ParentalGuideFrequency::class,
            'depiction' => ParentalGuideDepiction::class,
            'is_spoiler' => 'boolean',
            'is_hidden' => 'boolean',
        ];
    }

    /**
     * Returns the user to which the entry belongs.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Returns the media model the entry references.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the reports filed against this entry.
     *
     * @return MorphMany
     */
    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    /**
     * Returns the reaction type to counter column map for the entry.
     *
     * @return array
     */
    public static function reactionCountColumns(): array
    {
        return [
            ReactionType::Helpful => 'helpful_count',
            ReactionType::Unhelpful => 'unhelpful_count',
        ];
    }

    /**
     * Eloquent builder scope that limits the query to the visible entries.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }

    /**
     * Eloquent builder scope that limits the query to entries that have a non-empty reason.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeWithReason(Builder $query): Builder
    {
        return $query->whereNotNull('reason')
            ->where('reason', '!=', '');
    }

    /**
     * The eager-loads required to render an entry with reaction state.
     *
     * @param User|null $authUser
     *
     * @return array
     */
    public static function lockupEagerLoads(?User $authUser): array
    {
        return array_filter([
            'reactions' => static::reactionsLoader($authUser),
        ]);
    }
}
