<?php

namespace App\Support;

use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionRisk;
use App\Enums\TvRating;
use App\Support\Media\ImageTransformingFileAdder;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rule;

final class ContributionField
{
    /**
     * The row columns besides keys and flags that hold whole numbers.
     *
     * @var string[]
     */
    const array INTEGER_COLUMNS = ['type', 'position', 'order', 'width', 'height', 'game_mode', 'player_perspective'];

    /**
     * The custom properties of an image people can edit.
     *
     * @var string[]
     */
    const array IMAGE_PROPERTIES = ['background_color', 'text_color_1', 'text_color_2', 'text_color_3', 'text_color_4', 'width', 'height'];

    /**
     * The key changes to the field are recorded under.
     *
     * @var string $key
     */
    public readonly string $key;

    /**
     * The column or translated attribute holding the value.
     *
     * @var string $attribute
     */
    public readonly string $attribute;

    /**
     * The name people see for the field.
     *
     * @var string $name
     */
    public readonly string $name;

    /**
     * Where the value is stored.
     *
     * @var int $location
     */
    public readonly int $location;

    /**
     * The highest risk of changing the field.
     *
     * @var int $risk
     */
    public readonly int $risk;

    /**
     * Decides the risk of a change from its old and new values.
     *
     * @var ?Closure $riskResolver
     */
    private ?Closure $riskResolver = null;

    /**
     * Brings a value into the form history records it.
     *
     * @var ?Closure $normalizer
     */
    private ?Closure $normalizer = null;

    /**
     * The values that stand for no value.
     *
     * @var array $placeholders
     */
    private array $placeholders = [];

    /**
     * The model or enum the value is shown by the name of.
     *
     * @var ?string $namedBy
     */
    private ?string $namedBy = null;

    /**
     * The model column the value matches.
     *
     * @var string $namedByKey
     */
    private string $namedByKey = 'id';

    /**
     * The validation rules of a new value, or a closure returning them for an entity.
     *
     * @var array|Closure $rules
     */
    private array|Closure $rules = [];

    /**
     * The validation rules of each item in a list value.
     *
     * @var array $itemRules
     */
    private array $itemRules = [];

    /**
     * Turns a value into the text people read.
     *
     * @var ?Closure $displayer
     */
    private ?Closure $displayer = null;

    /**
     * What the field holds and the form its value takes.
     *
     * @var ?string $helpText
     */
    private ?string $helpText = null;

    /**
     * The model of a relation list's entries.
     *
     * @var ?string $relatedModel
     */
    private ?string $relatedModel = null;

    /**
     * The pivot model linking a relation list's entries to the entity.
     *
     * @var ?string $pivotModel
     */
    private ?string $pivotModel = null;

    /**
     * The pivot column holding an entry's key.
     *
     * @var ?string $pivotKey
     */
    private ?string $pivotKey = null;

    /**
     * The name of the pivot's morph columns pointing at the entity.
     *
     * @var ?string $pivotMorph
     */
    private ?string $pivotMorph = null;

    /**
     * The pivot values every link of a relation list carries.
     *
     * @var array $pivotAttributes
     */
    private array $pivotAttributes = [];

    /**
     * The pivot flag set on the links of a relation list that shares its links with other lists.
     *
     * @var ?string $pivotFlag
     */
    private ?string $pivotFlag = null;

    /**
     * Every pivot flag of the shared links.
     *
     * @var string[] $pivotFlags
     */
    private array $pivotFlags = [];

    /**
     * The columns that tell one row of a row list from another.
     *
     * @var string[] $identityColumns
     */
    private array $identityColumns = [];

    /**
     * The columns of a row list's rows that can change without making it another row.
     *
     * @var string[] $detailColumns
     */
    private array $detailColumns = [];

    /**
     * The model a row list's rows point to for some of their identity columns.
     *
     * @var ?string $throughModel
     */
    private ?string $throughModel = null;

    /**
     * The row column holding the key of the model the rows point to.
     *
     * @var ?string $throughKey
     */
    private ?string $throughKey = null;

    /**
     * The identity columns stored on the model the rows point to.
     *
     * @var string[] $throughColumns
     */
    private array $throughColumns = [];

