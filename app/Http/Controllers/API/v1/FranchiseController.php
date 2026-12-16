<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Resources\FranchiseResource;
use App\Models\Franchise;
use Illuminate\Http\JsonResponse;

class FranchiseController extends Controller
{
    /**
     * Returns the requested franchises, or a page of every franchise.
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
                'data' => FranchiseResource::collection(Franchise::whereIn('id', $data['ids'])->get()),
            ]);
        }

        $franchises = Franchise::orderBy('name')
            ->cursorPaginate(25);
        $nextPageURL = str_replace($request->root(), '', $franchises->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FranchiseResource::collection($franchises),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the details of a franchise.
     *
     * @param Franchise $franchise
     *
     * @return JsonResponse
     */
    public function details(Franchise $franchise): JsonResponse
    {
        return JSONResult::success([
            'data' => FranchiseResource::collection([$franchise]),
        ]);
    }
}
