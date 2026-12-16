<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Resources\ToolResource;
use App\Models\Tool;
use Illuminate\Http\JsonResponse;

class ToolController extends Controller
{
    /**
     * Returns the requested engines, or a page of every engine.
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
                'data' => ToolResource::collection(Tool::whereIn('id', $data['ids'])->get()),
            ]);
        }

        $tools = Tool::orderBy('name')
            ->cursorPaginate(25);
        $nextPageURL = str_replace($request->root(), '', $tools->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => ToolResource::collection($tools),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the details of an engine.
     *
     * @param Tool $tool
     *
     * @return JsonResponse
     */
    public function details(Tool $tool): JsonResponse
    {
        return JSONResult::success([
            'data' => ToolResource::collection([$tool]),
        ]);
    }
}
