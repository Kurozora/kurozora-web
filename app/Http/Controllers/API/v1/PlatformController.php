<?php

namespace App\Http\Controllers\API\v1;

use App\Events\ModelViewed;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\GameResourceIdentity;
use App\Http\Resources\PlatformResourceBasic;
use App\Http\Resources\PlatformResourceIdentity;
use App\Models\Game;
use App\Models\Platform;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlatformController extends Controller
{
    /**
     * Returns the requested platforms, or a page of every platform.
     *
     * @param GetIndexRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (isset($data['ids'])) {
            return JSONResult::success([
                'data' => PlatformResourceBasic::collection(Platform::whereIn('id', $data['ids'])->with(['media', 'translation'])->get()),
            ]);
        }

        $platforms = Platform::with(['media', 'translation'])
            ->orderBy('original_name')
            ->orderBy('id')
            ->cursorPaginate(25);
        $nextPageURL = str_replace($request->root(), '', $platforms->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => PlatformResourceBasic::collection($platforms),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns a random platform.
     *
     * @return JsonResponse
     */
    public function random(): JsonResponse
    {
        $platform = Platform::randomFirst();

        return JSONResult::success([
            'data' => PlatformResourceIdentity::collection($platform === null ? [] : [$platform]),
        ]);
    }

    /**
     * Returns the details of a platform.
     *
     * @param Request  $request
     * @param Platform $platform
     *
     * @return JsonResponse
     */
    public function details(Request $request, Platform $platform): JsonResponse
    {
        ModelViewed::dispatch($platform, $request->ip());

        return JSONResult::success([
            'data' => PlatformResourceBasic::collection([$platform->loadMissing(['media', 'translation'])]),
        ]);
    }

    /**
     * Returns the games released on a platform.
     *
     * @param GetPaginatedRequest $request
     * @param Platform            $platform
     *
     * @return JsonResponse
     */
    public function games(GetPaginatedRequest $request, Platform $platform): JsonResponse
    {
        $data = $request->validated();

        $games = Game::whereHas('mediaPlatforms', function ($query) use ($platform) {
            $query->where('platform_id', '=', $platform->id);
        })
            ->orderByDesc('view_count')
            ->orderByDesc('id')
            ->cursorPaginate($data['limit'] ?? 25);
        $nextPageURL = str_replace($request->root(), '', $games->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => GameResourceIdentity::collection($games),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
