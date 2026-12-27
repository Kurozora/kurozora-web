<?php

namespace App\Livewire\Components;

use App\Models\FeedMessage;
use App\Models\Hashtag;
use App\Models\User;
use App\Support\FeedRanking;
use App\View\Components\Feed\MessageList;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\CursorPaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class FeedMessages extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The number of messages loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The message whose replies are listed.
     *
     * @var FeedMessage|null $parentMessage
     */
    #[Locked]
    public ?FeedMessage $parentMessage = null;

    /**
     * The user whose messages are listed.
     *
     * @var User|null $user
     */
    #[Locked]
    public ?User $user = null;

    /**
     * The hashtag whose messages are listed.
     *
     * @var Hashtag|null $hashtag
     */
    #[Locked]
    public ?Hashtag $hashtag = null;

    /**
     * Whether only messages from followed users are listed.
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
     * Prepare the component.
     *
     * @param FeedMessage|null $parentMessage
     * @param User|null        $user
     * @param Hashtag|null     $hashtag
     * @param bool             $following
     * @param bool             $bookmarked
     *
     * @return void
     */
    public function mount(?FeedMessage $parentMessage = null, ?User $user = null, ?Hashtag $hashtag = null, bool $following = false, bool $bookmarked = false): void
    {
        abort_if($bookmarked && !auth()->check(), 403);

        $this->bookmarked = $bookmarked;
        $this->parentMessage = $parentMessage;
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
        return view('livewire.components.feed-messages-placeholder');
    }

    /**
     * Loads the messages after the given cursor.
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
     * The page of messages loaded last.
     *
     * @return CursorPaginator
     */
    #[Computed]
    public function feedMessages(): CursorPaginator
    {
        $authUser = auth()->user();

        if ($this->isRanked()) {
            return (new FeedRanking($authUser))
                ->paginate(CursorPaginator::resolveCurrentCursor('fmc'), self::PER_PAGE, 'fmc')
                ->withPath(Livewire::originalUrl());
        }

        $query = match (true) {
            $this->bookmarked => $authUser->bookmarkedFeedMessages()
                ->visibleTo($authUser)
                ->orderByPivot('id', 'desc'),
            $this->parentMessage !== null => $this->parentMessage->replies()
                ->notMutedBy($authUser, false)
                ->orderBy('created_at', 'desc'),
            $this->user !== null => $this->user->feedMessages()
                ->orderBy('is_pinned', 'desc')
                ->orderBy('created_at', 'desc'),
            $this->hashtag !== null => $this->hashtag->feedMessages()
                ->notMutedBy($authUser)
                ->orderBy('created_at', 'desc'),
            default => MessageList::query($this->following)
                ->orderByDesc('id'),
        };

        return $query->forLockup($authUser)
            ->cursorPaginate(self::PER_PAGE, ['*'], 'fmc')
            ->withPath(Livewire::originalUrl());
    }

    /**
     * The id of the newest message the list covers.
     *
     * @return int|null
     */
    #[Computed]
    public function latestID(): ?int
    {
        return $this->isRanked()
            ? FeedMessage::noReplies()->max('id')
            : $this->feedMessages->first()?->id;
    }

    /**
     * Whether the messages are ordered by interest.
     *
     * @return bool
     */
    protected function isRanked(): bool
    {
        return !$this->following
            && !$this->bookmarked
            && $this->parentMessage === null
            && $this->user === null
            && $this->hashtag === null;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.feed-messages');
    }
}
