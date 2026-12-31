<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ContributionFieldLocation;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateEntryRequest;
use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RefreshEntryRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Http\Resources\ContributionResource;
use App\Http\Resources\FieldLockResource;
use App\Livewire\Anime\EditForm as AnimeEditForm;
use App\Livewire\Character\EditForm as CharacterEditForm;
use App\Livewire\Edit\EntryEditForm;
use App\Livewire\Edit\LockForm;
use App\Livewire\Episode\EditForm as EpisodeEditForm;
use App\Livewire\Game\EditForm as GameEditForm;
use App\Livewire\LiveAction\EditForm as LiveActionEditForm;
use App\Livewire\Manga\EditForm as MangaEditForm;
use App\Livewire\Person\EditForm as PersonEditForm;
use App\Livewire\Franchise\EditForm as FranchiseEditForm;
use App\Livewire\Genre\EditForm as GenreEditForm;
use App\Livewire\Platform\EditForm as PlatformEditForm;
use App\Livewire\Player\EditForm as PlayerEditForm;
use App\Livewire\Provider\EditForm as ProviderEditForm;
use App\Livewire\Season\EditForm as SeasonEditForm;
use App\Livewire\Song\EditForm as SongEditForm;
use App\Livewire\Studio\EditForm as StudioEditForm;
use App\Livewire\Tag\EditForm as TagEditForm;
use App\Livewire\Theme\EditForm as ThemeEditForm;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\Episode;
use App\Models\FieldLock;
use App\Models\Franchise;
use App\Models\Game;
use App\Models\Genre;
use App\Models\LiveAction;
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
use App\Services\CatalogRefreshService;
use App\Services\ContributionService;
use App\Support\ContributionField;
use App\Support\ContributionFormatter;
use App\Support\Media\EditImageUploads;
use App\Support\Media\ImageTransformingFileAdder;
use App\Support\Media\ImageUploadTransformer;
use BenSampo\Enum\Enum;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

abstract class EntryEditingController extends Controller
{
    /**
     * The most images a person can upload for edits in an hour.
     *
     * @var int
     */
    const int IMAGE_UPLOADS_PER_HOUR = 30;

    /**
     * The rows of a row list each page holds.
     *
     * @var int
     */
    const int ROWS_PER_PAGE = 100;

    /**
     * The website form of each kind of entry.
     *
     * @var array
     */
    const array EDIT_FORMS = [
        Anime::class => AnimeEditForm::class,
        Manga::class => MangaEditForm::class,
        Game::class => GameEditForm::class,
        LiveAction::class => LiveActionEditForm::class,
        Season::class => SeasonEditForm::class,
        Episode::class => EpisodeEditForm::class,
        Person::class => PersonEditForm::class,
        Character::class => CharacterEditForm::class,
        Studio::class => StudioEditForm::class,
        Genre::class => GenreEditForm::class,
        Theme::class => ThemeEditForm::class,
        Tag::class => TagEditForm::class,
        Franchise::class => FranchiseEditForm::class,
        Platform::class => PlatformEditForm::class,
        Player::class => PlayerEditForm::class,
        Provider::class => ProviderEditForm::class,
        Song::class => SongEditForm::class,
    ];

    /**
     * The form facts of a field the website form doesn't show.
     *
     * @var array
     */
    const array HIDDEN_FIELD_FACTS = [
        'kind' => null,
        'section' => null,
        'sectionName' => null,
        'card' => null,
        'cardName' => null,
        'isRequired' => false,
        'choices' => null,
        'prefix' => null,
        'source' => null,
        'columns' => null,
    ];

    /**
     * Returns the fields of a new entry that belongs to the parent.
     *
     * @param Model $entry
     * @param Model $parent
     *
     * @return JsonResponse
     */
    protected function newChildEntry(Model $entry, Model $parent): JsonResponse
    {
        $entry->setAttribute($entry::contributionParentKey(), $parent->getKey());

        return $this->editEntry($entry, (self::EDIT_FORMS[$entry::class])::newEntryValues($parent));
    }

