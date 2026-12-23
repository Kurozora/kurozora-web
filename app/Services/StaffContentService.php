<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Jobs\CreateAppStoreAnimeEvent;
use App\Livewire\Staff\Content\AchievementForm;
use App\Livewire\Staff\Content\AppThemeForm;
use App\Livewire\Staff\Content\EditorialForm;
use App\Livewire\Staff\Content\ExploreCategoryForm;
use App\Livewire\Staff\Content\KotodamaPuzzleForm;
use App\Livewire\Staff\Content\KotodamaWordForm;
use App\Livewire\Staff\Content\StoreProductForm;
use App\Livewire\Staff\RecordForm;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\AppStoreEvent;
use App\Models\AppTheme;
use App\Models\Character;
use App\Models\Editorial;
use App\Models\ExploreCategory;
use App\Models\ExploreCategoryItem;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Minigames\Kotodama\DailyPuzzle;
use App\Models\Minigames\Kotodama\Word;
use App\Models\Song;
use App\Models\StaffAction;
use App\Models\StoreProduct;
use App\Models\User;
use App\Services\Minigames\Kotodama\PuzzleResolver;
use App\Support\EntryPresentation;
use App\Support\StaffSubjectSearch;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\Paginator as SimplePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class StaffContentService
{
    /**
     * The kinds of app content and their models.
     *
     * @var array
     */
    const array KINDS = [
        'explore-categories' => ExploreCategory::class,
        'editorials' => Editorial::class,
        'achievements' => Achievement::class,
        'app-themes' => AppTheme::class,
        'kotodama-words' => Word::class,
        'kotodama-puzzles' => DailyPuzzle::class,
        'store-products' => StoreProduct::class,
        'app-store-events' => AppStoreEvent::class,
    ];

    /**
     * The kinds of app content edited through a form, and their forms.
     *
     * @var array
     */
    const array FORMS = [
        'explore-categories' => ExploreCategoryForm::class,
        'editorials' => EditorialForm::class,
        'achievements' => AchievementForm::class,
        'app-themes' => AppThemeForm::class,
        'kotodama-words' => KotodamaWordForm::class,
        'kotodama-puzzles' => KotodamaPuzzleForm::class,
        'store-products' => StoreProductForm::class,
    ];

    /**
     * The titles whose posters editorials and events show.
     *
     * @var string[]
     */
    const array TITLE_KINDS = [Anime::class, Manga::class, Game::class];

    /**
     * The subjects whose names live in translations.
     *
     * @var string[]
     */
    const array TRANSLATED_SUBJECTS = [Anime::class, Manga::class, Game::class, Character::class, Song::class];

    /**
     * The most records a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 50;

    /**
     * The gate someone needs to manage content of a kind.
     *
     * @param string $kind
     *
     * @return string
     */
    public static function gateOf(string $kind): string
    {
        return match ($kind) {
            'editorials' => 'edit-catalog',
            'store-products', 'app-store-events' => 'manage-store',
            default => 'administer',
        };
    }

    /**
     * Whether the records of a kind are listed in the order people see them.
     *
     * @param string $kind
     * @param string $search
     *
     * @return bool
     */
    public function isSortable(string $kind, string $search): bool
    {
        return $kind === 'explore-categories' && trim($search) === '';
    }

    /**
     * The records of a kind matching the search.
     *
     * @param string $kind
     * @param string $search
     *
     * @return Paginator
     */
    public function records(string $kind, string $search): Paginator
    {
        $query = $this->withContext($kind, $this->query($kind, $search));

        if ($this->isSortable($kind, $search)) {
            $records = $query->get();

            return new SimplePaginator($records, max(1, $records->count()));
        }

        return $query->simplePaginate(self::PER_PAGE);
    }

    /**
     * The records as list rows.
     *
     * @param string     $kind
     * @param Collection $records
     *
     * @return array
     */
    public function rows(string $kind, Collection $records): array
    {
        $subjectImages = $this->subjectImages($kind, $records);

        return $records->map(fn (Model $record) => $this->row($kind, $record, $subjectImages))->all();
    }

    /**
     * Moves an explore category to a new position.
     *
     * @param int  $categoryID
     * @param int  $position
     * @param User $user
     *
     * @return void
     */
    public function moveExploreCategory(int $categoryID, int $position, User $user): void
    {
        abort_unless($user->can(self::gateOf('explore-categories')), 403);

        $orderedIDs = $this->query('explore-categories', '')->pluck('id')->map(fn (mixed $id) => (int) $id)->all();
        $index = array_search($categoryID, $orderedIDs, true);

        if ($index === false) {
            return;
        }

        $previousOrder = $orderedIDs;
        array_splice($orderedIDs, $index, 1);
        array_splice($orderedIDs, max(0, min($position, count($orderedIDs))), 0, [$categoryID]);

        if ($orderedIDs === $previousOrder) {
            return;
        }

        ExploreCategory::setNewOrder($orderedIDs, 1, null, fn ($query) => $query->withoutGlobalScopes());
        StaffAction::record(StaffActionKind::ReorderContent, ExploreCategory::withoutGlobalScopes()->findOrFail($categoryID), $user, ['position' => ['old' => $index + 1, 'new' => array_search($categoryID, $orderedIDs, true) + 1]]);
    }

    /**
     * The website's form of a kind for a record or a new one.
     *
     * @param string     $kind
     * @param Model|null $record
     *
     * @return RecordForm
     */
    public function form(string $kind, ?Model $record = null): RecordForm
    {
        $formClass = self::FORMS[$kind];
        $form = new $formClass;
        $form->mount($record);

        return $form;
    }

    /**
     * Puts submitted values, images and items into a form.
     *
     * @param RecordForm     $form
     * @param array          $values
     * @param UploadedFile[] $newImages
     * @param int[]          $removedImageIDs
     * @param int[]          $imageOrder
     * @param string[]|null  $items
     *
     * @return void
     * @throws ValidationException
     */
    public function fill(RecordForm $form, array $values, array $newImages = [], array $removedImageIDs = [], array $imageOrder = [], ?array $items = null): void
    {
        foreach ($form->fields() as $key => $field) {
            if (array_key_exists($key, $values)) {
                $form->values[$key] = $field['type'] === 'toggle' ? filter_var($values[$key], FILTER_VALIDATE_BOOLEAN) : (is_scalar($values[$key]) ? (string) $values[$key] : '');
            }
        }

        foreach ($form->fields() as $key => $field) {
            $kindKey = $field['kindKey'] ?? null;

            if ($field['type'] === 'subject' && $kindKey !== null && !array_key_exists($key, $values) && $form->values[$kindKey] !== $form->startingValues[$kindKey]) {
                $form->values[$key] = '';
            }
        }

        $form->newImages = array_values(array_filter($newImages, fn (mixed $file) => $file instanceof UploadedFile));
        $form->removedImageIDs = array_values(array_unique(array_map('intval', $removedImageIDs)));
        $form->imageOrder = array_values(array_map('intval', $imageOrder));

        if ($items !== null && $form instanceof ExploreCategoryForm) {
            $form->items = $this->submittedItems($form, $items);
        }
    }

    /**
     * Saves a form's values, images and extras, and records what changed.
     *
     * @param RecordForm $form
     * @param User       $user
     *
     * @return Model|null The record, or null when nothing changed.
     * @throws ValidationException
     */
    public function save(RecordForm $form, User $user): ?Model
    {
        abort_unless($user->can($form->gate()), 403);

        Validator::make(['values' => $form->values, 'newImages' => $form->newImages], [
            ...collect($form->valueRules())->mapWithKeys(fn (mixed $rules, string $key) => ['values.' . $key => $rules])->all(),
            'newImages' => ['array', 'max:' . ($form->isSingleImage() ? 1 : 20)],
            'newImages.*' => $form->imageRules(),
        ], [], [
            ...collect($form->fields())->mapWithKeys(fn (array $field, string $key) => ['values.' . $key => mb_strtolower($field['name'])])->all(),
            'newImages.*' => __('image'),
        ])->validate();

        if ($form->imageCollection() !== null && $form->isImageRequired() && ($form->images()->count() + count($form->newImages)) === 0) {
            throw ValidationException::withMessages(['newImages' => __('Add an image.')]);
        }

        $record = $form->record();
        $isNew = $record === null;
        $changedKeys = $isNew ? array_keys($form->fields()) : $form->changedKeys();

        if (!$isNew && $form->changeCount() === 0) {
            return null;
        }

        $modelClass = $form->modelClass();
        $record ??= new $modelClass;
        $attributes = collect($changedKeys)
            ->mapWithKeys(fn (string $key) => [$key => $form->attributeValue($key, $form->fields()[$key])])
            ->all();

        DB::transaction(function () use ($form, $user, $record, $attributes, $isNew, $changedKeys) {
            $record->forceFill($form->prepareAttributes($attributes, $record))->save();
            $extraChanges = [...$this->saveImages($form, $record), ...$form->saveExtras($record)];
            $changes = collect($changedKeys)
                ->mapWithKeys(fn (string $key) => [$key => $isNew ? ['new' => $form->values[$key]] : ['old' => $form->startingValues[$key], 'new' => $form->values[$key]]])
                ->merge($extraChanges)
                ->all();

            StaffAction::record($isNew ? StaffActionKind::CreateContent : StaffActionKind::UpdateContent, $record, $user, ['changes' => $changes]);
        });

        return $record;
    }

    /**
     * Deletes a form's record and records its last values.
     *
     * @param RecordForm $form
     * @param User       $user
     *
     * @return void
     */
    public function delete(RecordForm $form, User $user): void
    {
        $record = $form->record();

        abort_unless($record !== null && $user->can('delete', $record), 403);

        DB::transaction(function () use ($form, $user, $record) {
            StaffAction::record(StaffActionKind::DeleteContent, $record, $user, ['values' => $form->startingValues]);
            $record->delete();
        });
    }

    /**
     * The kinds of subjects a form's subject picker or item list searches.
     *
     * @param RecordForm $form
     * @param string     $key
     *
     * @return array The kinds' names by model.
     */
    public function subjectKindsOf(RecordForm $form, string $key): array
    {
        if ($key === 'items') {
            return $form instanceof ExploreCategoryForm ? $form->itemKindNames() : [];
        }

        $field = $form->fields()[$key] ?? null;

        return match (true) {
            ($field['type'] ?? null) !== 'subject' => [],
            array_key_exists('kind', $field) => [$field['kind'] => StaffSubjectSearch::kindName($field['kind'])],
            default => $form->fields()[$field['kindKey']]['options'],
        };
    }

    /**
     * The subjects of a kind matching a search.
     *
     * @param RecordForm $form
     * @param string     $key
     * @param string     $subjectKind
     * @param string     $search
     *
     * @return array
     * @throws ValidationException
     */
    public function subjectMatches(RecordForm $form, string $key, string $subjectKind, string $search): array
    {
        if (!array_key_exists($subjectKind, $this->subjectKindsOf($form, $key))) {
            throw ValidationException::withMessages(['subjectKind' => __('Pick a kind the field takes.')]);
        }

        return collect(StaffSubjectSearch::matches($subjectKind, $search))
            ->map(fn (array $row, int|string $id) => $this->subjectRow($subjectKind, (int) $id, $row))
            ->values()
            ->all();
    }

    /**
     * The subject each subject picker of a form has picked.
     *
     * @param RecordForm $form
     *
     * @return array The subject rows by field.
     */
    public function pickedSubjects(RecordForm $form): array
    {
        return collect($form->pickedSubjects())
            ->filter()
            ->map(fn (array $row, string $key) => $this->subjectRow((string) $form->subjectKind($key), (int) $row['id'], $row))
            ->all();
    }

    /**
     * The explore category's items as subject rows.
     *
     * @param ExploreCategoryForm $form
     *
     * @return array
     */
    public function itemRows(ExploreCategoryForm $form): array
    {
        $rows = $form->itemRows();

        return array_map(fn (array $item) => $this->subjectRow($item['type'], $item['modelID'], $rows[$item['type'] . ':' . $item['modelID']] ?? []), $form->items);
    }

    /**
     * The word the daily puzzle schedule would pick next.
     *
     * @return array
     * @throws ValidationException
     */
    public function scheduledWord(): array
    {
        try {
            $word = PuzzleResolver::pickNextWord();
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['values.word_id' => $exception->getMessage()]);
        }

        return $this->subjectRow(Word::class, $word->id, StaffSubjectSearch::row($word->load('subject')));
    }

    /**
     * The names of the badges an App Store event can wear.
     *
     * @return array
     */
    public static function appStoreEventBadgeNames(): array
    {
        return [
            'PREMIERE' => __('Premiere'),
            'NEW_SEASON' => __('New Season'),
            'SPECIAL_EVENT' => __('Special Event'),
            'MAJOR_UPDATE' => __('Major Update'),
            'LIVE_EVENT' => __('Live Event'),
            'CHALLENGE' => __('Challenge'),
            'COMPETITION' => __('Competition'),
        ];
    }

    /**
     * The names of the locales an App Store event can be written in.
     *
     * @return array
     */
    public static function appStoreEventLocaleNames(): array
    {
        return [
            'en-US' => __('English (U.S.)'),
            'ja' => __('Japanese'),
            'pt-BR' => __('Portuguese (Brazil)'),
            'es-MX' => __('Spanish (Mexico)'),
            'es-ES' => __('Spanish (Spain)'),
            'ar-SA' => __('Arabic (Saudi Arabia)'),
        ];
    }

    /**
     * The values a new App Store event starts with.
     *
     * @return array
     */
    public function appStoreEventDefaults(): array
    {
        return [
            'anime_id' => '',
            'badge' => 'PREMIERE',
            'name' => '',
            'short_description' => '',
            'long_description' => '',
            'starts_at' => '',
            'ends_at' => '',
            'publishes_at' => '',
            'deep_link' => '',
            'is_purchase_required' => false,
            'priority' => 'NORMAL',
            'locales' => CreateAppStoreAnimeEvent::LOCALES,
            'is_submitted' => false,
        ];
    }

    /**
     * The event copy, schedule and deep link an anime fills in.
     *
     * @param Anime $anime
     *
     * @return array
     */
    public function appStoreEventValuesOf(Anime $anime): array
    {
        $events = app(AppStoreAnimeEventService::class);
        $copy = $events->copies($anime, [AppStoreAnimeEventService::PRIMARY_LOCALE])[AppStoreAnimeEventService::PRIMARY_LOCALE];
        $startsAt = $anime->started_at?->copy()->startOfDay();

        return [
            'anime_id' => (string) $anime->id,
            'name' => $copy['name'],
            'short_description' => $copy['short'],
            'long_description' => $copy['long'],
            'starts_at' => $startsAt?->format('Y-m-d\TH:i') ?? '',
            'ends_at' => $startsAt?->copy()->addDays(30)->format('Y-m-d\TH:i') ?? '',
            'publishes_at' => $startsAt?->copy()->subDays(CreateAppStoreAnimeEvent::MAX_PUBLISH_LEAD_DAYS)->format('Y-m-d\TH:i') ?? '',
            'deep_link' => $events->deepLink($anime),
        ];
    }

    /**
     * The anime matching a search, for the anime an App Store event is about.
     *
     * @param string $search
     *
     * @return array
     */
    public function appStoreEventAnimeMatches(string $search): array
    {
        return collect(StaffSubjectSearch::matches(Anime::class, $search))
            ->map(fn (array $row, int|string $id) => $this->subjectRow(Anime::class, (int) $id, $row))
            ->values()
            ->all();
    }

    /**
     * Asks App Store Connect for an event about an anime, and records the request.
     *
     * @param array $values
     * @param User  $user
     *
     * @return void
     * @throws ValidationException
     */
    public function requestAppStoreEvent(array $values, User $user): void
    {
        abort_unless($user->can(self::gateOf('app-store-events')), 403);

        $limits = AppStoreAnimeEventService::COPY_LIMITS;
        $values = Validator::make(['values' => $values], [
            'values.anime_id' => ['required', 'integer', Rule::exists(Anime::class, 'id')],
            'values.badge' => ['required', Rule::in(CreateAppStoreAnimeEvent::BADGES)],
            'values.name' => ['required', 'string', 'max:' . $limits['name']],
            'values.short_description' => ['required', 'string', 'max:' . $limits['short']],
            'values.long_description' => ['required', 'string', 'max:' . $limits['long']],
            'values.starts_at' => ['required', 'date'],
            'values.ends_at' => ['required', 'date', 'after:values.starts_at'],
            'values.publishes_at' => ['required', 'date', 'before_or_equal:values.starts_at'],
            'values.deep_link' => ['nullable', 'string', 'max:255'],
            'values.is_purchase_required' => ['boolean'],
            'values.priority' => ['required', Rule::in(['NORMAL', 'HIGH'])],
            'values.locales' => ['required', 'array'],
            'values.locales.*' => [Rule::in(CreateAppStoreAnimeEvent::LOCALES)],
            'values.is_submitted' => ['boolean'],
        ], [], [
            'values.anime_id' => __('anime'),
            'values.short_description' => __('short description'),
            'values.long_description' => __('long description'),
            'values.starts_at' => __('start'),
            'values.ends_at' => __('end'),
            'values.publishes_at' => __('publish date'),
        ])->validate()['values'];

        $startsAt = Carbon::parse($values['starts_at']);

        if ($startsAt->diffInDays(Carbon::parse($values['ends_at'])) > CreateAppStoreAnimeEvent::MAX_EVENT_DAYS) {
            throw ValidationException::withMessages(['values.ends_at' => __('Apple allows an event to run :x days at most.', ['x' => CreateAppStoreAnimeEvent::MAX_EVENT_DAYS])]);
        }

        if (Carbon::parse($values['publishes_at'])->lessThan($startsAt->copy()->subDays(CreateAppStoreAnimeEvent::MAX_PUBLISH_LEAD_DAYS))) {
            throw ValidationException::withMessages(['values.publishes_at' => __('Apple allows publishing :x days before the start at most.', ['x' => CreateAppStoreAnimeEvent::MAX_PUBLISH_LEAD_DAYS])]);
        }

        $values['locales'] = array_values(array_unique([AppStoreAnimeEventService::PRIMARY_LOCALE, ...array_intersect(CreateAppStoreAnimeEvent::LOCALES, $values['locales'])]));
        $anime = Anime::withoutGlobalScopes()->findOrFail((int) $values['anime_id']);

        CreateAppStoreAnimeEvent::dispatch($anime->id, $values, $user->id);
        StaffAction::record(StaffActionKind::CreateAppStoreEvent, $anime, $user, ['badge' => $values['badge'], 'locales' => $values['locales'], 'is_submitted' => (bool) $values['is_submitted']]);
    }

    /**
     * The query of the records of a kind matching the search.
     *
     * @param string $kind
     * @param string $search
     *
     * @return Builder
     */
    private function query(string $kind, string $search): Builder
    {
        $modelClass = self::KINDS[$kind];
        $search = trim($search);
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $query = $modelClass::withoutGlobalScopes();

        if (in_array($kind, ['explore-categories', 'achievements', 'app-themes'], true)) {
            $query->whereNull('deleted_at');
        }

        return match ($kind) {
            'explore-categories' => $query->when($search !== '', fn (Builder $query) => $query->where('title', 'like', $like))->orderBy('position'),
            'editorials' => $query->when($search !== '', fn (Builder $query) => $query->where('body', 'like', $like))->orderByDesc('id'),
            'kotodama-words' => $query->when($search !== '', fn (Builder $query) => $query->where('answer', 'like', mb_strtolower(addcslashes($search, '%_\\')) . '%'))->orderBy('answer'),
            'kotodama-puzzles' => $query->when($search !== '', fn (Builder $query) => ctype_digit($search) ? $query->where('puzzle_number', '=', (int) $search) : $query->whereHas('word', fn (Builder $query) => $query->where('answer', 'like', mb_strtolower(addcslashes($search, '%_\\')) . '%')))->orderByDesc('puzzle_date'),
            'store-products' => $query->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('product_id', 'like', $like)))->orderBy('name'),
            'app-store-events' => $query->when($search !== '', fn (Builder $query) => $query->where('reference_name', 'like', $like))->orderByDesc('publishes_at'),
            default => $query->when($search !== '', fn (Builder $query) => $query->where('name', 'like', $like))->orderBy('name'),
        };
    }

    /**
     * The query with the images and counts the rows show.
     *
     * @param string  $kind
     * @param Builder $query
     *
     * @return Builder
     */
    private function withContext(string $kind, Builder $query): Builder
    {
        $titleImages = fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith(array_fill_keys(self::TITLE_KINDS, ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)]));

        return match ($kind) {
            'explore-categories' => $query->withCount(['exploreCategoryItems' => fn ($query) => $query->withoutGlobalScopes()->whereNull('deleted_at')]),
            'editorials', 'app-store-events' => $query->with(['model' => $titleImages]),
            'achievements' => $query->with(EntryPresentation::withImages(MediaCollection::Symbol))->withCount('users'),
            'app-themes' => $query->with(EntryPresentation::withImages(MediaCollection::Screenshot)),
            'kotodama-words' => $query->with(['subject' => fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith(array_fill_keys(self::TRANSLATED_SUBJECTS, ['translation']))]),
            'kotodama-puzzles' => $query->with('word.subject')->withCount('games'),
            default => $query,
        };
    }

    /**
     * The pictures of the subjects the records point at.
     *
     * @param string     $kind
     * @param Collection $records
     *
     * @return array The image and its shape by record ID.
     */
    private function subjectImages(string $kind, Collection $records): array
    {
        $subjects = match ($kind) {
            'explore-categories' => ExploreCategoryItem::withoutGlobalScopes()
                ->whereIn('explore_category_id', $records->map(fn (Model $record) => $record->getKey())->all())
                ->whereNull('deleted_at')
                ->orderBy('position')
                ->get(['explore_category_id', 'model_type', 'model_id'])
                ->unique('explore_category_id')
                ->mapWithKeys(fn (ExploreCategoryItem $item) => [$item->explore_category_id => [$item->model_type, (int) $item->model_id]])
                ->all(),
            'kotodama-words' => $records->filter(fn (Word $word) => $word->subject_type !== null)->mapWithKeys(fn (Word $word) => [$word->id => [$word->subject_type, (int) $word->subject_id]])->all(),
            'kotodama-puzzles' => $records->filter(fn (DailyPuzzle $puzzle) => $puzzle->word?->subject_type !== null)->mapWithKeys(fn (DailyPuzzle $puzzle) => [$puzzle->id => [$puzzle->word->subject_type, (int) $puzzle->word->subject_id]])->all(),
            default => [],
        };

        if (empty($subjects)) {
            return [];
        }

        $rows = StaffSubjectSearch::rows(array_values($subjects));

        return collect($subjects)
            ->map(fn (array $subject) => [
                'image' => $rows[$subject[0] . ':' . $subject[1]]['image'] ?? null,
                'shape' => $rows[$subject[0] . ':' . $subject[1]]['shape'] ?? 'poster',
                'isNSFW' => $rows[$subject[0] . ':' . $subject[1]]['isNSFW'] ?? false,
            ])
            ->all();
    }

    /**
     * A record as a list row.
     *
     * @param string $kind
     * @param Model  $record
     * @param array  $subjectImages
     *
     * @return array
     */
    private function row(string $kind, Model $record, array $subjectImages): array
    {
        $date = fn ($value) => $value?->isoFormat('ll') ?? '';
        $titleImage = fn (?Model $title) => $title === null ? null : EntryPresentation::firstImage($title, MediaCollection::Poster, 'anime_poster');
        $typeName = fn (ExploreCategory $category) => ExploreCategoryForm::typeNames()[$category->type] ?? $category->type;

        [$label, $detail, $image, $shape, $symbol, $cells] = match (true) {
            $record instanceof ExploreCategory => [
                $record->title,
                $record->is_enabled ? $typeName($record) : __(':x · Hidden', ['x' => $typeName($record)]),
                $subjectImages[$record->id]['image'] ?? null,
                $subjectImages[$record->id]['shape'] ?? 'poster',
                'rectangle_stack_fill',
                ['type' => $typeName($record), 'size' => ucfirst((string) $record->size), 'entries' => Number::format((int) $record->explore_category_items_count), 'shown' => (bool) $record->is_enabled, 'global' => (bool) $record->is_global],
            ],
            $record instanceof Editorial => [
                (string) ($record->model?->title ?? __('Missing title')),
                $record->published_at === null ? __('Draft') : __('Published :x', ['x' => $date($record->published_at)]),
                $titleImage($record->model),
                'poster',
                'text_page_fill',
                ['kind' => StaffSubjectSearch::kindName((string) $record->model_type), 'byline' => (string) $record->byline, 'published' => $record->published_at === null ? __('Draft') : $date($record->published_at)],
            ],
            $record instanceof Achievement => [
                (string) $record->name,
                (string) $record->description,
                $record->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($record, MediaCollection::Symbol, 'empty') : null,
                'circle',
                'star_fill',
                ['holders' => Number::format((int) $record->users_count), 'unlockable' => (bool) $record->is_unlockable],
            ],
            $record instanceof AppTheme => [
                (string) $record->name,
                __('Version :x', ['x' => $record->version]),
                $record->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($record, MediaCollection::Screenshot, 'empty') : null,
                'portrait',
                'rectangle_fill',
                ['version' => (string) $record->version, 'downloads' => Number::format((int) $record->download_count), 'blur' => (string) $record->visual_effect_view_style?->description],
            ],
            $record instanceof Word => [
                mb_strtoupper((string) $record->answer),
                $record->subject === null ? (string) $record->difficulty?->description : (string) StaffSubjectSearch::row($record->subject)['label'],
                $subjectImages[$record->id]['image'] ?? null,
                $subjectImages[$record->id]['shape'] ?? 'square',
                'character_bubble_fill',
                ['difficulty' => (string) $record->difficulty?->description, 'released' => $date($record->released_at), 'nsfw' => (bool) $record->is_nsfw, 'active' => (bool) $record->is_active],
            ],
            $record instanceof DailyPuzzle => [
                __('Puzzle #:x', ['x' => $record->puzzle_number]),
                __(':x · :y', ['x' => $date($record->puzzle_date), 'y' => mb_strtoupper((string) $record->word?->answer)]),
                $subjectImages[$record->id]['image'] ?? null,
                $subjectImages[$record->id]['shape'] ?? 'square',
                'calendar',
                ['date' => $date($record->puzzle_date), 'word' => mb_strtoupper((string) $record->word?->answer), 'games' => Number::format((int) $record->games_count)],
            ],
            $record instanceof StoreProduct => [
                (string) $record->name,
                (string) $record->product_id,
                null,
                'square',
                'crown',
                [
                    'type' => (string) $record->type?->description,
                    'price' => $record->price_usd_milliunits === null ? '' : Number::currency($record->price_usd_milliunits / 1000, 'USD'),
                    'duration' => $record->duration_days === null ? '' : trans_choice('{1} 1 day|[2,*] :count days', $record->duration_days),
                    'sale' => (bool) $record->is_active,
                ],
            ],
            default => [
                (string) $record->reference_name,
                (string) ($record->model?->title ?? $record->deep_link),
                $titleImage($record->model),
                'poster',
                'megaphone_fill',
                ['badge' => ucwords(strtolower(str_replace('_', ' ', (string) $record->badge))), 'state' => ucwords(strtolower(str_replace('_', ' ', (string) $record->state))), 'publishes' => $date($record->publishes_at), 'ends' => $date($record->ends_at)],
            ],
        };

        return [
            'key' => $record->getKey(),
            'label' => $label,
            'detail' => $detail,
            'isDetailRepeated' => in_array($kind, ['explore-categories', 'editorials', 'app-themes', 'kotodama-puzzles'], true),
            'image' => $image,
            'imageShape' => $shape,
            'isNSFW' => match (true) {
                $record instanceof Editorial, $record instanceof AppStoreEvent => EntryPresentation::isAboveViewerTvRating($record->model),
                default => $subjectImages[$record->id]['isNSFW'] ?? false,
            },
            'symbol' => $symbol,
            'cells' => $cells,
        ];
    }

    /**
     * Removes and adds the images picked, and puts them in the order picked.
     *
     * @param RecordForm $form
     * @param Model      $record
     *
     * @return array The changes to record.
     */
    private function saveImages(RecordForm $form, Model $record): array
    {
        $collection = $form->imageCollection();
        $isReordered = $form->isImageOrderChanged();

        if ($collection === null || (empty($form->removedImageIDs) && empty($form->newImages) && !$isReordered)) {
            return [];
        }

        $keptOrder = $form->images()->pluck('id')->map(fn (mixed $id) => (int) $id)->all();
        $removedImages = $record->media()
            ->where('collection_name', '=', $collection)
            ->whereKey($form->removedImageIDs)
            ->get();
        $removedImages->each(fn (Media $media) => $media->delete());
        $addedImages = collect($form->newImages)
            ->map(fn (UploadedFile $upload) => $record->addMedia($upload->getRealPath())
                ->usingName((string) ($record->getAttribute('name') ?? $upload->getClientOriginalName()))
                ->usingFileName($upload->getClientOriginalName())
                ->toMediaCollection($collection));

        if ($isReordered) {
            Media::setNewOrder([...$keptOrder, ...$addedImages->pluck('id')->all()]);
        }

        return [
            'images' => [
                'removed' => $removedImages->pluck('file_name')->all(),
                'added' => $addedImages->pluck('file_name')->all(),
                'reordered' => $isReordered,
            ],
        ];
    }

    /**
     * The explore category items submitted.
     *
     * @param ExploreCategoryForm $form
     * @param string[]            $items Each as the item's model and ID joined by a colon.
     *
     * @return array
     * @throws ValidationException
     */
    private function submittedItems(ExploreCategoryForm $form, array $items): array
    {
        $startingItems = collect($form->startingItems)->keyBy(fn (array $item) => $item['type'] . ':' . $item['modelID']);

        return collect($items)
            ->map(fn (mixed $item) => is_string($item) ? explode(':', $item, 2) : [])
            ->filter(fn (array $parts) => count($parts) === 2 && in_array($parts[0], ExploreCategoryForm::ITEM_KINDS, true) && ctype_digit($parts[1]))
            ->unique(fn (array $parts) => $parts[0] . ':' . (int) $parts[1])
            ->map(function (array $parts) use ($startingItems) {
                [$type, $modelID] = [$parts[0], (int) $parts[1]];

                if ($startingItems->has($type . ':' . $modelID)) {
                    return $startingItems->get($type . ':' . $modelID);
                }

                if (!$type::withoutGlobalScopes()->whereKey($modelID)->exists()) {
                    throw ValidationException::withMessages(['items' => __('Pick entries that exist.')]);
                }

                return ['key' => 'new-' . Str::random(8), 'id' => null, 'type' => $type, 'modelID' => $modelID];
            })
            ->values()
            ->all();
    }

    /**
     * A subject as a row the apps show, without placeholder pictures.
     *
     * @param string $subjectKind
     * @param int    $id
     * @param array  $row
     *
     * @return array
     */
    private function subjectRow(string $subjectKind, int $id, array $row): array
    {
        return [
            'value' => $subjectKind . ':' . $id,
            'id' => $id,
            'label' => (string) ($row['label'] ?? ''),
            'detail' => (string) ($row['detail'] ?? ''),
            'imageURL' => $this->realImageURL($row['image'] ?? null),
            'imageShape' => (string) ($row['shape'] ?? 'square'),
            'isNSFW' => (bool) ($row['isNSFW'] ?? false),
        ];
    }

    /**
     * The address of a picture, or null when it's a placeholder.
     *
     * @param string|null $url
     *
     * @return string|null
     */
    public function realImageURL(?string $url): ?string
    {
        return $url === null || str_starts_with($url, asset('images/placeholders/')) ? null : $url;
    }
}
