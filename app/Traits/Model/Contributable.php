<?php

namespace App\Traits\Model;

use App\Enums\ContributionFieldLocation;
use App\Models\Media;
use App\Support\ContributionField;
use BackedEnum;
use BenSampo\Enum\Enum;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

trait Contributable
{
    /**
     * The registered fields keyed by field key, per locale.
     *
     * @var array
     */
    private static array $contributionFieldsByLocale = [];

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    abstract public static function contributionFields(): array;

    /**
     * The field registered for the given key.
     *
     * @param string $key
     *
     * @return ContributionField|null
     */
    public static function contributionField(string $key): ?ContributionField
    {
        $fields = self::$contributionFieldsByLocale[static::class][app()->getLocale()] ??= collect(static::contributionFields())
            ->keyBy('key')
            ->all();

        return $fields[preg_replace('/^translations\.[^.]+\./', 'translations.*.', $key)] ?? null;
    }

    /**
     * The gate someone needs to edit entries of the kind, beyond being able to contribute.
     *
     * @return string|null
     */
    public static function contributionEditGate(): ?string
    {
        return null;
    }

    /**
     * Whether the user can edit entries of the kind.
     *
     * @param mixed $user
     *
     * @return bool
     */
    public static function isContributionEditableBy(mixed $user): bool
    {
        $gate = static::contributionEditGate();

        return $user !== null && $user->can($gate ?? 'contribute');
    }

    /**
     * The column naming what a new entry belongs to.
     *
     * @return string|null
     */
    public static function contributionParentKey(): ?string
    {
        return null;
    }

    /**
     * The relation to what a new entry belongs to.
     *
     * @return string|null
     */
    public static function contributionParentRelation(): ?string
    {
        return null;
    }

    /**
     * The values a new entry starts with.
     *
     * @param Model $parent
     *
     * @return array
     */
    public static function contributionCreateDefaults(Model $parent): array
    {
        return [];
    }

    /**
     * The values a new entry's required columns start with.
     *
     * @return array
     */
    public static function contributionStartingValues(): array
    {
        $entry = new static;
        $defaultLookups = method_exists($entry, 'defaultLookups') ? static::defaultLookups() : [];
        $values = [];

        foreach (static::contributionFields() as $field) {
            if ($field->location !== ContributionFieldLocation::Column || $field->isRowList() || $field->mediaCollection() !== null || !$field->isRequired($entry)) {
                continue;
            }

            $value = $defaultLookups[$field->key]
                ?? $field->startingValue()
                ?? (in_array('boolean', $field->validationRules($entry, $field->key)[$field->key] ?? [], true) ? false : null);

            if ($value !== null) {
                $values[$field->key] = $value;
            }
        }

        return $values;
    }

    /**
     * Load the entity's translations when it has any.
     *
     * @return static
     */
    public function loadContributionTranslations(): static
    {
        return method_exists($this, 'translations') ? $this->loadMissing('translations') : $this;
    }

    /**
     * The current value of the field with the given key.
     *
     * @param string $key
     *
     * @return mixed
     */
    public function contributionValue(string $key): mixed
    {
        $field = static::contributionField($key)
            ?? throw new InvalidArgumentException('No contribution field is registered for ' . $key . '.');

        if ($field->location === ContributionFieldLocation::Translation) {
            $locale = explode('.', $key)[1];

            return $this->translate($locale, false)?->getAttribute($field->attribute);
        }

        if ($field->valueResolver() !== null) {
            return $field->normalize(($field->valueResolver())($this));
        }

        if ($field->mediaCollection() !== null) {
            $images = $this->media()
                ->where('collection_name', '=', $field->mediaCollection())
                ->orderBy('order_column')
                ->orderBy('id')
                ->get(['uuid', 'custom_properties']);

            return $field->normalize($field->isImageList()
                ? $images->map(fn (Media $media) => ['uuid' => $media->uuid] + $media->custom_properties)->all()
                : $images->pluck('uuid')->all());
        }

        if ($field->isRowList()) {
            return $field->normalize($field->rowQuery($this)->get()->map(fn (object $row) => (array) $row)->all());
        }

        if ($field->location === ContributionFieldLocation::Relation) {
            return $field->normalize($field->pivotRows($this)
                ->when($field->sharedPivotFlag() !== null, fn ($query) => $query->where($field->sharedPivotFlag(), '=', true))
                ->pluck($field->pivotKey())
                ->all());
        }

        return $this->contributionValueOf($field->attribute, $this->getAttribute($field->attribute));
    }

    /**
     * The attribute's value in the form history records it.
     *
     * @param string $attribute
     * @param mixed  $value
     *
     * @return mixed
     */
    public function contributionValueOf(string $attribute, mixed $value): mixed
    {
        $value = match (true) {
            $value instanceof CarbonInterface => $this->hasCast($attribute, ['date', 'immutable_date'])
                ? $value->toDateString()
                : $value->copy()->setTimezone(config('app.timezone'))->toDateTimeString(),
            $value instanceof Enum, $value instanceof BackedEnum => $value->value,
            $value instanceof Arrayable => $value->toArray(),
            default => $value,
        };

        return static::contributionField($attribute)?->normalize($value) ?? $value;
    }
}
