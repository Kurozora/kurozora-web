<?php

namespace App\Http\Controllers\API\v1;

use App\Contracts\DeletesUsers;
use App\Enums\InCommonSection;
use App\Enums\RatingComparison;
use App\Enums\ReviewKind;
use App\Events\ModelViewed;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteUserRequest;
use App\Http\Requests\GetInCommonRequest;
use App\Http\Requests\GetUserIndexRequest;
use App\Http\Requests\GetUserPostsRequest;
use App\Http\Requests\GetUserReviewsRequest;
use App\Http\Requests\ResetPassword;
use App\Http\Resources\InCommonResource;
use App\Http\Resources\MediaRatingResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\ProfileShowcaseResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserResourceIdentity;
use App\Models\LiveAction;
use App\Models\MediaRating;
use App\Models\User;
use App\Services\ProfileShowcaseService;
use App\Services\TasteMatchService;
use App\Support\ClientKinds;
use App\Support\PostThreads;
use App\Traits\Controller\WithStateVersionETag;
use BenSampo\Enum\Exceptions\InvalidEnumKeyException;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Password;

class UserController extends Controller
{
    use WithStateVersionETag;

    /**
     * Return the user index.
     *
     * @param GetUserIndexRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetUserIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (isset($data['ids'])) {
            return $this->views($request);
        }

        $authUser = auth()->user();

        $users = User::visibleTo($authUser)
            ->withCount(['followers'])
            ->sortViaRequest($request)
            ->orderBy('id')
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $users->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => UserResourceIdentity::collection($users),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the profile details for a user
     *
     * @param Request $request
     * @param User    $user
     *
     * @return JsonResponse
     */
    public function profile(Request $request, User $user): JsonResponse
    {
        // Call the ModelViewed event
        ModelViewed::dispatch($user, $request->ip());

        $user->loadProfileEagerLoad(auth()->user())
            ->loadMissing('settings');
        $user->setAttribute('hasHighlights', $user->hasHighlightsFor(auth()->user()));

        // Show profile response
        return JSONResult::success([
            'data' => UserResource::collection([$user])
        ]);
    }

    /**
     * Returns the showcase of a user's profile.
     *
     * @param User $user
     *
     * @return JsonResponse
     */
    public function showcase(User $user): JsonResponse
    {
        return JSONResult::success([
            'data' => ProfileShowcaseResource::collection([
                new ProfileShowcaseService($user, auth()->user())
            ])
        ]);
    }

    /**
     * Returns what the authenticated user has in common with a user.
     *
     * @param GetInCommonRequest $request
     * @param User               $user
     *
     * @return JsonResponse
     */
    public function inCommon(GetInCommonRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();
        $tasteMatch = TasteMatchService::between($user, $request->user());
        $nextPageURL = null;

        if (!$tasteMatch->hasMatch()) {
            $sections = collect();
        } elseif (isset($data['section'])) {
            $section = InCommonSection::fromValue((int) $data['section']);
            $comparison = isset($data['comparison']) ? RatingComparison::fromValue((int) $data['comparison']) : null;
            $rows = $tasteMatch->search($section, $tasteMatch->criteria($section, $request->searchRequest()));
            $entries = $tasteMatch->paginate($tasteMatch->compared($rows, $comparison), (int) ($data['limit'] ?? 25), (int) ($data['page'] ?? 1))
                ->withPath($request->url())
                ->appends($request->safe()->except('page'));
            $nextPageURL = $entries->nextPageUrl() === null ? null : str_replace($request->root(), '', $entries->nextPageUrl());
            $sections = collect([[
                'section' => $section,
                'entries' => $entries->getCollection(),
                'hasMore' => $entries->hasMorePages(),
                'comparisonCounts' => $tasteMatch->comparisonCounts($rows),
                'years' => $tasteMatch->years($section),
            ]]);
        } else {
            $sections = $tasteMatch->sections();
        }

        return JSONResult::success([
            'data' => [new InCommonResource($tasteMatch, $sections)],
            'next' => $nextPageURL,
        ]);
    }

    /**
     * Returns the profile details for a user
     *
     * @param GetUserIndexRequest $request
     *
     * @return JsonResponse
     */
    public function views(GetUserIndexRequest $request): JsonResponse
    {
        $data = $request->validated();
        $authUser = auth()->user();

        $users = User::whereIn('id', $data['ids'] ?? [])
            ->withProfileEagerLoad($authUser);

        // Show the character details response
        return JSONResult::success([
            'data' => UserResource::collection($users->get()),
        ]);
    }

    /**
     * Returns the profile details for a user
     *
     * @param User $user
     * @return JsonResponse
     */
    public function search(User $user): JsonResponse
    {
        $authUser = auth()->user();

        if ($authUser !== null && !$authUser->canInteractWith($user)) {
            return JSONResult::success([
                'data' => UserResourceIdentity::collection([])
            ]);
        }

        // Show profile response
        return JSONResult::success([
            'data' => UserResourceIdentity::collection([$user])
        ]);
    }

