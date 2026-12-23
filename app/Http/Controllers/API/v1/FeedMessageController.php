<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\FeedVoteType;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\FeedMessageUpdateRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\GetSortedPaginatedRequest;
use App\Http\Requests\ReportFeedMessageRequest;
use App\Http\Resources\FeedMessageResource;
use App\Models\FeedMessage;
use App\Models\Report;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Throwable;

class FeedMessageController extends Controller
{
    /**
     * Get the feed message details.
     *
     * @param FeedMessage $feedMessage
     *
     * @return JsonResponse
     */
    function details(FeedMessage $feedMessage): JsonResponse
    {
        $authUser = auth()->user();
        $reactionsLoader = FeedMessage::reactionsLoader($authUser);

        $feedMessage->load(array_filter([
            'user' => fn($query) => $this->eagerLoadUser($query),
            'reactions' => $reactionsLoader,
            'parentMessage' => function ($query) use ($reactionsLoader, $authUser) {
                $query->with(array_filter([
                    'user' => fn($query) => $this->eagerLoadUser($query),
                    'reactions' => $reactionsLoader,
                ]))
                    ->when($authUser, $this->authReShareState());
            }
        ]));

        if ($authUser !== null) {
            $feedMessage->loadExists(['simpleReShares as isReShared' => function ($query) use ($authUser) {
                $query->where('user_id', '=', $authUser->id);
            }])
                ->loadMax(['simpleReShares as my_reshare_id' => function ($query) use ($authUser) {
                    $query->where('user_id', '=', $authUser->id);
                }], 'id');
        }

        return JSONResult::success([
            'data' => FeedMessageResource::collection([$feedMessage])
        ]);
    }

    /**
     * Update a feed message's details.
     *
     * @param FeedMessageUpdateRequest $request
     * @param FeedMessage              $feedMessage
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    function update(FeedMessageUpdateRequest $request, FeedMessage $feedMessage): JsonResponse
    {
        $data = $request->validated();

        $feedMessage->mentionCandidates = $data['mentions'] ?? [];
        $feedMessage->update([
            'content' => $request->input('content') ?? $request->input('body'),
            'is_nsfw' => $data['is_nsfw'],
            'is_spoiler' => $data['is_spoiler']
        ]);

        // Show successful response
        return JSONResult::success([
            'data' => [
                'content' => $feedMessage->content,
                'contentHTML' => $feedMessage->content_html,
                'contentMarkdown' => $feedMessage->content_markdown,
                'isNSFW' => (bool) $data['is_nsfw'],
                'isSpoiler' => (bool) $data['is_spoiler']
            ]
        ]);
    }

    /**
     * Get the replies of the feed message.
     *
     * @param GetPaginatedRequest $request
     * @param FeedMessage         $feedMessage
     *
     * @return JsonResponse
     */
    function replies(GetPaginatedRequest $request, FeedMessage $feedMessage): JsonResponse
    {
        $data = $request->validated();
        $authUser = auth()->user();
        $reactionsLoader = FeedMessage::reactionsLoader($authUser);

        $feedMessageReplies = $feedMessage->replies()
            ->with(array_filter([
                'user' => fn($query) => $this->eagerLoadUser($query),
                'reactions' => $reactionsLoader,
                'parentMessage' => function ($query) use ($reactionsLoader, $authUser) {
                    $query->with(array_filter([
                        'user' => fn($query) => $this->eagerLoadUser($query),
                        'reactions' => $reactionsLoader,
                    ]))
                        ->when($authUser, $this->authReShareState());
                }
            ]))
            ->when($authUser, $this->authReShareState())
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $feedMessageReplies->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageResource::collection($feedMessageReplies),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Get the quote re-shares of the feed message.
     *
     * @param GetSortedPaginatedRequest $request
     * @param FeedMessage               $feedMessage
     *
     * @return JsonResponse
     */
    function quotes(GetSortedPaginatedRequest $request, FeedMessage $feedMessage): JsonResponse
    {
        return $this->paginatedReShares($request, $feedMessage->quoteReShares());
    }

    /**
     * Get the simple re-shares of the feed message.
     *
     * @param GetSortedPaginatedRequest $request
     * @param FeedMessage               $feedMessage
     *
     * @return JsonResponse
     */
    function reShares(GetSortedPaginatedRequest $request, FeedMessage $feedMessage): JsonResponse
    {
        return $this->paginatedReShares($request, $feedMessage->simpleReShares());
    }

    /**
     * Get the paginated re-shares of the feed message.
     *
     * @param GetSortedPaginatedRequest $request
     * @param HasMany                   $reShares
     *
     * @return JsonResponse
     */
    private function paginatedReShares(GetSortedPaginatedRequest $request, HasMany $reShares): JsonResponse
    {
        $data = $request->validated();
        $sort = $data['sort'] ?? 'recent';
        $authUser = auth()->user();
        $reactionsLoader = FeedMessage::reactionsLoader($authUser);

        $query = $reShares
            ->with(array_filter([
                'user' => fn($query) => $this->eagerLoadUser($query),
                'reactions' => $reactionsLoader,
                'parentMessage' => function ($query) use ($reactionsLoader, $authUser) {
                    $query->with(array_filter([
                        'user' => fn($query) => $this->eagerLoadUser($query),
                        'reactions' => $reactionsLoader,
                    ]))
                        ->when($authUser, $this->authReShareState());
                }
            ]))
            ->when($authUser, $this->authReShareState());

        match ($sort) {
            'top' => $query->orderByDesc('ranking_score')->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };

        $paginator = $query->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $paginator->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageResource::collection($paginator),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns the closure for eager loading the auth user's re-share state.
     *
     * @return callable
     */
    private function authReShareState(): callable
    {
        return function ($query, $user) {
            $query
                ->withExists(['simpleReShares as isReShared' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }])
                ->withMax(['simpleReShares as my_reshare_id' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }], 'id');
        };
    }

