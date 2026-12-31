<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\AdaptedAnimeFilter;
use App\Enums\TrailerSort;
use App\Enums\UserLibraryKind;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetAdaptedRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\GetTrailersRequest;
use App\Http\Resources\AnimeResourceIdentity;
use App\Http\Resources\EpisodeResourceIdentity;
use App\Http\Resources\GameResourceIdentity;
use App\Http\Resources\LiteratureResourceIdentity;
use App\Http\Resources\LiveActionResourceIdentity;
use App\Models\Season;
use App\Services\TitleBrowseService;
use App\Traits\Controller\QueriesTrailers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\CursorPaginator;

class TitleBrowseController extends Controller
{
    use QueriesTrailers;

    /**
     * Returns the titles of a kind continuing this season, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param TitleBrowseService  $titleBrowseService
     * @param int                 $kind
     *
     * @return JsonResponse
     */
    public function continuing(GetPaginatedRequest $request, TitleBrowseService $titleBrowseService, int $kind): JsonResponse
    {
        $data = $request->validated();
        $titles = $titleBrowseService->continuing($kind)
            ->cursorPaginate($data['limit'] ?? 25);
        $nextPageURL = str_replace($request->root(), '', $titles->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => $this->identities($kind, $titles),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns a random title of a kind.
     *
     * @param TitleBrowseService $titleBrowseService
     * @param int                $kind
     *
     * @return JsonResponse
     */
    public function random(TitleBrowseService $titleBrowseService, int $kind): JsonResponse
    {
        return $this->picked($kind, $titleBrowseService->randomTitle($kind));
    }

    /**
     * Returns a random title of a kind that starts from yesterday on.
     *
     * @param TitleBrowseService $titleBrowseService
     * @param int                $kind
     *
     * @return JsonResponse
     */
    public function randomUpcoming(TitleBrowseService $titleBrowseService, int $kind): JsonResponse
    {
        return $this->picked($kind, $titleBrowseService->randomUpcoming($kind));
    }

    /**
     * Returns a random title of a kind continuing this season.
     *
     * @param TitleBrowseService $titleBrowseService
     * @param int                $kind
     *
     * @return JsonResponse
     */
    public function randomContinuing(TitleBrowseService $titleBrowseService, int $kind): JsonResponse
    {
        return $this->picked($kind, $titleBrowseService->randomContinuing($kind));
    }

    /**
     * Returns a random title of a kind adapted to anime.
     *
     * @param GetAdaptedRequest  $request
     * @param TitleBrowseService $titleBrowseService
     * @param int                $kind
     *
     * @return JsonResponse
     */
    public function randomAdapted(GetAdaptedRequest $request, TitleBrowseService $titleBrowseService, int $kind): JsonResponse
    {
        $data = $request->validated();
        $filter = isset($data['filter'])
            ? AdaptedAnimeFilter::fromValue((int) $data['filter'])
            : AdaptedAnimeFilter::Airing();

        return $this->picked($kind, $titleBrowseService->randomAdapted($kind, $filter));
    }

    /**
     * Returns a random title of a kind with a trailer.
     *
     * @param GetTrailersRequest $request
     * @param int                $kind
     *
     * @return JsonResponse
     */
    public function randomTrailer(GetTrailersRequest $request, int $kind): JsonResponse
    {
        $data = $request->validated();
        $sort = (int) ($data['sort'] ?? TrailerSort::JustAdded);
        $video = $this->videoQuery($kind, $sort, null)
            ->inRandomOrder()
            ->first();

        return $this->picked($kind, $video?->videoable);
    }

    /**
     * Returns a random episode of a season.
     *
     * @param Season $season
     *
     * @return JsonResponse
     */
    public function randomSeasonEpisode(Season $season): JsonResponse
    {
        $episode = $season->episodes()
            ->inRandomOrder()
            ->first();

        return JSONResult::success([
            'data' => EpisodeResourceIdentity::collection($episode === null ? [] : [$episode]),
        ]);
    }

    /**
     * The model class of a kind of title.
     *
     * @param int $kind
     *
     * @return string
     */
    protected function modelClass(int $kind): string
    {
        return app(TitleBrowseService::class)->modelClass($kind);
    }

    /**
     * The identities of titles of a kind.
     *
     * @param int                   $kind
     * @param CursorPaginator|array $titles
     *
     * @return AnonymousResourceCollection
     */
    private function identities(int $kind, CursorPaginator|array $titles): AnonymousResourceCollection
    {
        return match ($kind) {
            UserLibraryKind::Anime => AnimeResourceIdentity::collection($titles),
            UserLibraryKind::Manga, UserLibraryKind::Novel => LiteratureResourceIdentity::collection($titles),
            UserLibraryKind::Game => GameResourceIdentity::collection($titles),
            UserLibraryKind::LiveAction => LiveActionResourceIdentity::collection($titles),
        };
    }

    /**
     * The response with a picked title, or no titles when none matches.
     *
     * @param int        $kind
     * @param Model|null $title
     *
     * @return JsonResponse
     */
    private function picked(int $kind, ?Model $title): JsonResponse
    {
        return JSONResult::success([
            'data' => $this->identities($kind, $title === null ? [] : [$title]),
        ]);
    }
}
