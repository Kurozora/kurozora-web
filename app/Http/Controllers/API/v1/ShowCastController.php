<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Resources\ShowCastResource;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\MediaCast;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ShowCastController extends Controller
{
    /**
     * Returns the cast index.
     *
     * @param GetIndexRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (isset($data['ids'])) {
            return $this->views($request);
        }

        throw new ValidationException("The 'ids' parameter is required for this endpoint.");
    }

    /**
     * Returns detailed information of requested IDs.
     *
     * @param GetIndexRequest $request
     *
     * @return JsonResponse
     */
    public function views(GetIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $cast = MediaCast::whereIn('model_type', [Anime::class, Episode::class])
            ->whereIn('id', $data['ids'])
            ->with($this->castRelations());

        // Return cast details
        return JSONResult::success([
            'data' => ShowCastResource::collection($cast->get())
        ]);
    }

    /**
     * Shows cast details.
     *
     * @param MediaCast $cast
     * @return JsonResponse
     * @throws ModelNotFoundException
     */
    public function details(MediaCast $cast): JsonResponse
    {
        if (!in_array($cast->model_type, [Anime::class, Episode::class], true)) {
            throw (new ModelNotFoundException)->setModel(MediaCast::class, [$cast->id]);
        }

        $cast->load($this->castRelations());

        // Return cast details
        return JSONResult::success([
            'data' => ShowCastResource::collection([$cast])
        ]);
    }

    /**
     * The relations the cast resource reads.
     *
     * @return array
     */
    protected function castRelations(): array
    {
        $withUserRatings = function ($query, $user) {
            $query->with(['mediaRatings' => function ($query) use ($user) {
                $query->where('user_id', '=', $user->id);
            }]);
        };

        return [
            'person' => function ($query) use ($withUserRatings) {
                $query->with(['media', 'mediaStat'])
                    ->when(auth()->user(), $withUserRatings);
            },
            'character' => function ($query) use ($withUserRatings) {
                $query->with(['media', 'translation', 'mediaStat'])
                    ->when(auth()->user(), $withUserRatings);
            },
            'castRole',
            'language',
        ];
    }
}