    /**
     * Returns the current value of every field of the entry people can edit.
     *
     * @param Model $entry
     * @param array $startingValues The suggested value of each empty field of a new entry.
     *
     * @return JsonResponse
     */
    protected function editEntry(Model $entry, array $startingValues = []): JsonResponse
    {
        $parentKey = $entry::contributionParentKey();

        if (!$entry->exists && ($parentKey === null || $entry->getAttribute($parentKey) === null)) {
            $entry->forceFill($entry::contributionStartingValues());
        }

        $entry->loadContributionTranslations();
        $onlyField = request()->query('field');
        $rowPage = max(1, request()->integer('page', 1));
        $values = [];
        $rowCounts = [];

        foreach ($entry::contributionFields() as $field) {
            if ((is_string($onlyField) && $field->key !== $onlyField) || (!$entry->exists && $field->key === $parentKey)) {
                continue;
            }

            $keys = $field->location === ContributionFieldLocation::Translation
                ? ($entry->exists ? $entry->translations->pluck('locale') : collect(['en', 'ja']))->map(fn (string $locale) => 'translations.' . $locale . '.' . $field->attribute)->all()
                : [$field->key];

            foreach ($keys as $key) {
                if (!$field->isRowList() || $field->isImageList()) {
                    $values[$key] = $entry->contributionValue($key);
                    continue;
                }

                $rows = $entry->exists ? array_values((array) $entry->contributionValue($key)) : [];
                $rowCounts[$key] = count($rows);
                $values[$key] = array_slice($rows, ($rowPage - 1) * self::ROWS_PER_PAGE, self::ROWS_PER_PAGE);
            }
        }

        foreach ($startingValues as $key => $startingValue) {
            if (array_key_exists($key, $values) && ($values[$key] === null || $values[$key] === '')) {
                $values[$key] = $startingValue;
            }
        }

        $formatter = ContributionFormatter::forFields($entry, array_fill_keys(array_keys($values), []));
        $contributionService = app(ContributionService::class);
        $contributorLocks = $contributionService->contributorLocks($entry);
        $user = auth()->user();

        $images = method_exists($entry, 'media')
            ? $entry->media()
                ->whereIn('collection_name', $this->imageCollections($entry))
                ->get()
                ->keyBy('uuid')
            : collect();
        $fieldFacts = $this->editForm($entry)->fieldFacts();
        $factKeys = array_keys($fieldFacts);
        $factKey = fn (string $key) => preg_replace('/^translations\.[^.]+\./', 'translations.*.', $key);

        return JSONResult::success([
            'data' => collect($values)
                ->sortBy(fn (mixed $value, string $key) => array_search($factKey($key), $factKeys, true) === false ? PHP_INT_MAX : array_search($factKey($key), $factKeys, true))
                ->map(fn (mixed $value, string $key) => [
                    'field' => $key,
                    'name' => $formatter->fieldLabel($key),
                    'help' => $entry::contributionField($key)?->helpText(),
                    'value' => $value,
                    'waitsForReview' => !$contributionService->goesLive($key, $entry::contributionField($key)->risk, $user, $contributorLocks),
                ] + ($fieldFacts[$factKey($key)] ?? self::HIDDEN_FIELD_FACTS) + ($entry::contributionField($key)?->isImageList() ? [
                    'images' => array_values(array_filter(array_map(fn (array $image) => $this->imageDetails($images->get($image['uuid'])), (array) $value))),
                    'maximumImageSize' => ImageUploadTransformer::dimensionCap($entry::contributionField($key)->mediaCollection()),
                ] : []) + $this->entryNames($entry, $key, $value, $fieldFacts[$factKey($key)]['kind'] ?? null) + (array_key_exists($key, $rowCounts) ? [
                    'rowCount' => $rowCounts[$key],
                ] : []))
                ->values(),
        ]);
    }

    /**
     * Returns how a drafted row of a row list reads.
     *
     * @param Model $entry
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    protected function describeEntryRow(Model $entry): JsonResponse
    {
        $key = (string) request()->query('field', '');
        $field = $entry::contributionField($key);

        if ($field === null || !$field->isRowList()) {
            throw ValidationException::withMessages(['field' => [__('“:x” isn’t a list of rows.', ['x' => $key])]]);
        }

        $row = $field->normalizeEntry(request()->query('row'));

        if ($row === null) {
            throw ValidationException::withMessages(['row' => [__('Fill in the row first.')]]);
        }

        $presentation = $field->presentRows([$row])[0];

        return JSONResult::success([
            'data' => [
                'text' => $presentation['text'],
                'detail' => $presentation['detail'],
                'imageURL' => $presentation['images'][0] ?? null,
            ],
        ]);
    }

    /**
     * Returns the records a field or a column of a row list can pick from.
     *
     * @param Model $entry
     *
     * @return JsonResponse
     */
    protected function searchEntry(Model $entry): JsonResponse
    {
        $field = (string) request()->query('field', '');

        if ($entry::contributionField($field) === null && !in_array($field, ['duplicate_of', 'keeper_id'], true)) {
            throw ValidationException::withMessages(['field' => [__('“:x” isn’t a field that can be edited.', ['x' => $field])]]);
        }

        $column = request()->query('column');

        return JSONResult::success([
            'data' => $this->editForm($entry)->pickerMatches($field, is_string($column) ? $column : null, (string) request()->query('query', '')),
        ]);
    }

