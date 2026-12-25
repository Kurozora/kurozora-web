<?php

namespace App\Support;

use App\Enums\ChangeOperation;
use App\Enums\ChangeStatus;
use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionSourceKind;
use App\Enums\ContributionKind;
use App\Enums\Language;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\Episode;
use App\Models\Franchise;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\Media;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Player;
use App\Models\Provider;
use App\Models\Season;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
use App\Models\Volume;
use App\Support\MangaReading;
use BenSampo\Enum\Enum;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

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
     * The current value of each change's field keyed by change ID.
     *
     * @var array $currentValues
     */
    private array $currentValues;

    /**
     * The row list entries as people read and see them by field and entry.
     *
     * @var array
     */
    private array $rowPresentations = [];

    /**
     * The contribution standing for the entity a formatter for fields was built for.
     *
     * @var Contribution|null $entityContribution
     */
    private ?Contribution $entityContribution = null;

    /**
     * Build a formatter for the contributions with their field changes loaded.
     *
     * @param Collection $contributions
     * @param array      $currentValues
     */
    public function __construct(Collection $contributions, array $currentValues = [])
    {
        $this->currentValues = $currentValues;
        $lookups = [];
        $locales = [];
        $rowEntries = [];

        foreach ($contributions as $contribution) {
            foreach ($contribution->fieldChanges as $change) {
                $field = $this->field($contribution, $change);

                if ($field === null) {
                    continue;
                }

                if ($field->location === ContributionFieldLocation::Translation) {
                    $locales[] = explode('.', $change->field)[1];
                }

                if ($field->isRowList()) {
                    foreach ([$change->old_value, $change->new_value, $this->currentValue($change)] as $value) {
                        if (is_array($value) && !array_is_list($value)) {
                            $rowEntries[spl_object_id($field)] ??= ['field' => $field, 'entries' => []];
                            $rowEntries[spl_object_id($field)]['entries'][json_encode($field->normalizeEntry($value))] = $field->normalizeEntry($value) ?? $value;
                        }
                    }

                    continue;
                }

                $namedBy = $field->namedBy();

                if ($namedBy === null || is_subclass_of($namedBy, Enum::class)) {
                    continue;
                }

                $lookups[$namedBy] ??= ['key' => $field->namedByKey(), 'values' => []];

                foreach ([$change->old_value, $change->new_value, $this->currentValue($change)] as $value) {
                    if (is_scalar($value)) {
                        $lookups[$namedBy]['values'][] = $value;
                    } else if (is_array($value)) {
                        array_push($lookups[$namedBy]['values'], ...array_filter($value, 'is_scalar'));
                    }
                }
            }
        }

        foreach ($lookups as $modelClass => $lookup) {
            $entries = $modelClass::withoutGlobalScopes()
                ->whereIn($lookup['key'], array_unique($lookup['values']));

            // A translated name isn't a column of the entry.
            $this->names[$modelClass] = (method_exists($modelClass, 'translations') ? $entries->get() : $entries)
                ->pluck('name', $lookup['key'])
                ->all();
        }

        if (!empty($locales)) {
            $this->languageNames = collect(array_unique($locales))
                ->mapWithKeys(fn (string $locale) => [$locale => Language::fromCode($locale)?->name])
                ->filter()
                ->all();
        }

        foreach ($rowEntries as ['field' => $field, 'entries' => $entries]) {
            foreach (array_combine(array_keys($entries), $field->presentRows(array_values($entries))) as $entryKey => $presentation) {
                $this->rowPresentations[$field->key][$entryKey] = $presentation;
            }
        }
    }

    /**
     * How a row list entry reads and looks.
     *
     * @param ContributionField $field
     * @param array             $entry
     *
     * @return array
     */
    private function rowPresentation(ContributionField $field, array $entry): array
    {
        $entry = $field->normalizeEntry($entry) ?? $entry;

        return $this->rowPresentations[$field->key][json_encode($entry)] ??= $field->presentRows([$entry])[0];
    }

    /**
     * Build a formatter for contributions with their entries.
     *
     * @param EloquentCollection $contributions
     *
     * @return self
     */
    public static function forContributions(EloquentCollection $contributions): self
    {
        $contributions->filter(fn (Contribution $contribution) => $contribution->fieldChanges->isEmpty())
            ->load(['model' => fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith([
                Anime::class => ['translation'],
                Manga::class => ['translation'],
                Game::class => ['translation'],
                LiveAction::class => ['translation'],
                Character::class => ['translation'],
                Season::class => ['anime' => fn ($query) => $query->withoutGlobalScopes()->with('translation')],
                Episode::class => ['season' => fn ($query) => $query->withoutGlobalScopes()->with(['anime' => fn ($query) => $query->withoutGlobalScopes()->with('translation')])],
                Volume::class => ['translation', 'manga' => fn ($query) => $query->withoutGlobalScopes()->with('translation')],
                Chapter::class => ['translation', 'manga' => fn ($query) => $query->withoutGlobalScopes()->with('translation')],
            ])]);

        return self::forChanges($contributions->flatMap->fieldChanges->values());
    }

    /**
     * Build a formatter for changes with their titles and current values.
     *
     * @param Collection $changes
     *
     * @return self
     */
    public static function forChanges(Collection $changes): self
    {
        $entitiesByType = [];

        foreach ($changes->groupBy('model_type') as $modelType => $changesOfType) {
            $modelClass = Relation::getMorphedModel($modelType) ?? $modelType;
            $entitiesByType[$modelType] = $modelClass::withoutGlobalScopes()
                ->with([
                    ...(method_exists($modelClass, 'translations') ? ['translations'] : []),
                    ...match ($modelClass) {
                        Season::class => ['anime.translation'],
                        Episode::class => ['season.anime.translation'],
                        Volume::class, Chapter::class => ['manga.translation'],
                        default => [],
                    },
                ])
                ->whereKey($changesOfType->pluck('model_id')->unique()->values())
                ->get()
                ->keyBy(fn (Model $entity) => $entity->getKey());
        }

        $currentValues = [];
        $currentEntries = [];

        foreach ($changes as $change) {
            $entity = $entitiesByType[$change->model_type][$change->model_id] ?? null;
            $change->contribution->setRelation('model', $entity);

            $field = $entity === null ? null : $entity::contributionField($change->field);

            if ($field?->location === ContributionFieldLocation::Relation) {
                $currentEntries[$change->model_type . ':' . $change->model_id . ':' . $change->field] ??= $field->keyByIdentity((array) $entity->contributionValue($change->field));
                $currentValues[$change->id] = $currentEntries[$change->model_type . ':' . $change->model_id . ':' . $change->field][$field->entryIdentity($change->new_value ?? $change->old_value)] ?? null;
            } else if ($field !== null) {
                $currentValues[$change->id] = $field->normalize($entity->contributionValue($change->field));
            }
        }

        $contributions = $changes->groupBy('contribution_id')
            ->map(function (Collection $changesOfContribution) {
                return $changesOfContribution->first()->contribution->setRelation('fieldChanges', $changesOfContribution->values());
            })
            ->values();

        return new self($contributions, $currentValues);
    }

    /**
     * One value of the entity's field as people read it.
     *
     * @param Model  $entity
     * @param string $key
     * @param mixed  $value
     *
     * @return string|null
     */
    public static function describe(Model $entity, string $key, mixed $value): ?string
    {
        return self::forFields($entity, [$key => [$value]])->fieldValue($key, $value);
    }

    /**
     * Build a formatter for fields of one entity and the values it shows for them.
     *
     * @param Model $entity
     * @param array $valuesByKey
     *
     * @return self
     */
    public static function forFields(Model $entity, array $valuesByKey): self
    {
        $contribution = new Contribution;
        $contribution->setRawAttributes(['model_type' => $entity->getMorphClass(), 'model_id' => $entity->getKey()]);
        $changes = [];

        foreach ($valuesByKey as $key => $values) {
            foreach (empty($values) ? [null] : $values as $value) {
                $change = new ContributionChange;
                $change->setRawAttributes(['field' => $key, 'new_value' => json_encode($value)]);
                $changes[] = $change;
            }
        }

        $contribution->setRelation('fieldChanges', collect($changes));

        $formatter = new self(collect([$contribution]));
        $formatter->entityContribution = $contribution;

        return $formatter;
    }

    /**
     * Build a formatter for the locks on an entity and the values importers reported for them.
     *
     * @param Model      $entity
     * @param Collection $locks
     *
     * @return self
     */
    public static function forLocks(Model $entity, Collection $locks): self
    {
        $valuesByKey = [];

        foreach ($locks as $lock) {
            if ($lock->field !== null) {
                $valuesByKey[$lock->field] ??= [];
            }

            foreach ($lock->upstream_values ?? [] as $values) {
                foreach ($values as $key => $value) {
                    $valuesByKey[$key][] = $value;
                }
            }
        }

        return self::forFields($entity, $valuesByKey);
    }

    /**
     * The name of a field of the entity the formatter was built for.
     *
     * @param string|null $key
     *
     * @return string
     */
    public function fieldLabel(?string $key): string
    {
        if ($key === null) {
            return __('Whole Title');
        }

        return $this->fieldName($this->entityContribution, $this->transientChange($key));
    }

    /**
     * A value of a field of the entity the formatter was built for.
     *
     * @param string $key
     * @param mixed  $value
     *
     * @return string|null
     */
    public function fieldValue(string $key, mixed $value): ?string
    {
        return $this->value($this->entityContribution, $this->transientChange($key), $value);
    }

    /**
     * The words changed between two values of a text field of the entity the formatter was built for.
     *
     * @param string $key
     * @param mixed  $oldValue
     * @param mixed  $newValue
     *
     * @return HtmlString|null
     */
    public function fieldTextDiff(string $key, mixed $oldValue, mixed $newValue): ?HtmlString
    {
        return $this->textDiff($this->entityContribution, $this->transientChange($key), $oldValue, $newValue);
    }

    /**
     * A change to the field that isn't stored.
     *
     * @param string $key
     *
     * @return ContributionChange
     */
    private function transientChange(string $key): ContributionChange
    {
        $change = new ContributionChange;
        $change->setRawAttributes(['field' => $key]);

        return $change;
    }

    /**
     * The value the change's field has now.
     *
     * @param ContributionChange $change
     *
     * @return mixed
     */
    public function currentValue(ContributionChange $change): mixed
    {
        return $this->currentValues[$change->id] ?? null;
    }

    /**
     * The URL of the title the contribution was made to.
     *
     * @param Contribution $contribution
     *
     * @return string|null
     */
    public function titleUrl(Contribution $contribution): ?string
    {
        $title = $contribution->model;

        return match (true) {
            $title instanceof Anime => route('anime.details', $title),
            $title instanceof Manga, $title instanceof LiveAction => $title->schemaUrl(),
            $title instanceof Game => route('games.details', $title),
            $title instanceof Person => route('people.details', $title),
            $title instanceof Character => route('characters.details', $title),
            $title instanceof Season => route('seasons.episodes', $title),
            $title instanceof Episode => route('episodes.details', $title),
            $title instanceof Volume => route('volumes.details', $title),
            $title instanceof Chapter => MangaReading::chapterURL($title),
            $title instanceof Studio => route('studios.details', $title),
            $title instanceof Song => route('songs.details', $title),
            $title instanceof Genre => route('genres.details', $title),
            $title instanceof Theme => route('themes.details', $title),
            $title instanceof Platform => route('platforms.details', $title),
            default => null,
        };
    }

    /**
     * The name of the entry the contribution is about, as people read it.
     *
     * @param Contribution $contribution
     *
     * @return string
     */
    public function entryName(Contribution $contribution): string
    {
        $entry = $contribution->model;

        if ($entry === null && $contribution->model_id === null && $contribution->parent_type !== null) {
            $parentTitle = (string) $contribution->parent()->withoutGlobalScopes()->first()?->title;

            return match (Relation::getMorphedModel($contribution->model_type) ?? $contribution->model_type) {
                Season::class => __('New season of :x', ['x' => $parentTitle]),
                Episode::class => __('New episode of :x', ['x' => $parentTitle]),
                Volume::class => __('New volume of :x', ['x' => $parentTitle]),
                Chapter::class => __('New chapter of :x', ['x' => $parentTitle]),
                default => __('New entry'),
            };
        }

        if ($entry === null && $contribution->model_id === null) {
            $values = $contribution->fieldChanges()
                ->whereIn('field', ['original_title', 'translations.en.title', 'translations.en.name', 'first_name', 'last_name', 'name', 'original_name'])
                ->pluck('new_value', 'field');
            $name = $values['translations.en.title'] ?? $values['original_title'] ?? $values['translations.en.name'] ?? $values['name'] ?? $values['original_name'] ?? trim(($values['last_name'] ?? '') . ', ' . ($values['first_name'] ?? ''), ', ');

            return match (Relation::getMorphedModel($contribution->model_type) ?? $contribution->model_type) {
                Manga::class => __('New manga: :x', ['x' => $name]),
                Game::class => __('New game: :x', ['x' => $name]),
                LiveAction::class => __('New live action: :x', ['x' => $name]),
                Person::class => __('New person: :x', ['x' => $name]),
                Character::class => __('New character: :x', ['x' => $name]),
                Studio::class => __('New studio: :x', ['x' => $name]),
                Song::class => __('New song: :x', ['x' => $name]),
                Franchise::class => __('New franchise: :x', ['x' => $name]),
                Tag::class => __('New tag: :x', ['x' => $name]),
                Genre::class => __('New genre: :x', ['x' => $name]),
                Theme::class => __('New theme: :x', ['x' => $name]),
                Platform::class => __('New platform: :x', ['x' => $name]),
                Player::class => __('New player: :x', ['x' => $name]),
                Provider::class => __('New provider: :x', ['x' => $name]),
                default => __('New anime: :x', ['x' => $name]),
            };
        }

        return match (true) {
            $entry === null => __('Unknown Title'),
            $entry instanceof Season => __(':x · :y', ['x' => $entry->anime?->title, 'y' => $entry->title]),
            $entry instanceof Episode => __(':x · Episode :y', ['x' => $entry->season?->anime?->title, 'y' => $entry->number_total]),
            $entry instanceof Volume, $entry instanceof Chapter => __(':x · :y', ['x' => $entry->manga?->title, 'y' => $entry->label]),
            default => (string) EntryPresentation::displayName($entry),
        };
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
        return $contribution->user?->username
            ?? $contribution->importRun?->importer->description
            ?? __('Importer');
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
        if ($contribution->user === null && $contribution->importRun !== null && $contribution->reverts_contribution_id !== null) {
            return __('Import Undone');
        }

        return match ($contribution->kind->value) {
            ContributionKind::Create => __('Added'),
            ContributionKind::Update => $contribution->user !== null && $contribution->importRun !== null
                ? __('Accepted from :x', ['x' => $contribution->importRun->importer->description])
                : __('Edited'),
            ContributionKind::Delete => __('Deleted'),
            ContributionKind::Restore => __('Restored'),
            ContributionKind::Merge => __('Merged'),
            ContributionKind::Revert => __('Reverted'),
        };
    }

    /**
     * How much the contribution's source can be trusted, as reviewers read it.
     *
     * @param Contribution $contribution
     *
     * @return string|null
     */
    public function sourceKindName(Contribution $contribution): ?string
    {
        $entity = $contribution->relationLoaded('model') ? $contribution->model : null;

        return match (ContributionSourceClassifier::kind($contribution->source_url, $entity)) {
            ContributionSourceKind::Official => __('Official'),
            ContributionSourceKind::Reference => __('Reference'),
            ContributionSourceKind::Unverified => __('Unverified'),
            default => null,
        };
    }

    /**
     * Where the change stands, as its author reads it.
     *
     * @param ContributionChange $change
     *
     * @return string
     */
    public function statusName(ContributionChange $change): string
    {
        if ($change->reverted_by_change_id !== null) {
            return __('Reverted');
        }

        return match ($change->status->value) {
            ChangeStatus::Pending => __('Waiting for Review'),
            ChangeStatus::Applied => __('Live'),
            ChangeStatus::Rejected => __('Rejected'),
            ChangeStatus::Withdrawn => __('Withdrawn'),
            ChangeStatus::Expired => __('Expired'),
            ChangeStatus::Superseded => __('Replaced'),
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

        if ($field->location === ContributionFieldLocation::Relation && $change->operation !== null) {
            return match ($change->operation->value) {
                ChangeOperation::Remove => __('Removed from :x', ['x' => $field->name]),
                ChangeOperation::Set => __('Changed in :x', ['x' => $field->name]),
                default => __('Added to :x', ['x' => $field->name]),
            };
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

        $field = $this->field($contribution, $change);
        $namedBy = $field?->namedBy();
        $displayedValue = $field?->isRowList() && is_array($value) && !array_is_list($value)
            ? $this->rowPresentation($field, $value)['text']
            : $field?->display($value);

        if ($field?->location === ContributionFieldLocation::MediaOrder) {
            return trans_choice('{1} 1 image|[2,*] :count images', count((array) $value));
        }

        return match (true) {
            $displayedValue !== null => $displayedValue,
            $namedBy !== null && is_subclass_of($namedBy, Enum::class) && is_array($value) => implode(', ', array_map(fn (mixed $item) => $namedBy::hasValue($item, false) ? $namedBy::getDescription($item) : (string) $item, array_filter($value, 'is_scalar'))),
            $namedBy !== null && is_subclass_of($namedBy, Enum::class) =>$namedBy::hasValue($value, false) ? $namedBy::getDescription((int) $value) : (string) $value,
            $namedBy !== null && is_array($value) => implode(', ', array_map(fn (mixed $item) => $this->names[$namedBy][$item] ?? (string) $item, array_filter($value, 'is_scalar'))),
            $namedBy !== null => $this->names[$namedBy][$value] ?? (string) $value,
            is_bool($value) => $value ? __('Yes') : __('No'),
            is_array($value) => implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item), $value)),
            default => (string) $value,
        };
    }

    /**
     * The addresses of the images a value of an image field points to.
     *
     * @param Contribution       $contribution
     * @param ContributionChange $change
     * @param mixed              $value
     *
     * @return string[]
     */
    public function imageUrls(Contribution $contribution, ContributionChange $change, mixed $value): array
    {
        $field = $this->field($contribution, $change);
        $isSingleEntry = is_array($value) && !array_is_list($value);

        if ($field === null || $value === null) {
            return [];
        }

        if ($field->mediaCollection() === null) {
            return $field->isRowList() && $isSingleEntry ? array_values(array_filter($this->rowPresentation($field, $value)['images'])) : [];
        }

        $uuids = array_slice(array_values(array_filter(array_map(fn (mixed $item) => is_array($item) ? ($item['uuid'] ?? null) : $item, $isSingleEntry ? [$value] : (array) $value), 'is_string')), 0, 6);

        return Media::whereIn('uuid', $uuids)
            ->get()
            ->sortBy(fn (Media $media) => array_search($media->uuid, $uuids, true))
            ->map(fn (Media $media) => $media->smallestCopyUrl())
            ->values()
            ->all();
    }

    /**
     * The new text with the words removed and added since the old text marked.
     *
     * @param Contribution       $contribution
     * @param ContributionChange $change
     * @param mixed              $oldValue
     * @param mixed              $newValue
     *
     * @return HtmlString|null
     */
    public function textDiff(Contribution $contribution, ContributionChange $change, mixed $oldValue, mixed $newValue): ?HtmlString
    {
        if (!is_string($oldValue) || !is_string($newValue) || blank($oldValue) || blank($newValue) || $this->field($contribution, $change)?->namedBy() !== null) {
            return null;
        }

        return TextDiff::html($oldValue, $newValue);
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
