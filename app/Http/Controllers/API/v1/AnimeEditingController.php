<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ContributionFieldLocation;
use App\Enums\MediaCollection;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Http\Resources\ContributionResource;
use App\Http\Resources\FieldLockResource;
use App\Models\Anime;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Models\Media;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use App\Support\Media\ImageTransformingFileAdder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Illuminate\Validation\ValidationException;

class AnimeEditingController extends Controller
{
    /**
     * The most images a person can upload for edits in an hour.
     *
     * @var int
     */
    const int IMAGE_UPLOADS_PER_HOUR = 30;

    /**
     * Returns the current value of every field staff can edit.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function edit(Anime $anime): JsonResponse
    {
        $anime->load('translations');
        $values = [];

        foreach (Anime::contributionFields() as $field) {
            $keys = $field->location === ContributionFieldLocation::Translation
                ? $anime->translations->pluck('locale')->map(fn (string $locale) => 'translations.' . $locale . '.' . $field->attribute)->all()
                : [$field->key];

            foreach ($keys as $key) {
                $values[$key] = $field->isRowList() && !$field->isImageList() ? null : $anime->contributionValue($key);
            }
        }

        $formatter = ContributionFormatter::forFields($anime, array_fill_keys(array_keys($values), []));
        $contributionService = app(ContributionService::class);
        $contributorLocks = $contributionService->contributorLocks($anime);
        $user = auth()->user();

        $images = $anime->media()
            ->whereIn('collection_name', [MediaCollection::Poster, MediaCollection::Banner, MediaCollection::Logo])
            ->get()
            ->keyBy('uuid');

        return JSONResult::success([
            'data' => collect($values)
                ->map(fn (mixed $value, string $key) => [
                    'field' => $key,
                    'name' => $formatter->fieldLabel($key),
                    'help' => Anime::contributionField($key)?->helpText(),
                    'value' => $value,
                    'waitsForReview' => !$contributionService->goesLive($key, Anime::contributionField($key)->risk, $user, $contributorLocks),
                ] + (Anime::contributionField($key)?->isImageList() ? [
                    'images' => array_values(array_filter(array_map(fn (array $entry) => $this->imageDetails($images->get($entry['uuid'])), (array) $value))),
                ] : []))
                ->values(),
        ]);
    }

    /**
     * Stages an uploaded image so a change can add it to the anime.
     *
     * @param StageTitleImageRequest $request
     * @param Anime                  $anime
     *
     * @return JsonResponse
     */
    public function stageImage(StageTitleImageRequest $request, Anime $anime): JsonResponse
    {
        $rateLimitKey = 'title-image-uploads:' . auth()->id();

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::IMAGE_UPLOADS_PER_HOUR)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($rateLimitKey), __('You’re uploading images too quickly. Try again later.'));
        }

        RateLimiter::hit($rateLimitKey, 3600);

        $media = $anime->addMedia($request->file('image'))
            ->toMediaCollection(ImageTransformingFileAdder::STAGED_PREFIX . $request->validated('collection'));

        return JSONResult::success([
            'data' => [$this->imageDetails($media)],
        ]);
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
     * Applies the signed-in user's changes, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Anime                    $anime
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, Anime $anime, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $values = [];

        foreach ($data['values'] as $key => $newValue) {
            if (Anime::contributionField($key) === null) {
                throw ValidationException::withMessages(['values' => [__('“:x” isn’t a field that can be edited.', ['x' => $key])]]);
            }

            if (!array_key_exists($key, $data['seenValues'])) {
                throw ValidationException::withMessages(['seenValues' => [__('Include the value you saw for “:x”.', ['x' => $key])]]);
            }

            $values[$key] = [$data['seenValues'][$key], $newValue];
        }

        $contribution = $contributionService->submit($anime, $values, auth()->user(), $data['note'] ?? null, $data['sourceURL'] ?? null);

        if ($contribution === null) {
            return JSONResult::success(['data' => []]);
        }

        $contribution->load(['user.media', 'importRun', 'fieldChanges']);

        return JSONResult::success([
            'data' => [new ContributionResource($contribution, new ContributionFormatter(collect([$contribution])))],
        ]);
    }

    /**
     * Sets a change's field back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Anime               $anime
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, Anime $anime, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        $this->ensureBelongsTo($contributionChange, $anime);

        $contributionService->revertChange($contributionChange, auth()->user(), $request->validated('note'));

        return JSONResult::success();
    }

    /**
     * Returns the locks on the anime.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function locks(Anime $anime): JsonResponse
    {
        $locks = FieldLock::onEntity($anime)->get();
        $formatter = ContributionFormatter::forLocks($anime, $locks);

        return JSONResult::success([
            'data' => $locks->map(fn (FieldLock $lock) => new FieldLockResource($lock, $formatter))->values(),
        ]);
    }

    /**
     * Locks a field of the anime, or the whole anime.
     *
     * @param LockFieldRequest    $request
     * @param Anime               $anime
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, Anime $anime, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $field = $data['field'] ?? null;

        if ($field !== null && Anime::contributionField($field) === null) {
            throw ValidationException::withMessages(['field' => [__('“:x” isn’t a field that can be locked.', ['x' => $field])]]);
        }

        $contributionService->lock($anime, $field, (int) $data['blocks'], $data['reason'], auth()->user());

        return JSONResult::success();
    }

    /**
     * Releases a lock on the anime.
     *
     * @param Anime               $anime
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(Anime $anime, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        $this->ensureBelongsTo($fieldLock, $anime);

        $contributionService->releaseLock($fieldLock, auth()->user());

        return JSONResult::success();
    }

    /**
     * Ensures the record is about the anime.
     *
     * @param Model $record
     * @param Anime $anime
     *
     * @return void
     */
    private function ensureBelongsTo(Model $record, Anime $anime): void
    {
        if ($record->model_type !== $anime->getMorphClass() || (int) $record->model_id !== $anime->id) {
            throw (new ModelNotFoundException)->setModel($record::class);
        }
    }
}