    /**
     * Stages an uploaded image so a change can add it to the entry.
     *
     * @param StageTitleImageRequest $request
     * @param Model                  $entry
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    protected function stageEntryImage(StageTitleImageRequest $request, Model $entry): JsonResponse
    {
        $collection = $request->validated('collection');

        if (!in_array($collection, $this->imageCollections($entry), true)) {
            throw ValidationException::withMessages(['collection' => [__('This entry has no :x images.', ['x' => $collection])]]);
        }

        $rateLimitKey = 'title-image-uploads:' . auth()->id();

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::IMAGE_UPLOADS_PER_HOUR)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($rateLimitKey), __('You’re uploading images too quickly. Try again later.'));
        }

        $upload = EditImageUploads::store(auth()->user(), $request->file('image'));

        if ($upload === null) {
            throw ValidationException::withMessages(['image' => [__('You can keep up to :count uploaded images at a time. Send your changes or remove an image first.', ['count' => EditImageUploads::cap(auth()->user())])]]);
        }

        RateLimiter::hit($rateLimitKey, 3600);
        [$width, $height] = $upload->dimensions() ?: [null, null];

        return JSONResult::success([
            'data' => [[
                'uuid' => EditImageUploads::token($upload),
                'url' => $upload->isPreviewable() ? $upload->temporaryUrl() : null,
                'thumbnailURL' => null,
                'size' => $upload->getSize(),
                'mimeType' => $upload->getMimeType(),
                'width' => $width,
                'height' => $height,
            ]],
        ]);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param string $upload
     *
     * @return JsonResponse
     */
    protected function removeStagedEntryImage(string $upload): JsonResponse
    {
        $temporaryUpload = EditImageUploads::find(auth()->user(), $upload);

        if ($temporaryUpload !== null) {
            EditImageUploads::release(auth()->user(), $temporaryUpload);
        }

        return JSONResult::success();
    }

    /**
     * Applies the signed-in user's changes to the entry, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Model                    $entry
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    protected function updateEntry(UpdateTitleFieldsRequest $request, Model $entry, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $values = [];
        $stagedMedia = [];
        $usedUploads = [];

        try {
            foreach ($data['values'] as $key => $newValue) {
                $field = $entry::contributionField($key);

                if ($field === null || $this->isParentKey($entry, $key)) {
                    throw ValidationException::withMessages(['values' => [__('“:x” isn’t a field that can be edited.', ['x' => $key])]]);
                }

                if (!array_key_exists($key, $data['seenValues'])) {
                    throw ValidationException::withMessages(['seenValues' => [__('Include the value you saw for “:x”.', ['x' => $key])]]);
                }

                if ($field->isImageList() && is_array($newValue)) {
                    foreach ($newValue as $index => $image) {
                        if (!is_array($image) || !EditImageUploads::isToken($image['uuid'] ?? null)) {
                            continue;
                        }

                        $upload = EditImageUploads::find($user, $image['uuid']);

                        if ($upload === null) {
                            throw ValidationException::withMessages(['values.' . $key => [__('Upload the image again.')]]);
                        }

                        $media = $entry->addMedia($upload->getRealPath())
                            ->preservingOriginal()
                            ->usingFileName($upload->getClientOriginalName())
                            ->toMediaCollection(ImageTransformingFileAdder::STAGED_PREFIX . $field->mediaCollection());
                        $stagedMedia[] = $media;
                        $usedUploads[] = $upload;
                        $newValue[$index] = ['uuid' => $media->uuid] + $image;
                    }
                }

                $values[$key] = [$data['seenValues'][$key], $newValue];
            }

            $contribution = $contributionService->submit($entry, $values, $user, $data['note'] ?? null, $data['sourceURL'] ?? null);
        } catch (Throwable $throwable) {
            foreach ($stagedMedia as $media) {
                $media->delete();
            }

            throw $throwable;
        }

        foreach ($usedUploads as $upload) {
            EditImageUploads::release($user, $upload);
        }

        return $this->contributionResponse($contribution);
    }

    /**
     * Adds a new entry, or keeps it for review as a suggestion.
     *
     * @param CreateEntryRequest  $request
     * @param Model               $entry The unsaved entry with the key of what it belongs to.
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    protected function createEntry(CreateEntryRequest $request, Model $entry, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $values = [];

        foreach ($data['values'] as $key => $newValue) {
            $field = $entry::contributionField($key);

            if ($field === null || $field->mediaCollection() !== null || $field->location === ContributionFieldLocation::Relation || $field->isRowList() || $this->isParentKey($entry, $key)) {
                throw ValidationException::withMessages(['values' => [__('“:x” isn’t a field that can be filled in.', ['x' => $key])]]);
            }

            $values[$key] = [null, $newValue];
        }

        return $this->contributionResponse($contributionService->submitCreate($entry, $values, auth()->user(), $data['note'] ?? null, $data['sourceURL'] ?? null));
    }

    /**
     * Sets a change's field on the entry back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Model               $entry
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    protected function revertEntryChange(RevertChangeRequest $request, Model $entry, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        $this->ensureBelongsTo($contributionChange, $entry);

        $contributionService->revertChange($contributionChange, auth()->user(), $request->validated('note'));

        return JSONResult::success();
    }

    /**
     * Returns the locks on the entry.
     *
     * @param Model $entry
     *
     * @return JsonResponse
     */
    protected function entryLocks(Model $entry): JsonResponse
    {
        $authorEagerLoad = Contribution::authorEagerLoads()['user'];
        $locks = FieldLock::onEntity($entry)
            ->with([
                'lockedBy' => $authorEagerLoad,
                'contributionChange.contribution.user' => $authorEagerLoad,
            ])
            ->get();
        $formatter = ContributionFormatter::forLocks($entry, $locks);

        return JSONResult::success([
            'data' => $locks->map(fn (FieldLock $lock) => new FieldLockResource($lock, $formatter))->values(),
        ]);
    }

