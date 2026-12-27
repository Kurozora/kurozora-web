<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\FavoriteGifRequest;
use App\Http\Requests\SearchGifsRequest;
use App\Services\GifSearchService;
use Illuminate\Http\JsonResponse;

class GifController extends Controller
{
    /**
     * Searches for GIFs matching the given query.
     *
     * @param SearchGifsRequest $request
     * @param GifSearchService  $gifSearchService
     *
     * @return JsonResponse
     */
    public function search(SearchGifsRequest $request, GifSearchService $gifSearchService): JsonResponse
    {
        $data = $request->validated();

        $results = $gifSearchService->search($data['query'], $data['limit'] ?? 20);

        return JSONResult::success([
            'data' => $results,
        ]);
    }

    /**
     * Returns the trending GIFs.
     *
     * @param GifSearchService $gifSearchService
     *
     * @return JsonResponse
     */
    public function trending(GifSearchService $gifSearchService): JsonResponse
    {
        return JSONResult::success([
            'data' => $gifSearchService->trending(20),
        ]);
    }

    /**
     * Returns the GIFs the user favorited.
     *
     * @return JsonResponse
     */
    public function favorites(): JsonResponse
    {
        return JSONResult::success([
            'data' => auth()->user()->favoriteGifItems(),
        ]);
    }

    /**
     * Adds or removes a favorite GIF.
     *
     * @param FavoriteGifRequest $request
     *
     * @return JsonResponse
     */
    public function favorite(FavoriteGifRequest $request): JsonResponse
    {
        $data = $request->validated();

        return JSONResult::success([
            'data' => [
                'isFavorited' => auth()->user()->toggleFavoriteGif($data['url'], $data['description'] ?? null),
            ],
        ]);
    }
}
