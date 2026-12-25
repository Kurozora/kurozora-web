<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateChapterReadingsRequest;
use App\Http\Requests\UpdateChaptersReadStatusRequest;
use App\Http\Requests\UpdateReadPageRequest;
use App\Http\Requests\UpdateVolumesReadStatusRequest;
use App\Http\Resources\ChapterResourceIdentity;
use App\Http\Resources\VolumeResourceIdentity;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\User;
use App\Models\UserLibrary;
use App\Models\Volume;
use App\Services\MangaReadingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Throwable;

class UserReadingController extends Controller
{
    /**
     * Marks the given chapters as read or unread.
     *
     * Marking a chapter read also counts its volume read once all of its
     * chapters are. With `through`, every chapter up to each given one
     * changes too.
     *
     * @param UpdateChaptersReadStatusRequest $request
     * @param MangaReadingService             $readingService
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function chaptersRead(UpdateChaptersReadStatusRequest $request, MangaReadingService $readingService): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $publicIDs = $data['model_ids'] ?? [$data['model_id']];
        $chapters = Chapter::withoutGlobalScopes()
            ->whereIn('public_id', $publicIDs)
            ->whereNull('deleted_at')
            ->get();
        $chapterIDs = ($data['through'] ?? false)
            ? $chapters->flatMap(fn (Chapter $chapter) => $readingService->chapterIDsThrough($chapter))->unique()->values()
            : $chapters->pluck('id');
        $isRead = (bool) $data['is_read'];

        $isRead
            ? $readingService->markChaptersRead($user, $chapterIDs, ViewingSource::Manual())
            : $readingService->markChaptersUnread($user, $chapterIDs);

        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'isRead' => $isRead,
                ],
                'relationships' => [
                    'chapters' => [
                        'data' => ChapterResourceIdentity::collection(Chapter::withoutGlobalScopes()->whereIn('id', $chapterIDs)->pluck('public_id')),
                    ],
                    'libraries' => $this->libraries($user, $chapters->pluck('manga_id')),
                ],
            ],
        ]);
    }

    /**
     * Marks the given volumes, and their chapters, as read or unread.
     *
     * @param UpdateVolumesReadStatusRequest $request
     * @param MangaReadingService            $readingService
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function volumesRead(UpdateVolumesReadStatusRequest $request, MangaReadingService $readingService): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $publicIDs = $data['model_ids'] ?? [$data['model_id']];
        $volumes = Volume::withoutGlobalScopes()
            ->whereIn('public_id', $publicIDs)
            ->whereNull('deleted_at')
            ->get();
        $isRead = (bool) $data['is_read'];

        $isRead
            ? $readingService->markVolumesRead($user, $volumes->pluck('id'), ViewingSource::Manual())
            : $readingService->markVolumesUnread($user, $volumes->pluck('id'));

        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'isRead' => $isRead,
                ],
                'relationships' => [
                    'volumes' => [
                        'data' => VolumeResourceIdentity::collection($volumes->pluck('public_id')),
                    ],
                    'libraries' => $this->libraries($user, $volumes->pluck('manga_id')),
                ],
            ],
        ]);
    }

    /**
     * Sets the page the reader is on in a chapter.
     *
     * The last page finishes the chapter, and page 0 clears the read that's going on.
     *
     * @param UpdateReadPageRequest $request
     * @param MangaReadingService   $readingService
     * @param Chapter               $chapter
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function chapterPage(UpdateReadPageRequest $request, MangaReadingService $readingService, Chapter $chapter): JsonResponse
    {
        $user = auth()->user();
        $page = $this->page((int) $request->validated('page'), $chapter->page_count);

        $readingService->setChapterPage($user, $chapter, $page, ViewingSource::Manual());

        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'isRead' => $user->userReadChapters()->completed()->where('chapter_id', '=', $chapter->id)->exists(),
                    'readPage' => $user->userReadChapters()->inProgress()->where('chapter_id', '=', $chapter->id)->value('position'),
                ],
                'relationships' => [
                    'libraries' => $this->libraries($user, collect([$chapter->manga_id])),
                ],
            ],
        ]);
    }

    /**
     * Sets the page the reader is on in a volume.
     *
     * The last page finishes the volume and its chapters.
     *
     * @param UpdateReadPageRequest $request
     * @param MangaReadingService   $readingService
     * @param Volume                $volume
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function volumePage(UpdateReadPageRequest $request, MangaReadingService $readingService, Volume $volume): JsonResponse
    {
        $user = auth()->user();
        $page = $this->page((int) $request->validated('page'), $volume->page_count);

        $readingService->setVolumePage($user, $volume, $page, ViewingSource::Manual());

        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'isRead' => $user->userReadVolumes()->completed()->where('volume_id', '=', $volume->id)->exists(),
                    'readPage' => $user->userReadVolumes()->inProgress()->where('volume_id', '=', $volume->id)->value('position'),
                ],
                'relationships' => [
                    'libraries' => $this->libraries($user, collect([$volume->manga_id])),
                ],
            ],
        ]);
    }

    /**
     * Records reading a chapter again.
     *
     * @param CreateChapterReadingsRequest $request
     * @param MangaReadingService          $readingService
     * @param Chapter                      $chapter
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function chapterReadings(CreateChapterReadingsRequest $request, MangaReadingService $readingService, Chapter $chapter): JsonResponse
    {
        $user = auth()->user();

        $readingService->addChapterReadings($user, $chapter, ViewingSource::Manual(), ViewingDatePrecision::Exact(), null, (int) ($request->validated('times') ?? 1));

        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'isRead' => true,
                    'readCount' => $user->userReadChapters()->completed()->where('chapter_id', '=', $chapter->id)->count(),
                ],
                'relationships' => [
                    'libraries' => $this->libraries($user, collect([$chapter->manga_id])),
                ],
            ],
        ]);
    }

    /**
     * Returns the page clamped to the pages there are.
     *
     * @param int      $page
     * @param int|null $pageCount
     *
     * @return int
     */
    protected function page(int $page, ?int $pageCount): int
    {
        return $pageCount ? min($page, $pageCount) : $page;
    }

    /**
     * Returns the reader's library summary of the given manga, so the apps can update the entries.
     *
     * @param User       $user
     * @param Collection $mangaIDs
     *
     * @return array
     */
    protected function libraries(User $user, Collection $mangaIDs): array
    {
        return UserLibrary::where('user_id', '=', $user->id)
            ->where('trackable_type', '=', (new Manga)->getMorphClass())
            ->whereIn('trackable_id', $mangaIDs->unique())
            ->get()
            ->map(fn (UserLibrary $userLibrary) => [
                'id' => (string) $userLibrary->id,
                'trackableID' => (string) $userLibrary->trackable_id,
                'status' => (int) $userLibrary->status,
                'rewatchCount' => (int) $userLibrary->rewatch_count,
                'chaptersRead' => $userLibrary->chapters_read,
                'volumesRead' => $userLibrary->volumes_read,
                'lastReadAt' => $userLibrary->last_read_at?->timestamp,
            ])
            ->values()
            ->all();
    }
}
