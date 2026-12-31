<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Support\ContributionField;
use App\Support\LookupContributionFields;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasSlug;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Spatie\Sluggable\SlugOptions;

class Franchise extends KModel
{
    use Contributable,
        HasSlug,
        Searchable,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'franchises';
    protected $table = self::TABLE_NAME;

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        return [
            LookupContributionFields::uniqueName(self::TABLE_NAME, true)
                ->help(__('The name the franchise goes by, like the name of its first title.')),
            LookupContributionFields::slug(self::TABLE_NAME, __('Another franchise used this slug before.')),
            ContributionField::column('igdb_id', __(':x ID', ['x' => 'IGDB']), ContributionRisk::High)
                ->help(__('Numbers only.'))
                ->rules(fn (Franchise $franchise) => ['nullable', 'integer', 'min:1', 'max:2147483647', Rule::unique(self::TABLE_NAME, 'igdb_id')->whereNull('deleted_at')->ignore($franchise->id)]),
        ];
    }

    /**
     * Get the options for generating the slug.
     *
     * @return SlugOptions
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }

    /**
     * The anime belonging to the franchise.
     *
     * @return MorphToMany
     */
    public function animes(): MorphToMany
    {
        return $this->morphedByMany(Anime::class, 'model', MediaFranchise::class)
            ->withTimestamps();
    }

    /**
     * The manga belonging to the franchise.
     *
     * @return MorphToMany
     */
    public function mangas(): MorphToMany
    {
        return $this->morphedByMany(Manga::class, 'model', MediaFranchise::class)
            ->withTimestamps();
    }

    /**
     * The games belonging to the franchise.
     *
     * @return MorphToMany
     */
    public function games(): MorphToMany
    {
        return $this->morphedByMany(Game::class, 'model', MediaFranchise::class)
            ->withTimestamps();
    }

    /**
     * The live action titles belonging to the franchise.
     *
     * @return MorphToMany
     */
    public function liveActions(): MorphToMany
    {
        return $this->morphedByMany(LiveAction::class, 'model', MediaFranchise::class)
            ->withTimestamps();
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