    /**
     * Returns the posts for a user.
     *
     * @param GetUserPostsRequest $request
     * @param User                $user
     *
     * @return JsonResponse
     */
    public function getPosts(GetUserPostsRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();
        $posts = $user->posts()
            ->forProfile($data['filter'] ?? 'all', $data['sort'] ?? 'recent')
            ->forResource(auth()->user())
            ->cursorPaginate($data['limit'] ?? 25)
            ->appends(Arr::only($data, ['filter', 'sort']));

        if (($data['filter'] ?? 'all') !== 'highlights') {
            PostThreads::attach($posts->getCollection(), auth()->user(), true);
        }

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $posts->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => PostResource::collection($posts),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns a list of the user's ratings.
     *
     * @param GetUserReviewsRequest $request
     * @param User                  $user
     *
     * @return JsonResponse
     * @throws InvalidEnumKeyException
     * @throws InvalidEnumMemberException
     */
    public function getRatings(GetUserReviewsRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();

        // Route to the overlay response when `ids` is present.
        if (!empty($data['ids'])) {
            return new MediaRatingController()->overlay($request, $user);
        }

        $limit = (int) ($data['limit'] ?? 25);
        $page = max(1, (int) ($data['page'] ?? 1));
        $offset = isset($data['offset'])
            ? max(0, (int) $data['offset'])
            : ($page - 1) * $limit;
        $kind = isset($data['kind']) ? ReviewKind::fromValue((int) $data['kind']) : null;
        $hasReview = isset($data['has_review']) ? (int) $data['has_review'] : null;
        $rating = isset($data['rating']) ? (float) $data['rating'] : null;

        $fingerprint = [
            'limit' => $limit,
            'offset' => $offset,
            'kind' => $kind?->value,
            'hasReview' => $hasReview,
            'rating' => $rating,
            'sort' => $request->query('sort'),
            'targetUserId' => $user->id,
            'isOwner' => auth()->id() === $user->id,
        ];
        $notModified = $this->returnIfNotModified($request, $user, $fingerprint);
        if ($notModified !== null) {
            return $notModified;
        }
        $etag = $this->stateVersionETag($user, $fingerprint);

        $query = $user->mediaRatings()
            ->addEpisodePublicIdSelect()
            ->withCount('revisions')
            ->with(array_merge([
                'user' => fn($query) => $this->eagerLoadUser($query)
            ], MediaRating::lockupEagerLoads(auth()->user())))
            ->when($kind, fn ($query) => $query->where('model_type', '=', $kind->getMorphClass()))
            ->when(!$kind && !ClientKinds::includesLiveAction(), fn ($query) => $query->where('model_type', '!=', LiveAction::class))
            ->when($hasReview === 1, fn ($query) => $query->whereNotNull('description'))
            ->when($hasReview === 0, fn ($query) => $query->whereNull('description'))
            ->when($rating !== null, function ($query) use ($rating) {
                $query->where('rating', '>=', $rating)
                    ->where('rating', '<', $rating + 0.5);
            })
            ->sortViaRequest($request)
            ->orderBy('created_at', 'desc');

        $mediaRatings = $query->skip($offset)
            ->take($limit + 1)
            ->get();
        $hasMorePages = $mediaRatings->count() > $limit;
        $mediaRatings = $mediaRatings->take($limit);

        $nextPageURL = null;
        if ($hasMorePages) {
            $nextQuery = array_merge($request->query(), [
                'offset' => $offset + $limit,
                'page' => $page + 1,
            ]);
            $nextPageURL = $request->getPathInfo() . '?' . http_build_query($nextQuery);
        }

        return JSONResult::success([
            'data' => MediaRatingResource::collection($mediaRatings),
            'next' => $nextPageURL
        ])->withHeaders($this->stateVersionHeaders($etag, $user));
    }

    /**
     * The closure for eager loading user relations on posts.
     *
     * @param BelongsTo $belongsTo
     */
    private function eagerLoadUser(BelongsTo $belongsTo)
    {
        $belongsTo->withProfileEagerLoad(auth()->user());
    }

    /**
     * Requests a password reset link to be sent to the email address.
     *
     * @param ResetPassword $request
     * @return JsonResponse
     */
    public function resetPassword(ResetPassword $request): JsonResponse
    {
        $data = $request->validated();

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        Password::sendResetLink(['email' => $data['email']]);

        // Show successful response
        return JSONResult::success();
    }

    /**
     * Deletes the user's account permanently.
     *
     * @param DeleteUserRequest $request
     * @param DeletesUsers $deleter
     * @return JsonResponse
     */
    public function delete(DeleteUserRequest $request, DeletesUsers $deleter): JsonResponse
    {
        $authUser = auth()->user();

        // Delete the user and any relevant records
        $deleter->delete($authUser->fresh());

        // Logout the user
        auth()->logout();

        return JSONResult::success();
    }
}
