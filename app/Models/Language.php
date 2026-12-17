<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Support\ContributionField;
use App\Support\LookupContributionFields;
use App\Traits\Model\Contributable;
use Closure;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

class Language extends KModel
{
    use Contributable,
        HasFactory;

    // Table name
    const string TABLE_NAME = 'languages';
    protected $table = self::TABLE_NAME;

    /**
     * The fields staff can edit.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        return [
            LookupContributionFields::uniqueName(self::TABLE_NAME, false)
                ->help(__('The English name of the language.')),
            ContributionField::column('code', __('Code'), ContributionRisk::High)
                ->help(__('The two-letter ISO 639-1 code. It can’t change once the language is added, since translations use it.'))
                ->rules(fn (Language $language) => [
                    'required',
                    'string',
                    'regex:/^[a-z]{2}$/',
                    Rule::unique(self::TABLE_NAME, 'code')->ignore($language->id),
                    function (string $attribute, mixed $value, Closure $fail) use ($language) {
                        if ($language->exists && $value !== $language->getOriginal('code')) {
                            $fail(__('The code can’t change once the language is added.'));
                        }
                    },
                ]),
            ContributionField::column('iso_639_3', __('ISO 639-3 Code'), ContributionRisk::High)
                ->help(__('The three-letter ISO 639-3 code.'))
                ->rules(fn (Language $language) => ['required', 'string', 'regex:/^[a-z]{3}$/', Rule::unique(self::TABLE_NAME, 'iso_639_3')->ignore($language->id)]),
        ];
    }

    /**
     * The gate someone needs to edit languages.
     *
     * @return string|null
     */
    public static function contributionEditGate(): ?string
    {
        return 'edit-catalog';
    }

    /**
     * Get the media languages using the language.
     *
     * @return HasMany
     */
    public function mediaLanguages(): HasMany
    {
        return $this->hasMany(MediaLanguage::class);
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
            'code' => $this->code,
            'iso_639_3' => $this->iso_639_3,
        ];
    }
}
