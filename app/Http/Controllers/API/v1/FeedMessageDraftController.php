<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetFeedMessageDraftsRequest;
use App\Http\Requests\SaveFeedMessageDraftRequest;
use App\Http\Resources\FeedMessageDraftResource;
use App\Models\FeedMessageDraft;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class FeedMessageDraftController extends Controller
{
    /**
     * Returns the user's drafts or scheduled posts.
     *
     * @param GetFeedMessageDraftsRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetFeedMessageDraftsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $drafts = $user->feedMessageDrafts()
            ->with(['parentMessage' => fn ($query) => $query->forResource($user, 0)])
            ->scheduled((bool) ($data['is_scheduled'] ?? false))
            ->cursorPaginate($data['limit'] ?? 25)
            ->withQueryString();

        $nextPageURL = str_replace($request->root(), '', $drafts->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageDraftResource::collection($drafts),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Saves a new draft or scheduled post.
     *
     * @param SaveFeedMessageDraftRequest $request
     *
     * @return JsonResponse
     */
    public function create(SaveFeedMessageDraftRequest $request): JsonResponse
    {
        $draft = FeedMessageDraft::keep(auth()->user(), $request->validated());

        if ($draft === null) {
            throw new ConflictHttpException(__('You can keep up to :x drafts and scheduled posts.', ['x' => FeedMessageDraft::MAX_DRAFTS_PER_USER]));
        }

        return $this->draftResponse($draft);
    }

    /**
     * Replaces a draft or scheduled post.
     *
     * @param SaveFeedMessageDraftRequest $request
     * @param FeedMessageDraft            $feedMessageDraft
     *
     * @return JsonResponse
     */
    public function update(SaveFeedMessageDraftRequest $request, FeedMessageDraft $feedMessageDraft): JsonResponse
    {
        return $this->draftResponse(FeedMessageDraft::keep(auth()->user(), $request->validated(), $feedMessageDraft));
    }

    /**
     * Deletes a draft or scheduled post.
     *
     * @param FeedMessageDraft $feedMessageDraft
     *
     * @return JsonResponse
     */
    public function delete(FeedMessageDraft $feedMessageDraft): JsonResponse
    {
        $feedMessageDraft->delete();

        return JSONResult::success();
    }

    /**
     * Returns the response of a single draft.
     *
     * @param FeedMessageDraft $draft
     *
     * @return JsonResponse
     */
    private function draftResponse(FeedMessageDraft $draft): JsonResponse
    {
        $user = auth()->user();
        $draft->load(['parentMessage' => fn ($query) => $query->forResource($user, 0)]);

        return JSONResult::success([
            'data' => FeedMessageDraftResource::collection([$draft]),
        ]);
    }
}
