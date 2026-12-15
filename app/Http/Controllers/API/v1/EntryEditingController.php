<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ContributionFieldLocation;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateEntryRequest;
use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Http\Resources\ContributionResource;
use App\Http\Resources\FieldLockResource;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Models\Media;
use App\Services\ContributionService;
use App\Support\ContributionField;
use App\Support\ContributionFormatter;
use App\Support\Media\ImageTransformingFileAdder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

abstract class EntryEditingController extends Controller
{
    /**
     * The most images a person can upload for edits in an hour.
     *
     * @var int
     */
    const int IMAGE_UPLOADS_PER_HOUR = 30;

    /**
     * Returns the current value of every field of the entry people can edit.
     *
     * @param Model $entry
     *
     * @return JsonResponse
     */
    protected function editEntry(Model $entry): JsonResponse
    {
        $entry->loadContributionTranslations();
        $values = [];

        foreach ($entry::contributionFields() as $field) {
            $keys = $field->location === ContributionFieldLocation::Translation
                ? $entry->translations->pluck('locale')->map(fn (string $locale) => 'translations.' . $locale . '.' . $field->attribute)->all()
                : [$field->key];

            foreach ($keys as $key) {
                $values[$key] = $field->isRowList() && !$field->isImageList() ? null : $entry->contributionValue($key);
            }
        }

        $formatter = ContributionFormatter::forFields($entry, array_fill_keys(array_keys($values), []));
        $contributionService = app(ContributionService::class);
        $contributorLocks = $contributionService->contributorLocks($entry);
        $user = auth()->user();

        $images = $entry->media()
            ->whereIn('collection_name', $this->imageCollections($entry))
            ->get()
            ->keyBy('uuid');

        return JSONResult::success([
            'data' => collect($values)
                ->map(fn (mixed $value, string $key) => [
                    'field' => $key,
                    'name' => $formatter->fieldLabel($key),
                    'help' => $entry::contributionField($key)?->helpText(),
                    'value' => $value,
                    'waitsForReview' => !$contributionService->goesLive($key, $entry::contributionField($key)->risk, $user, $contributorLocks),
                ] + ($entry::contributionField($key)?->isImageList() ? [
                    'images' => array_values(array_filter(array_map(fn (array $image) => $this->imageDetails($images->get($image['uuid'])), (array) $value))),
                ] : []))
                ->values(),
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

        RateLimiter::hit($rateLimitKey, 3600);

        $media = $entry->addMedia($request->file('image'))
            ->toMediaCollection(ImageTransformingFileAdder::STAGED_PREFIX . $collection);

        return JSONResult::success([
            'data' => [$this->imageDetails($media)],
        ]);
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
        $values = [];

        foreach ($data['values'] as $key => $newValue) {
            if ($entry::contributionField($key) === null || $this->isParentKey($entry, $key)) {
                throw ValidationException::withMessages(['values' => [__('“:x” isn’t a field that can be edited.', ['x' => $key])]]);
            }

            if (!array_key_exists($key, $data['seenValues'])) {
                throw ValidationException::withMessages(['seenValues' => [__('Include the value you saw for “:x”.', ['x' => $key])]]);
            }

            $values[$key] = [$data['seenValues'][$key], $newValue];
        }

        return $this->contributionResponse($contributionService->submit($entry, $values, auth()->user(), $data['note'] ?? null, $data['sourceURL'] ?? null));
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

            if ($field === null || $field->mediaCollection() !== null || $field->location === ContributionFieldLocation::Relation || $this->isParentKey($entry, $key)) {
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
        $locks = FieldLock::onEntity($entry)->get();
        $formatter = ContributionFormatter::forLocks($entry, $locks);

        return JSONResult::success([
            'data' => $locks->map(fn (FieldLock $lock) => new FieldLockResource($lock, $formatter))->values(),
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

        $contribution->load(['user.media', 'importRun', 'fieldChanges']);

        return JSONResult::success([
            'data' => [new ContributionResource($contribution, new ContributionFormatter(collect([$contribution])))],
        ]);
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