    /**
     * Describes a list of a row list's entries.
     *
     * @var ?Closure $rowDescriber
     */
    private ?Closure $rowDescriber = null;

    /**
     * The media collection holding an image list's images.
     *
     * @var ?string $mediaCollection
     */
    private ?string $mediaCollection = null;

    /**
     * Whether an image list holds one image at most.
     *
     * @var bool $isSingleImage
     */
    private bool $isSingleImage = false;

    /**
     * Returns the entries a record list holds on an entity.
     *
     * @var Closure|null $valueResolver
     */
    private ?Closure $valueResolver = null;

    /**
     * Applies an operation on one entry of a record list.
     *
     * @var Closure|null $entryApplier
     */
    private ?Closure $entryApplier = null;

    /**
     * Build a field.
     *
     * @param string $key
     * @param string $attribute
     * @param string $name
     * @param int    $location
     * @param int    $risk
     */
    private function __construct(string $key, string $attribute, string $name, int $location, int $risk)
    {
        $this->key = $key;
        $this->attribute = $attribute;
        $this->name = $name;
        $this->location = $location;
        $this->risk = $risk;
    }

    /**
     * A field stored in a column of the model's table.
     *
     * @param string $column
     * @param string $name
     * @param int    $risk
     *
     * @return self
     */
    public static function column(string $column, string $name, int $risk): self
    {
        return new self($column, $column, $name, ContributionFieldLocation::Column, $risk);
    }

    /**
     * A collection of images people upload, remove and describe.
     *
     * @param string $collection
     * @param string $name
     * @param int    $risk
     * @param bool   $isSingle
     *
     * @return self
     */
    public static function imageList(string $collection, string $name, int $risk, bool $isSingle = false): self
    {
        return self::images($collection, $name, $risk, $isSingle)
            ->describeRowsUsing(fn (array $entries) => array_map(fn (array $entry) => [
                'text' => implode(' · ', array_filter([
                    $entry['width'] !== null && $entry['height'] !== null ? $entry['width'] . '×' . $entry['height'] : null,
                    $entry['background_color'] === null ? null : __('Background :x', ['x' => $entry['background_color']]),
                ])) ?: __('Image'),
                'detail' => null,
                'images' => [],
            ], $entries))
            ->rules(fn (Model $entry) => [
                'nullable',
                'array',
                $isSingle ? 'max:1' : 'max:10',
                function (string $attribute, mixed $value, Closure $fail) use ($entry, $collection) {
                    $uuids = array_filter(array_map(fn (mixed $image) => is_array($image) ? ($image['uuid'] ?? null) : null, (array) $value), 'is_string');
                    $knownCount = $entry->media()
                        ->whereIn('uuid', $uuids)
                        ->whereIn('collection_name', [$collection, ImageTransformingFileAdder::STAGED_PREFIX . $collection, ImageTransformingFileAdder::REMOVED_PREFIX . $collection])
                        ->count();

                    if ($knownCount !== count((array) $value)) {
                        $fail(__('Upload the image again.'));
                    }
                },
            ], [
                'uuid' => ['required', 'string'],
                'background_color' => ['nullable', 'hex_color'],
                'text_color_1' => ['nullable', 'hex_color'],
                'text_color_2' => ['nullable', 'hex_color'],
                'text_color_3' => ['nullable', 'hex_color'],
                'text_color_4' => ['nullable', 'hex_color'],
                'width' => ['nullable', 'integer', 'min:1', 'max:20000'],
                'height' => ['nullable', 'integer', 'min:1', 'max:20000'],
            ]);
    }

