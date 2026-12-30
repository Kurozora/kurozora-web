<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\Language;
use App\Enums\ViewingSource;
use App\Events\ModelViewed;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetCastRequest;
use App\Http\Requests\GetCommentsRequest;
use App\Http\Requests\GetIndexRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\MarkEpisodeAsWatchedRequest;
use App\Http\Requests\PostCommentRequest;
use App\Http\Requests\RateModelRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\EpisodeResource;
use App\Http\Resources\LanguageResource;
use App\Http\Resources\MediaRatingResource;
use App\Http\Resources\MediaRatingResourceIdentity;
use App\Http\Resources\MediaStaffResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\ShowCastResourceIdentity;
use App\Models\Anime;
use App\Models\Comment;
use App\Models\Episode;
use App\Models\MediaRating;
use App\Models\Post;
use App\Scopes\PublicScope;
use App\Services\EpisodeViewingService;
use App\Services\ScrobbleService;
use App\Support\PostThreads;
use App\Traits\Controller\WithCatalogCacheHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class EpisodeController extends Controller
{
    use WithCatalogCacheHeaders;

    /**
     * Returns the information for an episode.
     *
     * @param Request $request
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function details(Request $request, Episode $episode): JsonResponse
    {
        $includeInput = $request->input('include');
        $includes = is_string($includeInput) ? explode(',', $includeInput) : (is_array($includeInput) ? $includeInput : []);
        sort($includes);

        $fingerprint = [
            'kind' => 'episode',
            'publicId' => $episode->public_id,
            'updatedAt' => optional($episode->updated_at)->toIso8601String(),
            'locale' => app()->getLocale(),
            'tvRating' => (int) $request->attributes->get('tvRating', 4),
            'include' => $includes,
        ];

        $notModified = $this->returnIfNotModifiedCatalog($request, $fingerprint);
        if ($notModified !== null) {
            return $notModified;
        }

        // Call the ModelViewed event
        ModelViewed::dispatch($episode, $request->ip());

        $episode->load(['media', 'mediaStat', 'translation', 'videos'])
            ->when(auth()->user(), function ($query, $user) use ($episode) {
                $episode->load(['mediaRatings' => function ($query) use ($user) {
                    $query->where([
                        ['user_id', '=', $user->id],
                    ]);
                }])
                    ->loadExists([
                        'userWatchedEpisodes as isWatched' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id)->completed();
                        }
                    ]);
            });

        // Skeleton in case this logic ever changes.
        // For now both relations are already included,
        // so nothing else needs to be done.
        $includeArray = [];
        if ($includeInput = $request->input('include')) {
            if (is_string($includeInput)) {
                $includeInput = explode(',', $includeInput);
            }
            $includes = array_unique($includeInput);

            foreach ($includes as $include) {
                switch ($include) {
                    case 'show':
                        // Already included.
                    case 'season':
                        // Already included.
                        break;
                }
            }
        }

        $includeArray['anime'] = function ($query) {
            $query->withoutGlobalScopes()
                ->with(['media', 'translation'])
                ->when(auth()->user(), function ($query, $user) {
                    $query->withExists([
                        'library as isTracked' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id);
                        }
                    ]);
                });
        };
        $includeArray['season'] = function ($query) {
            $query->with(['media']);
        };
        $includeArray['previousEpisode'] = function ($query) {
            $query->withoutGlobalScopes()
                ->with(['translation']);
        };
        $includeArray['nextEpisode'] = function ($query) {
            $query->withoutGlobalScopes()
                ->with(['translation']);
        };

        $episode->loadMissing($includeArray);

        return JSONResult::success([
            'data' => EpisodeResource::collection([$episode])
        ])->withHeaders($this->catalogCacheHeaders($request, $fingerprint));
    }

    /**
     * Returns detailed information of requested IDs.
     *
     * @param GetIndexRequest $request
     *
     * @return JsonResponse
     */
    public function views(GetIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $episode = Episode::whereIn('public_id', $data['ids'] ?? []);
        $episode->with(['media', 'mediaStat', 'translation', 'videos'])
            ->when(auth()->user(), function ($query, $user) use ($episode) {
                $episode->with(['mediaRatings' => function ($query) use ($user) {
                    $query->where([
                        ['user_id', '=', $user->id],
                    ]);
                }])
                    ->with(['userWatchedEpisodes' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id)
                            ->with(['provider' => function ($query) {
                                $query->withoutGlobalScope(PublicScope::class);
                            }]);
                    }])
                    ->withExists([
                        'userWatchedEpisodes as isWatched' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id)
                                ->completed();
                        }
                    ]);
            });

        $includeArray = [];
        if ($includeInput = $request->input('include')) {
            if (is_string($includeInput)) {
                $includeInput = explode(',', $includeInput);
            }
            $includes = array_unique($includeInput);

            foreach ($includes as $include) {
                switch ($include) {
                    case 'show':
                        // Already included.
                    case 'season':
                        // Already included.
                        break;
                }
            }
        }

        $includeArray['anime'] = function ($query) {
            $query->withoutGlobalScopes()
                ->with(['media', 'translation'])
                ->when(auth()->user(), function ($query, $user) {
                    $query->withExists([
                        'library as isTracked' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id);
                        }
                    ]);
                });
        };
        $includeArray['season'] = function ($query) {
            $query->with(['media']);
        };
        $includeArray['previousEpisode'] = function ($query) {
            $query->withoutGlobalScopes()
                ->with(['translation']);
        };
        $includeArray['nextEpisode'] = function ($query) {
            $query->withoutGlobalScopes()
                ->with(['translation']);
        };

        $episode->with($includeArray);

        // Show the character details response
        return JSONResult::success([
            'data' => EpisodeResource::collection($episode->get()),
        ]);
    }

    /**
     * Returns the cast of an episode.
     *
     * @param GetCastRequest $request
     * @param Episode        $episode
     *
     * @return JsonResponse
     */
    public function cast(GetCastRequest $request, Episode $episode): JsonResponse
    {
        $data = $request->validated();
        $language = Language::fromCode($data['language'] ?? null);

        $cast = $episode->castIn($language)
            ->cursorPaginate($data['limit'] ?? 25)
            ->appends($data);

        $nextPageURL = str_replace($request->root(), '', $cast->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => ShowCastResourceIdentity::collection($cast),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the languages the cast of an episode is voiced in.
     *
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function castLanguages(Episode $episode): JsonResponse
    {
        return JSONResult::success([
            'data' => LanguageResource::collection($episode->castLanguages()),
        ]);
    }

    /**
     * Returns the staff of an episode.
     *
     * @param GetPaginatedRequest $request
     * @param Episode             $episode
     *
     * @return JsonResponse
     */
    public function staff(GetPaginatedRequest $request, Episode $episode): JsonResponse
    {
        $data = $request->validated();

        $staff = $episode->mediaStaff()
            ->with([
                'person' => function ($query) {
                    $query->with(['media', 'mediaStat'])
                        ->when(auth()->user(), function ($query, $user) {
                            $query->with(['mediaRatings' => function ($query) use ($user) {
                                $query->where('user_id', '=', $user->id);
                            }]);
                        });
                },
            ])
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $staff->nextPageUrl() ?? '');

        $staff->each(function ($mediaStaff) use ($episode) {
            $mediaStaff->setRelation('model', $episode);
        });

        return JSONResult::success([
            'data' => MediaStaffResource::collection($staff),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    public function suggestions(Episode $episode): JsonResponse
    {
        $suggestedEpisodes = $episode->searchSimilar()
            ->query(function ($query) {
                $query->with([
                    'anime' => function ($query) {
                        $query->withoutGlobalScopes()
                            ->with([
                                'media',
                                'translation',
                            ])
                            ->when(auth()->user(), function ($query, $user) {
                                $query->withExists([
                                    'library as isTracked' => function ($query) use ($user) {
                                        $query->where('user_id', '=', $user->id);
                                    }
                                ]);
                            });
                    },
                    'media',
                    'mediaStat',
                    'season' => function ($query) {
                        $query->withoutGlobalScopes()
                            ->with([
                                'media',
                                'translation'
                            ]);
                    },
                    'previousEpisode' => function ($query) {
                        $query->withoutGlobalScopes()
                            ->with(['translation']);
                    },
                    'nextEpisode' => function ($query) {
                        $query->withoutGlobalScopes()
                            ->with(['translation']);
                    },
                    'translation',
                    'videos',
                ])
                    ->when(auth()->user(), function ($query, $user) {
                        $query->with(['mediaRatings' => function ($query) use ($user) {
                            $query->where([
                                ['user_id', '=', $user->id],
                            ]);
                        }])
                            ->withExists([
                                'userWatchedEpisodes as isWatched' => function ($query) use ($user) {
                                    $query->where('user_id', $user->id)
                                        ->completed();
                                },
                            ]);
                    });
            })
            ->get();

        return JSONResult::success([
            'data' => EpisodeResource::collection($suggestedEpisodes)
        ]);
    }

    /**
     * Marks an episode as watched or not watched.
     *
     * @param MarkEpisodeAsWatchedRequest $request
     * @param ScrobbleService             $scrobbleService
     * @param EpisodeViewingService       $viewingService
     * @param Episode                     $episode
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function watched(MarkEpisodeAsWatchedRequest $request, ScrobbleService $scrobbleService, EpisodeViewingService $viewingService, Episode $episode): JsonResponse
    {
        $user = auth()->user();

        // Find if the user has watched the episode
        $isAlreadyWatched = $user->hasWatched($episode);

        if ($isAlreadyWatched) {
            $viewingService->markUnwatched($user, [$episode->id]);
        } else {
            // Marking watched implies tracking.
            $anime = $episode->anime()->withoutGlobalScopes()
                ->select([Anime::TABLE_NAME.'.id'])
                ->first();
            $scrobbleService->ensureTracked($user, $anime);

            $viewingService->markWatched($user, [$episode->id], ViewingSource::Manual());
        }

        return JSONResult::success([
            'data' => [
                'isWatched' => ! $isAlreadyWatched,
            ],
        ]);
    }

    /**
     * Clears an episode's unfinished viewing.
     *
     * @param EpisodeViewingService $viewingService
     * @param Episode               $episode
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function clearWatched(EpisodeViewingService $viewingService, Episode $episode): JsonResponse
    {
        $user = auth()->user();
        $viewing = $user->userWatchedEpisodes()
            ->inProgress()
            ->firstWhere('episode_id', '=', $episode->id);

        if ($viewing !== null) {
            $viewingService->removeViewing($user, $viewing);
        }

        return JSONResult::success([
            'data' => [
                'isWatched' => $user->hasWatched($episode)
            ]
        ]);
    }

    /**
     * Adds a rating for an Anime item
     *
     * @param RateModelRequest $request
     * @param Episode $episode
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function rate(RateModelRequest $request, Episode $episode): JsonResponse
    {
        $user = auth()->user();

        $restriction = $episode->ratingRestrictionFor($user);

        if ($restriction !== null) {
            throw new AuthorizationException($restriction);
        }

        $data = $request->validated();
        $mediaRating = $user->rateMediaModel($episode, $data);

        return JSONResult::success([
            'data' => MediaRatingResourceIdentity::collection(array_filter([$mediaRating])),
        ]);
    }

    /**
     * Delete the user's media rating associated with the given model.
     *
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function deleteRating(Episode $episode)
    {
        $mediaRating = auth()->user()->mediaRatings()
            ->where([
                ['model_id', '=', $episode->id],
                ['model_type', '=', $episode->getMorphClass()],
            ])
            ->first();

        $mediaRating?->delete();

        return JSONResult::success([
            'data' => MediaRatingResourceIdentity::collection(array_filter([$mediaRating])),
        ]);
    }

    /**
     * Returns the posts about an episode.
     *
     * @param GetPaginatedRequest $request
     * @param Episode             $episode
     *
     * @return JsonResponse
     */
    public function posts(GetPaginatedRequest $request, Episode $episode): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $posts = Post::spoiling($episode, $user)
            ->forResource($user)
            ->orderByDesc('id')
            ->cursorPaginate($data['limit'] ?? 25);

        PostThreads::attach($posts->getCollection(), $user, true);

        $nextPageURL = str_replace($request->root(), '', $posts->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => PostResource::collection($posts),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns the comments on an episode.
     *
     * @param GetCommentsRequest $request
     * @param Episode            $episode
     *
     * @return JsonResponse
     */
    public function comments(GetCommentsRequest $request, Episode $episode): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        $comments = $episode->comments()
            ->noReplies()
            ->visibleTo($user)
            ->forResource($user)
            ->when(isset($data['from']), fn ($query) => $query->where('position', '>=', $data['from']))
            ->when(isset($data['to']), fn ($query) => $query->where('position', '<', $data['to']));

        match ($data['sort'] ?? 'position') {
            'likes' => $comments->orderByDesc('likes_count')->orderByDesc('id'),
            'recent' => $comments->orderByDesc('id'),
            default => $comments->orderBy('position')->orderBy('id'),
        };

        $comments = $comments->cursorPaginate($data['limit'] ?? 25)
            ->appends($data);

        $wellLikedIDs = $episode->wellLikedCommentIDs();

        foreach ($comments as $comment) {
            $comment->isWellLiked = in_array($comment->id, $wellLikedIDs);
        }

        $nextPageURL = str_replace($request->root(), '', $comments->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => CommentResource::collection($comments),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Comments on a moment of an episode, or replies to one of its comments.
     *
     * @param PostCommentRequest $request
     * @param Episode            $episode
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function postComment(PostCommentRequest $request, Episode $episode): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $attributes = ['is_spoiler' => (bool) ($data['is_spoiler'] ?? false)];

        $comment = isset($data['parent_id'])
            ? $episode->comments()->findOrFail($data['parent_id'])->replyAsUser($user, $data['content'], $attributes)
            : $episode->commentAsUser($user, $data['content'], [...$attributes, 'position' => $data['position']]);

        return JSONResult::success([
            'data' => CommentResource::collection([Comment::forResource($user)->findOrFail($comment->id)]),
        ]);
    }

    /**
     * Returns the number of comments on each moment of an episode.
     *
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function commentActivity(Episode $episode): JsonResponse
    {
        return JSONResult::success([
            'data' => $episode->commentActivity(auth()->user()),
        ]);
    }

    /**
     * Returns the reviews of an Episode.
     *
     * @param GetPaginatedRequest $request
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function reviews(GetPaginatedRequest $request, Episode $episode): JsonResponse
    {
        $data = $request->validated();

        $reviews = $episode->mediaRatings()
            ->withoutTvRatings()
            ->addEpisodePublicIdSelect()
            ->with(array_merge([
                'user' => function ($query) {
                    $query->with(['media'])
                        ->withCount(['followers', 'following', 'mediaRatings', 'achievements']);
                }
            ], MediaRating::lockupEagerLoads(auth()->user())))
            ->where('description', '!=', null)
            ->forReading()
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $reviews->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => MediaRatingResource::collection($reviews),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }
}
