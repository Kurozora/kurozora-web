<?php

namespace App\Support;

use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionKind;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\Language;
use BenSampo\Enum\Enum;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

final class ContributionFormatter
{
    /**
     * The names of looked up values.
     *
     * @var array $names
     */
    private array $names = [];

    /**
     * The names of languages.
     *
     * @var array $languageNames
     */
    private array $languageNames = [];

    /**
     * Build a formatter for the contributions with their field changes loaded.
     *
     * @param Collection $contributions
     */
    public function __construct(Collection $contributions)
    {
        $lookups = [];
        $locales = [];

        foreach ($contributions as $contribution) {
            foreach ($contribution->fieldChanges as $change) {
                $field = $this->field($contribution, $change);

                if ($field === null) {
                    continue;
                }

                if ($field->location === ContributionFieldLocation::Translation) {
                    $locales[] = explode('.', $change->field)[1];
                }

                $namedBy = $field->namedBy();

                if ($namedBy === null || is_subclass_of($namedBy, Enum::class)) {
                    continue;
                }

                $lookups[$namedBy] ??= ['key' => $field->namedByKey(), 'values' => []];

                foreach ([$change->old_value, $change->new_value] as $value) {
                    if ($value !== null) {
                        $lookups[$namedBy]['values'][] = $value;
                    }
                }
            }
        }

        foreach ($lookups as $modelClass => $lookup) {
            $this->names[$modelClass] = $modelClass::withoutGlobalScopes()
                ->whereIn($lookup['key'], array_unique($lookup['values']))
                ->pluck('name', $lookup['key'])
                ->all();
        }

        if (!empty($locales)) {
            $this->languageNames = Language::whereIn('code', array_unique($locales))
                ->pluck('name', 'code')
                ->all();
        }
    }

    /**
     * The name of whoever made the contribution.
     *
     * @param Contribution $contribution
     *
     * @return string
     */
    public function authorName(Contribution $contribution): string
    {
        return $contribution->user?->username ?? __('Importer');
    }

    /**
     * What the contribution did, as people read it.
     *
     * @param Contribution $contribution
     *
     * @return string
     */
    public function kindName(Contribution $contribution): string
    {
        return match ($contribution->kind->value) {
            ContributionKind::Create => __('Added'),
            ContributionKind::Update => __('Edited'),
            ContributionKind::Delete => __('Deleted'),
            ContributionKind::Restore => __('Restored'),
            ContributionKind::Merge => __('Merged'),
            ContributionKind::Revert => __('Reverted'),
        };
    }

    /**
     * The name of the changed field.
     *
     * @param Contribution       $contribution
     * @param ContributionChange $change
     *
     * @return string
     */
    public function fieldName(Contribution $contribution, ContributionChange $change): string
    {
        $field = $this->field($contribution, $change);

        if ($field === null) {
            return $change->field;
        }

        if ($field->location === ContributionFieldLocation::Translation) {
            $locale = explode('.', $change->field)[1];

            return __(':x (:y)', ['x' => $field->name, 'y' => $this->languageNames[$locale] ?? $locale]);
        }

        return $field->name;
    }

    /**
     * The value as people read it.
     *
     * @param Contribution       $contribution
     * @param ContributionChange $change
     * @param mixed              $value
     *
     * @return string|null
     */
    public function value(Contribution $contribution, ContributionChange $change, mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        $namedBy = $this->field($contribution, $change)?->namedBy();

        return match (true) {
            $namedBy !== null && is_subclass_of($namedBy, Enum::class) => $namedBy::hasValue($value, false) ? $namedBy::getDescription((int) $value) : (string) $value,
            $namedBy !== null => $this->names[$namedBy][$value] ?? (string) $value,
            is_bool($value) => $value ? __('Yes') : __('No'),
            is_array($value) => implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item), $value)),
            default => (string) $value,
        };
    }

    /**
     * The registered field the change was made to.
     *
     * @param Contribution       $contribution
     * @param ContributionChange $change
     *
     * @return ContributionField|null
     */
    private function field(Contribution $contribution, ContributionChange $change): ?ContributionField
    {
        $entityClass = Relation::getMorphedModel($contribution->model_type) ?? $contribution->model_type;

        return method_exists($entityClass, 'contributionField')
            ? $entityClass::contributionField($change->field)
            : null;
    }
}