    /**
     * The TV rating and NSFW fields that decide who sees an entry.
     *
     * @return self[]
     */
    public static function audienceFields(): array
    {
        return [
            // A lower rating shows the entry to more accounts.
            self::column('tv_rating_id', __('TV Rating'), ContributionRisk::High)
                ->displayUsing(fn (mixed $value) => TvRating::hasValue($value, false) ? TvRating::getName($value) : null)
                ->placeholders([1])
                ->help(__('For example, NR, G or PG-12.'))
                ->riskUsing(fn (mixed $oldValue, mixed $newValue) => $newValue === null || ($oldValue !== null && $newValue > $oldValue)
                    ? ContributionRisk::Medium
                    : ContributionRisk::High)
                ->rules(['required', 'integer', Rule::in(TvRating::getValues())]),
            self::column('is_nsfw', __('NSFW'), ContributionRisk::High)
                ->riskUsing(fn (mixed $oldValue, mixed $newValue) => $newValue
                    ? ContributionRisk::Medium
                    : ContributionRisk::High)
                ->help(__('Not suitable for viewers under the age of 18.'))
                ->rules(['required', 'boolean']),
        ];
    }

    /**
     * A field stored per locale in the model's translations.
     *
     * @param string $attribute
     * @param string $name
     * @param int    $risk
     *
     * @return self
     */
    public static function translation(string $attribute, string $name, int $risk): self
    {
        return new self('translations.*.' . $attribute, $attribute, $name, ContributionFieldLocation::Translation, $risk);
    }

    /**
     * A list of related entries linked to the model through a pivot.
     *
     * @param string $relation
     * @param string $name
     * @param int    $risk
     * @param string $relatedModel
     * @param string $pivotModel
     * @param string $pivotKey
     * @param string $pivotMorph
     *
     * @return self
     */
    public static function relation(string $relation, string $name, int $risk, string $relatedModel, string $pivotModel, string $pivotKey, string $pivotMorph): self
    {
        $field = new self($relation, $relation, $name, ContributionFieldLocation::Relation, $risk);
        $field->relatedModel = $relatedModel;
        $field->pivotModel = $pivotModel;
        $field->pivotKey = $pivotKey;
        $field->pivotMorph = $pivotMorph;

        return $field->namesFrom($relatedModel);
    }

    /**
     * A list of rows linked to the model, each told apart by its identity columns.
     *
     * @param string   $key
     * @param string   $name
     * @param int      $risk
     * @param string   $rowModel
     * @param string   $morph
     * @param string[] $identityColumns
     * @param string[] $detailColumns
     *
     * @return self
     */
    public static function rows(string $key, string $name, int $risk, string $rowModel, string $morph, array $identityColumns, array $detailColumns = []): self
    {
        $field = new self($key, $key, $name, ContributionFieldLocation::Relation, $risk);
        $field->pivotModel = $rowModel;
        $field->pivotMorph = $morph;
        $field->identityColumns = $identityColumns;
        $field->detailColumns = $detailColumns;

        return $field;
    }

    /**
     * A list of records the model owns, read and changed through the given closures.
     *
     * @param string  $key
     * @param string  $name
     * @param int     $risk
     * @param string  $identityColumn
     * @param Closure $resolver Returns the entity's entries.
     * @param Closure $applier  Applies an operation on one entry and returns it.
     *
     * @return self
     */
    public static function records(string $key, string $name, int $risk, string $identityColumn, Closure $resolver, Closure $applier): self
    {
        $field = new self($key, $key, $name, ContributionFieldLocation::Relation, $risk);
        $field->identityColumns = [$identityColumn];
        $field->valueResolver = $resolver;
        $field->entryApplier = $applier;

        return $field;
    }

    /**
     * The closure returning a record list's entries.
     *
     * @return Closure|null
     */
    public function valueResolver(): ?Closure
    {
        return $this->valueResolver;
    }

    /**
     * The closure applying an operation on a record list's entry.
     *
     * @return Closure|null
     */
    public function entryApplier(): ?Closure
    {
        return $this->entryApplier;
    }

    /**
     * A list of the images in a media collection of the model.
     *
     * @param string $collection
     * @param string $name
     * @param int    $risk
     * @param bool   $isSingle
     *
     * @return self
     */
    public static function images(string $collection, string $name, int $risk, bool $isSingle = false): self
    {
        $field = new self('media.' . $collection, $collection, $name, ContributionFieldLocation::Relation, $risk);
        $field->mediaCollection = $collection;
        $field->isSingleImage = $isSingle;
        $field->identityColumns = ['uuid'];
        $field->detailColumns = self::IMAGE_PROPERTIES;

        return $field;
    }

