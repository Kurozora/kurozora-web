<?php

namespace App\Livewire\Components;

use App\Models\Episode;
use App\Models\Hashtag;
use App\Models\Post;
use App\Models\User;
use App\Support\FeedRanking;
use App\Support\PostThreads;
use App\Support\RelevantReplies;
use App\View\Components\Feed\PostList;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\CursorPaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class Posts extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The number of posts loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The post whose replies are listed.
     *
     * @var Post|null $parentPost
     */
    #[Locked]
    public ?Post $parentPost = null;

    /**
     * The user whose posts are listed.
     *
     * @var User|null $user
     */
    #[Locked]
    public ?User $user = null;

    /**
     * The hashtag whose posts are listed.
     *
     * @var Hashtag|null $hashtag
     */
    #[Locked]
    public ?Hashtag $hashtag = null;

    /**
     * The episode whose posts are listed.
     *
     * @var Episode|null $episode
     */
    #[Locked]
    public ?Episode $episode = null;

    /**
     * Whether only posts from followed users are listed.
     *
     * @var bool $following
     */
    #[Locked]
    public bool $following = false;

    /**
     * Whether the signed-in user's bookmarks are listed.
     *
     * @var bool $bookmarked
     */
    #[Locked]
    public bool $bookmarked = false;

    /**
     * The id of the reply shown in the thread above the list.
     *
     * @var int|null $followUpID
     */
    #[Locked]
    public ?int $followUpID = null;

    /**
     * The kind of posts listed on a profile.
     *
     * @var string $filter
     */
    #[Locked]
    public string $filter = 'posts';

    /**
     * The order of the replies or of the posts on a profile.
     *
     * @var string $sort
     */
    #[Locked]
    public string $sort = 'recent';

    /**
     * Prepare the component.
     *
     * @param Post|null    $parentPost
     * @param User|null    $user
     * @param Hashtag|null $hashtag
     * @param bool         $following
     * @param bool         $bookmarked
     * @param int|null     $followUpID
     * @param Episode|null $episode
     *
     * @return void
     */
    public function mount(?Post $parentPost = null, ?User $user = null, ?Hashtag $hashtag = null, bool $following = false, bool $bookmarked = false, ?int $followUpID = null, ?Episode $episode = null): void
    {
        abort_if($bookmarked && !auth()->check(), 403);

        $this->episode = $episode;
        $this->followUpID = $followUpID;
        $this->bookmarked = $bookmarked;
        $this->parentPost = $parentPost;
        $this->sort = $parentPost === null ? 'recent' : 'relevant';
        $this->user = $user;
        $this->hashtag = $hashtag;
        $this->following = $following;
    }

    /**
     * The markup shown until a deferred list has loaded.
     *
     * @return View
     */
    public function placeholder(): View
    {
        return view('livewire.components.posts-placeholder');
    }

    /**
     * Loads the posts after the given cursor.
     *
     * @param string $cursor
     *
     * @return void
     */
    public function loadMore(string $cursor): void
    {
        $this->setPage($cursor, 'fmc');
    }

    /**
     * Lists another kind of posts of the profile from the start.
     *
     * @param string $filter
     * @param string $sort
     *
     * @return void
     */
    public function showPosts(string $filter, string $sort): void
    {
        abort_unless(in_array($filter, Post::PROFILE_FILTERS, true) && in_array($sort, Post::PROFILE_SORTS, true), 422);

        $this->filter = $filter;
        $this->sort = $sort;
        $this->setPage('', 'fmc');
    }

    /**
     * Lists the replies in another order from the start.
     *
     * @param string $sort
     *
     * @return void
     */
    public function sortReplies(string $sort): void
    {
        abort_unless($this->parentPost !== null && in_array($sort, Post::REPLY_SORTS, true), 422);

        $this->sort = $sort;
        $this->setPage('', 'fmc');
    }

    /**
     * The page of posts loaded last.
     *
     * @return CursorPaginator
     */
    #[Computed]
    public function posts(): CursorPaginator
    {
        $authUser = auth()->user();

        if ($this->isRanked()) {
            return (new FeedRanking($authUser))
                ->paginate(CursorPaginator::resolveCurrentCursor('fmc'), self::PER_PAGE, 'fmc')
                ->withPath(Livewire::originalUrl());
        }

        if ($this->parentPost !== null && $this->sort === 'relevant') {
            $replies = (new RelevantReplies($this->parentPost, $authUser))
                ->paginate(CursorPaginator::resolveCurrentCursor('fmc'), self::PER_PAGE, 'fmc')
                ->withPath(Livewire::originalUrl());
            $loadedReplies = new Collection($replies->items());

            PostThreads::attach($loadedReplies, $authUser);

            return $replies->setCollection($loadedReplies->except([$this->followUpID])->values());
        }

        $query = match (true) {
            $this->bookmarked => $authUser->bookmarkedPosts()
                ->visibleTo($authUser)
                ->orderByPivot('id', 'desc'),
            $this->parentPost !== null => $this->parentPost->replies()
                ->notMutedBy($authUser, false)
                ->when($this->followUpID, fn ($query, $followUpID) => $query->whereKeyNot($followUpID))
                ->when($this->sort === 'likes', fn ($query) => $query->orderByDesc('hearts_count')->orderByDesc('id'))
                ->when($this->sort === 'recent', fn ($query) => $query->orderByDesc('created_at')),
            $this->user !== null => $this->user->posts()
                ->forProfile($this->filter, $this->sort),
            $this->hashtag !== null => $this->hashtag->posts()
                ->notMutedBy($authUser)
                ->orderBy('created_at', 'desc'),
            $this->episode !== null => Post::spoiling($this->episode, $authUser)
                ->orderByDesc('id'),
            default => PostList::query($this->following)
                ->orderByDesc('id'),
        };

        $posts = $query->forLockup($authUser)
            ->cursorPaginate(self::PER_PAGE, ['*'], 'fmc')
            ->withPath(Livewire::originalUrl());

        if (!$this->bookmarked && $this->hashtag === null && $this->filter !== 'highlights') {
            PostThreads::attach($posts->getCollection(), $authUser);
        }

        return $posts;
    }

    /**
     * The id of the newest post the list covers.
     *
     * @return int|null
     */
    #[Computed]
    public function latestID(): ?int
    {
        return $this->isRanked()
            ? Post::noReplies()->max('id')
            : $this->posts->first()?->id;
    }

    /**
     * Whether the profile shows the tab with highlights.
     *
     * @return bool
     */
    #[Computed]
    public function showsHighlights(): bool
    {
        return $this->filter === 'highlights' || $this->user->hasHighlightsFor(auth()->user());
    }

    /**
     * Whether the posts are ordered by interest.
     *
     * @return bool
     */
    protected function isRanked(): bool
    {
        return !$this->following
            && !$this->bookmarked
            && $this->parentPost === null
            && $this->user === null
            && $this->hashtag === null
            && $this->episode === null;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.posts');
    }
}
