<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\FeedVoteType;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\FeedMessageUpdateRequest;
use App\Http\Requests\GetFeedMessageRepliesRequest;
use App\Http\Requests\GetSortedPaginatedRequest;
use App\Http\Requests\RecordFeedMessageViewsRequest;
use App\Http\Requests\ReportFeedMessageRequest;
use App\Http\Requests\VoteFeedPollRequest;
use App\Http\Resources\FeedMessageResource;
use App\Models\FeedMessage;
use App\Models\FeedPoll;
use App\Models\Report;
use App\Support\RelatedFeedMessages;
use App\Support\RelevantReplies;
use App\Support\ReplyThreads;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\CursorPaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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
        return JSONResult::success([
            'data' => FeedMessageResource::collection([
                FeedMessage::forResource(auth()->user())->findOrFail($feedMessage->id),
            ])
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
                ...$feedMessage->glyphAttributes(),
                'isNSFW' => (bool) $data['is_nsfw'],
                'isSpoiler' => (bool) $data['is_spoiler']
            ]
        ]);
    }

    /**
     * Get the replies of the feed message.
     *
     * @param GetFeedMessageRepliesRequest $request
     * @param FeedMessage                  $feedMessage
     *
     * @return JsonResponse
     */
    function replies(GetFeedMessageRepliesRequest $request, FeedMessage $feedMessage): JsonResponse
    {
        $data = $request->validated();
        $authUser = auth()->user();
        $limit = $data['limit'] ?? 25;
        $query = fn () => $feedMessage->replies()
            ->notMutedBy($authUser, false)
            ->forResource($authUser);

        $feedMessageReplies = match ($data['sort'] ?? 'recent') {
            'relevant' => (new RelevantReplies($feedMessage, $authUser, true))
                ->paginate(CursorPaginator::resolveCurrentCursor(), $limit, 'cursor')
                ->appends('sort', 'relevant'),
            'likes' => $query()
                ->orderByDesc('hearts_count')
                ->orderByDesc('id')
                ->cursorPaginate($limit)
                ->appends('sort', 'likes'),
            default => $query()
                ->orderByDesc('created_at')
                ->cursorPaginate($limit),
        };

        ReplyThreads::attach($feedMessageReplies->getCollection(), (int) $feedMessage->user_id, $authUser);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $feedMessageReplies->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageResource::collection($feedMessageReplies),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Get the feed messages to discover after the given one.
     *
     * @param FeedMessage $feedMessage
     *
     * @return JsonResponse
     */
    function related(FeedMessage $feedMessage): JsonResponse
    {
        return JSONResult::success([
            'data' => FeedMessageResource::collection(RelatedFeedMessages::get($feedMessage, auth()->user())),
            'next' => null,
        ]);
    }

    /**
     * Count the views of the feed messages.
     *
     * @param RecordFeedMessageViewsRequest $request
     *
     * @return JsonResponse
     */
    function recordViews(RecordFeedMessageViewsRequest $request): JsonResponse
    {
        FeedMessage::recordViews($request->validated('ids'), $request->ip());

        return JSONResult::success();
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
        $query = $reShares->forResource(auth()->user());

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
     * Bookmark a feed message.
     *
     * @param FeedMessage $feedMessage
     *
     * @return JsonResponse
     */
    function bookmark(FeedMessage $feedMessage): JsonResponse
    {
        return JSONResult::success([
            'data' => [
                'isBookmarked' => auth()->user()->toggleBookmark($feedMessage),
            ]
        ]);
    }

    /**
     * Mute the conversation of a feed message.
     *
     * @param FeedMessage $feedMessage
     *
     * @return JsonResponse
     */
    function mute(FeedMessage $feedMessage): JsonResponse
    {
        $user = auth()->user();
        $isMuted = !$user->hasMutedConversation($feedMessage);
        $user->setConversationMuted($feedMessage, $isMuted);

        return JSONResult::success([
            'data' => [
                'isMuted' => $isMuted,
            ]
        ]);
    }

    /**
     * Vote in the poll of a feed message.
     *
     * @param VoteFeedPollRequest $request
     * @param FeedMessage         $feedMessage
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    function vote(VoteFeedPollRequest $request, FeedMessage $feedMessage): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $feedMessage->load(['user', 'poll']);

        if ($feedMessage->poll === null) {
            throw new NotFoundHttpException(__('This message doesn’t have a poll.'));
        }

        if (!$user->canInteractWith($feedMessage->user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        if (!$feedMessage->poll->vote($user, $data['option_id'])) {
            throw new ConflictHttpException(__('This poll can’t take your vote.'));
        }

        $feedMessage->poll->load(FeedPoll::resultEagerLoads($user));

        return JSONResult::success([
            'data' => $feedMessage->poll->resultsFor($user),
        ]);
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