    /**
     * The order of the images in a media collection of the model.
     *
     * @param string $collection
     * @param string $name
     * @param int    $risk
     *
     * @return self
     */
    public static function imageOrder(string $collection, string $name, int $risk): self
    {
        $field = new self('media.' . $collection . '_order', $collection, $name, ContributionFieldLocation::MediaOrder, $risk);
        $field->mediaCollection = $collection;

        return $field;
    }

    /**
     * Whether the field is a list of images.
     *
     * @return bool
     */
    public function isImageList(): bool
    {
        return $this->location === ContributionFieldLocation::Relation && $this->mediaCollection !== null;
    }

    /**
     * Whether an image list holds one image at most.
     *
     * @return bool
     */
    public function isSingleImage(): bool
    {
        return $this->isSingleImage;
    }

    /**
     * The media collection holding the field's images.
     *
     * @return string|null
     */
    public function mediaCollection(): ?string
    {
        return $this->mediaCollection;
    }

    /**
     * Store some identity columns of a row list on a model the rows point to.
     *
     * @param string   $model
     * @param string   $key     The row column holding the model's key.
     * @param string[] $columns The identity columns stored on the model.
     *
     * @return self
     */
    public function through(string $model, string $key, array $columns): self
    {
        $this->throughModel = $model;
        $this->throughKey = $key;
        $this->throughColumns = $columns;

        return $this;
    }

    /**
     * Describe a row list's entries for people.
     *
     * @param Closure $describer Takes a list of entries and returns a text, or text, detail and images, for each.
     *
     * @return self
     */
    public function describeRowsUsing(Closure $describer): self
    {
        $this->rowDescriber = $describer;

        return $this;
    }

    /**
     * Whether the field is a row list.
     *
     * @return bool
     */
    public function isRowList(): bool
    {
        return !empty($this->identityColumns);
    }

    /**
     * The columns that tell one row of a row list from another.
     *
     * @return string[]
     */
    public function identityColumns(): array
    {
        return $this->identityColumns;
    }

    /**
     * The columns of a row list's rows that can change without making it another row.
     *
     * @return string[]
     */
    public function detailColumns(): array
    {
        return $this->detailColumns;
    }

    /**
     * The model a row list's rows point to for some of their identity columns.
     *
     * @return string|null
     */
    public function throughModel(): ?string
    {
        return $this->throughModel;
    }

    /**
     * The row column holding the key of the model the rows point to.
     *
     * @return string|null
     */
    public function throughKey(): ?string
    {
        return $this->throughKey;
    }

    /**
     * The identity columns stored on the model the rows point to.
     *
     * @return string[]
     */
    public function throughColumns(): array
    {
        return $this->throughColumns;
    }

    /**
     * The value telling a relation list entry from the others.
     *
     * @param mixed $entry
     *
     * @return string|null
     */
    public function entryIdentity(mixed $entry): ?string
    {
        $entry = $this->normalizeEntry($entry);

        return match (true) {
            $entry === null => null,
            is_array($entry) => json_encode(array_intersect_key($entry, array_flip($this->identityColumns))),
            default => (string) $entry,
        };
    }

    /**
     * Relation list entries keyed by their identity.
     *
     * @param array $entries
     *
     * @return array
     */
    public function keyByIdentity(array $entries): array
    {
        $keyed = [];

        foreach ($this->normalize($entries) as $entry) {
            $keyed[$this->entryIdentity($entry)] = $entry;
        }

        return $keyed;
    }

    /**
     * The entity's rows of a row list with their entry columns, oldest first.
     *
     * @param Model $entity
     *
     * @return QueryBuilder
     */
    public function rowQuery(Model $entity): QueryBuilder
    {
        $rowModel = $this->pivotModel;
        $rowTable = (new $rowModel)->getTable();
        $query = $this->pivotRows($entity);
        $columns = array_map(fn (string $column) => $rowTable . '.' . $column, array_diff([...$this->identityColumns, ...$this->detailColumns], $this->throughColumns));

        if ($this->throughModel !== null) {
            $throughModel = $this->throughModel;
            $throughTable = (new $throughModel)->getTable();
            $query->join($throughTable, $throughTable . '.id', '=', $rowTable . '.' . $this->throughKey);

            foreach ($this->throughColumns as $column) {
                $columns[] = $throughTable . '.' . $column;
            }
        }

        return $query->toBase()
            ->select($columns)
            ->orderBy($rowTable . '.id');
    }

