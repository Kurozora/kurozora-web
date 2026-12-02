<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Resources\GameCastResource;
use App\Models\Game;
use App\Models\MediaCast;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class GameCastController extends Controller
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

        $cast = MediaCast::where('model_type', '=', Game::class)
            ->whereIn('id', $data['ids'])
            ->with($this->castRelations());

        // Return cast details
        return JSONResult::success([
            'data' => GameCastResource::collection($cast->get())
        ]);
    }

    /**
     * Games cast details.
     *
     * @param MediaCast $cast
     *
     * @return JsonResponse
     * @throws ModelNotFoundException
     */
    public function details(MediaCast $cast): JsonResponse
    {
        if ($cast->model_type !== Game::class) {
            throw (new ModelNotFoundException)->setModel(MediaCast::class, [$cast->id]);
        }

        $cast->load($this->castRelations());

        // Return cast details
        return JSONResult::success([
            'data' => GameCastResource::collection([$cast])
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
