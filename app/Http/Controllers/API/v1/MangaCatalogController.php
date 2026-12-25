<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\MediaCollection;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetMangaChaptersRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\ChapterResource;
use App\Http\Resources\VolumeResource;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\Volume;
use App\Scopes\TvRatingScope;
use App\Support\MangaReading;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MangaCatalogController extends Controller
{
    /**
     * Returns the manga's volumes in order.
     *
     * @param GetPaginatedRequest $request
     * @param Manga               $manga
     *
     * @return JsonResponse
     */
    public function volumes(GetPaginatedRequest $request, Manga $manga): JsonResponse
    {
        $data = $request->validated();
        $volumes = $this->volumeQuery($manga)
            ->cursorPaginate($data['limit'] ?? 25)
            ->appends($data);

        return $this->volumeResult($request, $manga, $volumes);
    }

    /**
     * Returns the manga's chapters in order, or only those not yet in a volume.
     *
     * @param GetMangaChaptersRequest $request
     * @param Manga                   $manga
     *
     * @return JsonResponse
     */
    public function chapters(GetMangaChaptersRequest $request, Manga $manga): JsonResponse
    {
        $data = $request->validated();
        $chapters = $this->chapterQuery($manga)
            ->when((bool) ($data['unvolumed'] ?? false), fn (Builder $query) => $query->withoutLiveVolume())
            ->cursorPaginate($data['limit'] ?? 25)
            ->appends($data);

        return $this->chapterResult($request, $manga, $chapters);
    }

    /**
     * Returns the details of a volume.
     *
     * @param Request $request
     * @param Volume  $volume
     *
     * @return JsonResponse
     */
    public function volume(Request $request, Volume $volume): JsonResponse
    {
        $manga = $this->mangaOf($volume);
        $volume = $this->volumeQuery($manga)->whereKey($volume->id)->firstOrFail();
        $this->markVolumes($manga, collect([$volume]));

        return JSONResult::success([
            'data' => VolumeResource::collection([$volume]),
        ]);
    }

    /**
     * Returns the chapters of a volume in order.
     *
     * @param GetPaginatedRequest $request
     * @param Volume              $volume
     *
     * @return JsonResponse
     */
    public function volumeChapters(GetPaginatedRequest $request, Volume $volume): JsonResponse
    {
        $data = $request->validated();
        $manga = $this->mangaOf($volume);
        $chapters = $this->chapterQuery($manga)
            ->where(Chapter::TABLE_NAME . '.volume_id', '=', $volume->id)
            ->cursorPaginate($data['limit'] ?? 25)
            ->appends($data);

        return $this->chapterResult($request, $manga, $chapters);
    }

    /**
     * Returns the details of a chapter.
     *
     * @param Request $request
     * @param Chapter $chapter
     *
     * @return JsonResponse
     */
    public function chapter(Request $request, Chapter $chapter): JsonResponse
    {
        $manga = $this->mangaOf($chapter);
        $chapter = $this->chapterQuery($manga)->whereKey($chapter->id)->firstOrFail();
        $this->markChapters($manga, collect([$chapter]));

        return JSONResult::success([
            'data' => ChapterResource::collection([$chapter]),
        ]);
    }

    /**
     * The manga a volume or chapter belongs to, within the viewer's TV rating.
     *
     * @param Volume|Chapter $entry
     *
     * @return Manga
     */
    private function mangaOf(Volume|Chapter $entry): Manga
    {
        return Manga::whereKey($entry->manga_id)->firstOrFail();
    }

    /**
     * The manga's live volumes, in order, with what their resources read.
     *
     * @param Manga $manga
     *
     * @return Builder
     */
    private function volumeQuery(Manga $manga): Builder
    {
        $chapterScope = new TvRatingScope();
        $liveChapters = fn ($query) => $query->whereNull(Chapter::TABLE_NAME . '.deleted_at')
            ->tap(fn ($chapterQuery) => $chapterScope->apply($chapterQuery, new Chapter()));

        return Volume::query()
            ->with(['translation', 'media' => fn ($query) => $query->where('collection_name', '=', MediaCollection::Poster)->orderBy('order_column')])
            ->withCount(['chapters' => $liveChapters])
            ->where('manga_id', '=', $manga->id)
            ->orderBy('sort_index')
            ->orderBy('id');
    }

    /**
     * The manga's live chapters, in order, with the public ID of their live volume.
     *
     * @param Manga $manga
     *
     * @return Builder
     */
    private function chapterQuery(Manga $manga): Builder
    {
        return Chapter::query()
            ->with('translation')
            ->select(Chapter::TABLE_NAME . '.*')
            ->selectSub(Volume::query()
                ->select('public_id')
                ->whereColumn(Volume::TABLE_NAME . '.id', Chapter::TABLE_NAME . '.volume_id'), 'volume_public_id')
            ->where(Chapter::TABLE_NAME . '.manga_id', '=', $manga->id)
            ->orderBy(Chapter::TABLE_NAME . '.sort_index')
            ->orderBy(Chapter::TABLE_NAME . '.id');
    }

    /**
     * Gives each volume its manga, and sets whether the signed-in reader read it, or null when the manga isn't in their library.
     *
     * @param Manga    $manga
     * @param iterable $volumes
     *
     * @return void
     */
    private function markVolumes(Manga $manga, iterable $volumes): void
    {
        foreach ($volumes as $volume) {
            $volume->setRelation('manga', $manga);
        }

        if (!auth()->check()) {
            return;
        }

        $reading = MangaReading::forViewer($manga);

        foreach ($volumes as $volume) {
            $volume->setAttribute('is_read', $reading->userLibrary === null ? null : $reading->hasReadVolume($volume));
            $volume->setAttribute('read_page', $reading->userLibrary === null ? null : $reading->volumePage($volume));
        }
    }

    /**
     * Gives each chapter its manga, and sets whether the signed-in reader read it, or null when the manga isn't in their library.
     *
     * @param Manga    $manga
     * @param iterable $chapters
     *
     * @return void
     */
    private function markChapters(Manga $manga, iterable $chapters): void
    {
        foreach ($chapters as $chapter) {
            $chapter->setRelation('manga', $manga);
        }

        if (!auth()->check()) {
            return;
        }

        $reading = MangaReading::forViewer($manga);

        foreach ($chapters as $chapter) {
            $chapter->setAttribute('is_read', $reading->userLibrary === null ? null : $reading->hasReadChapter($chapter));
            $chapter->setAttribute('read_page', $reading->userLibrary === null ? null : $reading->chapterPage($chapter));
        }
    }

    /**
     * The response for a page of volumes.
     *
     * @param Request         $request
     * @param Manga           $manga
     * @param CursorPaginator $volumes
     *
     * @return JsonResponse
     */
    private function volumeResult(Request $request, Manga $manga, CursorPaginator $volumes): JsonResponse
    {
        $this->markVolumes($manga, $volumes->items());
        $nextPageURL = str_replace($request->root(), '', $volumes->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => VolumeResource::collection($volumes->items()),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * The response for a page of chapters.
     *
     * @param Request         $request
     * @param Manga           $manga
     * @param CursorPaginator $chapters
     *
     * @return JsonResponse
     */
    private function chapterResult(Request $request, Manga $manga, CursorPaginator $chapters): JsonResponse
    {
        $this->markChapters($manga, $chapters->items());
        $nextPageURL = str_replace($request->root(), '', $chapters->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => ChapterResource::collection($chapters->items()),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