    /**
     * The entity's row of a row list with the identity of the entry.
     *
     * @param Model $entity
     * @param array $entry
     *
     * @return array|null
     */
    public function findRow(Model $entity, array $entry): ?array
    {
        $rowModel = $this->pivotModel;
        $rowTable = (new $rowModel)->getTable();
        $throughModel = $this->throughModel;
        $throughTable = $throughModel === null ? null : (new $throughModel)->getTable();
        $query = $this->rowQuery($entity);

        foreach (array_intersect_key($this->normalizeEntry($entry) ?? [], array_flip($this->identityColumns)) as $column => $value) {
            $qualifiedColumn = (in_array($column, $this->throughColumns, true) ? $throughTable : $rowTable) . '.' . $column;
            $value === null ? $query->whereNull($qualifiedColumn) : $query->where($qualifiedColumn, '=', $value);
        }

        $row = $query->first();

        return $row === null ? null : $this->normalizeEntry((array) $row);
    }

    /**
     * Row list entries as people read them.
     *
     * @param array $entries
     *
     * @return string[]
     */
    public function describeRows(array $entries): array
    {
        return array_column($this->presentRows($entries), 'text');
    }

    /**
     * Row list entries as people see them, each with its text, a detail line and pictures.
     *
     * @param array $entries
     *
     * @return array
     */
    public function presentRows(array $entries): array
    {
        if ($this->rowDescriber === null || empty($entries)) {
            return array_map(fn (mixed $entry) => [
                'text' => is_array($entry) ? implode(', ', array_filter($entry, fn (mixed $value) => $value !== null)) : (string) $entry,
                'detail' => null,
                'images' => [],
            ], $entries);
        }

        $defaults = ['detail' => null, 'images' => [], 'isSquare' => false, 'musicID' => null];

        return array_map(fn (string|array $presentation) => is_string($presentation)
            ? ['text' => $presentation] + $defaults
            : $presentation + $defaults, array_values(($this->rowDescriber)(array_values($entries))));
    }

    /**
     * The model of a relation list's entries.
     *
     * @return string|null
     */
    public function relatedModel(): ?string
    {
        return $this->relatedModel;
    }

    /**
     * The pivot model linking a relation list's entries to the entity.
     *
     * @return string|null
     */
    public function pivotModel(): ?string
    {
        return $this->pivotModel;
    }

    /**
     * The pivot column holding an entry's key.
     *
     * @return string|null
     */
    public function pivotKey(): ?string
    {
        return $this->pivotKey;
    }

    /**
     * The name of the pivot's morph columns pointing at the entity.
     *
     * @return string|null
     */
    public function pivotMorph(): ?string
    {
        return $this->pivotMorph;
    }

    /**
     * Limit a relation list to the links carrying the pivot values.
     *
     * @param array $attributes
     *
     * @return self
     */
    public function pivotWhere(array $attributes): self
    {
        $this->pivotAttributes = $attributes;

        return $this;
    }

    /**
     * Limit a relation list to the shared links with the pivot flag set.
     *
     * @param string   $flag
     * @param string[] $flags Every flag of the shared links.
     *
     * @return self
     */
    public function pivotFlag(string $flag, array $flags): self
    {
        $this->pivotFlag = $flag;
        $this->pivotFlags = $flags;

        return $this;
    }

    /**
     * The pivot values every link of a relation list carries.
     *
     * @return array
     */
    public function pivotAttributes(): array
    {
        return $this->pivotAttributes;
    }

    /**
     * The pivot flag set on the links of a relation list that shares its links.
     *
     * @return string|null
     */
    public function sharedPivotFlag(): ?string
    {
        return $this->pivotFlag;
    }

    /**
     * Every pivot flag of the shared links.
     *
     * @return string[]
     */
    public function sharedPivotFlags(): array
    {
        return $this->pivotFlags;
    }

