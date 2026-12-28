<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\FeedVoteType;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPostRepliesRequest;
use App\Http\Requests\GetSortedPaginatedRequest;
use App\Http\Requests\PostUpdateRequest;
use App\Http\Requests\RecordPostViewsRequest;
use App\Http\Requests\ReportPostRequest;
use App\Http\Requests\VotePostPollRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\PostPoll;
use App\Models\Report;
use App\Support\PostThreads;
use App\Support\RelatedPosts;
use App\Support\RelevantReplies;
use App\Support\ReplyThreads;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\CursorPaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class PostController extends Controller
{
    /**
     * Get the post details.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    function details(Post $post): JsonResponse
    {
        $user = auth()->user();
        $post = Post::forResource($user)->findOrFail($post->id);
        PostThreads::attachAll($post, $user, true);

        return JSONResult::success([
            'data' => PostResource::collection([$post])
        ]);
    }

    /**
     * Update a post's details.
     *
     * @param PostUpdateRequest $request
     * @param Post              $post
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    function update(PostUpdateRequest $request, Post $post): JsonResponse
    {
        $data = $request->validated();

        $post->mentionCandidates = $data['mentions'] ?? [];
        $post->update([
            'content' => $request->input('content') ?? $request->input('body'),
            'is_nsfw' => $data['is_nsfw'],
            'is_spoiler' => $data['is_spoiler']
        ]);

        // Show successful response
        return JSONResult::success([
            'data' => [
                'content' => $post->content,
                'contentHTML' => $post->content_html,
                'contentMarkdown' => $post->content_markdown,
                ...$post->glyphAttributes(),
                'isNSFW' => (bool) $data['is_nsfw'],
                'isSpoiler' => (bool) $data['is_spoiler']
            ]
        ]);
    }

    /**
     * Get the replies of the post.
     *
     * @param GetPostRepliesRequest $request
     * @param Post                  $post
     *
     * @return JsonResponse
     */
    function replies(GetPostRepliesRequest $request, Post $post): JsonResponse
    {
        $data = $request->validated();
        $authUser = auth()->user();
        $limit = $data['limit'] ?? 25;
        $query = fn () => $post->replies()
            ->notMutedBy($authUser, false)
            ->forResource($authUser);

        $postReplies = match ($data['sort'] ?? 'recent') {
            'relevant' => (new RelevantReplies($post, $authUser, true))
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

        ReplyThreads::attach($postReplies->getCollection(), (int) $post->user_id, $authUser);
        PostThreads::attach($postReplies->getCollection(), $authUser, true);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $postReplies->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => PostResource::collection($postReplies),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Get the posts to discover after the given one.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    function related(Post $post): JsonResponse
    {
        return JSONResult::success([
            'data' => PostResource::collection(RelatedPosts::get($post, auth()->user())),
            'next' => null,
        ]);
    }

    /**
     * Count the views of the posts.
     *
     * @param RecordPostViewsRequest $request
     *
     * @return JsonResponse
     */
    function recordViews(RecordPostViewsRequest $request): JsonResponse
    {
        Post::recordViews($request->validated('ids'), $request->ip());

        return JSONResult::success();
    }

    /**
     * Get the quote reposts of the post.
     *
     * @param GetSortedPaginatedRequest $request
     * @param Post                      $post
     *
     * @return JsonResponse
     */
    function quotes(GetSortedPaginatedRequest $request, Post $post): JsonResponse
    {
        return $this->paginatedReposts($request, $post->quoteReposts());
    }

    /**
     * Get the simple reposts of the post.
     *
     * @param GetSortedPaginatedRequest $request
     * @param Post                      $post
     *
     * @return JsonResponse
     */
    function reposts(GetSortedPaginatedRequest $request, Post $post): JsonResponse
    {
        return $this->paginatedReposts($request, $post->simpleReposts());
    }

    /**
     * Get the paginated reposts of the post.
     *
     * @param GetSortedPaginatedRequest $request
     * @param HasMany                   $reposts
     *
     * @return JsonResponse
     */
    private function paginatedReposts(GetSortedPaginatedRequest $request, HasMany $reposts): JsonResponse
    {
        $data = $request->validated();
        $sort = $data['sort'] ?? 'recent';
        $query = $reposts->forResource(auth()->user());

        match ($sort) {
            'top' => $query->orderByDesc('ranking_score')->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };

        $paginator = $query->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $paginator->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => PostResource::collection($paginator),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Bookmark a post.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    function bookmark(Post $post): JsonResponse
    {
        return JSONResult::success([
            'data' => [
                'isBookmarked' => auth()->user()->toggleBookmark($post),
            ]
        ]);
    }

    /**
     * Mute the conversation of a post.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    function mute(Post $post): JsonResponse
    {
        $user = auth()->user();
        $isMuted = !$user->hasMutedConversation($post);
        $user->setConversationMuted($post, $isMuted);

        return JSONResult::success([
            'data' => [
                'isMuted' => $isMuted,
            ]
        ]);
    }

    /**
     * Vote in the poll of a post.
     *
     * @param VotePostPollRequest $request
     * @param Post                $post
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    function vote(VotePostPollRequest $request, Post $post): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $post->load(['user', 'poll']);

        if ($post->poll === null) {
            throw new NotFoundHttpException(__('This post doesn’t have a poll.'));
        }

        if (!$user->canInteractWith($post->user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        if (!$post->poll->vote($user, $data['option_id'])) {
            throw new ConflictHttpException(__('This poll can’t take your vote.'));
        }

        $post->poll->load(PostPoll::resultEagerLoads($user));

        return JSONResult::success([
            'data' => $post->poll->resultsFor($user),
        ]);
    }

    /**
     * Heart a post.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    function heart(Post $post): JsonResponse
    {
        // Get the authenticated user
        $user = auth()->user();

        // Check if engagement must be blocked
        $post->loadMissing('user');

        if (!$user->canInteractWith($post->user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        // Get the vote
        $voteAction = $user->toggleHeart($post);

        // Show successful response
        return JSONResult::success([
            'data' => [
                'isHearted' => $voteAction == FeedVoteType::Heart
            ]
        ]);
    }

    /**
     * Pin a post to profile.
     *
     * @param Post $post
     *
     * @return JsonResponse
     *
     * @throws Throwable
     */
    function pin(Post $post): JsonResponse
    {
        // Get the authenticated user
        $user = auth()->user();

        // Get the vote
        $pinAction = $user->togglePin($post);

        // Show successful response
        return JSONResult::success([
            'data' => [
                'isPinned' => $pinAction
            ]
        ]);
    }

    /**
     * Add a post to the highlights on the profile or remove it from them.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    public function highlight(Post $post): JsonResponse
    {
        return JSONResult::success([
            'data' => [
                'isHighlighted' => auth()->user()->toggleHighlight($post)
            ]
        ]);
    }

    /**
     * File a report against the post.
     *
     * @param ReportPostRequest $request
     * @param Post              $post
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function report(ReportPostRequest $request, Post $post): JsonResponse
    {
        $user = auth()->user();

        if ((int) $post->user_id === $user->id) {
            throw new AuthorizationException(__('Reporting your own post is not allowed.'));
        }

        $data = $request->validated();
        $alreadyReported = Report::where('reportable_type', '=', $post->getMorphClass())
            ->where('reportable_id', '=', $post->getKey())
            ->where('user_id', '=', $user->id)
            ->exists();

        if ($alreadyReported) {
            return JSONResult::success();
        }

        Report::create([
            'reportable_type' => $post->getMorphClass(),
            'reportable_id' => $post->getKey(),
            'user_id' => $user->id,
            'reason_key' => $data['reason_key'],
            'details' => $data['details'] ?? null,
        ]);

        return JSONResult::success();
    }

    /**
     * Deletes the authenticated user's post.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    public function delete(Post $post): JsonResponse
    {
        // Delete the post
        $post->delete();

        return JSONResult::success();
    }
}