    /**
     * The closure for eager loading user relations on feed messages.
     *
     * @param BelongsTo $belongsTo
     */
    private function eagerLoadUser(BelongsTo $belongsTo)
    {
        $belongsTo->withProfileEagerLoad(auth()->user());
    }

    /**
     * Heart a feed message.
     *
     * @param FeedMessage $feedMessage
     *
     * @return JsonResponse
     */
    function heart(FeedMessage $feedMessage): JsonResponse
    {
        // Get the authenticated user
        $user = auth()->user();

        // Check if engagement must be blocked
        $feedMessage->loadMissing('user');

        if (!$user->canInteractWith($feedMessage->user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        // Get the vote
        $voteAction = $user->toggleHeart($feedMessage);

        // Show successful response
        return JSONResult::success([
            'data' => [
                'isHearted' => $voteAction == FeedVoteType::Heart
            ]
        ]);
    }

    /**
     * Pin a feed message to profile.
     *
     * @param FeedMessage $feedMessage
     *
     * @return JsonResponse
     *
     * @throws Throwable
     */
    function pin(FeedMessage $feedMessage): JsonResponse
    {
        // Get the authenticated user
        $user = auth()->user();

        // Get the vote
        $pinAction = $user->togglePin($feedMessage);

        // Show successful response
        return JSONResult::success([
            'data' => [
                'isPinned' => $pinAction
            ]
        ]);
    }

    /**
     * File a report against the feed message.
     *
     * @param ReportFeedMessageRequest $request
     * @param FeedMessage              $feedMessage
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function report(ReportFeedMessageRequest $request, FeedMessage $feedMessage): JsonResponse
    {
        $user = auth()->user();

        if ((int) $feedMessage->user_id === $user->id) {
            throw new AuthorizationException(__('Reporting your own message is not allowed.'));
        }

        $data = $request->validated();
        $alreadyReported = Report::where('reportable_type', '=', $feedMessage->getMorphClass())
            ->where('reportable_id', '=', $feedMessage->getKey())
            ->where('user_id', '=', $user->id)
            ->exists();

        if ($alreadyReported) {
            return JSONResult::success();
        }

        Report::create([
            'reportable_type' => $feedMessage->getMorphClass(),
            'reportable_id' => $feedMessage->getKey(),
            'user_id' => $user->id,
            'reason_key' => $data['reason_key'],
            'details' => $data['details'] ?? null,
        ]);

        return JSONResult::success();
    }

    /**
     * Deletes the authenticated user's feed message.
     *
     * @param FeedMessage $feedMessage
     *
     * @return JsonResponse
     */
    public function delete(FeedMessage $feedMessage): JsonResponse
    {
        // Delete the feed message
        $feedMessage->delete();

        return JSONResult::success();
    }
}