    /**
     * The pivot rows of the entity that can hold a relation list's links.
     *
     * @param Model $entity
     *
     * @return Builder
     */
    public function pivotRows(Model $entity): Builder
    {
        $pivotModel = $this->pivotModel;

        return $pivotModel::query()
            ->where($this->pivotMorph . '_type', '=', $entity->getMorphClass())
            ->where($this->pivotMorph . '_id', '=', $entity->getKey())
            ->where($this->pivotAttributes);
    }

    /**
     * Decide the risk of each change from its old and new values.
     *
     * @param Closure $resolver
     *
     * @return self
     */
    public function riskUsing(Closure $resolver): self
    {
        $this->riskResolver = $resolver;

        return $this;
    }

    /**
     * Bring each value into one form before it's compared and recorded.
     *
     * @param Closure $normalizer
     *
     * @return self
     */
    public function normalizeUsing(Closure $normalizer): self
    {
        $this->normalizer = $normalizer;

        return $this;
    }

    /**
     * The value in the form history records it.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    public function normalize(mixed $value): mixed
    {
        if ($this->location === ContributionFieldLocation::Relation) {
            return is_array($value) && array_is_list($value) ? $this->normalizeEntries($value) : $this->normalizeEntry($value);
        }

        if ($this->location === ContributionFieldLocation::MediaOrder) {
            return array_values(array_unique(array_filter(array_map(fn (mixed $uuid) => is_string($uuid) ? trim($uuid) : null, (array) $value))));
        }

        if (is_string($value)) {
            $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        }

        if ($this->normalizer === null || $value === null) {
            return $value;
        }

        return ($this->normalizer)($value);
    }

    /**
     * A relation list entry as history records it.
     *
     * @param mixed $entry The key of an existing entry, the name of a new one, or a row.
     *
     * @return int|string|array|null
     */
    public function normalizeEntry(mixed $entry): int|string|array|null
    {
        if ($this->isRowList()) {
            return is_array($entry) ? $this->normalizeRow($entry) : null;
        }

        if (is_int($entry) || (is_string($entry) && ctype_digit($entry))) {
            return (int) $entry;
        }

        $name = is_string($entry) ? trim((string) preg_replace('/\s+/u', ' ', $entry)) : '';

        return $name === '' ? null : $name;
    }

    /**
     * A row list entry with its columns in order.
     *
     * @param array $row
     *
     * @return array|null
     */
    private function normalizeRow(array $row): ?array
    {
        if ($this->normalizer !== null) {
            $row = ($this->normalizer)($row);
        }

        $entry = [];

        foreach ([...$this->identityColumns, ...$this->detailColumns] as $column) {
            $value = $row[$column] ?? null;
            $isInteger = str_ends_with($column, '_id') || str_starts_with($column, 'is_') || in_array($column, self::INTEGER_COLUMNS, true);

            $entry[$column] = match (true) {
                $value === null, $value === '' => null,
                is_bool($value) => (int) $value,
                $isInteger && is_numeric($value) => (int) $value,
                is_string($value) => trim((string) preg_replace('/\s+/u', ' ', $value)) ?: null,
                default => $value,
            };
        }

        return array_all(array_intersect_key($entry, array_flip($this->identityColumns)), fn (mixed $value) => $value === null) ? null : $entry;
    }

    /**
     * A relation list as history records it, keys first and in order.
     *
     * @param array $entries
     *
     * @return array
     */
    private function normalizeEntries(array $entries): array
    {
        if ($this->isRowList()) {
            $rows = [];

            foreach ($entries as $entry) {
                $row = $this->normalizeEntry($entry);

                if ($row !== null) {
                    $rows[$this->entryIdentity($row)] = $row;
                }
            }

            ksort($rows);

            return array_values($rows);
        }

        $entries = array_values(array_unique(array_filter(array_map(fn (mixed $entry) => $this->normalizeEntry($entry), $entries), fn (mixed $entry) => $entry !== null), SORT_REGULAR));

        usort($entries, fn (int|string $first, int|string $second) => match (true) {
            is_int($first) && is_int($second) => $first <=> $second,
            is_int($first) => -1,
            is_int($second) => 1,
            default => strcasecmp($first, $second),
        });

        return $entries;
    }

