<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPostDraftsRequest;
use App\Http\Requests\SavePostDraftRequest;
use App\Http\Resources\PostDraftResource;
use App\Models\PostDraft;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PostDraftController extends Controller
{
    /**
     * Returns the user's drafts or scheduled posts.
     *
     * @param GetPostDraftsRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetPostDraftsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $drafts = $user->postDrafts()
            ->with(['parentPost' => fn ($query) => $query->forResource($user, 0)])
            ->scheduled((bool) ($data['is_scheduled'] ?? false))
            ->cursorPaginate($data['limit'] ?? 25)
            ->withQueryString();

        $nextPageURL = str_replace($request->root(), '', $drafts->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => PostDraftResource::collection($drafts),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Saves a new draft or scheduled post.
     *
     * @param SavePostDraftRequest $request
     *
     * @return JsonResponse
     */
    public function create(SavePostDraftRequest $request): JsonResponse
    {
        $draft = PostDraft::keep(auth()->user(), $request->validated());

        if ($draft === null) {
            throw new ConflictHttpException(__('You can keep up to :x drafts and scheduled posts.', ['x' => PostDraft::MAX_DRAFTS_PER_USER]));
        }

        return $this->draftResponse($draft);
    }

    /**
     * Replaces a draft or scheduled post.
     *
     * @param SavePostDraftRequest $request
     * @param PostDraft            $postDraft
     *
     * @return JsonResponse
     */
    public function update(SavePostDraftRequest $request, PostDraft $postDraft): JsonResponse
    {
        return $this->draftResponse(PostDraft::keep(auth()->user(), $request->validated(), $postDraft));
    }

    /**
     * Deletes a draft or scheduled post.
     *
     * @param PostDraft $postDraft
     *
     * @return JsonResponse
     */
    public function delete(PostDraft $postDraft): JsonResponse
    {
        $postDraft->delete();

        return JSONResult::success();
    }

    /**
     * Returns the response of a single draft.
     *
     * @param PostDraft $draft
     *
     * @return JsonResponse
     */
    private function draftResponse(PostDraft $draft): JsonResponse
    {
        $user = auth()->user();
        $draft->load(['parentPost' => fn ($query) => $query->forResource($user, 0)]);

        return JSONResult::success([
            'data' => PostDraftResource::collection([$draft]),
        ]);
    }
}
