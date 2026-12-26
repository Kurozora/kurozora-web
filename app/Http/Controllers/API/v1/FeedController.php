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
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;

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
        $reactionsLoader = FeedMessage::reactionsLoader($user);

        $feedMessage = FeedMessage::createFor($user, [
            'parent_id' => $data['parent_id'] ?? null,
            'content' => $request->input('content') ?? $request->input('body'),
            'is_nsfw' => $data['is_nsfw'] ?? false,
            'is_reply' => $data['is_reply'] ?? false,
            'is_reshare' => $data['is_reshare'] ?? false,
            'is_spoiler' => $data['is_spoiler'] ?? false,
            'mentions' => $data['mentions'] ?? [],
        ]);

        $feedMessage->load(array_filter([
            'user' => fn($query) => $this->eagerLoadUser($query),
            'reactions' => $reactionsLoader,
            'parentMessage' => function ($query) use ($reactionsLoader, $user) {
                $query->with(array_filter([
                    'user' => fn($query) => $this->eagerLoadUser($query),
                    'reactions' => $reactionsLoader,
                ]))
                    ->when($user, $this->authReShareState());
            }
        ]));

        return JSONResult::success([
            'data' => FeedMessageResource::collection([$feedMessage]),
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
     * Returns the user's personal feed.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    function home(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Get the auth user
        $user = auth()->user();
        $reactionsLoader = FeedMessage::reactionsLoader($user);

        $userIDs = $user->following()
            ->pluck(User::TABLE_NAME . '.id')
            ->add($user->id);

        $feed = FeedMessage::noReplies()
            ->with(array_filter([
                'user' => fn($query) => $this->eagerLoadUser($query),
                'reactions' => $reactionsLoader,
                'parentMessage' => function ($query) use ($reactionsLoader, $user) {
                    $query->with(array_filter([
                        'user' => fn($query) => $this->eagerLoadUser($query),
                        'reactions' => $reactionsLoader,
                    ]))
                        ->when($user, $this->authReShareState());
                }
            ]))
            ->when($user, $this->authReShareState())
            ->whereIn('user_id', $userIDs)
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $feed->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageResource::collection($feed),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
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
        $reactionsLoader = FeedMessage::reactionsLoader($user);

        $feed = FeedMessage::noReplies()
            ->with(array_filter([
                'user' => fn($query) => $this->eagerLoadUser($query),
                'reactions' => $reactionsLoader,
                'parentMessage' => function ($query) use ($reactionsLoader, $user) {
                    $query->with(array_filter([
                        'user' => fn($query) => $this->eagerLoadUser($query),
                        'reactions' => $reactionsLoader,
                    ]))
                        ->when($user, $this->authReShareState());
                }
            ]))
            ->when($user, $this->authReShareState())
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $feed->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageResource::collection($feed),
            'next' => empty($nextPageURL) ? null : $nextPageURL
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
        $reactionsLoader = FeedMessage::reactionsLoader($user);

        $feed = $hashtag->feedMessages()
            ->with(array_filter([
                'user' => fn($query) => $this->eagerLoadUser($query),
                'reactions' => $reactionsLoader,
                'parentMessage' => function ($query) use ($reactionsLoader, $user) {
                    $query->with(array_filter([
                        'user' => fn($query) => $this->eagerLoadUser($query),
                        'reactions' => $reactionsLoader,
                    ]))
                        ->when($user, $this->authReShareState());
                }
            ]))
            ->when($user, $this->authReShareState())
            ->orderByDesc('created_at')
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $feed->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => FeedMessageResource::collection($feed),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }
}
