<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Support\ContributionField;
use App\Traits\Model\Contributable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;

class Tag extends KModel
{
    use Contributable,
        HasFactory,
        Searchable,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'tags';
    protected $table = self::TABLE_NAME;

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        return [
            ContributionField::column('description', __('Description'), ContributionRisk::Low)
                ->help(__('What the tag means.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('name', __('Name'), ContributionRisk::High)
                ->help(__('Renaming it renames it on every title that has it.'))
                ->rules(fn (Tag $tag) => ['required', 'string', 'max:255', Rule::unique(self::TABLE_NAME, 'name')->whereNull('deleted_at')->ignore($tag->id)]),
        ];
    }

    /**
     * The media tag the tag belongs to.
     *
     * @return HasMany
     */
    public function mediaTags(): HasMany
    {
        return $this->hasMany(MediaTag::class);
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
            'description' => $this->description,
        ];
    }
}
