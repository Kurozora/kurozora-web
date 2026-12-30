<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\FeedVoteType;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\ReportPostRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Report;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    /**
     * Returns the replies to a comment, oldest first.
     *
     * @param GetPaginatedRequest $request
     * @param Comment             $comment
     *
     * @return JsonResponse
     */
    public function replies(GetPaginatedRequest $request, Comment $comment): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $replies = $comment->replies()
            ->visibleTo($user)
            ->forResource($user)
            ->orderBy('id')
            ->cursorPaginate($data['limit'] ?? 25)
            ->appends($data);

        $nextPageURL = str_replace($request->root(), '', $replies->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => CommentResource::collection($replies),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Hearts a comment, or takes the heart back.
     *
     * @param Comment $comment
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function heart(Comment $comment): JsonResponse
    {
        $user = auth()->user();

        if (!$user->canInteractWith($comment->user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        return JSONResult::success([
            'data' => [
                'isHearted' => $user->toggleHeart($comment) == FeedVoteType::Heart
            ]
        ]);
    }

    /**
     * Files a report against a comment.
     *
     * @param ReportPostRequest $request
     * @param Comment           $comment
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function report(ReportPostRequest $request, Comment $comment): JsonResponse
    {
        $user = auth()->user();

        if ((int) $comment->user_id === $user->id) {
            throw new AuthorizationException(__('Reporting your own comment is not allowed.'));
        }

        $data = $request->validated();
        Report::file($user, $comment, $data['reason_key'], $data['details'] ?? null);

        return JSONResult::success();
    }

    /**
     * Deletes a comment and its replies.
     *
     * @param Comment $comment
     *
     * @return JsonResponse
     */
    public function delete(Comment $comment): JsonResponse
    {
        $comment->delete();

        return JSONResult::success();
    }
}
