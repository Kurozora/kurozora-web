<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\MentionableType;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetBoardTitlesRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\GetPollReleasesRequest;
use App\Http\Requests\GetSpoilerSubjectsRequest;
use App\Http\Requests\PostFeedRequest;
use App\Http\Resources\PostResource;
use App\Models\Hashtag;
use App\Models\Post;
use App\Models\PostBoard;
use App\Models\User;
use App\Support\FeedRanking;
use App\Support\GlyphCatalog;
use App\Support\PollRelease;
use App\Support\PostThreads;
use App\Support\SpoilerSubjects;
use App\Support\TrendingHashtags;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\CursorPaginator;

class FeedController extends Controller
{
    /**
     * Adds a new post to the feed.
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

        $posts = Post::createThread($user, [
            'parent_id' => $data['parent_id'] ?? null,
            'content' => $request->input('content') ?? $request->input('body'),
            'is_nsfw' => $data['is_nsfw'] ?? false,
            'is_reply' => $data['is_reply'] ?? false,
            'is_repost' => $data['is_repost'] ?? false,
            'is_spoiler' => $data['is_spoiler'] ?? false,
            'mentions' => $data['mentions'] ?? [],
            'poll' => $data['poll'] ?? null,
            'card' => $data['card'] ?? null,
            'board' => $data['board'] ?? null,
            'recap' => $data['recap'] ?? null,
            'audience' => $data['audience'] ?? null,
            'reply_permission' => $data['reply_permission'] ?? null,
            'spoiler' => $data['spoiler'] ?? null,
        ], $data['thread'] ?? []);

        if (isset($data['draft_id'])) {
            $user->postDrafts()->whereKey($data['draft_id'])->delete();
        }

        $post = Post::forResource($user)->findOrFail($posts[0]->id);
        PostThreads::attachAll($post, $user, true);

        return JSONResult::success([
            'data' => PostResource::collection([$post]),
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

        $feed = Post::noReplies()
            ->notMutedBy($user)
            ->forResource($user)
            ->whereIn('user_id', $userIDs)
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        return $this->paginatedThreads($request, $feed);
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

        $feed = Post::noReplies()
            ->notMutedBy($user)
            ->forResource($user)
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        return $this->paginatedThreads($request, $feed);
    }

    /**
     * Returns the posts ranked for the user.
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
     * Returns the posts the user bookmarked.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    function bookmarks(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $feed = $user->bookmarkedPosts()
            ->visibleTo($user)
            ->forResource($user)
            ->orderByPivot('id', 'desc')
            ->cursorPaginate($data['limit'] ?? 25);

        return $this->paginated($request, $feed);
    }

    /**
     * Returns the posts the user liked.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    function likes(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $feed = $user->likedPosts()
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
     * Returns the titles and episodes the user can mark as spoiled.
     *
     * @param GetSpoilerSubjectsRequest $request
     *
     * @return JsonResponse
     */
    function spoilers(GetSpoilerSubjectsRequest $request): JsonResponse
    {
        $data = $request->validated();

        return JSONResult::success([
            'data' => SpoilerSubjects::suggestions(auth()->user(), $data['query'] ?? '', $data['anime_id'] ?? null),
        ]);
    }

    /**
     * Returns the releases that can close a poll.
     *
     * @param GetPollReleasesRequest $request
     *
     * @return JsonResponse
     */
    function pollReleases(GetPollReleasesRequest $request): JsonResponse
    {
        return JSONResult::success([
            'data' => PollRelease::suggestions(auth()->user(), $request->validated('query') ?? ''),
        ]);
    }

    /**
     * Returns the titles in the user's library that can go on a board.
     *
     * @param GetBoardTitlesRequest $request
     *
     * @return JsonResponse
     */
    function boardTitles(GetBoardTitlesRequest $request): JsonResponse
    {
        return JSONResult::success([
            'data' => PostBoard::suggestions(auth()->user(), MentionableType::fromWireKey($request->validated('type'))),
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
                'postCount' => $hashtag['count'],
            ], TrendingHashtags::get()),
        ]);
    }

    /**
     * Returns the posts tagged with the given hashtag.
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

        $feed = $hashtag->posts()
            ->notMutedBy($user)
            ->forResource($user)
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        return $this->paginated($request, $feed);
    }

    /**
     * Returns the response of a page of posts with their threads.
     *
     * @param Request         $request
     * @param CursorPaginator $feed
     *
     * @return JsonResponse
     */
    private function paginatedThreads(Request $request, CursorPaginator $feed): JsonResponse
    {
        PostThreads::attach($feed->getCollection(), auth()->user(), true);

        return $this->paginated($request, $feed);
    }

    /**
     * Returns the response of a page of posts.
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
            'data' => PostResource::collection($feed),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
