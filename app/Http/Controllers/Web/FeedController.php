<?php

namespace App\Http\Controllers\Web;

use App\Enums\MentionableType;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecordPostViewsRequest;
use App\Models\Hashtag;
use App\Models\Post;
use App\Models\User;
use App\Support\PostThreads;
use App\Support\TrendingHashtags;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Meilisearch\Client as MeilisearchClient;
use Meilisearch\Contracts\SearchQuery;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class FeedController extends Controller
{
    /**
     * The list of valid activity tabs.
     */
    private const array ACTIVITY_TABS = ['quotes', 'reposts'];

    /**
     * The list of valid activity sorts.
     */
    private const array ACTIVITY_SORTS = ['top', 'recent'];

    /**
     * Show the feed.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function index(Request $request): Application|Factory|View
    {
        $isFollowing = $request->query('tab') === 'following';

        if ($isFollowing && $request->user() === null) {
            redirect()->setIntendedUrl(route('feed.index', ['tab' => 'following']));
        }

        return view('feed.index', [
            'following' => $isFollowing,
            'trendingHashtags' => TrendingHashtags::get(),
        ]);
    }

    /**
     * Count the views of the posts.
     *
     * @param RecordPostViewsRequest $request
     *
     * @return Response
     */
    public function recordViews(RecordPostViewsRequest $request): Response
    {
        Post::recordViews($request->validated('ids'), $request->ip());

        return response()->noContent();
    }

    /**
     * Show the share options of a post.
     *
     * @param Post $post
     *
     * @return Application|Factory|View
     */
    public function share(Post $post): Application|Factory|View
    {
        return view('feed.share', [
            'post' => $post->loadMissing('user'),
        ]);
    }

    /**
     * Show a post with its replies.
     *
     * @param Request $request
     * @param Post    $post
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, Post $post): Application|Factory|View
    {
        $authUser = $request->user();

        $post->loadMissing(Post::lockupEagerLoads($authUser))
            ->loadCount(['replies', 'reposts']);

        if ($authUser !== null) {
            $post->loadExists(Post::viewerStates($authUser));
        }

        PostThreads::attachAll($post, $authUser);
        $followUps = $post->relationLoaded('threadPosts') ? $post->threadPosts : collect();

        return view('feed.show', [
            'post' => $post,
            'lastPost' => $followUps->last() ?? $post,
            'followUpID' => $followUps->first()?->id,
            'repliesCount' => $post->replies_count - min(1, $followUps->count()),
            'continuesThread' => $authUser !== null && $authUser->id === $post->user_id,
            'title' => __(':author on :app: ":content" :url', [
                'author' => $post->user->username,
                'app' => config('app.name'),
                'content' => $post->content,
                'url' => url()->current(),
            ]),
        ]);
    }

    /**
     * Show the posts the signed-in user bookmarked.
     *
     * @return Application|Factory|View
     */
    public function bookmarks(): Application|Factory|View
    {
        return view('feed.bookmarks');
    }

    /**
     * Show the posts tagged with the given hashtag.
     *
     * @param Hashtag $hashtag
     *
     * @return Application|Factory|View
     */
    public function tag(Hashtag $hashtag): Application|Factory|View
    {
        return view('feed.tag', [
            'hashtag' => $hashtag,
            'title' => __('#:tag on :app', ['tag' => $hashtag->name, 'app' => config('app.name')]),
        ]);
    }

    /**
     * Show the quotes and reposts of a post.
     *
     * @param Request $request
     * @param Post    $post
     *
     * @return Application|Factory|View
     */
    public function activity(Request $request, Post $post): Application|Factory|View
    {
        $authUser = $request->user();
        $tab = $request->string('tab')->value();
        $sort = $request->string('sort')->value();

        if (!in_array($tab, self::ACTIVITY_TABS, true)) {
            $tab = 'quotes';
        }

        if (!in_array($sort, self::ACTIVITY_SORTS, true)) {
            $sort = 'recent';
        }

        if ($authUser !== null) {
            $post->loadExists(Post::viewerStates($authUser));
        }

        $hasActivity = $tab === 'reposts'
            ? $post->simpleReposts()->exists()
            : $post->quoteReposts()->exists();

        return view('feed.activity', [
            'post' => $post,
            'tab' => $tab,
            'sort' => $sort,
            'hasActivity' => $hasActivity,
        ]);
    }

    /**
     * Searches for mention or hashtag candidates matching the given query.
     *
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function searchMentions(Request $request): JsonResponse
    {
        $trigger = $request->string('trigger')->value();
        $query = trim($request->string('query')->value());

        if ($query === '') {
            return response()->json([]);
        }

        if ($trigger === '@') {
            return response()->json(
                User::search($query)
                    ->query(fn (Builder $query) => $query->with('media'))
                    ->take(8)
                    ->get()
                    ->map(fn (User $user) => [
                        'type' => MentionableType::User()->key,
                        'id' => $user->id,
                        'slug' => $user->slug,
                        'title' => $user->username,
                        'subtitle' => '@' . $user->slug,
                        'image' => MentionableType::User()->image($user),
                    ])
                    ->all()
            );
        }

        if ($trigger === '#') {
            return response()->json(
                Hashtag::query()
                    ->where('name', 'like', Str::lower($query) . '%')
                    ->orderByDesc('usage_count')
                    ->take(8)
                    ->get()
                    ->map(fn (Hashtag $hashtag) => [
                        'type' => 'Hashtag',
                        'slug' => $hashtag->name,
                        'title' => $hashtag->name,
                        'icon' => 'number',
                    ])
                    ->all()
            );
        }

        $types = [
            MentionableType::Anime(),
            MentionableType::Manga(),
            MentionableType::Game(),
            MentionableType::Character(),
            MentionableType::Person(),
            MentionableType::Studio(),
            MentionableType::Song(),
        ];

        // One Meilisearch round trip for all seven types, not seven.
        $client = new MeilisearchClient(config('scout.meilisearch.host'), config('scout.meilisearch.key'));

        $searchQueries = array_map(
            fn (MentionableType $type) => (new SearchQuery())
                ->setIndexUid($type->model()::TABLE_NAME)
                ->setQuery($query)
                ->setLimit(3),
            $types
        );

        $multiSearchResults = $client->multiSearch($searchQueries)['results'] ?? [];

        // Title and slug come straight from each search hit.
        $resultsByType = [];

        foreach ($types as $position => $type) {
            $namedHits = array_filter($multiSearchResults[$position]['hits'] ?? [], fn (array $hit) => filled($type->displayNameFromDocument($hit)));
            $resultsByType[] = array_map(fn (array $hit) => [
                'type' => $type->key,
                'id' => $hit['id'],
                'slug' => $hit['slug'],
                'title' => $type->displayNameFromDocument($hit),
            ], array_values($namedHits));
        }

        // Interleaved so no single type crowds out the others.
        $candidates = [];

        for ($position = 0; $position < 3 && count($candidates) < 8; $position++) {
            foreach ($resultsByType as $typeResults) {
                if (isset($typeResults[$position])) {
                    $candidates[] = $typeResults[$position];
                }

                if (count($candidates) >= 8) {
                    break;
                }
            }
        }

        return response()->json($this->withCandidateImages($candidates, $types));
    }

    /**
     * Fills in the image of each candidate from a single query against the shared media table.
     *
     * @param array $candidates
     * @param array $types
     *
     * @return array
     */
    private function withCandidateImages(array $candidates, array $types): array
    {
        $typesByKey = [];

        foreach ($types as $type) {
            $typesByKey[$type->key] = $type;
        }

        $idsByType = [];

        foreach ($candidates as $candidate) {
            $idsByType[$candidate['type']][] = $candidate['id'];
        }

        $mediaByModel = Media::query()
            ->where(function (Builder $query) use ($idsByType, $typesByKey) {
                foreach ($idsByType as $typeKey => $ids) {
                    $query->orWhere(function (Builder $query) use ($typesByKey, $typeKey, $ids) {
                        $query->where('model_type', $typesByKey[$typeKey]->model())
                            ->whereIn('model_id', $ids);
                    });
                }
            })
            ->get()
            ->groupBy(fn (Media $media) => $media->model_type . ':' . $media->model_id);

        return array_map(function (array $candidate) use ($typesByKey, $mediaByModel) {
            $type = $typesByKey[$candidate['type']];
            $modelClass = $type->model();

            $placeholder = new $modelClass();
            $placeholder->setRelation('media', $mediaByModel->get($modelClass . ':' . $candidate['id'], new Collection()));
            $candidate['image'] = $type->image($placeholder);

            return $candidate;
        }, $candidates);
    }
}
