<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\PostFeedRequest;
use App\Http\Resources\FeedMessageResource;
use App\Models\FeedMessage;
use App\Models\Hashtag;
use App\Models\User;
use App\Support\FeedRanking;
use App\Support\GlyphCatalog;
use App\Support\TrendingHashtags;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\CursorPaginator;

class FeedController extends Controller
{
    /**
     * Post a new message to the feed.
     *
     * @param PostFeedRequest $request
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function post(PostFeedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $feedMessage = FeedMessage::createFor($user, [
            'parent_id' => $data['parent_id'] ?? null,
            'content' => $request->input('content') ?? $request->input('body'),
            'is_nsfw' => $data['is_nsfw'] ?? false,
            'is_reply' => $data['is_reply'] ?? false,
            'is_reshare' => $data['is_reshare'] ?? false,
            'is_spoiler' => $data['is_spoiler'] ?? false,
            'mentions' => $data['mentions'] ?? [],
            'poll' => $data['poll'] ?? null,
            'audience' => $data['audience'] ?? null,
            'reply_permission' => $data['reply_permission'] ?? null,
        ]);

        if (isset($data['draft_id'])) {
            $user->feedMessageDrafts()->whereKey($data['draft_id'])->delete();
        }

        return JSONResult::success([
            'data' => FeedMessageResource::collection([
                FeedMessage::forResource($user)->findOrFail($feedMessage->id),
            ]),
        ]);
    }

    /**
     * Returns the user's personal feed.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    function home(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $userIDs = $user->following()
            ->pluck(User::TABLE_NAME . '.id')
            ->add($user->id);

        $feed = FeedMessage::noReplies()
            ->notMutedBy($user)
            ->forResource($user)
            ->whereIn('user_id', $userIDs)
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        return $this->paginated($request, $feed);
    }

    /**
     * Returns the global feed.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    function explore(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $feed = FeedMessage::noReplies()
            ->notMutedBy($user)
            ->forResource($user)
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        return $this->paginated($request, $feed);
    }

    /**
     * Returns the feed messages ranked for the user.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    function forYou(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();

        $feed = (new FeedRanking(auth()->user(), true))
            ->paginate(CursorPaginator::resolveCurrentCursor(), $data['limit'] ?? 25, 'cursor');

        return $this->paginated($request, $feed);
    }

    /**
     * Returns the feed messages the user bookmarked.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    function bookmarks(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $feed = $user->bookmarkedFeedMessages()
            ->visibleTo($user)
            ->forResource($user)
            ->orderByPivot('id', 'desc')
            ->cursorPaginate($data['limit'] ?? 25);

        return $this->paginated($request, $feed);
    }

    /**
     * Returns the stickers and custom emoji the user can post.
     *
     * @return JsonResponse
     */
    function glyphs(): JsonResponse
    {
        $user = auth()->user();

        return JSONResult::success([
            'data' => [
                'stickers' => GlyphCatalog::stickersFor($user),
                'emoji' => GlyphCatalog::emojiFor($user),
            ],
        ]);
    }

    /**
     * Returns the hashtags trending in the feed.
     *
     * @return JsonResponse
     */
    function trendingHashtags(): JsonResponse
    {
        return JSONResult::success([
            'data' => array_map(fn (array $hashtag) => [
                'name' => $hashtag['name'],
                'messageCount' => $hashtag['count'],
            ], TrendingHashtags::get()),
        ]);
    }

    /**
     * Returns the feed messages tagged with the given hashtag.
     *
     * @param GetPaginatedRequest $request
     * @param Hashtag             $hashtag
     *
     * @return JsonResponse
     */
    function tag(GetPaginatedRequest $request, Hashtag $hashtag): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $feed = $hashtag->feedMessages()
            ->notMutedBy($user)
            ->forResource($user)
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        return $this->paginated($request, $feed);
    }

    /**
     * Returns the response of a page of feed messages.
     *
     * @param Request         $request
     * @param CursorPaginator $feed
     *
     * @return JsonResponse
     */
    private function paginated(Request $request, CursorPaginator $feed): JsonResponse
    {
        $nextPageURL = str_replace($request->root(), '', $feed->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageResource::collection($feed),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
