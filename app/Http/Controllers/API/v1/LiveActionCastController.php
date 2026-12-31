<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Resources\LiveActionCastResource;
use App\Models\LiveAction;
use App\Models\MediaCast;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class LiveActionCastController extends Controller
{
    /**
     * Returns detailed information of requested IDs.
     *
     * @param GetIndexRequest $request
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function index(GetIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (!isset($data['ids'])) {
            throw ValidationException::withMessages(['ids' => __('validation.required', ['attribute' => 'ids'])]);
        }

        $cast = MediaCast::where('model_type', '=', LiveAction::class)
            ->whereIn('id', $data['ids'])
            ->with($this->castRelations())
            ->get();

        return JSONResult::success([
            'data' => LiveActionCastResource::collection($cast),
        ]);
    }

    /**
     * Returns the details of a cast member.
     *
     * @param MediaCast $cast
     *
     * @return JsonResponse
     * @throws ModelNotFoundException
     */
    public function details(MediaCast $cast): JsonResponse
    {
        if ($cast->model_type !== LiveAction::class) {
            throw (new ModelNotFoundException)->setModel(MediaCast::class, [$cast->id]);
        }

        $cast->load($this->castRelations());

        return JSONResult::success([
            'data' => LiveActionCastResource::collection([$cast]),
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
            'casting',
        ];
    }
}
