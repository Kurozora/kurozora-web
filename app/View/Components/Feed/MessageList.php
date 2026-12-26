<?php

namespace App\View\Components\Feed;

use App\Models\FeedMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class MessageList extends Component
{
    /**
     * The number of messages per page.
     *
     * @var int PER_PAGE
     */
    const int PER_PAGE = 25;

    /**
     * Whether only the newer messages are rendered.
     *
     * @var bool $fragment
     */
    public bool $fragment;

    /**
     * The messages newer than the given id.
     *
     * @var Collection $feedMessages
     */
    public Collection $feedMessages;

    /**
     * The id of the newest rendered message.
     *
     * @var int|null $latestId
     */
    public ?int $latestId;

    /**
     * Whether only messages from followed users are listed.
     *
     * @var bool $following
     */
    public bool $following;

    /**
     * Whether the messages load after the page.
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
        $this->feedMessages = $fragment ? $this->loadFeedMessages($after) : collect();
        $this->latestId = $this->feedMessages->first()?->id;
    }

    /**
     * The messages shown in the feed.
     *
     * @param bool $following
     *
     * @return Builder
     */
    public static function query(bool $following): Builder
    {
        $authUser = auth()->user();

        return FeedMessage::where('is_reply', '=', false)
            ->when($following && $authUser, fn ($query) => $query->followedBy($authUser));
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.feed.message-list');
    }

    /**
     * Load the messages newer than the given id.
     *
     * @param int|null $after
     *
     * @return Collection
     */
    protected function loadFeedMessages(?int $after): Collection
    {
        $authUser = auth()->user();

        return static::query($this->following)
            ->when($after !== null, fn ($query) => $query->where('id', '>', $after))
            ->orderByDesc('id')
            ->with(FeedMessage::lockupEagerLoads($authUser))
            ->withCount(['replies', 'reShares'])
            ->when($authUser, function ($query, $user) {
                $query->withExists(['simpleReShares as isReShared' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            })
            ->limit(self::PER_PAGE)
            ->get();
    }
}
