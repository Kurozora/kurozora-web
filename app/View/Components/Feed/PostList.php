<?php

namespace App\View\Components\Feed;

use App\Models\Post;
use App\Support\PostThreads;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class PostList extends Component
{
    /**
     * The number of posts per page.
     *
     * @var int PER_PAGE
     */
    const int PER_PAGE = 25;

    /**
     * Whether only the newer posts are rendered.
     *
     * @var bool $fragment
     */
    public bool $fragment;

    /**
     * The posts newer than the given id.
     *
     * @var Collection $posts
     */
    public Collection $posts;

    /**
     * The id of the newest rendered post.
     *
     * @var int|null $latestId
     */
    public ?int $latestId;

    /**
     * Whether only posts from followed users are listed.
     *
     * @var bool $following
     */
    public bool $following;

    /**
     * Whether the posts load after the page.
     *
     * @var bool $deferred
     */
    public bool $deferred;

    /**
     * Create a new component instance.
     *
     * @param int|null $after
     * @param bool     $fragment
     * @param bool     $following
     * @param bool     $deferred
     */
    public function __construct(?int $after = null, bool $fragment = false, bool $following = false, bool $deferred = false)
    {
        $this->fragment = $fragment;
        $this->following = $following && auth()->check();
        $this->deferred = $deferred;
        $this->posts = $fragment ? $this->loadPosts($after) : collect();
        $this->latestId = $this->posts->first()?->id;
    }

    /**
     * The posts shown in the feed.
     *
     * @param bool $following
     *
     * @return Builder
     */
    public static function query(bool $following): Builder
    {
        $authUser = auth()->user();

        return Post::noReplies()
            ->visibleTo($authUser)
            ->notMutedBy($authUser)
            ->when($following && $authUser, fn ($query) => $query->followedBy($authUser));
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.feed.post-list');
    }

    /**
     * Load the posts newer than the given id.
     *
     * @param int|null $after
     *
     * @return Collection
     */
    protected function loadPosts(?int $after): Collection
    {
        $posts = static::query($this->following)
            ->when($after !== null, fn ($query) => $query->where('id', '>', $after))
            ->orderByDesc('id')
            ->forLockup(auth()->user())
            ->limit(self::PER_PAGE)
            ->get();

        PostThreads::attach($posts, auth()->user());

        return $posts;
    }
}