    /**
     * Returns the fields of the entry a lock can cover.
     *
     * @param Model $entry
     *
     * @return JsonResponse
     */
    protected function entryLockableFields(Model $entry): JsonResponse
    {
        $lockForm = Livewire::new(LockForm::class);
        $lockForm->entry = $entry;

        return JSONResult::success([
            'data' => collect($lockForm->fieldOptions)
                ->map(fn (string $name, string $key) => [
                    'key' => $key === LockForm::WHOLE_TITLE ? null : $key,
                    'name' => $name,
                ])
                ->values(),
        ]);
    }

    /**
     * Locks a field of the entry, or the whole entry.
     *
     * @param LockFieldRequest    $request
     * @param Model               $entry
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    protected function lockEntry(LockFieldRequest $request, Model $entry, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $field = $data['field'] ?? null;

        if ($field !== null && $entry::contributionField($field) === null) {
            throw ValidationException::withMessages(['field' => [__('“:x” isn’t a field that can be locked.', ['x' => $field])]]);
        }

        $contributionService->lock($entry, $field, (int) $data['blocks'], $data['reason'], auth()->user());

        return JSONResult::success();
    }

    /**
     * Releases a lock on the entry.
     *
     * @param Model               $entry
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    protected function releaseEntryLock(Model $entry, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        $this->ensureBelongsTo($fieldLock, $entry);

        $contributionService->releaseLock($fieldLock, auth()->user());

        return JSONResult::success();
    }

    /**
     * The contribution a submission made, as the API returns it.
     *
     * @param Contribution|null $contribution
     *
     * @return JsonResponse
     */
    private function contributionResponse(?Contribution $contribution): JsonResponse
    {
        if ($contribution === null) {
            return JSONResult::success(['data' => []]);
        }

        $contribution->load([...Contribution::authorEagerLoads(), 'importRun', 'fieldChanges']);

        return JSONResult::success([
            'data' => [new ContributionResource($contribution, new ContributionFormatter(collect([$contribution])))],
        ]);
    }

    /**
     * The names of the entries a list or picker field holds, and the description of each row.
     *
     * @param Model       $entry
     * @param string      $key
     * @param mixed       $value
     * @param string|null $kind
     *
     * @return array
     */
    private function entryNames(Model $entry, string $key, mixed $value, ?string $kind): array
    {
        $field = $entry::contributionField($key);

        return match ($kind) {
            'relations' => ['entries' => $this->namesOf($field->relatedModel(), array_values(array_filter((array) $value, 'is_int')))],
            'entry' => ['entries' => $this->namesOf($entry::class, is_numeric($value) ? [(int) $value] : [])],
            'rows' => ['rows' => array_map(fn (array $presentation) => [
                'text' => $presentation['text'],
                'detail' => $presentation['detail'],
                'imageURL' => $presentation['images'][0] ?? null,
            ], $field->presentRows(array_values((array) $value)))],
            default => [],
        };
    }

