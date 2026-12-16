<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;

class TagController extends Controller
{
    /**
     * Returns the requested tags, or a page of every tag.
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
                'data' => TagResource::collection(Tag::whereIn('id', $data['ids'])->get()),
            ]);
        }

        $tags = Tag::orderBy('name')
            ->cursorPaginate(25);
        $nextPageURL = str_replace($request->root(), '', $tags->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => TagResource::collection($tags),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the details of a tag.
     *
     * @param Tag $tag
     *
     * @return JsonResponse
     */
    public function details(Tag $tag): JsonResponse
    {
        return JSONResult::success([
            'data' => TagResource::collection([$tag]),
        ]);
    }
}