    /**
     * Treat the values as no value.
     *
     * @param array $placeholders
     *
     * @return self
     */
    public function placeholders(array $placeholders): self
    {
        $this->placeholders = $placeholders;

        return $this;
    }

    /**
     * The value an entry holds while the real one is unknown.
     *
     * @return mixed
     */
    public function startingValue(): mixed
    {
        return $this->placeholders[0] ?? null;
    }

    /**
     * Whether the value carries no information.
     *
     * @param mixed $value
     *
     * @return bool
     */
    public function isEmpty(mixed $value): bool
    {
        if ($value === null || $value === '' || $value === []) {
            return true;
        }

        foreach ($this->placeholders as $placeholder) {
            if (is_scalar($value) && (string) $value === (string) $placeholder) {
                return true;
            }
        }

        return false;
    }

    /**
     * Show the value by the name of the matching model or enum.
     *
     * @param string $class
     * @param string $key
     *
     * @return self
     */
    public function namesFrom(string $class, string $key = 'id'): self
    {
        $this->namedBy = $class;
        $this->namedByKey = $key;

        return $this;
    }

    /**
     * The model or enum the value is shown by the name of.
     *
     * @return string|null
     */
    public function namedBy(): ?string
    {
        return $this->namedBy;
    }

    /**
     * The model column the value matches.
     *
     * @return string
     */
    public function namedByKey(): string
    {
        return $this->namedByKey;
    }

    /**
     * Show each value as the text the closure returns.
     *
     * @param Closure $displayer
     *
     * @return self
     */
    public function displayUsing(Closure $displayer): self
    {
        $this->displayer = $displayer;

        return $this;
    }

    /**
     * The value as people read it, when the field shows values its own way.
     *
     * @param mixed $value
     *
     * @return string|null
     */
    public function display(mixed $value): ?string
    {
        if ($this->isRowList() && is_array($value) && !array_is_list($value)) {
            return $this->describeRows([$this->normalizeEntry($value) ?? $value])[0] ?? null;
        }

        return $this->displayer === null ? null : ($this->displayer)($value);
    }

    /**
     * Explain the field to the people editing it.
     *
     * @param string $helpText
     *
     * @return self
     */
    public function help(string $helpText): self
    {
        $this->helpText = $helpText;

        return $this;
    }

    /**
     * What the field holds and the form its value takes.
     *
     * @return string|null
     */
    public function helpText(): ?string
    {
        return $this->helpText;
    }

    /**
     * Validate each new value with the rules.
     *
     * @param array|Closure $rules
     * @param array         $itemRules
     *
     * @return self
     */
    public function rules(array|Closure $rules, array $itemRules = []): self
    {
        $this->rules = $rules;
        $this->itemRules = $itemRules;

        return $this;
    }

    /**
     * The validation rules of a new value under the key.
     *
     * @param Model  $entity
     * @param string $key
     * @param array  $newValues
     *
     * @return array
     */
    public function validationRules(Model $entity, string $key, array $newValues = []): array
    {
        $rules = [$key => $this->rules instanceof Closure ? ($this->rules)($entity, $newValues) : $this->rules];

        if (!empty($this->itemRules) && array_is_list($this->itemRules)) {
            $rules[$key . '.*'] = $this->itemRules;
        } else if (!empty($this->itemRules)) {
            foreach ($this->itemRules as $column => $columnRules) {
                $rules[$key . '.*.' . $column] = $columnRules;
            }
        }

        return $rules;
    }

    /**
     * Whether the field must always have a value.
     *
     * @param Model $entity
     *
     * @return bool
     */
    public function isRequired(Model $entity): bool
    {
        return in_array('required', $this->validationRules($entity, $this->key)[$this->key], true);
    }

    /**
     * The risk of changing the value.
     *
     * @param mixed $oldValue
     * @param mixed $newValue
     *
     * @return int
     */
    public function riskFor(mixed $oldValue, mixed $newValue): int
    {
        if ($this->riskResolver === null) {
            return $this->risk;
        }

        return ($this->riskResolver)($oldValue, $newValue);
    }
}
