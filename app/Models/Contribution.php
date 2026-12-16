<?php

namespace App\Models;

use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Contribution extends KModel
{
    // Table name
    const string TABLE_NAME = 'contributions';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'kind' => ContributionKind::class,
            'status' => ContributionStatus::class,
            'takes_effect_at' => 'datetime',
        ];
    }

    /**
     * The eager loads that bring the author as the API shows them.
     *
     * @return array
     */
    public static function authorEagerLoads(): array
    {
        return [
            'user' => fn ($query) => $query->with(['media'])
                ->withCount(['followers', 'following', 'mediaRatings', 'achievements']),
        ];
    }

    /**
     * The author of the contribution.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The import run that made the contribution.
     *
     * @return BelongsTo
     */
    public function importRun(): BelongsTo
    {
        return $this->belongsTo(ImportRun::class);
    }

    /**
     * The entity the contribution is about.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The entry a suggested new entry belongs to.
     *
     * @return MorphTo
     */
    public function parent(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The field changes the contribution makes.
     *
     * @return HasMany
     */
    public function fieldChanges(): HasMany
    {
        return $this->hasMany(ContributionChange::class);
    }

    /**
     * The merge a merge contribution asked for.
     *
     * @return HasOne
     */
    public function titleMerge(): HasOne
    {
        return $this->hasOne(TitleMerge::class);
    }

    /**
     * The titles a delete named the entity a duplicate of.
     *
     * @return HasMany
     */
    public function titleDuplicates(): HasMany
    {
        return $this->hasMany(TitleDuplicate::class)->orderBy('id');
    }
}
