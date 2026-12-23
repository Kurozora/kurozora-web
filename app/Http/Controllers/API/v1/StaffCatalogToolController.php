<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\TvRating;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApplyTvRatingRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\GetTvRatingTitlesRequest;
use App\Http\Resources\StaffTitleResource;
use App\Models\Anime;
use App\Services\StaffCatalogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StaffCatalogToolController extends Controller
{
    /**
     * Returns the anime whose episode count differs from the episodes on Kurozora.
     *
     * @param GetPaginatedRequest $request
     * @param StaffCatalogService $staffCatalogService
     *
     * @return JsonResponse
     */
    public function episodeCounts(GetPaginatedRequest $request, StaffCatalogService $staffCatalogService): JsonResponse
    {
        $data = $request->validated();
        $anime = $staffCatalogService->episodeCountMismatches()->cursorPaginate($data['limit'] ?? 25)->withQueryString();
        $nextPageURL = str_replace($request->root(), '', $anime->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => collect($anime->items())->map(fn (Anime $title) => new StaffTitleResource($title, __(':x · counts :y, has :z', [
                'x' => $title->status?->name ?? __('Unknown'),
                'y' => $title->episode_count,
                'z' => $title->live_episode_count,
            ]))),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the TV ratings titles can get.
     *
     * @param StaffCatalogService $staffCatalogService
     *
     * @return JsonResponse
     */
    public function tvRatings(StaffCatalogService $staffCatalogService): JsonResponse
    {
        return JSONResult::success([
            'data' => collect(TvRating::getInstances())->map(fn (TvRating $tvRating) => [
                'id' => (string) $tvRating->value,
                'type' => 'tv-ratings',
                'attributes' => [
                    'name' => $tvRating->name,
                    'description' => $tvRating->description,
                    'fullName' => $staffCatalogService->tvRatingNames()[$tvRating->value],
                ],
            ])->values(),
        ]);
    }

    /**
     * Returns the titles of a kind matching a TV rating search.
     *
     * @param GetTvRatingTitlesRequest $request
     * @param string                   $kind
     * @param StaffCatalogService      $staffCatalogService
     *
     * @return JsonResponse
     */
    public function tvRatingTitles(GetTvRatingTitlesRequest $request, string $kind, StaffCatalogService $staffCatalogService): JsonResponse
    {
        $data = $request->validated();
        $tvRatingNames = $staffCatalogService->tvRatingNames();
        $dateColumn = $staffCatalogService->dateColumnOf($kind);
        $titles = $staffCatalogService->tvRatingMatches(
            $kind,
            (string) ($data['search'] ?? ''),
            (string) ($data['year'] ?? ''),
            array_key_exists('nsfw', $data) && $data['nsfw'] !== null ? ($data['nsfw'] ? '1' : '0') : '',
            (string) ($data['tvRating'] ?? '')
        );

        return JSONResult::success([
            'data' => $titles->map(fn (Model $title) => new StaffTitleResource($title, collect([
                $title->getAttribute($dateColumn)?->format('Y'),
                $tvRatingNames[$title->tv_rating_id] ?? null,
            ])->filter()->implode(' · '))),
        ]);
    }

    /**
     * Gives the picked titles of a kind a TV rating.
     *
     * @param ApplyTvRatingRequest $request
     * @param string               $kind
     * @param StaffCatalogService  $staffCatalogService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function applyTvRating(ApplyTvRatingRequest $request, string $kind, StaffCatalogService $staffCatalogService): JsonResponse
    {
        $data = $request->validated();
        $count = $staffCatalogService->applyTvRating($kind, $data['ids'], (string) $data['tvRating'], (string) $data['note'], auth()->user());

        return JSONResult::success([
            'data' => [
                'updatedCount' => $count,
                'message' => trans_choice('{0} Every picked title already had that TV rating.|{1} 1 title got the new TV rating.|[2,*] :count titles got the new TV rating.', $count),
            ],
        ]);
    }
}