    /**
     * The value and name of each of the given records.
     *
     * @param string|null $modelClass
     * @param int[]       $keys
     *
     * @return array
     */
    private function namesOf(?string $modelClass, array $keys): array
    {
        if ($modelClass === null || empty($keys)) {
            return [];
        }

        if (is_subclass_of($modelClass, Enum::class)) {
            return collect($keys)
                ->filter(fn (int $key) => $modelClass::hasValue($key))
                ->map(fn (int $key) => ['value' => $key, 'name' => $modelClass::getDescription($key)])
                ->values()
                ->all();
        }

        return $modelClass::withoutGlobalScopes()
            ->with(method_exists($modelClass, 'translations') ? ['translation'] : [])
            ->whereKey($keys)
            ->get()
            ->map(fn (Model $record) => ['value' => $record->getKey(), 'name' => (string) ($record->getAttribute('name') ?? $record->getAttribute('title') ?? $record->getAttribute('original_title'))])
            ->values()
            ->all();
    }

    /**
     * The website form of the entry, without mounting it.
     *
     * @param Model $entry
     *
     * @return EntryEditForm
     */
    private function editForm(Model $entry): EntryEditForm
    {
        $form = Livewire::new(self::EDIT_FORMS[$entry::class]);
        $form->entry = $entry;

        return $form;
    }

    /**
     * The image collections people edit on the entry.
     *
     * @param Model $entry
     *
     * @return string[]
     */
    private function imageCollections(Model $entry): array
    {
        return collect($entry::contributionFields())
            ->filter(fn (ContributionField $field) => $field->isImageList())
            ->map(fn (ContributionField $field) => $field->mediaCollection())
            ->values()
            ->all();
    }

    /**
     * The address, size and properties of an image.
     *
     * @param Media|null $media
     *
     * @return array|null
     */
    private function imageDetails(?Media $media): ?array
    {
        if ($media === null) {
            return null;
        }

        return [
            'uuid' => $media->uuid,
            'url' => $media->getFullUrl(),
            'thumbnailURL' => $media->smallestCopyUrl(),
            'size' => $media->size,
            'mimeType' => $media->mime_type,
            'width' => $media->getCustomProperty('width'),
            'height' => $media->getCustomProperty('height'),
            'backgroundColor' => $media->getCustomProperty('background_color'),
            'textColor1' => $media->getCustomProperty('text_color_1'),
            'textColor2' => $media->getCustomProperty('text_color_2'),
            'textColor3' => $media->getCustomProperty('text_color_3'),
            'textColor4' => $media->getCustomProperty('text_color_4'),
        ];
    }

    /**
     * Returns the sources the entry can be refreshed from.
     *
     * @param Model $entry
     *
     * @return JsonResponse
     */
    protected function entryRefreshSources(Model $entry): JsonResponse
    {
        return JSONResult::success([
            'data' => collect(app(CatalogRefreshService::class)->sources($entry))
                ->map(fn (array $source, string $key) => [
                    'key' => $key,
                    'name' => $source['name'],
                    'detail' => $source['detail'],
                    'missing' => $source['missing'],
                ])
                ->values(),
        ]);
    }

    /**
     * Refreshes the entry from the picked sources in the background.
     *
     * @param RefreshEntryRequest $request
     * @param Model               $entry
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    protected function refreshEntry(RefreshEntryRequest $request, Model $entry): JsonResponse
    {
        app(CatalogRefreshService::class)->refresh($entry, $request->validated()['sources'], auth()->user());

        return JSONResult::success([
            'message' => __('It’s refreshing in the background. The changes show in History as they arrive.'),
        ]);
    }

    /**
     * Ensures the record is about the entry.
     *
     * @param Model $record
     * @param Model $entry
     *
     * @return void
     */
    private function ensureBelongsTo(Model $record, Model $entry): void
    {
        if ($record->model_type !== $entry->getMorphClass() || (int) $record->model_id !== (int) $entry->getKey()) {
            throw (new ModelNotFoundException)->setModel($record::class);
        }
    }

    /**
     * Whether the field holds what the entry belongs to.
     *
     * @param Model  $entry
     * @param string $key
     *
     * @return bool
     */
    private function isParentKey(Model $entry, string $key): bool
    {
        return method_exists($entry, 'contributionParentKey') && $key === $entry::contributionParentKey();
    }
}
